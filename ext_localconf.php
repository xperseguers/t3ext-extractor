<?php
defined('TYPO3') || die();

(static function (string $_EXTKEY) {
    $extractorRegistry = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Resource\Index\ExtractorRegistry::class);

    $settings = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Configuration\ExtensionConfiguration::class)->get($_EXTKEY) ?? [];
    if (is_array($settings)) {
        if ($settings['enable_tika'] ?? false) {
            $extractorRegistry->registerExtractionService(\Causal\Extractor\Service\Extraction\TikaMetadataExtraction::class);
            $extractorRegistry->registerExtractionService(\Causal\Extractor\Service\Extraction\TikaLanguageDetector::class);
        }
        // Backward compatibility with removed combined option
        $externalTools = !isset($settings['enable_tools_exiftool']) && ($settings['enable_tools'] ?? false);
        if ($externalTools || ($settings['enable_tools_exiftool'] ?? false)) {
            $extractorRegistry->registerExtractionService(\Causal\Extractor\Service\Extraction\ExifToolMetadataExtraction::class);
        }
        if ($externalTools || ($settings['enable_tools_pdfinfo'] ?? false)) {
            $extractorRegistry->registerExtractionService(\Causal\Extractor\Service\Extraction\PdfinfoMetadataExtraction::class);
        }
        // Enabled by default (backward compatibility)
        if ($settings['enable_php'] ?? true) {
            $extractorRegistry->registerExtractionService(\Causal\Extractor\Service\Extraction\PhpMetadataExtraction::class);
        }
        if ($settings['enable_api'] ?? false) {
            $extractorRegistry->registerExtractionService(\Causal\Extractor\Service\Extraction\ApiMetadataExtraction::class);
        }
    }
})('extractor');
