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

namespace Causal\Extractor\Tests\Functional\Utility;

use Causal\Extractor\Utility\MimeType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Test cases for class \Causal\Extractor\Utility\MimeType.
 */
class MimeTypeTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['filemetadata'];

    protected array $testExtensionsToLoad = ['causal/extractor'];

    #[Test]
    #[DataProvider('mimeTypeProvider')]
    public function fetchExtensionByMimeType(string $mimeType, array $expectedExtensions): void
    {
        self::assertSame($expectedExtensions, MimeType::getFileExtensions($mimeType));
    }

    public static function mimeTypeProvider(): array
    {
        return [
            'MPEG file' => [
                'audio/mpeg',
                ['mpga', 'mp2', 'mp2a', 'mp3', 'm2a', 'm3a'],
            ],
            'MS Word Document (docx)' => [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ['docx'],
            ],
            'PDF file' => [
                'application/pdf',
                ['pdf'],
            ],
            'Invalid mime type' => [
                'INVALID-MIME-TYPE',
                [],
            ],
            'Empty mime type' => [
                '',
                [],
            ],
        ];
    }

    #[Test]
    #[DataProvider('extensionProvider')]
    public function fetchMimeTypeByExtension(string $extension, string $expectedMimeType): void
    {
        self::assertSame($expectedMimeType, MimeType::getMimeType($extension));
    }

    public static function extensionProvider(): array
    {
        return [
            'mp3' => ['mp3', 'audio/mpeg'],
            'pdf' => ['pdf', 'application/pdf'],
            'jpg' => ['jpg', 'image/jpeg'],
        ];
    }
}
