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

use Causal\Extractor\Service\Extraction\PhpMetadataExtraction;
use Causal\Extractor\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Test cases for class \Causal\Extractor\Service\Extraction\AbstractExtractionService.
 */
class AbstractExtractionServiceTest extends AbstractFunctionalTestCase
{
    #[Test]
    public function controlCharactersAreRemovedFromServiceOutput(): void
    {
        $service = new PhpMetadataExtraction();
        $method = new \ReflectionMethod($service, 'remapServiceOutput');
        $output = $method->invoke($service, [
            'Title' => "Foo\x07 b\x0Bar\x15\x13\x7F baz\tqux\nquux",
            'Width' => 100,
        ]);

        self::assertSame("Foo bar baz\tqux\nquux", $output['Title']);
        self::assertSame(100, $output['Width']);
    }
}
