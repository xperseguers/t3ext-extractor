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

namespace Causal\Extractor\Tests\Unit\Utility;

use Causal\Extractor\Utility\C2paReader;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Test cases for class \Causal\Extractor\Utility\C2paReader.
 *
 * The JPEG fixtures are taken from the fixtures of contentauth/c2pa-rs, see
 * Tests/Fixtures/c2pa/README.md. PNG and WebP files are built on the fly by
 * embedding the manifest of C.jpg.
 */
class C2paReaderTest extends UnitTestCase
{
    private const IPTC = 'http://cv.iptc.org/newscodes/digitalsourcetype/';

    protected string $tempFile = '';

    protected function tearDown(): void
    {
        if ($this->tempFile !== '' && is_file($this->tempFile)) {
            unlink($this->tempFile);
        }
        parent::tearDown();
    }

    protected static function fixture(string $name): string
    {
        return dirname(__DIR__, 2) . '/Fixtures/c2pa/' . $name;
    }

    /**
     * Manifest of C.jpg, which is spread over several APP11 segments.
     */
    protected static function jumbfOfSample(): string
    {
        $reader = new class extends C2paReader {
            public static function jumbf(string $fileName): ?string
            {
                return static::extractJumbf($fileName);
            }
        };
        $jumbf = $reader::jumbf(self::fixture('C.jpg'));
        self::assertNotEmpty($jumbf);
        return $jumbf;
    }

    protected function write(string $contents): string
    {
        $this->tempFile = tempnam(sys_get_temp_dir(), 'c2pa');
        file_put_contents($this->tempFile, $contents);
        return $this->tempFile;
    }

    #[Test]
    public function readJpegWithManifestSpreadOverManySegments(): void
    {
        $metadata = C2paReader::read(self::fixture('C.jpg'));

        self::assertSame('c2pa', $metadata['JUMDLabel']);
        self::assertSame('c2pa.created', $metadata['ActionsAction']);
        self::assertSame(self::IPTC . 'algorithmicMedia', $metadata['ActionsDigitalSourceType']);
        self::assertSame('Make Test Images 0.33.1', $metadata['ActionsSoftwareAgent']);
        self::assertSame('make_test_images/0.33.1 c2pa-rs/0.33.1', $metadata['Claim_generator']);
        self::assertSame(['make_test_images', 'c2pa-rs'], $metadata['Claim_Generator_InfoName']);
    }

    #[Test]
    public function readAiGeneratedJpegWithManyManifests(): void
    {
        $metadata = C2paReader::read(self::fixture('ocsp.jpg'));

        self::assertSame('c2pa', $metadata['JUMDLabel']);
        self::assertSame(
            [self::IPTC . 'trainedAlgorithmicMedia', self::IPTC . 'compositeWithTrainedAlgorithmicMedia'],
            $metadata['ActionsDigitalSourceType']
        );
        self::assertSame('Adobe Firefly', $metadata['ActionsSoftwareAgent']);
        self::assertSame('Adobe Photoshop', $metadata['Claim_Generator_InfoName']);
    }

    #[Test]
    public function readJpegWithVersion2Claim(): void
    {
        // c2pa.actions.v2 and c2pa.claim.v2, with a leading space in the digital source type
        $metadata = C2paReader::read(self::fixture('C_with_CAWG_data.jpg'));

        self::assertSame('c2pa.created', $metadata['ActionsAction']);
        self::assertSame(' ' . self::IPTC . 'digitalCapture', $metadata['ActionsDigitalSourceType']);
        self::assertSame('c2pa cawg test', $metadata['Claim_Generator_InfoName']);
        self::assertArrayNotHasKey('Claim_generator', $metadata);
    }

    #[Test]
    public function readJpegWithNonIptcDigitalSourceType(): void
    {
        $metadata = C2paReader::read(self::fixture('polyglot_signed.jpg'));

        self::assertSame('http://c2pa.org/digitalsourcetype/empty', $metadata['ActionsDigitalSourceType']);
        self::assertSame('c2pa_test', $metadata['Claim_Generator_InfoName']);
    }

    #[Test]
    public function readPng(): void
    {
        $jumbf = self::jumbfOfSample();
        $chunk = static fn(string $type, string $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $png = "\x89PNG\r\n\x1A\n"
            . $chunk('IHDR', pack('NNCCCCC', 1, 1, 8, 2, 0, 0, 0))
            . $chunk('caBX', $jumbf)
            . $chunk('IDAT', gzcompress("\x00\xFF\x00\x00"))
            . $chunk('IEND', '');

        $metadata = C2paReader::read($this->write($png));

        self::assertSame(C2paReader::read(self::fixture('C.jpg')), $metadata);
    }

    #[Test]
    public function readWebP(): void
    {
        $jumbf = self::jumbfOfSample();
        $chunk = static fn(string $type, string $data) => $type . pack('V', strlen($data)) . $data . (strlen($data) & 1 ? "\0" : '');
        // Odd-sized chunk before the manifest to check for padding
        $body = 'WEBP' . $chunk('VP8X', str_repeat("\0", 10)) . $chunk('EXIF', 'abc') . $chunk('C2PA', $jumbf);
        $webp = 'RIFF' . pack('V', strlen($body)) . $body;

        $metadata = C2paReader::read($this->write($webp));

        self::assertSame(C2paReader::read(self::fixture('C.jpg')), $metadata);
    }

    #[Test]
    public function readImageWithoutManifest(): void
    {
        $jpeg = dirname(__DIR__, 2) . '/Fixtures/orientation/orientation-6.jpg';
        self::assertSame([], C2paReader::read($jpeg));
    }

    #[Test]
    public function readUnsupportedOrMissingFile(): void
    {
        self::assertSame([], C2paReader::read($this->write('not an image')));
        self::assertSame([], C2paReader::read(self::fixture('missing.jpg')));
        self::assertSame([], C2paReader::read($this->write('')));
    }

    #[Test]
    public function readTruncatedOrCorruptedFiles(): void
    {
        $contents = file_get_contents(self::fixture('C.jpg'));
        foreach ([10, 5000, 70000, strlen($contents) - 3000] as $length) {
            // Must not throw: either nothing or a partial result is returned
            self::assertIsArray(C2paReader::read($this->write(substr($contents, 0, $length))));
        }

        // Garbage in place of the CBOR data
        $jumbf = self::jumbfOfSample();
        $corrupted = substr($jumbf, 0, 200) . str_repeat("\xFF", 500) . substr($jumbf, 700);
        $body = 'WEBP' . 'C2PA' . pack('V', strlen($corrupted)) . $corrupted;
        self::assertIsArray(C2paReader::read($this->write('RIFF' . pack('V', strlen($body)) . $body)));
    }
}
