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

namespace Causal\Extractor\Service\Api;

use Causal\Extractor\Resource\Event\AfterMetadataExtractedEvent;
use Causal\Extractor\Service\AbstractService;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\OnlineMedia\Helpers\OnlineMediaHelperRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Service fetching metadata of online media (YouTube, Vimeo) from their API.
 *
 * @author      Martin Kristensen <mkr@imh.dk> + Daniel Damm <dad@imh.dk>
 * @license     http://www.gnu.org/copyleft/gpl.html
 */
class ApiService extends AbstractService
{
    protected const DEFAULT_YOUTUBE_API_BASE = 'https://www.googleapis.com/youtube/v3/videos';
    protected const DEFAULT_VIMEO_API_BASE = 'https://api.vimeo.com/videos/';

    /**
     * File extensions used by FAL for online media.
     *
     * @var string[]
     */
    protected $onlineExtensions = [
        'youtube',
        'vimeo',
    ];

    /**
     * Returns a list of supported file types.
     *
     * @return string[]
     */
    public function getSupportedFileExtensions()
    {
        return $this->onlineExtensions;
    }

    /**
     * Not applicable: online media have no meaningful local file content.
     *
     * @param string $fileName
     * @return array
     */
    public function extractMetadataFromLocalFile($fileName)
    {
        return [];
    }

    /**
     * Takes a file reference and extracts its metadata.
     *
     * @param File $file
     * @return array
     */
    public function extractMetadata(File $file)
    {
        static::getLogger()->debug(
            'Extracting metadata',
            [
                'file' => $file->getUid(),
                'identifier' => $file->getCombinedIdentifier(),
            ]
        );

        $metadata = [];
        try {
            $extension = strtolower($file->getExtension());
            switch ($extension) {
                case 'youtube':
                    $data = $this->extractMetadataFromYoutube($file);
                    break;
                case 'vimeo':
                    $data = $this->extractMetadataFromVimeo($file);
                    break;
                default:
                    $data = [];
            }
            // Do not return an empty entry (e.g., failed request): it would be mapped to bogus values
            if ($data !== []) {
                $metadata[$extension] = $data;
            }
            static::getLogger()->debug('Metadata extracted', $metadata);
        } catch (\Exception $e) {
            static::getLogger()->error('Error while extracting metadata from file', ['exception' => $e]);
            $metadata = [];
        }

        $event = new AfterMetadataExtractedEvent($file, $metadata);
        $this->eventDispatcher->dispatch($event);

        return $event->getMetadata();
    }

    /**
     * Fetches metadata from a YouTube video.
     *
     * @param File $file
     * @return array
     */
    protected function extractMetadataFromYoutube(File $file): array
    {
        $apiKey = trim((string)($this->settings['youtube_api_key'] ?? ''));
        if ($apiKey === '') {
            static::getLogger()->warning('No YouTube API key configured, skipping metadata extraction');
            return [];
        }

        $apiUrl = (($this->settings['youtube_api_base'] ?? '') ?: self::DEFAULT_YOUTUBE_API_BASE) . '?' . http_build_query([
            'part' => 'contentDetails,snippet',
            'id' => $this->getMediaId($file),
            'key' => $apiKey,
        ]);
        $result = $this->fetchJson($apiUrl);

        return $result['items'][0] ?? [];
    }

    /**
     * Fetches metadata from a Vimeo video.
     *
     * @param File $file
     * @return array
     */
    protected function extractMetadataFromVimeo(File $file): array
    {
        $apiKey = trim((string)($this->settings['vimeo_api_key'] ?? ''));
        if ($apiKey === '') {
            static::getLogger()->warning('No Vimeo API key configured, skipping metadata extraction');
            return [];
        }

        $apiUrl = (($this->settings['vimeo_api_base'] ?? '') ?: self::DEFAULT_VIMEO_API_BASE) . $this->getMediaId($file);
        return $this->fetchJson($apiUrl, ['Authorization' => 'Bearer ' . $apiKey]);
    }

    /**
     * Fetches an URL and decodes its JSON response.
     *
     * @param string $url
     * @param array $headers
     * @return array Empty array in case of error
     */
    protected function fetchJson(string $url, array $headers = []): array
    {
        try {
            $response = GeneralUtility::makeInstance(RequestFactory::class)->request($url, 'GET', [
                'headers' => $headers,
                'timeout' => 10,
                'http_errors' => false,
            ]);
        } catch (\Exception $e) {
            static::getLogger()->error('Online media API request failed', ['exception' => $e]);
            return [];
        }

        if ($response->getStatusCode() !== 200) {
            // Do not log the URL: it may contain the API key
            static::getLogger()->error('Online media API returned an error', [
                'status' => $response->getStatusCode(),
            ]);
            return [];
        }

        $result = json_decode((string)$response->getBody(), true);
        return is_array($result) ? $result : [];
    }

    /**
     * Returns the online media id of a file.
     *
     * @param File $file
     * @return string
     */
    protected function getMediaId(File $file): string
    {
        $helper = GeneralUtility::makeInstance(OnlineMediaHelperRegistry::class)->getOnlineMediaHelper($file);
        return (string)$helper->getOnlineMediaId($file);
    }
}
