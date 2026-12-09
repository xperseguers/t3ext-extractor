<?php

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace Causal\Extractor\Utility;

/**
 * Minimal, dependency-free reader of Content Credentials (C2PA manifests) for
 * images (JPEG, PNG and WebP).
 *
 * It locates the JUMBF data embedded in the file and extracts the few values
 * Extractor is interested in. The returned keys are named after the tags
 * ExifTool reports for the same information, so that the same mapping and
 * normalization (see {@see ContentCredentials}) apply whatever the service.
 *
 * The manifest is NOT validated (neither signature nor hashes), which is
 * what ExifTool does as well: this is a detection only.
 *
 * Unlike ExifTool, which seems to report the first manifest only, values are
 * collected from all manifests of the store (including the ones of ingredients),
 * so that e.g. an AI-generated source later edited is still flagged.
 *
 * @author      Xavier Perseguers <xavier@causal.ch>
 * @license     http://www.gnu.org/copyleft/gpl.html
 */
class C2paReader
{
    /**
     * Maximum size of the JUMBF data we are willing to process.
     */
    protected const MAX_JUMBF_SIZE = 33554432;  // 32 MiB

    protected const MAX_DEPTH = 16;

    /**
     * @param string $fileName
     * @return array Empty if the file does not carry Content Credentials
     */
    public static function read(string $fileName): array
    {
        try {
            $jumbf = static::extractJumbf($fileName);
            if ($jumbf === null || $jumbf === '') {
                return [];
            }

            $result = [
                'JUMDLabel' => [],
                'ActionsAction' => [],
                'ActionsDigitalSourceType' => [],
                'ActionsSoftwareAgent' => [],
                'Claim_generator' => [],
                'Claim_Generator_InfoName' => [],
            ];
            static::walkBoxes($jumbf, $result, 0);
        } catch (\Throwable $e) {
            return [];
        }

        $metadata = [];
        foreach ($result as $key => $values) {
            $values = array_values(array_unique($values));
            if ($values !== []) {
                $metadata[$key] = count($values) === 1 ? $values[0] : $values;
            }
        }
        return $metadata;
    }

    /**
     * Returns the raw JUMBF data embedded in a file.
     */
    protected static function extractJumbf(string $fileName): ?string
    {
        $fh = @fopen($fileName, 'rb');
        if ($fh === false) {
            return null;
        }
        try {
            $magic = (string)fread($fh, 12);
            rewind($fh);
            if (str_starts_with($magic, "\xFF\xD8")) {
                return static::extractFromJpeg($fh);
            }
            if (str_starts_with($magic, "\x89PNG\r\n\x1A\n")) {
                return static::extractFromPng($fh);
            }
            if (str_starts_with($magic, 'RIFF') && substr($magic, 8, 4) === 'WEBP') {
                return static::extractFromWebP($fh);
            }
        } finally {
            fclose($fh);
        }
        return null;
    }

    /**
     * JUMBF is stored in APP11 segments ("JP", box instance number, sequence
     * number, data). When split over many segments, each continuation segment
     * repeats the 8-byte box header (LBox, TBox) which must be dropped.
     *
     * @param resource $fh
     */
    protected static function extractFromJpeg($fh): ?string
    {
        fseek($fh, 2);
        $boxes = [];
        $size = 0;
        while (!feof($fh)) {
            // Find next marker
            $byte = fread($fh, 1);
            if ($byte === false || $byte === '') {
                break;
            }
            if ($byte !== "\xFF") {
                continue;
            }
            do {
                $marker = fread($fh, 1);
            } while ($marker === "\xFF");
            if ($marker === false || $marker === '') {
                break;
            }
            $m = ord($marker);
            if ($m === 0x00 || $m === 0x01 || ($m >= 0xD0 && $m <= 0xD7)) {
                continue;   // Stuffed byte or marker without payload
            }
            if ($m === 0xD9 || $m === 0xDA) {
                break;      // EOI or SOS: no metadata after this point
            }
            $header = fread($fh, 2);
            if (strlen($header) < 2) {
                break;
            }
            $length = unpack('n', $header)[1] - 2;
            if ($length < 0) {
                break;
            }
            if ($m !== 0xEB || $length < 8) {
                fseek($fh, $length, SEEK_CUR);
                continue;
            }
            $size += $length;
            if ($size > static::MAX_JUMBF_SIZE) {
                return null;
            }
            $payload = (string)fread($fh, $length);
            if (substr($payload, 0, 2) !== 'JP') {
                continue;
            }
            $instance = unpack('n', substr($payload, 2, 2))[1];
            $sequence = unpack('N', substr($payload, 4, 4))[1];
            $boxes[$instance][$sequence] = substr($payload, 8);
        }

        $jumbf = '';
        foreach ($boxes as $parts) {
            ksort($parts);
            $first = true;
            foreach ($parts as $part) {
                $jumbf .= $first ? $part : substr($part, 8);
                $first = false;
            }
        }
        return $jumbf;
    }

    /**
     * @param resource $fh
     */
    protected static function extractFromPng($fh): ?string
    {
        fseek($fh, 8);
        $jumbf = '';
        while (($header = fread($fh, 8)) !== false && strlen($header) === 8) {
            $length = unpack('N', $header)[1];
            $type = substr($header, 4, 4);
            if ($type === 'caBX') {
                if ($length > static::MAX_JUMBF_SIZE) {
                    return null;
                }
                $jumbf .= (string)fread($fh, $length);
                fseek($fh, 4, SEEK_CUR);    // CRC
            } elseif ($type === 'IEND') {
                break;
            } else {
                fseek($fh, $length + 4, SEEK_CUR);
            }
        }
        return $jumbf;
    }

    /**
     * @param resource $fh
     */
    protected static function extractFromWebP($fh): ?string
    {
        fseek($fh, 12);
        $jumbf = '';
        while (($header = fread($fh, 8)) !== false && strlen($header) === 8) {
            $type = substr($header, 0, 4);
            $length = unpack('V', substr($header, 4, 4))[1];
            if ($type === 'C2PA') {
                if ($length > static::MAX_JUMBF_SIZE) {
                    return null;
                }
                $jumbf .= (string)fread($fh, $length);
                fseek($fh, $length & 1, SEEK_CUR);
            } else {
                fseek($fh, $length + ($length & 1), SEEK_CUR);
            }
        }
        return $jumbf;
    }

    /**
     * Walks through a sequence of JUMBF boxes.
     *
     * @param string $data
     * @param array $result
     * @param int $depth
     * @param string|null $label Label of the superbox we are in
     */
    protected static function walkBoxes(string $data, array &$result, int $depth, ?string $label = null): void
    {
        if ($depth > static::MAX_DEPTH) {
            return;
        }

        $offset = 0;
        $length = strlen($data);
        $localLabel = $label;
        while ($offset + 8 <= $length) {
            $boxLength = unpack('N', substr($data, $offset, 4))[1];
            $type = substr($data, $offset + 4, 4);
            $headerLength = 8;
            if ($boxLength === 1) {
                if ($offset + 16 > $length) {
                    break;
                }
                $boxLength = unpack('J', substr($data, $offset + 8, 8))[1];
                $headerLength = 16;
            } elseif ($boxLength === 0) {
                $boxLength = $length - $offset;
            }
            if ($boxLength < $headerLength || $offset + $boxLength > $length) {
                break;
            }
            $payload = substr($data, $offset + $headerLength, $boxLength - $headerLength);
            $offset += $boxLength;

            switch ($type) {
                case 'jumb':
                    static::walkBoxes($payload, $result, $depth + 1);
                    break;
                case 'jumd':
                    // UUID (16), toggles (1), label (null-terminated, if toggles & 0x02)
                    if (strlen($payload) > 17 && (ord($payload[16]) & 0x02)) {
                        $localLabel = (string)strstr(substr($payload, 17), "\0", true);
                        if ($depth === 1) {
                            // Only the label of the root box (the manifest store)
                            $result['JUMDLabel'][] = $localLabel;
                        }
                    }
                    break;
                case 'cbor':
                    static::processAssertion($localLabel, static::decodeCbor($payload), $result);
                    break;
                case 'json':
                    $json = json_decode($payload, true);
                    static::processAssertion($localLabel, $json, $result);
                    break;
            }
        }
    }

    protected static function processAssertion(?string $label, mixed $data, array &$result): void
    {
        if ($label === null || !is_array($data)) {
            return;
        }

        if (preg_match('/^c2pa\.actions(\.v\d+)?(__\d+)?$/', $label)) {
            $actions = array_merge(
                is_array($data['actions'] ?? null) ? $data['actions'] : [],
                is_array($data['templates'] ?? null) ? $data['templates'] : []
            );
            foreach ($actions as $action) {
                if (!is_array($action)) {
                    continue;
                }
                static::collect($result['ActionsAction'], $action['action'] ?? null);
                static::collect($result['ActionsDigitalSourceType'], $action['digitalSourceType'] ?? null);
                $agent = $action['softwareAgent'] ?? null;
                static::collect($result['ActionsSoftwareAgent'], is_array($agent) ? ($agent['name'] ?? null) : $agent);
            }
        } elseif (preg_match('/^c2pa\.claim(\.v\d+)?$/', $label)) {
            static::collect($result['Claim_generator'], $data['claim_generator'] ?? null);
            $info = $data['claim_generator_info'] ?? null;
            if (is_array($info)) {
                // Either a single map or a list of maps
                $infos = isset($info['name']) ? [$info] : $info;
                foreach ($infos as $item) {
                    if (is_array($item)) {
                        static::collect($result['Claim_Generator_InfoName'], $item['name'] ?? null);
                    }
                }
            }
        }
    }

    protected static function collect(array &$target, mixed $value): void
    {
        if (is_string($value) && $value !== '') {
            $target[] = $value;
        }
    }

    /**
     * Decodes a CBOR data item (RFC 8949). Byte strings are returned as is
     * and tags are ignored.
     */
    protected static function decodeCbor(string $data): mixed
    {
        $offset = 0;
        return static::decodeCborItem($data, $offset, 0);
    }

    protected static function decodeCborItem(string $data, int &$offset, int $depth): mixed
    {
        if ($depth > static::MAX_DEPTH * 4 || $offset >= strlen($data)) {
            throw new \RuntimeException('Invalid CBOR', 1767000001);
        }

        $initial = ord($data[$offset++]);
        $major = $initial >> 5;
        $info = $initial & 0x1F;

        if ($major === 7) {
            switch ($info) {
                case 20:
                    return false;
                case 21:
                    return true;
                case 22:
                case 23:
                    return null;
                case 25:
                    $half = unpack('n', static::take($data, $offset, 2))[1];
                    $exp = ($half >> 10) & 0x1F;
                    $mant = $half & 0x3FF;
                    $value = $exp === 0 ? $mant * 2 ** -24 : ($exp === 31 ? ($mant ? NAN : INF) : ($mant + 1024) * 2 ** ($exp - 25));
                    return $half & 0x8000 ? -$value : $value;
                case 26:
                    return unpack('G', static::take($data, $offset, 4))[1];
                case 27:
                    return unpack('E', static::take($data, $offset, 8))[1];
                default:
                    return null;
            }
        }

        $indefinite = false;
        if ($info < 24) {
            $argument = $info;
        } elseif ($info === 24) {
            $argument = ord(static::take($data, $offset, 1));
        } elseif ($info === 25) {
            $argument = unpack('n', static::take($data, $offset, 2))[1];
        } elseif ($info === 26) {
            $argument = unpack('N', static::take($data, $offset, 4))[1];
        } elseif ($info === 27) {
            $argument = unpack('J', static::take($data, $offset, 8))[1];
        } elseif ($info === 31) {
            $indefinite = true;
            $argument = 0;
        } else {
            throw new \RuntimeException('Invalid CBOR', 1767000002);
        }

        switch ($major) {
            case 0:
                return $argument;
            case 1:
                return -1 - $argument;
            case 2:
            case 3:
                if ($indefinite) {
                    $string = '';
                    while (($data[$offset] ?? null) !== "\xFF") {
                        $string .= static::decodeCborItem($data, $offset, $depth + 1);
                    }
                    $offset++;
                    return $string;
                }
                return static::take($data, $offset, $argument);
            case 4:
            case 5:
                $result = [];
                for ($i = 0; $indefinite ? (($data[$offset] ?? null) !== "\xFF") : $i < $argument; $i++) {
                    if ($offset >= strlen($data)) {
                        throw new \RuntimeException('Invalid CBOR', 1767000003);
                    }
                    if ($major === 4) {
                        $result[] = static::decodeCborItem($data, $offset, $depth + 1);
                    } else {
                        $key = static::decodeCborItem($data, $offset, $depth + 1);
                        $value = static::decodeCborItem($data, $offset, $depth + 1);
                        if (is_string($key) || is_int($key)) {
                            $result[$key] = $value;
                        }
                    }
                }
                if ($indefinite) {
                    $offset++;
                }
                return $result;
            default:
                // Tag (major type 6): ignore the tag and return the tagged item
                return static::decodeCborItem($data, $offset, $depth + 1);
        }
    }

    protected static function take(string $data, int &$offset, int $length): string
    {
        if ($length < 0 || $offset + $length > strlen($data)) {
            throw new \RuntimeException('Invalid CBOR', 1767000004);
        }
        $chunk = substr($data, $offset, $length);
        $offset += $length;
        return $chunk;
    }
}
