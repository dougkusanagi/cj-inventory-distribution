<?php

namespace App\Console\Commands;

use App\Actions\Products\StoreProductImage;
use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\FileRemover\DefaultFileRemover;
use Throwable;

#[Signature('media:normalize-originals {--dry-run : Mostra quais fotos seriam convertidas, sem gravar nem mover arquivos}')]
#[Description('Converte para WebP, no limite de tamanho do upload, as fotos de produto antigas fora desse padrão')]
class NormalizeProductImages extends Command
{
    public function handle(StoreProductImage $storeProductImage, DefaultFileRemover $defaultFileRemover): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $converted = [];
        $failed = [];

        Media::query()
            ->where('model_type', (new Product)->getMorphClass())
            ->where('collection_name', Product::MEDIA_COLLECTION)
            ->orderBy('id')
            ->each(function (Media $media) use ($storeProductImage, $defaultFileRemover, $dryRun, &$converted, &$failed): void {
                if (! $this->needsNormalization($media)) {
                    return;
                }

                if ($dryRun) {
                    $converted[] = "#{$media->id} {$media->file_name}";

                    return;
                }

                $replacement = null;

                try {
                    DB::transaction(function () use ($storeProductImage, $media, &$replacement): void {
                        $product = Product::withTrashed()->findOrFail($media->model_id);
                        $replacement = $storeProductImage->storeFromPath($product, $media->getPath());
                        $replacement->order_column = $media->order_column;
                        $replacement->save();

                        // O removedor configurado leva o original e a miniatura para o arquivo morto.
                        $media->delete();
                    });

                    $converted[] = "#{$media->id} → #{$replacement->id} {$replacement->file_name}";
                } catch (Throwable $exception) {
                    report($exception);
                    $failed[] = "#{$media->id} {$exception->getMessage()}";

                    if ($replacement !== null) {
                        // O registro novo já foi desfeito; os arquivos dele são uma cópia recém-criada.
                        $defaultFileRemover->removeAllFiles($replacement);
                    }
                }
            });

        $prefix = $dryRun ? 'Simulação: ' : '';
        $this->info("{$prefix}".count($converted).' foto(s) convertida(s) para WebP.');

        foreach ($converted as $line) {
            $this->line("  {$line}");
        }

        if ($failed !== []) {
            $this->error(count($failed).' foto(s) não puderam ser convertidas e ficaram como estavam: '.implode('; ', $failed));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function needsNormalization(Media $media): bool
    {
        if ($media->mime_type !== 'image/webp') {
            return true;
        }

        $dimensions = $media->getCustomProperty('width') !== null
            ? [$media->getCustomProperty('width'), $media->getCustomProperty('height')]
            : @getimagesizefromstring((string) Storage::disk($media->disk)->get($media->getPathRelativeToRoot()));

        return is_array($dimensions)
            && ((int) $dimensions[0] > Product::MAX_IMAGE_WIDTH || (int) $dimensions[1] > Product::MAX_IMAGE_HEIGHT);
    }
}
