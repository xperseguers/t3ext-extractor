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

namespace Causal\Extractor\Utility;

/**
 * Youtube time utility class.
 *
 * @author      Daniel Alexander Damm <dad@imh.dk>
 * @license     http://www.gnu.org/copyleft/gpl.html
 */
class YoutubeTime
{
    /**
     * Convert Youtube time
     *
     * @param string|null $youtubeTime ISO 8601 duration (e.g., PT3M34S)
     * @return int|null Number of seconds or null if no duration was given
     */
    public static function toSeconds(?string $youtubeTime): ?int
    {
        if ($youtubeTime === null) {
            return null;
        }

        $start = new \DateTime('@0'); // Unix epoch
        $start->add(new \DateInterval($youtubeTime));
        return (int)$start->format('U');
    }
}
