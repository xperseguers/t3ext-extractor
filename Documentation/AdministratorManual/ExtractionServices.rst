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
