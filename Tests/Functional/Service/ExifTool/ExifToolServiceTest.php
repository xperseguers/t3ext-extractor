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
use Causal\Extractor\Service\Extraction\ExifToolMetadataExtraction;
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

    #[Test]
    public function contentCredentialsAreMappedToFalFields(): void
    {
        $rawMetadata = $this->service->extractMetadataFromLocalFile(
            dirname(__DIR__, 3) . '/Fixtures/c2pa/C.jpg'
        );
        $mapping = json_decode(
            file_get_contents(dirname(__DIR__, 4) . '/Configuration/Services/ExifTool/default.json'),
            true
        );

        $extraction = new ExifToolMetadataExtraction();
        $method = new \ReflectionMethod($extraction, 'remapServiceOutput');
        $metadata = $method->invoke($extraction, $rawMetadata, $mapping);

        self::assertSame(1, $metadata['content_credentials']);
        self::assertSame('algorithmicMedia', $metadata['content_credentials_source_type']);
        self::assertSame(0, $metadata['content_credentials_ai_generated']);
        self::assertSame('Make Test Images 0.33.1', $metadata['content_credentials_generator']);
    }

    #[Test]
    public function extractContentCredentialsOfAllManifests(): void
    {
        $metadata = $this->service->extractMetadataFromLocalFile(
            dirname(__DIR__, 3) . '/Fixtures/c2pa/ocsp.jpg'
        );

        self::assertSame(
            [
                'http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia',
                'http://cv.iptc.org/newscodes/digitalsourcetype/compositeWithTrainedAlgorithmicMedia',
            ],
            $metadata['ActionsDigitalSourceType']
        );
        self::assertCount(2, $metadata['Claim_generator']);
    }

    #[Test]
    public function contentCredentialsOfAllManifestsAreMappedToFalFields(): void
    {
        $rawMetadata = $this->service->extractMetadataFromLocalFile(
            dirname(__DIR__, 3) . '/Fixtures/c2pa/ocsp.jpg'
        );
        $mapping = json_decode(
            file_get_contents(dirname(__DIR__, 4) . '/Configuration/Services/ExifTool/default.json'),
            true
        );

        $extraction = new ExifToolMetadataExtraction();
        $method = new \ReflectionMethod($extraction, 'remapServiceOutput');
        $metadata = $method->invoke($extraction, $rawMetadata, $mapping);

        self::assertSame(1, $metadata['content_credentials']);
        self::assertSame('trainedAlgorithmicMedia', $metadata['content_credentials_source_type']);
        self::assertSame(1, $metadata['content_credentials_ai_generated']);
    }
}
