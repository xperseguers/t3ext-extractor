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

namespace Causal\Extractor\Tests\Unit\Configuration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Test cases for mapping configuration files.
 */
class ConfigurationTest extends UnitTestCase
{
    #[Test]
    #[DataProvider('serviceProvider')]
    public function mappingIsValid(string $service): void
    {
        $files = glob(dirname(__DIR__, 3) . '/Configuration/Services/' . $service . '/*.json');
        self::assertNotEmpty($files, 'No configuration file found for ' . $service);
        foreach ($files as $file) {
            $mapping = json_decode(file_get_contents($file), false);
            self::assertIsArray($mapping, json_last_error_msg() . ' with file "' . $file . '"');
        }
    }

    public static function serviceProvider(): array
    {
        return [
            'Api' => ['Api'],
            'ExifTool' => ['ExifTool'],
            'Pdfinfo' => ['Pdfinfo'],
            'Php' => ['Php'],
            'Tika' => ['Tika'],
        ];
    }
}
