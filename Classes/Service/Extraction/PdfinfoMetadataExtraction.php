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

namespace Causal\Extractor\Service\Extraction;

use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * A service to extract metadata from files using Pdfinfo.
 *
 * @author      Xavier Perseguers <xavier@causal.ch>
 * @license     http://www.gnu.org/copyleft/gpl.html
 */
class PdfinfoMetadataExtraction extends AbstractExtractionService
{
    /**
     * @var int
     */
    protected $priority = 70;

    /**
     * @var string
     */
    protected $serviceName = 'Pdfinfo';

    /**
     * PdfinfoMetadataExtraction constructor.
     */
    public function __construct()
    {
        parent::__construct();

        if (($pdfinfoService = $this->getPdfinfoService()) !== null) {
            $this->supportedFileExtensions = $pdfinfoService->getSupportedFileExtensions();
        }

        $typo3Version = (new Typo3Version())->getMajorVersion();

        // Only "application/pdf" is supported.
        $this->supportedFileTypes = [
            $typo3Version >= 13
                ? \TYPO3\CMS\Core\Resource\FileType::APPLICATION->value
                : \TYPO3\CMS\Core\Resource\File::FILETYPE_APPLICATION,
        ];
    }

    /**
     * Checks if this extractor is enabled in the extension configuration.
     *
     * @return bool
     */
    protected function isEnabled(): bool
    {
        return $this->isLegacyToolsOptionEnabled() || (bool)($this->settings['enable_tools_pdfinfo'] ?? false);
    }

    /**
     * Checks if the given file can be processed by this extractor.
     *
     * @param File $file
     * @return bool
     */
    protected function _canProcess(File $file): bool
    {
        $pdfinfoService = $this->getPdfinfoService();
        $fileExtension = strtolower($file->getProperty('extension'));
        return $pdfinfoService !== null && in_array($fileExtension, $this->supportedFileExtensions);
    }

    /**
     * The actual processing task.
     *
     * Should return an array with database properties for sys_file_metadata to write.
     *
     * @param File $file
     * @param array $previousExtractedData optional, contains the array of already extracted data
     * @return array
     */
    public function extractMetaData(File $file, array $previousExtractedData = [])
    {
        $metadata = [];

        $extractedMetadata = $this->getPdfinfoService()->extractMetadata($file);
        if (!empty($extractedMetadata)) {
            $dataMapping = $this->getDataMapping($file);
            $metadata = $this->remapServiceOutput($extractedMetadata, $dataMapping);
            $this->processCategories($file, $metadata);
        }

        return $metadata;
    }

    /**
     * Returns a Pdfinfo service.
     *
     * @return \Causal\Extractor\Service\Pdfinfo\PdfinfoService
     */
    protected function getPdfinfoService()
    {
        /** @var \Causal\Extractor\Service\Pdfinfo\PdfinfoService $pdfinfoService */
        static $pdfinfoService = null;

        if ($pdfinfoService === null) {
            try {
                $pdfinfoService = GeneralUtility::makeInstance(\Causal\Extractor\Service\Pdfinfo\PdfinfoService::class);
            } catch (\RuntimeException $e) {
                // Nothing to do
            }
        }

        return $pdfinfoService;
    }

    /**
     * Returns a logger.
     *
     * @return \TYPO3\CMS\Core\Log\Logger
     */
    protected static function getLogger()
    {
        /** @var \TYPO3\CMS\Core\Log\Logger $logger */
        $logger = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Log\LogManager::class)->getLogger(__CLASS__);
        return $logger;
    }
}
