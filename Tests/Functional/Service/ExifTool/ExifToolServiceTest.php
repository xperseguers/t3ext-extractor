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

namespace Causal\Extractor\Tests\Functional\Service\ExifTool;

use Causal\Extractor\Service\ExifTool\ExifToolService;
use Causal\Extractor\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Test cases for class \Causal\Extractor\Service\ExifTool\ExifToolService.
 */
class ExifToolServiceTest extends AbstractFunctionalTestCase
{
    protected ExifToolService $service;

    protected function setUp(): void
    {
        $exifTool = trim((string)shell_exec('command -v exiftool 2>/dev/null'));
        if ($exifTool === '') {
            if (getenv('CI')) {
                self::fail('ExifTool is expected to be installed on CI.');
            }
            self::markTestSkipped('ExifTool is not installed.');
        }

        $this->configurationToUseInTestInstance = [
            'EXTENSIONS' => [
                'extractor' => [
                    'tools_exiftool' => $exifTool,
                ],
            ],
        ];

        parent::setUp();
        $this->service = new ExifToolService();
    }

    #[Test]
    public function supportedFileExtensionsContainJpeg(): void
    {
        self::assertContains('jpg', array_map('strtolower', $this->service->getSupportedFileExtensions()));
    }

    #[Test]
    public function extractContentCredentials(): void
    {
        $metadata = $this->service->extractMetadataFromLocalFile(
            dirname(__DIR__, 3) . '/Fixtures/c2pa/C.jpg'
        );

        self::assertSame('c2pa', $metadata['JUMDLabel']);
        self::assertSame('c2pa.created', $metadata['ActionsAction']);
        self::assertStringEndsWith('/algorithmicMedia', $metadata['ActionsDigitalSourceType']);
    }
}
