<?php
// Force our override class into the autoloader.
class_alias(
    \local_coursecalendarfilter\external\month_exporter::class,
    \core_calendar\external\month_exporter::class
);
