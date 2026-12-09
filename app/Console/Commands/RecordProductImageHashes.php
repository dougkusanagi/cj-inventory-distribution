<?php

namespace App\Console\Commands;

use App\Actions\Products\StoreProductImage;
use App\Models\Product;
use App\Support\Media\ThumbnailGuard;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

#[Signature('media:record-hashes {--dry-run : Mostra o que seria feito, sem gravar nem mover arquivos}')]
#[Description('Registra SHA-256, tamanho e dimensões das fotos de produto antigas e descarta miniaturas sem ganho')]
class RecordProductImageHashes extends Command
{
    public function handle(StoreProductImage $storeProductImage, ThumbnailGuard $thumbnailGuard): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $recorded = 0;
        $discarded = 0;
        $missing = [];
        $failed = [];

        Media::query()
            ->where('model_type', (new Product)->getMorphClass())
            ->where('collection_name', Product::MEDIA_COLLECTION)
            ->orderBy('id')
            ->each(function (Media $media) use ($storeProductImage, $thumbnailGuard, $dryRun, &$recorded, &$discarded, &$missing, &$failed): void {
                $disk = Storage::disk($media->disk);
                $path = $media->getPathRelativeToRoot();

                if (! $disk->exists($path)) {
                    $missing[] = "#{$media->id} {$path}";

                    return;
                }

                if (! is_string($media->getCustomProperty('sha256'))) {
                    $recorded++;

                    if (! $dryRun) {
                        foreach ($storeProductImage->metadata((string) $disk->get($path)) as $key => $value) {
                            $media->setCustomProperty($key, $value);
                        }

                        $media->save();
                    }
                }

                try {
                    if ($media->hasGeneratedConversion('thumb') && $thumbnailGuard->isUseless($media)) {
                        if (! $dryRun) {
                            $thumbnailGuard->discardIfUseless($media);
                        }

                        $discarded++;
                    }
                } catch (Throwable $exception) {
                    report($exception);
                    $failed[] = "#{$media->id} {$exception->getMessage()}";
                }
            });

        $prefix = $dryRun ? 'Simulação: ' : '';
        $this->info("{$prefix}{$recorded} foto(s) com hash registrado e {$discarded} miniatura(s) sem ganho descartada(s).");

        if ($missing !== []) {
            $this->error(count($missing).' foto(s) sem arquivo original: '.implode('; ', $missing));
        }

        if ($failed !== []) {
            $this->error(count($failed).' miniatura(s) não puderam ser descartadas: '.implode('; ', $failed));
        }

        if ($missing !== [] || $failed !== []) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
