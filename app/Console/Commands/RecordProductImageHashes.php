<?php

namespace App\Console\Commands;

use App\Actions\Products\StoreProductImage;
use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Signature('media:record-hashes {--dry-run : Mostra o que seria feito, sem gravar}')]
#[Description('Registra SHA-256, tamanho e dimensões das fotos de produto antigas')]
class RecordProductImageHashes extends Command
{
    public function handle(StoreProductImage $storeProductImage): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $recorded = 0;
        $missing = [];

        Media::query()
            ->where('model_type', (new Product)->getMorphClass())
            ->where('collection_name', Product::MEDIA_COLLECTION)
            ->orderBy('id')
            ->each(function (Media $media) use ($storeProductImage, $dryRun, &$recorded, &$missing): void {
                $disk = Storage::disk($media->disk);
                $path = $media->getPathRelativeToRoot();

                if (! $disk->exists($path)) {
                    $missing[] = "#{$media->id} {$path}";

                    return;
                }

                if (is_string($media->getCustomProperty('sha256'))) {
                    return;
                }

                $recorded++;

                if (! $dryRun) {
                    foreach ($storeProductImage->metadata((string) $disk->get($path)) as $key => $value) {
                        $media->setCustomProperty($key, $value);
                    }

                    $media->save();
                }
            });

        $prefix = $dryRun ? 'Simulação: ' : '';
        $this->info("{$prefix}{$recorded} foto(s) com hash registrado.");

        if ($missing !== []) {
            $this->error(count($missing).' foto(s) sem arquivo original: '.implode('; ', $missing));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
