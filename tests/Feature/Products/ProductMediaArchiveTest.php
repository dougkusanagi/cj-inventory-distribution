<?php

use App\Actions\Products\UpdateProduct;
use App\Models\Product;
use App\Models\User;
use App\Support\Media\MediaArchive;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Storage::fake('public');
});

function archivedManifests(): array
{
    return collect(Storage::disk(MediaArchive::DISK)->allFiles())
        ->filter(fn (string $path): bool => str_ends_with($path, '/manifest.json'))
        ->map(fn (string $path): array => json_decode(Storage::disk(MediaArchive::DISK)->get($path), true))
        ->values()
        ->all();
}

function uploadProductPhoto(Product $product, int $width = 960, int $height = 1200): Media
{
    test()->actingAs(User::factory()->create())
        ->put(route('product-photos.update', $product), [
            'images' => [UploadedFile::fake()->image('foto.jpg', $width, $height)],
        ])
        ->assertSessionHasNoErrors();

    return $product->fresh()->getMedia(Product::MEDIA_COLLECTION)->last();
}

test('uploads record the SHA-256, size and dimensions of the stored original', function () {
    $media = uploadProductPhoto(Product::factory()->create());
    $contents = Storage::disk('public')->get($media->getPathRelativeToRoot());

    expect($media->getCustomProperty('sha256'))->toBe(hash('sha256', $contents))
        ->and($media->getCustomProperty('size'))->toBe(strlen($contents))
        ->and($media->getCustomProperty('width'))->toBe(960)
        ->and($media->getCustomProperty('height'))->toBe(1200);
});

test('removing a photo moves the original and thumbnail to the private archive', function () {
    $product = Product::factory()->create();
    $media = uploadProductPhoto($product);
    $originalPath = $media->getPathRelativeToRoot();
    $thumbPath = $media->getPathRelativeToRoot('thumb');
    $originalContents = Storage::disk('public')->get($originalPath);

    $this->actingAs(User::factory()->create())
        ->put(route('product-photos.update', $product), ['remove_media_ids' => [$media->id]])
        ->assertSessionHasNoErrors();

    $this->assertModelMissing($media);
    Storage::disk('public')->assertMissing($originalPath);
    Storage::disk('public')->assertMissing($thumbPath);

    $manifests = archivedManifests();
    expect($manifests)->toHaveCount(1)
        ->and($manifests[0]['reason'])->toBe('removed-from-product')
        ->and($manifests[0]['media']['id'])->toBe($media->id)
        ->and($manifests[0]['media']['sha256'])->toBe(hash('sha256', $originalContents))
        ->and(collect($manifests[0]['files'])->pluck('original')->all())->toBe([$originalPath, $thumbPath]);

    $archivedOriginal = $manifests[0]['files'][0]['archived'];
    expect($archivedOriginal)->toStartWith(now()->format('Y-m-d').'/')
        ->and(Storage::disk(MediaArchive::DISK)->get($archivedOriginal))->toBe($originalContents);
});

test('a failed photo update puts the archived files back in place', function () {
    $product = Product::factory()->create();
    $media = uploadProductPhoto($product);
    $originalPath = $media->getPathRelativeToRoot();
    $thumbPath = $media->getPathRelativeToRoot('thumb');

    expect(fn () => app(UpdateProduct::class)->updateImages($product, [
        'remove_media_ids' => [$media->id],
        'image_order' => ['token-invalido'],
    ]))->toThrow(RuntimeException::class);

    $this->assertModelExists($media);
    Storage::disk('public')->assertExists($originalPath);
    Storage::disk('public')->assertExists($thumbPath);
    expect(Storage::disk(MediaArchive::DISK)->allFiles())->toBe([]);
});

test('a photo update stops and keeps the files when the archive fails', function () {
    $product = Product::factory()->create();
    $media = uploadProductPhoto($product);
    $this->mock(MediaArchive::class)
        ->shouldReceive('archive')
        ->andThrow(new RuntimeException('Disco cheio.'));

    expect(fn () => app(UpdateProduct::class)->updateImages($product, ['remove_media_ids' => [$media->id]]))
        ->toThrow(RuntimeException::class, 'Disco cheio.');

    $this->assertModelExists($media);
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
});

test('deleting media through the media library archives its files', function () {
    $media = uploadProductPhoto(Product::factory()->create());
    $originalPath = $media->getPathRelativeToRoot();

    $media->delete();

    Storage::disk('public')->assertMissing($originalPath);
    expect(archivedManifests())->toHaveCount(1)
        ->and(archivedManifests()[0]['reason'])->toBe('deleted');
});

test('moving a product to the trash keeps its photos in place', function () {
    $product = Product::factory()->create();
    $media = uploadProductPhoto($product);

    $this->actingAs(User::factory()->create())->delete(route('products.destroy', $product));

    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
    expect(Storage::disk(MediaArchive::DISK)->allFiles())->toBe([]);
});

test('the archive keeps files for 30 days and the prune runs daily', function () {
    $archive = Storage::disk(MediaArchive::DISK);
    $expired = now()->subDays(31)->format('Y-m-d');
    $limit = now()->subDays(30)->format('Y-m-d');
    $archive->put("{$expired}/1-a/public/1/foto.webp", 'antiga');
    $archive->put("{$limit}/2-b/public/2/foto.webp", 'no prazo');
    $archive->put('anotacoes/leia.txt', 'fora do padrão');

    $this->artisan('media:prune-archive')
        ->expectsOutputToContain($expired)
        ->assertSuccessful();

    expect($archive->directories())->toEqualCanonicalizing([$limit, 'anotacoes']);
    $this->artisan('media:prune-archive', ['--days' => '0'])->assertFailed();

    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains($event->command, 'media:prune-archive'));
    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('30 3 * * *');
});

test('the hash command fills old photos and reports missing files', function () {
    $product = Product::factory()->create();
    $legacy = $product->addMedia(UploadedFile::fake()->image('antiga.jpg', 960, 1200))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $legacyContents = Storage::disk('public')->get($legacy->getPathRelativeToRoot());

    $this->artisan('media:record-hashes', ['--dry-run' => true])->assertSuccessful();
    expect($legacy->fresh()->getCustomProperty('sha256'))->toBeNull();

    $this->artisan('media:record-hashes')
        ->expectsOutputToContain('1 foto(s) com hash registrado')
        ->assertSuccessful();

    expect($legacy->fresh()->getCustomProperty('sha256'))->toBe(hash('sha256', $legacyContents))
        ->and($legacy->fresh()->getCustomProperty('size'))->toBe(strlen($legacyContents));

    $this->artisan('media:record-hashes')
        ->expectsOutputToContain('0 foto(s) com hash registrado')
        ->assertSuccessful();

    Storage::disk('public')->delete($legacy->getPathRelativeToRoot());
    $this->artisan('media:record-hashes')
        ->expectsOutputToContain('1 foto(s) sem arquivo original')
        ->assertFailed();
});
