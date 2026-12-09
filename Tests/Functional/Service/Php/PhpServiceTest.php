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

namespace Causal\Extractor\Tests\Functional\Service\Php;

use Causal\Extractor\Service\Extraction\PhpMetadataExtraction;
use Causal\Extractor\Service\Php\PhpService;
use Causal\Extractor\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\PathUtility;

/**
 * Test cases for class \Causal\Extractor\Service\Php\PhpService.
 */
class PhpServiceTest extends AbstractFunctionalTestCase
{
    protected PhpService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PhpService();
    }

    #[Test]
    public function extractContentCredentials(): void
    {
        $fileName = dirname(__DIR__, 3) . '/Fixtures/c2pa/ocsp.jpg';
        $rawMetadata = $this->service->extractMetadataFromLocalFile($fileName);

        self::assertSame('c2pa', $rawMetadata['JUMDLabel']);

        $mapping = json_decode(
            file_get_contents(dirname(__DIR__, 4) . '/Configuration/Services/Php/default.json'),
            true
        );
        $extraction = new PhpMetadataExtraction();
        $method = new \ReflectionMethod($extraction, 'remapServiceOutput');
        $metadata = $method->invoke($extraction, $rawMetadata, $mapping);

        self::assertSame(1, $metadata['content_credentials']);
        self::assertSame('trainedAlgorithmicMedia', $metadata['content_credentials_source_type']);
        self::assertSame(1, $metadata['content_credentials_ai_generated']);
        self::assertSame('Adobe Firefly', $metadata['content_credentials_generator']);
    }

    #[Test]
    public function extractContentCredentialsFromImageWithoutManifest(): void
    {
        $fileName = dirname(__DIR__, 3) . '/Fixtures/orientation/orientation-6.jpg';
        $rawMetadata = $this->service->extractMetadataFromLocalFile($fileName);

        self::assertArrayNotHasKey('JUMDLabel', $rawMetadata);
    }

    #[Test]
    #[DataProvider('colorSpaceProvider')]
    public function extractColorSpace(string $fileName, string $expectedColorSpace): void
    {
        // TODO: remove this once implemented (when?)
        switch (PathUtility::basename($fileName)) {
            case 'colorspace-grey.gif':
            case 'colorspace-grey.png':
            case 'colorspace-yuv.jpg':
                self::markTestSkipped('must be revisited.');
                break;
        }

        $metadata = $this->service->extractMetadataFromLocalFile($fileName);
        self::assertSame($expectedColorSpace, strtolower($metadata['ColorSpace']));
    }

    public static function colorSpaceProvider(): array
    {
        $assets = self::getFixtureAssets('colorspace');

        $provider = [];
        foreach ($assets as $file => $fileName) {
            if (preg_match('/^colorspace-([a-z]+)/', $file, $matches)) {
                $provider[$file] = [
                    $fileName,
                    $matches[1],
                ];
            }
        }

        return $provider;
    }

    #[Test]
    #[DataProvider('officeDocumentProvider')]
    public function extractMetadataFromOfficeDocument(string $fileName, array $expectedMetadata): void
    {
        $keys = [
            'dc:title',
            'dc:subject',
            'dc:creator',
            'Manager',
            'Company',
            'cp:category',
            'cp:keywords',
            'dc:description',
        ];

        $metadata = $this->service->extractMetadataFromLocalFile($fileName);
        foreach ($keys as $key) {
            self::assertSame($expectedMetadata[$key], $metadata[$key], $key . ' is not the same.');
        }
    }

    public static function officeDocumentProvider(): array
    {
        $assets = self::getFixtureAssets('msoffice');

        $provider = [];
        foreach ($assets as $file => $fileName) {
            $provider[$file] = [
                $fileName,
                [
                    'dc:title' => 'The Title',
                    'dc:subject' => 'The Subject',
                    'dc:creator' => 'The Author',
                    'Manager' => 'The Manager',
                    'Company' => 'The Company',
                    'cp:category' => 'The Category',
                    'cp:keywords' => 'The Keywords',
                    'dc:description' => 'The Comments',
                ],
            ];
        }

        return $provider;
    }

    #[Test]
    public function extractMetadataFromOfficeDocumentWithMalformedXmlDoesNotFail(): void
    {
        $fileName = dirname(__DIR__, 3) . '/Fixtures/msoffice-invalid/malformed-core.docx';

        $metadata = $this->service->extractMetadataFromLocalFile($fileName);

        // The malformed docProps/core.xml is skipped, while docProps/app.xml is still processed
        self::assertIsArray($metadata);
        self::assertArrayNotHasKey('dc:title', $metadata);
        self::assertSame('The Company', $metadata['Company']);
    }

    #[Test]
    #[DataProvider('pdfProvider')]
    public function extractMetadataFromPdf(string $fileName, array $expectedMetadata): void
    {
        $keys = [
            'Author',
            'Title',
            'Subject',
            'Keywords',
            'Pages',
            'xmp:creator',
            'xmp:CreatorTool',
            'xmp:rights',
            'xmp:title',
        ];

        $metadata = $this->service->extractMetadataFromLocalFile($fileName);
        foreach ($keys as $key) {
            self::assertSame($expectedMetadata[$key], $metadata[$key], $key . ' is not the same.');
        }
    }

    public static function pdfProvider(): array
    {
        $assets = self::getFixtureAssets('pdf');

        $provider = [];
        foreach ($assets as $file => $fileName) {
            $provider[$file] = [
                $fileName,
                [
                    'Author' => 'The Author',
                    'Title' => 'The Title',
                    'Subject' => 'The Subject',
                    'Keywords' => 'The Keywords',
                    'Pages' => 1,
                    'xmp:creator' => 'The Author',
                    'xmp:CreatorTool' => 'Word',
                    'xmp:rights' => 'The Copyright',
                    'xmp:title' => 'The Title',
                ],
            ];
        }

        return $provider;
    }

    #[Test]
    public function extractMetadataFromEncryptedPdfIgnoresEncryptedStrings(): void
    {
        $fileName = tempnam(sys_get_temp_dir(), 'extractor') . '.pdf';
        file_put_contents(
            $fileName,
            "%PDF-1.6\n1 0 obj\n<< /Title(\xbc\xcc\xba\x49\xb5\x1f\x7d) /Author(\xb0\xc6\xab\x54) >>\nendobj\n"
            . "trailer\n<< /Root 2 0 R /Encrypt 3 0 R >>\n%%EOF\n"
        );

        try {
            $metadata = $this->service->extractMetadataFromLocalFile($fileName);
        } finally {
            unlink($fileName);
        }

        self::assertArrayNotHasKey('Title', $metadata);
        self::assertArrayNotHasKey('Author', $metadata);
    }

    #[Test]
    #[DataProvider('imageOrientationProvider')]
    public function extractDimensionsRespectsExifOrientation(string $fileName, int $expectedWidth, int $expectedHeight): void
    {
        $metadata = $this->service->extractMetadataFromLocalFile($fileName);

        self::assertSame($expectedWidth, $metadata['COMPUTED']['Width']);
        self::assertSame($expectedHeight, $metadata['COMPUTED']['Height']);
    }

    public static function imageOrientationProvider(): array
    {
        // All fixtures are stored as 20x10 pixels
        $fixturesPath = dirname(__DIR__, 3) . '/Fixtures/orientation/';

        return [
            'normal' => [$fixturesPath . 'orientation-1.jpg', 20, 10],
            'rotated 180°' => [$fixturesPath . 'orientation-3.jpg', 20, 10],
            'rotated 90° clockwise' => [$fixturesPath . 'orientation-6.jpg', 10, 20],
            'rotated 90° counterclockwise' => [$fixturesPath . 'orientation-8.jpg', 10, 20],
        ];
    }
}
