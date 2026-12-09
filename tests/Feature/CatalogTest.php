<?php

use App\Enums\StockOfferType;
use App\Models\CatalogSetting;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockOfferVolume;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('renders database products with available stock in the public catalog', function () {
    CatalogSetting::factory()->create();
    $product = Product::factory()->plus()->create([
        'name' => 'Produto persistido',
        'code' => 'CJ-BANCO',
    ]);
    $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
    $volume = StockOfferVolume::factory()->for($product)->withTotal(12)->create();
    $volume->items()->create([
        'size' => 'M',
        'sort_order' => 0,
        'is_active' => true,
        'quantity' => 12,
    ]);

    $response = $this->get(route('catalog'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('catalog')
        ->where('canPlaceOrder', true)
        ->has('products.data', 1)
        ->where('products.data.0.name', 'Produto persistido')
        ->where('products.data.0.code', 'CJ-BANCO')
        ->where('products.data.0.type', 'Reposição')
        ->where('products.data.0.volumes.0.pieces', 12)
        ->where('products.data.0.volumes.0.sizes', [[
            'size' => 'M',
            'quantity' => 12,
        ]])
    );
});

test('catalog renders the latest available offer instead of an older exhausted offer', function () {
    $product = Product::factory()->create(['name' => 'Produto com histórico']);
    $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
    StockOfferVolume::factory()->for($product)->withTotal(0)->create();
    $product->update(['stock_offer_type' => StockOfferType::BrokenGrade]);
    $availableVolume = StockOfferVolume::factory()->for($product)->withTotal(7)->create();

    $this->get(route('catalog'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.type', 'Grade Furada')
            ->where('products.data.0.volumes.0.id', $availableVolume->id)
            ->where('products.data.0.volumes.0.pieces', 7));
});

test('disables catalog checkout until a WhatsApp destination is configured', function () {
    $this->get(route('catalog'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog')
            ->where('canPlaceOrder', false));
});

test('does not expose new grade products in the public catalog', function () {
    $product = Product::factory()->create();
    $product->update(['stock_offer_type' => StockOfferType::NewGrade]);
    StockOfferVolume::factory()->for($product)->withTotal(10)->create();

    $response = $this->get(route('catalog'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('catalog')
        ->has('products.data', 0)
    );
});

test('catalog uses the configured public URL for product images', function () {
    Storage::fake('public');
    config(['filesystems.disks.public.url' => 'https://inventario.cronicasjeans.com.br/storage']);

    $product = Product::factory()->create(['name' => 'Produto com foto']);
    $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
    StockOfferVolume::factory()->for($product)->withTotal(12)->create();
    $media = $product->addMedia(UploadedFile::fake()->image('product.jpg', 960, 1200))
        ->toMediaCollection(Product::MEDIA_COLLECTION);

    $this->get(route('catalog'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.image', $media->getUrl('thumb')),
        );
});

test('catalog exposes every product image in display order', function () {
    Storage::fake('public');

    $product = Product::factory()->create(['name' => 'Produto com galeria']);
    $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
    StockOfferVolume::factory()->for($product)->withTotal(12)->create();
    $firstMedia = $product->addMedia(UploadedFile::fake()->image('first.jpg', 960, 1200))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $secondMedia = $product->addMedia(UploadedFile::fake()->image('second.jpg', 960, 1200))
        ->toMediaCollection(Product::MEDIA_COLLECTION);

    $this->get(route('catalog'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.image', $firstMedia->getUrl('thumb'))
            ->where('products.data.0.images', [
                $firstMedia->getUrl('thumb'),
                $secondMedia->getUrl('thumb'),
            ]),
        );
});

test('catalog filters and paginates products on the server', function () {
    $category = Category::factory()->create(['name' => 'Calças']);
    $accentedProduct = Product::factory()->create(['name' => 'CALÇA ACENTUADA']);
    $accentedProduct->update(['stock_offer_type' => StockOfferType::Replenishment]);
    StockOfferVolume::factory()->for($accentedProduct)->withTotal(4)->create();

    foreach (range(1, 13) as $index) {
        $product = Product::factory()->create([
            'name' => "Calça paginada {$index}",
            'category_id' => $category->id,
            'model' => "MODELO-{$index}",
        ]);
        $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
        StockOfferVolume::factory()->for($product)->withTotal(4)->create();
    }

    $this->get(route('catalog', [
        'search' => 'MODELO-13',
        'category' => $category->id,
        'line' => 'all',
    ]))->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)
        ->where('products.data.0.model', 'MODELO-13')
        ->where('filters.search', 'MODELO-13')
        ->where('filters.category', $category->id));

    $this->get(route('catalog', ['search' => 'CALCA ACENTUADA']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $accentedProduct->id));

    $this->get(route('catalog', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 2)
            ->where('products.meta.current_page', 2)
            ->where('products.meta.last_page', 2)
            ->where('products.meta.next_page_url', null));

    $this->get(route('catalog'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.meta.current_page', 1)
            ->where('products.meta.next_page_url', route('catalog', ['page' => 2])));
});

test('catalog search stays within SQLite parser limits with an available offer', function () {
    $product = Product::factory()->create(['name' => 'Teste de busca']);
    $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
    StockOfferVolume::factory()->for($product)->withTotal(4)->create();

    $this->get(route('catalog', ['search' => 'teste']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id));
});

test('catalog keeps selected unavailable sacks identifiable for the bag', function () {
    $product = Product::factory()->create();
    $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
    $available = StockOfferVolume::factory()->for($product)->withTotal(4)->create();
    $reserved = StockOfferVolume::factory()->for($product)->withTotal(5)->create([
        'current_order_id' => Order::factory()->create()->id,
    ]);

    $this->get(route('catalog', ['bag' => [$available->id, $reserved->id]]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bag.unavailable_volume_ids', [$reserved->id])
            ->where('bag.products.0.volumes.0.id', $available->id)
            ->where('bag.products.0.id', $product->id));
});
