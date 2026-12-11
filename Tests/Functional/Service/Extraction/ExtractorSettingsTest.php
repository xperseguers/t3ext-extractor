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

namespace Causal\Extractor\Tests\Functional\Service\Extraction;

use Causal\Extractor\Service\Extraction\AbstractExtractionService;
use Causal\Extractor\Service\Extraction\ApiMetadataExtraction;
use Causal\Extractor\Service\Extraction\ExifToolMetadataExtraction;
use Causal\Extractor\Service\Extraction\PdfinfoMetadataExtraction;
use Causal\Extractor\Service\Extraction\PhpMetadataExtraction;
use Causal\Extractor\Service\Extraction\TikaLanguageDetector;
use Causal\Extractor\Service\Extraction\TikaMetadataExtraction;
use Causal\Extractor\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Resource\Exception\InsufficientFolderAccessPermissionsException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\MetaDataAspect;

/**
 * Since TYPO3 v14 every extractor is registered automatically, so the
 * enable_* settings must be checked by the extractors themselves.
 */
class ExtractorSettingsTest extends AbstractFunctionalTestCase
{
    #[Test]
    #[DataProvider('settingsProvider')]
    public function canProcessRespectsTheEnableSetting(\Closure $createService, array $settings, bool $expected): void
    {
        // Defaults of ext_conf_template.txt, without the enable_* switches under test
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['extractor'] = $settings + [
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
        /** @var AbstractExtractionService $service */
        $service = $createService();

        $file = self::createStub(File::class);
        $file->method('getParentFolder')->willThrowException(new InsufficientFolderAccessPermissionsException());
        $metadata = new MetaDataAspect($file);
        $metadata['crdate'] = 1700000000;
        $metadata['tstamp'] = 1700000000;
        $file->method('getMetaData')->willReturn($metadata);

        self::assertSame($expected, $service->canProcess($file));
    }

    public static function settingsProvider(): array
    {
        $tika = static fn() => new class extends TikaMetadataExtraction {
            protected function _canProcess(File $file): bool
            {
                return true;
            }
        };
        $tikaLanguage = static fn() => new class extends TikaLanguageDetector {
            protected function _canProcess(File $file): bool
            {
                return true;
            }
        };
        $exifTool = static fn() => new class extends ExifToolMetadataExtraction {
            protected function _canProcess(File $file): bool
            {
                return true;
            }
        };
        $pdfinfo = static fn() => new class extends PdfinfoMetadataExtraction {
            protected function _canProcess(File $file): bool
            {
                return true;
            }
        };
        $php = static fn() => new class extends PhpMetadataExtraction {
            protected function _canProcess(File $file): bool
            {
                return true;
            }
        };
        $api = static fn() => new class extends ApiMetadataExtraction {
            protected function _canProcess(File $file): bool
            {
                return true;
            }
        };

        return [
            'Tika metadata disabled' => [$tika, ['enable_tika' => '0'], false],
            'Tika metadata enabled' => [$tika, ['enable_tika' => '1'], true],
            'Tika language detector disabled' => [$tikaLanguage, ['enable_tika' => '0'], false],
            'Tika language detector enabled' => [$tikaLanguage, ['enable_tika' => '1'], true],
            'ExifTool disabled' => [$exifTool, ['enable_tools_exiftool' => '0'], false],
            'ExifTool enabled' => [$exifTool, ['enable_tools_exiftool' => '1'], true],
            'ExifTool enabled by the legacy combined option' => [$exifTool, ['enable_tools' => '1'], true],
            'Pdfinfo disabled' => [$pdfinfo, ['enable_tools_pdfinfo' => '0'], false],
            'Pdfinfo enabled' => [$pdfinfo, ['enable_tools_pdfinfo' => '1'], true],
            'Pdfinfo enabled by the legacy combined option' => [$pdfinfo, ['enable_tools' => '1'], true],
            'PHP disabled' => [$php, ['enable_php' => '0'], false],
            'PHP enabled' => [$php, ['enable_php' => '1'], true],
            'PHP enabled when not configured' => [$php, [], true],
            'API disabled' => [$api, ['enable_api' => '0'], false],
            'API enabled' => [$api, ['enable_api' => '1'], true],
        ];
    }
}
