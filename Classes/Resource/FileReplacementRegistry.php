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

namespace Causal\Extractor\Resource;

use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileInterface;

/**
 * Keeps track of the files being replaced during the current request.
 *
 * FAL re-indexes a file (and thus asks the extractors to process it) the same way
 * when it is moved and when its content is replaced, without telling extractors
 * which one it is. This registry is filled by listening to the events dispatched
 * around a replacement, so that extractors may tell both cases apart.
 */
final class FileReplacementRegistry
{
    /**
     * @var array<int, true>
     */
    private static array $replacing = [];

    public static function markAsReplacing(FileInterface $file): void
    {
        if ($file instanceof File && $file->getUid() > 0) {
            self::$replacing[$file->getUid()] = true;
        }
    }

    public static function unmark(FileInterface $file): void
    {
        if ($file instanceof File) {
            unset(self::$replacing[$file->getUid()]);
        }
    }

    public static function isReplacing(FileInterface $file): bool
    {
        return $file instanceof File && isset(self::$replacing[$file->getUid()]);
    }
}
