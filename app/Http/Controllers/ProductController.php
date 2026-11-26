<?php

namespace App\Http\Controllers;

use App\Actions\Products\CreateProduct;
use App\Actions\Products\DeleteProduct;
use App\Actions\Products\UpdateProduct;
use App\Enums\ProductLine;
use App\Enums\StockOfferType;
use App\Http\Requests\Products\StoreProductRequest;
use App\Http\Requests\Products\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAppearance;
use App\Models\ProductColor;
use App\Models\ProductionBatch;
use App\Models\ProductModel;
use App\Models\WashType;
use App\Support\NormalizedSearch;
use App\Support\ProductSizeSkuCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(
        private readonly CreateProduct $createProduct,
        private readonly UpdateProduct $updateProduct,
        private readonly DeleteProduct $deleteProduct,
    ) {}

    /**
     * Display the product catalog.
     */
    public function index(Request $request): Response
    {
        return $this->productsIndex($request);
    }

    /**
     * Display the product creation form.
     */
    public function create(): Response
    {
        Gate::authorize('create', Product::class);

        return Inertia::render('products/create', [
            'categories' => $this->categoryOptions(),
            'washTypes' => WashType::options(),
            'skuOptions' => $this->skuOptions(),
        ]);
    }

    /**
     * Store a newly created product.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);
        $this->createProduct->handle($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produto cadastrado.']);

        return to_route('products.index');
    }

    /**
     * Display the product editing form.
     */
    public function edit(Product $product): Response
    {
        Gate::authorize('update', $product);

        return Inertia::render('products/edit', [
            'product' => ProductResource::make($product->newQuery()->withStockSummary()->findOrFail($product->id)->load([
                'stockVolumes' => function (Relation $query): void {
                    $query->whereNull('consumed_at')->withExists([
                        'orderItems as has_order_items',
                        'stockMovementItems as has_stock_movements',
                    ]);
                },
                'stockVolumes.items',
                'category:id,name,is_active',
                'washType:id,name,is_active',
                'variants:id,product_id,size,sku',
                'media',
            ]))->resolve(),
            'baggingBatches' => ProductionBatch::baggingOptions($product->id),
            'categories' => $this->categoryOptions($product->category_id),
            'washTypes' => WashType::options($product->wash_type_id),
            'skuOptions' => $this->skuOptions($product),
        ]);
    }

    /**
     * Update the specified product.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);
        $this->updateProduct->handle($product, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produto atualizado.']);

        return to_route('products.index');
    }

    /**
     * Remove the specified product.
     */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        try {
            $this->deleteProduct->handle($product);
        } catch (ValidationException $exception) {
            return to_route('products.index')->withErrors($exception->errors());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produto excluído.']);

        return to_route('products.index');
    }

    private function productsIndex(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim($request->string('search')->toString());
        $categoryId = $request->integer('category');
        $washTypeId = $request->integer('wash_type');
        $line = $request->string('line')->toString();
        $image = $request->string('image')->toString();
        $stockOfferType = $request->string('stock_offer_type')->toString();
        $status = $request->string('status', 'active')->toString();
        $stock = $request->string('stock', 'all')->toString();
        $perPage = max(1, min(100, $request->integer('per_page', 12)));

        if (! in_array($stock, ['with', 'without', 'all'], true)) {
            $stock = 'all';
        }

        if (! in_array($status, ['active', 'inactive', 'all'], true)) {
            $status = 'active';
        }

        $products = Product::query()
            ->select(['id', 'code', 'model', 'name', 'category_id', 'wash_type_id', 'line', 'stock_offer_type', 'notes', 'is_active', 'created_at', 'updated_at'])
            ->withStockSummary()
            ->with([
                'category:id,name,is_active',
                'washType:id,name,is_active',
                'stockVolumes' => function (Relation $query): void {
                    $query->whereNull('consumed_at')->select([
                        'id',
                        'product_id',
                        'sort_order',
                        'total_quantity',
                        'current_order_id',
                        'consumed_at', 'code', 'stock_version',
                    ])->withExists([
                        'orderItems as has_order_items',
                        'stockMovementItems as has_stock_movements',
                    ]);
                },
                'stockVolumes.items:id,stock_offer_volume_id,size,sort_order,is_active,quantity',
                'media',
            ])
            ->when($status !== 'all', fn (Builder $query) => $query->where('is_active', $status === 'active'))
            ->when($search !== '', function (Builder $query) use ($search): void {
                NormalizedSearch::apply($query, $search, ['name', 'model', 'code']);
            })
            ->when($washTypeId > 0, fn (Builder $query) => $query->where('wash_type_id', $washTypeId))
            ->when($categoryId > 0, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when(in_array($line, array_column(ProductLine::cases(), 'value'), true), fn (Builder $query) => $query->where('line', $line))
            ->when(in_array($stockOfferType, array_column(StockOfferType::cases(), 'value'), true), fn (Builder $query) => $query->where('stock_offer_type', $stockOfferType))
            ->when($image === 'with', fn (Builder $query) => $query->whereHas('media', fn (Builder $query) => $query->where('collection_name', Product::MEDIA_COLLECTION)))
            ->when($image === 'without', fn (Builder $query) => $query->whereDoesntHave('media', fn (Builder $query) => $query->where('collection_name', Product::MEDIA_COLLECTION)))
            ->when($stock !== 'all', fn (Builder $query) => $query->has(
                'stockVolumes',
                $stock === 'with' ? '>=' : '<',
                1,
                'and',
                fn (Builder $query) => $query->where('total_quantity', '>', 0)->whereNull('consumed_at'),
            ))
            ->latest()
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Product $product): array => ProductResource::make($product)->resolve());

        return Inertia::render('products/index', [
            'products' => [
                'data' => $products->items(),
                'links' => $products->linkCollection()->toArray(),
                'meta' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'total' => $products->total(),
                ],
            ],
            'filters' => [
                'search' => $search,
                'category' => $categoryId > 0 ? $categoryId : null,
                'wash_type' => $washTypeId > 0 ? $washTypeId : null,
                'line' => $line,
                'stock_offer_type' => $stockOfferType,
                'image' => $image,
                'status' => $status,
                'stock' => $stock,
                'per_page' => $perPage,
            ],
            'washTypes' => WashType::query()->orderBy('name')->get(['id', 'name', 'is_active'])->toArray(),
            'categories' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name', 'is_active'])
                ->toArray(),
        ]);
    }

    /** @return array<int, array{id: int, name: string, is_active: bool}> */
    private function categoryOptions(?int $includeCategoryId = null): array
    {
        return Category::query()
            ->where(function (Builder $query) use ($includeCategoryId): void {
                $query->where('is_active', true);

                if ($includeCategoryId !== null) {
                    $query->orWhereKey($includeCategoryId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'is_active', 'sku_code'])
            ->toArray();
    }

    /**
     * Opções ativas, e as já vinculadas ao produto, para gerar os SKUs.
     *
     * @return array<string, mixed>
     */
    private function skuOptions(?Product $product = null): array
    {
        $activeOrCurrent = fn (Builder $query, ?int $id) => $query->where(fn (Builder $query) => $query
            ->where('is_active', true)
            ->when($id !== null, fn (Builder $query) => $query->orWhereKey($id)));

        return [
            'models' => ProductModel::query()
                ->tap(fn (Builder $query) => $activeOrCurrent($query, $product?->product_model_id))
                ->with('categories:id')
                ->orderBy('code')
                ->get()
                ->map(fn (ProductModel $model): array => [
                    'id' => $model->id,
                    'code' => $model->code,
                    'name' => $model->name,
                    'is_active' => $model->is_active,
                    'category_ids' => $model->categories->modelKeys(),
                ]),
            'colors' => ProductColor::query()
                ->tap(fn (Builder $query) => $activeOrCurrent($query, $product?->product_color_id))
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),
            'appearances' => ProductAppearance::query()
                ->where('is_active', true)
                ->get(['product_color_id', 'wash_type_id', 'code']),
            'sizes' => collect(['34', '36', '38', '40', '42', '44', '46', 'PP', 'P', 'M', 'G', 'GG'])
                ->map(fn (string $size): array => ['size' => $size, 'code' => ProductSizeSkuCode::forSize($size)]),
        ];
    }
}
