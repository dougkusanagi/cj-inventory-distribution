<?php

namespace App\Support\Media;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Keeps removed media files outside the public disk for a retention period.
 *
 * Each archive batch lives in `<Y-m-d>/<media id>-<uuid>/`, keeps the original
 * relative path under the source disk name and has a `manifest.json` with the
 * media identity and the SHA-256 recorded at upload.
 *
 * @phpstan-type ArchivedFile array{disk: string, original: string, archived: string}
 * @phpstan-type ArchivedBatch array{batch: string, files: list<ArchivedFile>}
 */
class MediaArchive
{
    public const DISK = 'media-archive';

    public const RETENTION_DAYS = 30;

    /**
     * Move the media files to the archive.
     *
     * @param  list<string>|null  $conversions  Conversions to archive; null archives every generated conversion.
     * @return ArchivedBatch
     */
    public function archive(Media $media, string $reason, bool $includeOriginal = true, ?array $conversions = null): array
    {
        $batch = now()->format('Y-m-d').'/'.$media->getKey().'-'.Str::uuid();
        $sources = [];

        if ($includeOriginal) {
            $sources[] = ['disk' => $media->disk, 'path' => $media->getPathRelativeToRoot()];
        }

        $conversionDisk = $media->conversions_disk ?: $media->disk;

        foreach ($conversions ?? $media->getGeneratedConversions()->filter()->keys()->all() as $conversion) {
            $sources[] = ['disk' => $conversionDisk, 'path' => $media->getPathRelativeToRoot($conversion)];
        }

        $archived = ['batch' => $batch, 'files' => []];

        try {
            foreach ($sources as $source) {
                $disk = Storage::disk($source['disk']);

                if (! $disk->exists($source['path'])) {
                    continue;
                }

                $target = $batch.'/'.$source['disk'].'/'.$source['path'];
                $this->move($disk, $source['path'], $this->disk(), $target);
                $archived['files'][] = [
                    'disk' => $source['disk'],
                    'original' => $source['path'],
                    'archived' => $target,
                ];
            }

            if ($archived['files'] !== []) {
                $this->writeManifest($media, $reason, $archived);
            }
        } catch (Throwable $exception) {
            $this->restore($archived);

            throw $exception;
        }

        return $archived;
    }

    /**
     * Move archived files back to their original paths and drop the batch.
     *
     * @param  ArchivedBatch  $archived
     */
    public function restore(array $archived): void
    {
        foreach (array_reverse($archived['files']) as $file) {
            try {
                if ($this->disk()->exists($file['archived'])) {
                    $this->move($this->disk(), $file['archived'], Storage::disk($file['disk']), $file['original']);
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        try {
            $remaining = $this->disk()->allFiles($archived['batch']);

            if ($remaining === [] || $remaining === [$archived['batch'].'/manifest.json']) {
                $this->disk()->deleteDirectory($archived['batch']);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Delete archive days older than the retention period.
     *
     * @return list<string> Removed day directories.
     */
    public function prune(int $days = self::RETENTION_DAYS): array
    {
        $cutoff = now()->startOfDay()->subDays($days);
        $removed = [];

        foreach ($this->disk()->directories() as $directory) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $directory) !== 1) {
                continue;
            }

            if (Carbon::createFromFormat('!Y-m-d', $directory)?->lt($cutoff) !== true) {
                continue;
            }

            if (! $this->disk()->deleteDirectory($directory)) {
                throw new RuntimeException("Não foi possível limpar o arquivo morto de {$directory}.");
            }

            $removed[] = $directory;
        }

        return $removed;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    private function move(Filesystem $from, string $path, Filesystem $to, string $target): void
    {
        $stream = $from->readStream($path);

        if (! is_resource($stream)) {
            throw new RuntimeException("Não foi possível ler {$path} para movê-lo.");
        }

        try {
            if (! $to->writeStream($target, $stream)) {
                throw new RuntimeException("Não foi possível gravar {$target}.");
            }
        } finally {
            fclose($stream);
        }

        if (! $from->delete($path)) {
            $to->delete($target);

            throw new RuntimeException("Não foi possível remover {$path} depois de copiá-lo.");
        }
    }

    /**
     * @param  ArchivedBatch  $archived
     */
    private function writeManifest(Media $media, string $reason, array $archived): void
    {
        $manifest = json_encode([
            'reason' => $reason,
            'archived_at' => now()->toIso8601String(),
            'media' => [
                'id' => $media->getKey(),
                'uuid' => $media->uuid,
                'model_type' => $media->model_type,
                'model_id' => $media->model_id,
                'collection_name' => $media->collection_name,
                'file_name' => $media->file_name,
                'mime_type' => $media->mime_type,
                'sha256' => $media->getCustomProperty('sha256'),
                'size' => $media->size,
            ],
            'files' => $archived['files'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if (! $this->disk()->put($archived['batch'].'/manifest.json', $manifest)) {
            throw new RuntimeException('Não foi possível registrar o arquivo morto da imagem.');
        }
    }
}
