<?php

use Causal\Extractor\Report\ServicesListReportController;
use TYPO3\CMS\Core\Information\Typo3Version;

// Up to TYPO3 v13, the report is registered by means of
// \Causal\Extractor\Report\ServicesListReport (see ReportInterface).
if ((new Typo3Version())->getMajorVersion() < 14) {
    return [];
}

return [
    'system_reports_extractor' => [
        'parent' => 'system_reports',
        'access' => 'admin',
        'path' => '/module/system/reports/extractor',
        'iconIdentifier' => 'actions-document-info',
        'labels' => [
            'title' => 'LLL:EXT:extractor/Resources/Private/Language/locallang_reports.xlf:report_title',
            'description' => 'LLL:EXT:extractor/Resources/Private/Language/locallang_reports.xlf:report_description',
        ],
        'routes' => [
            '_default' => [
                'target' => ServicesListReportController::class . '::handleRequest',
            ],
        ],
    ],
];
