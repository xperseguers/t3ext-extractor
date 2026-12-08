.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../Includes.txt


.. _admin-manual-reports:

Available extraction services
-----------------------------

You may open :menuselection:`Admin Tools --> Reports --> Installed extraction
services` to get an overview of installed metadata extraction services, with
detailed information about each of them.

.. figure:: ../Images/reports.png
   :alt: Extraction services

   Overview of available metadata extraction services, with supported file
   types.


.. _admin-manual-exif-orientation:

Images with an EXIF orientation
-------------------------------

The width and height extracted by the PHP service take the EXIF
:code:`Orientation` tag into account: for images stored rotated by 90° (EXIF
orientations 5 to 8), both values are swapped so that they match what is
actually rendered.

.. note::
   This only applies to files whose metadata is extracted after upgrading.
   Records of images already indexed by an earlier version keep their previous
   (possibly swapped) width and height. Re-run the metadata extraction for
   these files (e.g. from the :guilabel:`File > Filelist` module) to fix them.


.. _admin-manual-content-credentials:

Content Credentials (C2PA)
--------------------------

`Content Credentials <https://contentcredentials.org/>`__ (C2PA manifests,
embedded in the file as JUMBF) are not parsed by Extractor itself: they are read
by `ExifTool <https://exiftool.org/>`__. Reading them thus requires ExifTool to
be installed, enabled in the extension configuration (:code:`enable_tools_exiftool`)
and its path to be set (:code:`tools_exiftool`).

The following fields of :code:`sys_file_metadata` are populated from the
manifest (they are read-only in the backend, in a dedicated tab):

.. list-table::
   :header-rows: 1
   :widths: 35 65

   * - Field
     - Content
   * - :code:`content_credentials`
     - :code:`1` if the file carries a C2PA manifest
   * - :code:`content_credentials_source_type`
     - Digital source type (`IPTC <https://cv.iptc.org/newscodes/digitalsourcetype/>`__),
       e.g., :code:`trainedAlgorithmicMedia` or :code:`digitalCapture`
   * - :code:`content_credentials_ai_generated`
     - :code:`1` if the digital source type is :code:`trainedAlgorithmicMedia`
       or :code:`compositeWithTrainedAlgorithmicMedia`
   * - :code:`content_credentials_generator`
     - Software having produced the content (action software agent or claim
       generator)

The mapping is defined in :file:`Configuration/Services/ExifTool/default.json`.

ExifTool gradually added support for C2PA and the formats it can be read from
(see the `version history <https://exiftool.org/history.html>`__):

=============  ===============================================
ExifTool       Support
=============  ===============================================
12.32          C2PA assertions (CBOR) in JPEG, still experimental
12.51          PNG
12.70          TIFF-based images (e.g., DNG), MP4 and WebP
12.75          PDF and SVG
=============  ===============================================

Use at least ExifTool 12.75, preferably the latest release, as the
implementation keeps being improved. Distribution packages (e.g.,
:code:`libimage-exiftool-perl`) may be significantly older than the current
release.

To check that your ExifTool supports Content Credentials:

#. Check the installed version:

   .. code-block:: bash

      exiftool -ver

#. Run ExifTool, the way Extractor does, on an image carrying Content
   Credentials (an example is available in
   :file:`Tests/Fixtures/c2pa/C.jpg`):

   .. code-block:: bash

      exiftool -j -G1 Tests/Fixtures/c2pa/C.jpg | grep -E 'JUMBF|CBOR'

   The output must contain tags such as :code:`JUMBF:JUMDLabel` (with value
   :code:`c2pa`) and :code:`CBOR:ActionsDigitalSourceType`. Without the
   :code:`-G1` option, as Extractor invokes it, the same tags are listed without
   their group prefix (e.g., :code:`ActionsDigitalSourceType`).

.. note::
   Only files still carrying their manifest can be detected. Content Credentials
   are lost whenever a file is processed by a tool that strips its metadata
   (e.g., most image optimizers and resizers).
