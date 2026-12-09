<?php

namespace App\Listeners;

use App\Models\Product;
use App\Support\Media\ThumbnailGuard;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

/**
 * Serves the original when a new product thumbnail is not smaller than it.
 */
class DiscardUselessProductThumbnail
{
    public function __construct(private readonly ThumbnailGuard $thumbnailGuard) {}

    public function handle(ConversionHasBeenCompletedEvent $event): void
    {
        if ($event->media->model_type !== (new Product)->getMorphClass()) {
            return;
        }

        $this->thumbnailGuard->discardIfUseless($event->media, $event->conversion->getName());
    }
}
