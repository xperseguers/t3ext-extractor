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

namespace Causal\Extractor\Tests\Unit\Utility;

use Causal\Extractor\Utility\ColorSpace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Test cases for class \Causal\Extractor\Utility\ColorSpace.
 */
class ColorSpaceTest extends TestCase
{
    private mixed $originalTca;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalTca = $GLOBALS['TCA'] ?? null;
    }

    protected function tearDown(): void
    {
        if ($this->originalTca === null) {
            unset($GLOBALS['TCA']);
        } else {
            $GLOBALS['TCA'] = $this->originalTca;
        }
        parent::tearDown();
    }

    #[Test]
    #[DataProvider('colorSpaceProvider')]
    public function normalizeSupportsAssociativeItems(?string $value, string $expected): void
    {
        $this->setAllowedItems([
            ['label' => '', 'value' => ''],
            ['label' => 'Label RGB', 'value' => 'RGB'],
            ['label' => 'Label CMYK', 'value' => 'CMYK'],
        ]);

        self::assertSame($expected, ColorSpace::normalize($value));
    }

    #[Test]
    #[DataProvider('colorSpaceProvider')]
    public function normalizeSupportsLegacyItems(?string $value, string $expected): void
    {
        $this->setAllowedItems([
            ['', ''],
            ['Label RGB', 'RGB'],
            ['Label CMYK', 'CMYK'],
        ]);

        self::assertSame($expected, ColorSpace::normalize($value));
    }

    public static function colorSpaceProvider(): array
    {
        return [
            'EXIF sRGB' => ['1', 'RGB'],
            'EXIF uncalibrated' => ['65533', 'RGB'],
            'EXIF CMYK' => ['5', 'CMYK'],
            'case-insensitive name' => ['rgb', 'RGB'],
            'unknown name' => ['foo', ''],
            'null' => [null, ''],
        ];
    }

    private function setAllowedItems(array $items): void
    {
        $GLOBALS['TCA']['sys_file_metadata']['columns']['color_space']['config']['items'] = $items;
    }
}
