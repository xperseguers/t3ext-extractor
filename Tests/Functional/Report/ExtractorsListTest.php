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
    public function reportModuleIsRegisteredOnTypo3v14(): void
    {
        if ((new Typo3Version())->getMajorVersion() < 14) {
            self::markTestSkipped('The report is a standard backend module as of TYPO3 v14 only.');
        }

        self::assertTrue($this->get(ModuleProvider::class)->isModuleRegistered('system_reports_extractor'));
    }
}
