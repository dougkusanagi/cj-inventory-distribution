<?php

use App\Support\Media\ArchivingFileRemover;

/*
 * Only the keys that differ from the package defaults. Laravel merges the
 * remaining Media Library options from the package configuration.
 */
return [
    /*
     * Deleted media files go to the media archive for 30 days instead of being
     * removed at once (see App\Support\Media\MediaArchive).
     */
    'file_remover_class' => ArchivingFileRemover::class,
];
