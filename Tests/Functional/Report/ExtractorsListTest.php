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

namespace Causal\Extractor\Tests\Functional\Report;

use Causal\Extractor\Report\ExtractorsList;
use Causal\Extractor\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Core\Information\Typo3Version;

/**
 * Test cases for class \Causal\Extractor\Report\ExtractorsList.
 */
class ExtractorsListTest extends AbstractFunctionalTestCase
{
    #[Test]
    public function rowsContainTheExtractorServices(): void
    {
        $rows = $this->get(ExtractorsList::class)->getRows();

        $classes = array_column($rows, 'class');
        self::assertContains('PhpMetadataExtraction', $classes);

        foreach ($rows as $row) {
            self::assertArrayHasKey('extension', $row);
            self::assertIsInt($row['priority']);
            self::assertIsArray($row['fileTypes']);
            foreach ($row['fileTypes'] as $group) {
                // Rendered as is by the template (f:format.implode does not exist in Fluid 5)
                self::assertIsString($group['extensions']);
            }
        }
    }

    #[Test]
    public function disabledExtractorsAreNotListed(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['extractor'] = [
            'enable_tika' => '0',
            'enable_tools_exiftool' => '0',
            'enable_tools_pdfinfo' => '0',
            'enable_php' => '1',
            'enable_api' => '0',
            // Defaults of ext_conf_template.txt
            'reextract_on_replace' => '1',
            'tika_mode' => 'jar',
            'tika_jar_path' => '',
            'tika_server_host' => '',
            'tika_server_port' => '9998',
            'tools_exiftool' => '',
            'tools_pdfinfo' => '',
            'youtube_api_key' => '',
            'youtube_api_base' => 'https://www.googleapis.com/youtube/v3/videos',
            'vimeo_api_key' => '',
            'vimeo_api_base' => 'https://api.vimeo.com/videos/',
            'mapping_base_directory' => 'EXT:extractor/Configuration/Services/',
            'mapping_configuration' => '',
        ];

        $classes = array_column($this->get(ExtractorsList::class)->getRows(), 'class');

        self::assertContains('PhpMetadataExtraction', $classes);
        foreach (['TikaMetadataExtraction', 'TikaLanguageDetector', 'ExifToolMetadataExtraction', 'PdfinfoMetadataExtraction', 'ApiMetadataExtraction'] as $disabled) {
            self::assertNotContains($disabled, $classes);
        }
    }

    #[Test]
    public function reportModuleIsRegisteredOnTypo3v14(): void
    {
        if ((new Typo3Version())->getMajorVersion() < 14) {
            self::markTestSkipped('The report is a standard backend module as of TYPO3 v14 only.');
        }

        self::assertTrue($this->get(ModuleProvider::class)->isModuleRegistered('system_reports_extractor'));
    }
}
