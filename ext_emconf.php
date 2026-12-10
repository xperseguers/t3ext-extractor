<?php

/***************************************************************
 * Extension Manager/Repository config file for ext "extractor".
 ***************************************************************/

$EM_CONF[$_EXTKEY] = [
    'title' => 'Metadata and content analysis service',
    'description' => 'This extension detects and extracts metadata (EXIF / IPTC / XMP / ...) from potentially thousand different file types (such as MS Word/Powerpoint/Excel documents, PDF and images) and bring them automatically and natively to TYPO3 when uploading assets. Also reads Content Credentials (C2PA), e.g., to detect AI-generated images. Works with built-in PHP functions but takes advantage of Apache Tika and other external tools for enhanced metadata extraction.',
    'category' => 'services',
    'author' => 'Xavier Perseguers',
    'author_company' => 'Causal Sàrl',
    'author_email' => 'xavier@causal.ch',
    'state' => 'stable',
    'version' => '2.7.0-dev',
    'constraints' => [
        'depends' => [
            'php' => '8.1.0-8.5.99',
            'typo3' => '12.4.0-14.3.99',
            'filemetadata' => '',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
