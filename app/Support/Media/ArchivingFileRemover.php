<?php

namespace App\Support\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\FileRemover\DefaultFileRemover;

/**
 * Archives media files instead of deleting them when a media item is deleted.
 */
class ArchivingFileRemover extends DefaultFileRemover
{
    public function removeAllFiles(Media $media): void
    {
        app(MediaArchive::class)->archive($media, 'deleted');

        parent::removeAllFiles($media);
    }
}
