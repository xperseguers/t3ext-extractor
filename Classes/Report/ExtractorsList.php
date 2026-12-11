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

namespace Causal\Extractor\Report;

use Causal\Extractor\Service\Extraction\AbstractExtractionService;
use Causal\Extractor\Utility\ExtensionHelper;
use TYPO3\CMS\Core\Resource\Index\ExtractorInterface;
use TYPO3\CMS\Core\Resource\Index\ExtractorRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Collects information about all registered extractors, for display in the
 * backend (TYPO3 v14+).
 */
class ExtractorsList
{
    public function __construct(
        protected readonly ExtractorRegistry $extractorRegistry
    ) {}

    /**
     * @return array<int, array{class: string, extension: string, driverRestrictions: string, priority: int, executionPriority: int, fileTypes: array<int, array{category: string, extensions: string}>}>
     */
    public function getRows(): array
    {
        $rows = [];
        foreach ($this->extractorRegistry->getExtractors() as $extractor) {
            if ($extractor instanceof AbstractExtractionService && !$extractor->isActive()) {
                // Disabled in the extension configuration: will never be called
                continue;
            }
            $rows[] = $this->getRow($extractor);
        }
        return $rows;
    }

    protected function getRow(ExtractorInterface $extractor): array
    {
        $class = get_class($extractor);
        if (str_contains($class, '\\')) {
            $parts = explode('\\', $class);
            $extensionName = $parts[1] !== 'CMS'
                ? GeneralUtility::camelCaseToLowerCaseUnderscored($parts[1])
                : strtolower($parts[1]);
        } else {
            // tx, <extension>, ... , <class>
            $parts = explode('_', $class);
            $extensionName = $parts[1];
        }

        if ($extractor instanceof AbstractExtractionService) {
            $fileTypes = $extractor->getFileExtensionRestrictions();
        } else {
            $fileTypes = $extractor->getFileTypeRestrictions();
        }

        return [
            'class' => end($parts),
            'extension' => $extensionName,
            'driverRestrictions' => $extractor->getDriverRestrictions()
                ? implode(', ', $extractor->getDriverRestrictions())
                : '*',
            'priority' => (int)$extractor->getPriority(),
            'executionPriority' => (int)$extractor->getExecutionPriority(),
            'fileTypes' => $this->groupFileTypes($fileTypes ?: []),
        ];
    }

    /**
     * Groups file types by kind (taking for granted that file types
     * are sorted by group of document types).
     *
     * @param array $fileTypes
     * @return array<int, array{category: string, extensions: string}> Empty array stands for "any"
     */
    protected function groupFileTypes(array $fileTypes): array
    {
        $groups = [];
        foreach ($fileTypes as $fileType) {
            $groups[ExtensionHelper::getExtensionCategory($fileType)][] = $fileType;
        }
        ksort($groups);

        $groupedFileTypes = [];
        foreach ($groups as $category => $extensions) {
            sort($extensions);
            $groupedFileTypes[] = [
                'category' => (string)$category,
                'extensions' => implode(', ', $extensions),
            ];
        }
        return $groupedFileTypes;
    }
}
