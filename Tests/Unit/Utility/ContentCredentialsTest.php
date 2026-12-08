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

use Causal\Extractor\Utility\ContentCredentials;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Test cases for class \Causal\Extractor\Utility\ContentCredentials.
 */
class ContentCredentialsTest extends UnitTestCase
{
    private const IPTC = 'http://cv.iptc.org/newscodes/digitalsourcetype/';

    #[Test]
    #[DataProvider('manifestProvider')]
    public function hasManifest(mixed $label, ?int $expected): void
    {
        self::assertSame($expected, ContentCredentials::hasManifest($label));
    }

    public static function manifestProvider(): array
    {
        return [
            'null' => [null, null],
            'c2pa' => ['c2pa', 1],
            'list with c2pa' => [['c2pa', 'c2pa.assertions'], 1],
            'other JUMBF content' => ['cbor', null],
            'list without c2pa' => [['c2pa.assertions'], null],
        ];
    }

    #[Test]
    #[DataProvider('sourceTypeProvider')]
    public function sourceType(mixed $value, ?string $expectedType, ?int $expectedAi): void
    {
        self::assertSame($expectedType, ContentCredentials::sourceType($value));
        self::assertSame($expectedAi, ContentCredentials::isAiGenerated($value));
    }

    public static function sourceTypeProvider(): array
    {
        return [
            'null' => [null, null, null],
            'empty' => ['', null, null],
            'AI generated' => [self::IPTC . 'trainedAlgorithmicMedia', 'trainedAlgorithmicMedia', 1],
            'AI composite' => [self::IPTC . 'compositeWithTrainedAlgorithmicMedia', 'compositeWithTrainedAlgorithmicMedia', 1],
            'algorithmic, not AI' => [self::IPTC . 'algorithmicMedia', 'algorithmicMedia', 0],
            'camera capture' => [self::IPTC . 'digitalCapture', 'digitalCapture', 0],
            'already short' => ['trainedAlgorithmicMedia', 'trainedAlgorithmicMedia', 1],
            'AI type takes precedence in a list' => [
                [self::IPTC . 'digitalCapture', self::IPTC . 'trainedAlgorithmicMedia'],
                'trainedAlgorithmicMedia',
                1,
            ],
            'list without AI' => [
                [self::IPTC . 'digitalCapture', self::IPTC . 'minorHumanEdits'],
                'digitalCapture',
                0,
            ],
        ];
    }
}
