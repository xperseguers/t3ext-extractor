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

use Causal\Extractor\Utility\YoutubeTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Test cases for class \Causal\Extractor\Utility\YoutubeTime.
 */
class YoutubeTimeTest extends UnitTestCase
{
    #[Test]
    #[DataProvider('durationProvider')]
    public function toSecondsConvertsIsoDuration(string $duration, int $expected): void
    {
        self::assertSame($expected, YoutubeTime::toSeconds($duration));
    }

    public static function durationProvider(): array
    {
        return [
            'seconds only' => ['PT42S', 42],
            'minutes and seconds' => ['PT3M34S', 214],
            'hours only' => ['PT1H', 3600],
            'hours, minutes and seconds' => ['PT1H2M3S', 3723],
            'zero' => ['PT0S', 0],
            'days (e.g., long live stream)' => ['P1DT2H', 93600],
        ];
    }

    #[Test]
    public function toSecondsReturnsNullWithoutDuration(): void
    {
        self::assertNull(YoutubeTime::toSeconds(null));
    }

    #[Test]
    public function toSecondsThrowsOnInvalidDuration(): void
    {
        $this->expectException(\Exception::class);
        YoutubeTime::toSeconds('not a duration');
    }
}
