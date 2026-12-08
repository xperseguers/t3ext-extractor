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

namespace Causal\Extractor\Report;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;

/**
 * Backend module (submodule of System > Reports) displaying a list of all
 * extraction services. This is the replacement of ServicesListReport for
 * TYPO3 v14+, where the reports are standard backend modules.
 */
#[AsController]
final class ServicesListReportController
{
    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly ExtractorsList $extractorsList
    ) {}

    public function handleRequest(ServerRequestInterface $request): ResponseInterface
    {
        $view = $this->moduleTemplateFactory->create($request);
        $view->makeDocHeaderModuleMenu();
        $view->setTitle(
            $GLOBALS['LANG']->sL('LLL:EXT:extractor/Resources/Private/Language/locallang_reports.xlf:report_title')
        );
        $view->assign('extractors', $this->extractorsList->getRows());
        return $view->renderResponse('ServicesList');
    }
}
