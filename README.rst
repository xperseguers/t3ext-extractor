Metadata and content analysis service
=====================================

.. image:: https://github.com/xperseguers/t3ext-extractor/actions/workflows/ci.yml/badge.svg?branch=master
   :target: https://github.com/xperseguers/t3ext-extractor/actions/workflows/ci.yml
   :alt: CI

.. image:: https://poser.pugx.org/causal/extractor/v/stable
   :target: https://extensions.typo3.org/extension/extractor/
   :alt: Latest Stable Version

.. image:: https://img.shields.io/github/license/xperseguers/t3ext-extractor.svg?style=flat-square&label=License
   :target: https://github.com/xperseguers/t3ext-extractor/blob/master/License.txt
   :alt: License

.. image:: https://poser.pugx.org/causal/extractor/d/total
   :target: https://packagist.org/packages/causal/extractor
   :alt: Total Downloads

This extension detects and extracts metadata (EXIF / IPTC / XMP / ...) from
potentially thousand different file types (such as MS Word/Powerpoint/Excel
documents, PDF and images) and bring them automatically and natively to TYPO3
when uploading assets. Also reads Content Credentials (C2PA), e.g., to detect
AI-generated images. Works with built-in PHP functions but takes advantage of
Apache Tika and other external tools for enhanced metadata extraction.

.. image:: Documentation/Images/metadata.png
   :alt: Metadata for a document


Requirements
------------

For best results, `Apache Tika <https://tika.apache.org/download.html>`__ is
required (either as standalone JAR or running as server).

Extraction of metadata from common image files (jpg, tiff, ...) is often quicker
using external tool `exiftool <https://exiftool.org/>`__ and if not available,
it will fall back to PHP's built-in EXIF and IPTC library.

For PDF, external tool
`pdfinfo <https://www.xpdfreader.com/pdfinfo-man.html>`__ will be used.

Metadata of online media (YouTube and Vimeo) may be fetched from the API of the
provider. This is disabled by default and requires an API key, see the manual.


Read more in the
`manual <https://docs.typo3.org/p/causal/extractor/main/en-us/>`__.
