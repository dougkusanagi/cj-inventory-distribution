<?php

use App\Actions\Products\UpdateProduct;
use App\Http\Resources\ProductImageResource;
use App\Models\Product;
use App\Models\User;
use App\Support\Media\MediaArchive;
use App\Support\Media\ThumbnailGuard;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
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

test('small originals get no enlarged thumbnail and the interface uses the original', function () {
    $media = uploadProductPhoto(Product::factory()->create(), 180, 225);
    $resource = (new ProductImageResource($media))->toArray(Request::create('/'));

    expect($media->hasGeneratedConversion('thumb'))->toBeFalse()
        ->and($resource['thumb_url'])->toBeNull();
});

test('large originals get a thumbnail smaller than the original', function () {
    $media = uploadProductPhoto(Product::factory()->create(), 1600, 2000);
    $original = Storage::disk('public')->get($media->getPathRelativeToRoot());
    $thumb = Storage::disk('public')->get($media->getPathRelativeToRoot('thumb'));

    expect($media->hasGeneratedConversion('thumb'))->toBeTrue()
        ->and(getimagesizefromstring($thumb))->toMatchArray([0 => Product::THUMB_WIDTH, 1 => Product::THUMB_HEIGHT])
        ->and(strlen($thumb))->toBeLessThan(strlen($original));
});

test('a thumbnail that is not smaller than its original is archived', function () {
    $media = uploadProductPhoto(Product::factory()->create());
    $thumbPath = $media->getPathRelativeToRoot('thumb');
    Storage::disk('public')->put($thumbPath, str_repeat('x', $media->size + 1));

    expect(app(ThumbnailGuard::class)->discardIfUseless($media))->toBeTrue()
        ->and($media->fresh()->hasGeneratedConversion('thumb'))->toBeFalse();
    Storage::disk('public')->assertMissing($thumbPath);
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
    expect(archivedManifests()[0]['reason'])->toBe('thumbnail-without-gain');
});

test('the hash command fills old photos, discards enlarged thumbnails and reports missing files', function () {
    $product = Product::factory()->create();
    $legacy = $product->addMedia(UploadedFile::fake()->image('antiga.jpg', 960, 1200))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $small = $product->addMedia(UploadedFile::fake()->image('pequena.jpg', 180, 225))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $legacyContents = Storage::disk('public')->get($legacy->getPathRelativeToRoot());

    // Simulates a thumbnail enlarged before this change.
    expect($small->hasGeneratedConversion('thumb'))->toBeFalse();
    $small->markAsConversionGenerated('thumb');
    Storage::disk('public')->put(
        $small->getPathRelativeToRoot('thumb'),
        UploadedFile::fake()->image('ampliada.jpg', 480, 600)->getContent(),
    );

    $this->artisan('media:record-hashes', ['--dry-run' => true])->assertSuccessful();
    expect($legacy->fresh()->getCustomProperty('sha256'))->toBeNull()
        ->and($small->fresh()->hasGeneratedConversion('thumb'))->toBeTrue();

    $this->artisan('media:record-hashes')
        ->expectsOutputToContain('2 foto(s) com hash registrado e 1 miniatura(s)')
        ->assertSuccessful();

    expect($legacy->fresh()->getCustomProperty('sha256'))->toBe(hash('sha256', $legacyContents))
        ->and($legacy->fresh()->getCustomProperty('size'))->toBe(strlen($legacyContents))
        ->and($small->fresh()->hasGeneratedConversion('thumb'))->toBeFalse()
        ->and($legacy->fresh()->hasGeneratedConversion('thumb'))->toBeTrue();

    $this->artisan('media:record-hashes')
        ->expectsOutputToContain('0 foto(s) com hash registrado e 0 miniatura(s)')
        ->assertSuccessful();

    Storage::disk('public')->delete($legacy->getPathRelativeToRoot());
    $this->artisan('media:record-hashes')
        ->expectsOutputToContain('1 foto(s) sem arquivo original')
        ->assertFailed();
});

test('the hash command keeps going when a thumbnail cannot be archived', function () {
    $product = Product::factory()->create();
    $small = $product->addMedia(UploadedFile::fake()->image('pequena.jpg', 180, 225))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $small->markAsConversionGenerated('thumb');
    Storage::disk('public')->put(
        $small->getPathRelativeToRoot('thumb'),
        UploadedFile::fake()->image('ampliada.jpg', 480, 600)->getContent(),
    );
    $legacy = $product->addMedia(UploadedFile::fake()->image('antiga.jpg', 960, 1200))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $this->mock(MediaArchive::class)
        ->shouldReceive('archive')
        ->andThrow(new RuntimeException('Sem permissão.'));

    $this->artisan('media:record-hashes')
        ->expectsOutputToContain('1 miniatura(s) não puderam ser descartadas: #'.$small->id.' Sem permissão.')
        ->assertFailed();

    expect($legacy->fresh()->getCustomProperty('sha256'))->not->toBeNull()
        ->and($small->fresh()->getCustomProperty('sha256'))->not->toBeNull()
        ->and($small->fresh()->hasGeneratedConversion('thumb'))->toBeTrue();
    Storage::disk('public')->assertExists($small->getPathRelativeToRoot('thumb'));
});

test('the archive disk lets the web server and the deploy user share files', function () {
    $root = storage_path('framework/testing/media-archive-permissions');
    $disk = Storage::build([...config('filesystems.disks.'.MediaArchive::DISK), 'root' => $root]);

    try {
        $disk->put('2026-12-09/1-a/public/1/foto.webp', 'conteúdo');

        expect(fileperms($root.'/2026-12-09/1-a') & 0777)->toBe(0770)
            ->and(fileperms($root.'/2026-12-09/1-a/public/1/foto.webp') & 0777)->toBe(0660);
    } finally {
        File::deleteDirectory($root);
    }
});

test('the normalize command converts old originals to WebP and archives the previous files', function () {
    $product = Product::factory()->create();
    $legacy = $product->addMedia(UploadedFile::fake()->image('calca-reta.png', 1800, 2250))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $current = uploadProductPhoto($product);
    $legacyOrder = $legacy->fresh()->order_column;
    $legacyPath = $legacy->getPathRelativeToRoot();
    $legacyThumbPath = $legacy->getPathRelativeToRoot('thumb');

    $this->artisan('media:normalize-originals', ['--dry-run' => true])
        ->expectsOutputToContain('Simulação: 1 foto(s) convertida(s)')
        ->assertSuccessful();
    expect($legacy->fresh())->not->toBeNull();

    $this->artisan('media:normalize-originals')
        ->expectsOutputToContain('1 foto(s) convertida(s) para WebP.')
        ->assertSuccessful();

    $replacement = $product->fresh()->getMedia(Product::MEDIA_COLLECTION)->firstWhere('file_name', 'calca-reta.webp');
    $contents = Storage::disk('public')->get($replacement->getPathRelativeToRoot());
    $dimensions = getimagesizefromstring($contents);

    expect($legacy->fresh())->toBeNull()
        ->and($current->fresh())->not->toBeNull()
        ->and($replacement->mime_type)->toBe('image/webp')
        ->and($replacement->order_column)->toBe($legacyOrder)
        ->and($dimensions[0])->toBe(Product::MAX_IMAGE_WIDTH)
        ->and($dimensions[1])->toBe(Product::MAX_IMAGE_HEIGHT)
        ->and($replacement->getCustomProperty('sha256'))->toBe(hash('sha256', $contents))
        ->and($replacement->hasGeneratedConversion('thumb'))->toBeTrue();
    Storage::disk('public')->assertMissing($legacyPath);
    Storage::disk('public')->assertMissing($legacyThumbPath);
    expect(archivedManifests())->toHaveCount(1)
        ->and(archivedManifests()[0]['media']['file_name'])->toBe('calca-reta.png');

    $this->artisan('media:normalize-originals')
        ->expectsOutputToContain('0 foto(s) convertida(s) para WebP.')
        ->assertSuccessful();
});

test('the normalize command keeps the old photo when the archive fails', function () {
    $product = Product::factory()->create();
    $legacy = $product->addMedia(UploadedFile::fake()->image('saia.png', 960, 1200))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $this->mock(MediaArchive::class)
        ->shouldReceive('archive')
        ->andThrow(new RuntimeException('Sem permissão.'));

    $this->artisan('media:normalize-originals')
        ->expectsOutputToContain('1 foto(s) não puderam ser convertidas e ficaram como estavam: #'.$legacy->id.' Sem permissão.')
        ->assertFailed();

    expect($product->fresh()->getMedia(Product::MEDIA_COLLECTION)->pluck('id')->all())->toBe([$legacy->id])
        ->and(Storage::disk('public')->allFiles())->toHaveCount(2);
    Storage::disk('public')->assertExists($legacy->getPathRelativeToRoot());
});
