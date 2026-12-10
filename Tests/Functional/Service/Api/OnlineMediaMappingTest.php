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

namespace Causal\Extractor\Tests\Functional\Service\Api;

use Causal\Extractor\Service\Extraction\ApiMetadataExtraction;
use Causal\Extractor\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Test cases for the mapping of the online media API responses.
 */
class OnlineMediaMappingTest extends AbstractFunctionalTestCase
{
    private function remap(array $raw): array
    {
        $mapping = json_decode(
            file_get_contents(dirname(__DIR__, 4) . '/Configuration/Services/Api/onlinemedia.json'),
            true
        );
        $extraction = new ApiMetadataExtraction();
        $method = new \ReflectionMethod($extraction, 'remapServiceOutput');

        return $method->invoke($extraction, $raw, $mapping);
    }

    private function fixture(string $name): array
    {
        return json_decode(
            file_get_contents(dirname(__DIR__, 3) . '/Fixtures/onlinemedia/' . $name . '.json'),
            true
        );
    }

    #[Test]
    public function youtubeResponseIsMapped(): void
    {
        $metadata = $this->remap(['youtube' => $this->fixture('youtube')]);

        self::assertSame('A sample YouTube video', $metadata['title']);
        self::assertSame("Sample description\nwith two lines.", $metadata['description']);
        self::assertSame(3723, $metadata['duration']);
    }

    #[Test]
    public function vimeoResponseIsMapped(): void
    {
        $metadata = $this->remap(['vimeo' => $this->fixture('vimeo')]);

        self::assertSame('A sample Vimeo video', $metadata['title']);
        self::assertSame('Sample description', $metadata['description']);
        self::assertSame(62, $metadata['duration']);
        self::assertSame('Sample publisher', $metadata['publisher']);
    }

    #[Test]
    public function apiServiceIsOnlyRegisteredForOnlineMediaExtensions(): void
    {
        $extraction = new ApiMetadataExtraction();
        $property = new \ReflectionProperty($extraction, 'supportedFileExtensions');

        self::assertSame(['youtube', 'vimeo'], $property->getValue($extraction));
    }
}
