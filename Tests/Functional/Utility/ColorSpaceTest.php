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

use Causal\Extractor\Tests\Functional\AbstractFunctionalTestCase;
use Causal\Extractor\Utility\ColorSpace;
use PHPUnit\Framework\Attributes\Test;

/**
 * Test cases for class \Causal\Extractor\Utility\ColorSpace using the actual TCA.
 */
class ColorSpaceTest extends AbstractFunctionalTestCase
{
    #[Test]
    public function normalizeMatchesColorSpacesFromTca(): void
    {
        self::assertSame('RGB', ColorSpace::normalize('1'));
        self::assertSame('CMYK', ColorSpace::normalize('5'));
        self::assertSame('grey', ColorSpace::normalize('GREY'));
        self::assertSame('', ColorSpace::normalize('foo'));
    }
}
