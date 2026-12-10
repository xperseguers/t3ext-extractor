<?php

declare(strict_types=1);

// EXT:reports dropped \TYPO3\CMS\Reports\ReportInterface in TYPO3 v14, while the extension still
// implements it for older versions. Declare it for static analysis only, so that PHPStan does not
// abort with an internal error.
if (!interface_exists(\TYPO3\CMS\Reports\ReportInterface::class)) {
    eval('namespace TYPO3\CMS\Reports; interface ReportInterface { public function getReport(): string; }');
}

// Constants defined by the TYPO3 bootstrap, unknown to PHPStan
defined('LF') || define('LF', "\n");
defined('CRLF') || define('CRLF', "\r\n");
