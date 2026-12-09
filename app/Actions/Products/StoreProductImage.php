<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Image\Image as ImageFile;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class StoreProductImage
{
    /**
     * Store a canonical WebP product image with a generated filename.
     */
    public function prepare(UploadedFile $image): string
    {
        return $this->normalize(Image::fromUpload($image));
    }

    /**
     * Attach a local image file, such as a seeder asset, with the upload normalization.
     *
     * The file keeps its base name with the `.webp` extension.
     */
    public function storeFromPath(Product $product, string $path): Media
    {
        return $this->handle(
            $product,
            $this->normalize(Image::fromPath($path)),
            $product->getMedia(Product::MEDIA_COLLECTION)->count(),
            pathinfo($path, PATHINFO_FILENAME).'.webp',
        );
    }

    /**
     * Attach normalized contents and record the original's hash, size and dimensions.
     */
    public function handle(Product $product, string $contents, int $order, ?string $fileName = null): Media
    {
        return $product->addMediaFromString($contents)
            ->usingFileName($fileName ?? Str::uuid().'.webp')
            ->withCustomProperties($this->metadata($contents))
            ->setOrder($order)
            ->toMediaCollection(Product::MEDIA_COLLECTION);
    }

    /**
     * Describe the stored original so backups can deduplicate and verify it.
     *
     * @return array{sha256: string, size: int, width: int|null, height: int|null}
     */
    public function metadata(string $contents): array
    {
        $dimensions = getimagesizefromstring($contents);

        return [
            'sha256' => hash('sha256', $contents),
            'size' => strlen($contents),
            'width' => $dimensions === false ? null : $dimensions[0],
            'height' => $dimensions === false ? null : $dimensions[1],
        ];
    }

    private function normalize(ImageFile $image): string
    {
        return $image
            ->orient()
            ->scale(Product::MAX_IMAGE_WIDTH, Product::MAX_IMAGE_HEIGHT)
            ->toWebp()
            ->quality(Product::IMAGE_WEBP_QUALITY)
            ->toBytes();
    }
}
