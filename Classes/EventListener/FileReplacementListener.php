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

namespace Causal\Extractor\EventListener;

use Causal\Extractor\Resource\FileReplacementRegistry;
use TYPO3\CMS\Core\Resource\Event\AfterFileReplacedEvent;
use TYPO3\CMS\Core\Resource\Event\BeforeFileReplacedEvent;

/**
 * Flags a file as being replaced while FAL swaps its content (and re-indexes it),
 * see \Causal\Extractor\Resource\FileReplacementRegistry.
 *
 * Registered in Configuration/Services.yaml (the AsEventListener attribute is not
 * available with TYPO3 v12).
 */
final class FileReplacementListener
{
    public function beforeFileReplaced(BeforeFileReplacedEvent $event): void
    {
        FileReplacementRegistry::markAsReplacing($event->getFile());
    }

    public function afterFileReplaced(AfterFileReplacedEvent $event): void
    {
        FileReplacementRegistry::unmark($event->getFile());
    }
}
