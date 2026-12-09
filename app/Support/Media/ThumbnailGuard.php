<?php

namespace App\Support\Media;

use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Drops a thumbnail that is larger than its original, in pixels or in bytes,
 * so the interface serves the original instead.
 */
class ThumbnailGuard
{
    public function __construct(private readonly MediaArchive $mediaArchive) {}

    /**
     * Archive the conversion and mark it as not generated when it brings no gain.
     */
    public function discardIfUseless(Media $media, string $conversion = 'thumb'): bool
    {
        if (! $media->hasGeneratedConversion($conversion) || ! $this->isUseless($media, $conversion)) {
            return false;
        }

        $this->mediaArchive->archive($media, 'thumbnail-without-gain', includeOriginal: false, conversions: [$conversion]);
        $media->markAsConversionNotGenerated($conversion);

        return true;
    }

    public function isUseless(Media $media, string $conversion = 'thumb'): bool
    {
        $originalDisk = Storage::disk($media->disk);
        $conversionDisk = Storage::disk($media->conversions_disk ?: $media->disk);
        $originalPath = $media->getPathRelativeToRoot();
        $conversionPath = $media->getPathRelativeToRoot($conversion);

        if (! $originalDisk->exists($originalPath) || ! $conversionDisk->exists($conversionPath)) {
            return false;
        }

        if ($conversionDisk->size($conversionPath) >= $originalDisk->size($originalPath)) {
            return true;
        }

        $original = @getimagesizefromstring((string) $originalDisk->get($originalPath));
        $converted = @getimagesizefromstring((string) $conversionDisk->get($conversionPath));

        return $original !== false
            && $converted !== false
            && ($converted[0] > $original[0] || $converted[1] > $original[1]);
    }
}
