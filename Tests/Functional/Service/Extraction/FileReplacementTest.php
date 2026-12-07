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

use Causal\Extractor\Resource\FileReplacementRegistry;
use Causal\Extractor\Service\Extraction\PhpMetadataExtraction;
use Causal\Extractor\Tests\Functional\AbstractFunctionalTestCase;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Test cases for the (re-)extraction of metadata when moving or replacing a file.
 */
class FileReplacementTest extends AbstractFunctionalTestCase
{
    protected ResourceStorage $storage;

    protected File $file;

    protected function setUp(): void
    {
        parent::setUp();

        $storageRepository = GeneralUtility::makeInstance(StorageRepository::class);
        $basePath = 'fileadmin/test/';
        GeneralUtility::mkdir_deep(Environment::getPublicPath() . '/' . $basePath);
        $storageUid = $storageRepository->createLocalStorage('Test', $basePath, 'relative', '', true);
        $this->storage = $storageRepository->findByUid($storageUid);
        $this->file = $this->storage->addFile(
            $this->getTemporaryCopy('original.jpg'),
            $this->storage->getRootLevelFolder(),
            'image.jpg'
        );
    }

    protected function tearDown(): void
    {
        FileReplacementRegistry::unmark($this->file);
        unset($GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['extractor']['reextract_on_replace']);
        parent::tearDown();
    }

    #[Test]
    public function metadataAreExtractedWhenAddingFile(): void
    {
        self::assertSame('Original copyright', $this->getStoredCopyright($this->file));
    }

    #[Test]
    public function metadataAreExtractedAgainWhenReplacingFileWithEditedMetadata(): void
    {
        $file = $this->file;
        $this->simulateManualMetadataEdit($file, 'Edited copyright');

        $this->storage->replaceFile($file, $this->getTemporaryCopy('replaced.jpg'));

        self::assertSame('Replaced copyright', $this->getStoredCopyright($file));
    }

    #[Test]
    public function metadataAreNotExtractedAgainWhenMovingFileWithEditedMetadata(): void
    {
        $file = $this->file;
        $this->simulateManualMetadataEdit($file, 'Edited copyright');
        $targetFolder = $this->storage->createFolder('moved');

        $this->storage->moveFile($file, $targetFolder);

        self::assertSame('Edited copyright', $this->getStoredCopyright($file));
    }

    #[Test]
    public function replacedFileIsNoLongerFlaggedAfterReplacement(): void
    {
        $file = $this->file;

        $this->storage->replaceFile($file, $this->getTemporaryCopy('replaced.jpg'));

        self::assertFalse(FileReplacementRegistry::isReplacing($file));
    }

    #[Test]
    public function metadataAreNotExtractedAgainWhenReplacingFileIfDisabled(): void
    {
        $file = $this->file;
        $this->simulateManualMetadataEdit($file, 'Edited copyright');
        FileReplacementRegistry::markAsReplacing($file);

        $extractor = new PhpMetadataExtraction();
        self::assertTrue($extractor->canProcess($file));

        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['extractor']['reextract_on_replace'] = '0';
        $extractor = new PhpMetadataExtraction();
        self::assertFalse($extractor->canProcess($file));
    }

    /**
     * Returns a temporary copy of a fixture, since the storage takes ownership of local files it is given.
     */
    protected function getTemporaryCopy(string $fileName): string
    {
        $temporaryFile = GeneralUtility::tempnam('extractor-fixture-', '.jpg');
        copy($this->getFixturePath($fileName), $temporaryFile);
        return $temporaryFile;
    }

    protected function getFixturePath(string $fileName): string
    {
        return dirname(__DIR__, 3) . '/Fixtures/replace/' . $fileName;
    }

    /**
     * Simulates an editor modifying the metadata in the backend, which makes
     * the modification timestamp differ from the creation timestamp.
     */
    protected function simulateManualMetadataEdit(File $file, string $copyright): void
    {
        $edit = ['copyright' => $copyright, 'crdate' => 1000, 'tstamp' => 2000];
        GeneralUtility::makeInstance(ConnectionPool::class)
            ->getConnectionForTable('sys_file_metadata')
            ->update('sys_file_metadata', $edit, ['file' => $file->getUid()]);
        // Keep the metadata cached within the file object in sync with the database
        $file->getMetaData()->add($edit);
    }

    protected function getStoredCopyright(File $file): string
    {
        return (string)GeneralUtility::makeInstance(ConnectionPool::class)
            ->getConnectionForTable('sys_file_metadata')
            ->select(['copyright'], 'sys_file_metadata', ['file' => $file->getUid()])
            ->fetchOne();
    }
}
