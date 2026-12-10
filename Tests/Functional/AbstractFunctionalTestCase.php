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

namespace Causal\Extractor\Tests\Functional;

use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Abstract functional test class.
 */
abstract class AbstractFunctionalTestCase extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['filemetadata'];

    protected array $testExtensionsToLoad = ['causal/extractor'];

    /**
     * Returns a list of file names for fixture assets.
     *
     * @return array<string, string>
     */
    protected static function getFixtureAssets(string $type): array
    {
        $fixturesPath = dirname(__DIR__) . '/Fixtures/' . $type . '/';

        $assets = [];
        foreach (scandir($fixturesPath) as $baseName) {
            if ($baseName[0] !== '.') {
                $assets[$baseName] = $fixturesPath . $baseName;
            }
        }

        return $assets;
    }
}
