<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CatalogOrderController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChangelogController;
use App\Http\Controllers\CostItemController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryCountController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MaterialPriceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductAppearanceController;
use App\Http\Controllers\ProductColorController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionBatchController;
use App\Http\Controllers\ProductModelController;
use App\Http\Controllers\ProductPhotoController;
use App\Http\Controllers\ProductStockAdjustmentController;
use App\Http\Controllers\StockEntryController;
use App\Http\Controllers\StockExitController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockMovementReversalController;
use App\Http\Controllers\StoreAccountController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\StoreOrderReceiptController;
use App\Http\Controllers\TechnicalSheetController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPasswordLinkController;
use App\Http\Controllers\WashTypeController;
use App\Http\Controllers\WorkshopController;
use App\Models\Product;
use App\Models\TechnicalSheet;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', CatalogController::class)->middleware('auth')->name('home');
Route::get('catalog', CatalogController::class)->middleware('auth')->name('catalog');
Route::get('novidades', ChangelogController::class)->name('changelog');
Route::post('catalog/pedidos', CatalogOrderController::class)
    ->middleware(['auth', 'throttle:catalog-orders'])
    ->name('catalog-orders.store');
Route::get('convite/loja/{user}', [StoreAccountController::class, 'invite'])
    ->middleware(['guest', 'signed:relative', 'throttle:10,1'])->name('store-account.invite');
Route::post('convite/loja/{user}', [StoreAccountController::class, 'accept'])
    ->middleware(['guest', 'signed:relative', 'throttle:10,1'])->name('store-account.accept');
Route::get('minha-loja', [StoreAccountController::class, 'show'])
    ->middleware('auth')->name('store-account.show');

Route::post('minha-loja/pedidos/{order:code}/recebimento', StoreOrderReceiptController::class)
    ->middleware(['auth', 'throttle:30,1'])->name('store-account.receipt');

Route::get('minha-loja/confirmar-senha', [StoreAccountController::class, 'confirmPasskeys'])
    ->middleware(['auth', 'password.confirm'])->name('store-account.confirm-passkeys');

Route::inertia('design-system', 'design-system')->name('design-system');

Route::middleware(['auth', 'verified', 'panel'])->prefix('painel')->group(function () {
    Route::resource('insumos', MaterialController::class)
        ->names('materials')
        ->parameters(['insumos' => 'material'])
        ->only(['index', 'store', 'update']);
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('fotos', [ProductPhotoController::class, 'index'])
        ->middleware('can:managePhotos,'.Product::class)
        ->name('product-photos.index');
    Route::put('fotos/{product}', [ProductPhotoController::class, 'update'])
        ->middleware('can:managePhotos,'.Product::class)
        ->name('product-photos.update');
});

Route::middleware(['auth', 'verified', 'panel', 'can:viewAny,'.TechnicalSheet::class])
    ->prefix('painel/fichas-tecnicas')->name('technical-sheets.')->controller(TechnicalSheetController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('produto/{product}', 'product')->name('product');
        Route::post('produto/{product}', 'store')->name('store');
        Route::get('{technicalSheet}', 'show')->name('show');
        Route::patch('{technicalSheet}', 'update')->name('update');
        Route::patch('{technicalSheet}/custos', 'updateCosts')->middleware('can:manageTechnicalCosts')->name('costs.update');
        Route::post('{technicalSheet}/situacao', 'transition')->name('transition');
        Route::post('{technicalSheet}/revisoes', 'revise')->name('revise');
    });

Route::middleware(['auth', 'verified', 'panel', 'can:manageTechnicalCosts'])->prefix('painel')->group(function () {
    Route::get('insumos/{material}/precos', [MaterialPriceController::class, 'index'])->name('material-prices.index');
    Route::post('insumos/{material}/precos', [MaterialPriceController::class, 'store'])->name('material-prices.store');
    Route::resource('custos-base', CostItemController::class)
        ->names('cost-items')
        ->parameters(['custos-base' => 'costItem'])
        ->only(['index', 'store', 'update']);
});

Route::middleware(['auth', 'verified', 'panel'])->prefix('painel/producao')->name('production.')->group(function () {
    Route::get('/', [ProductionBatchController::class, 'index'])->name('index');
    Route::get('fluxo', [ProductionBatchController::class, 'flow'])->name('flow');
    Route::post('/', [ProductionBatchController::class, 'store'])->name('store');
    Route::post('{batch}/avancar', [ProductionBatchController::class, 'advance'])->name('advance');
    Route::post('{batch}/dividir', [ProductionBatchController::class, 'split'])->name('split');
    Route::put('{batch}/grade', [ProductionBatchController::class, 'updateSizes'])->name('sizes.update');
    Route::post('{batch}/receber', [ProductionBatchController::class, 'receive'])->name('receive');
    Route::post('{batch}/desfazer', [ProductionBatchController::class, 'undo'])->name('undo');
    Route::delete('{batch}', [ProductionBatchController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'verified', 'panel'])->prefix('painel/oficinas')->name('workshops.')->group(function () {
    Route::post('/', [WorkshopController::class, 'store'])->name('store');
    Route::patch('{workshop}', [WorkshopController::class, 'update'])->name('update');
});

Route::middleware(['auth', 'verified', 'panel', 'can:viewAny,'.User::class])->prefix('painel')->group(function () {
    Route::resource('usuarios', UserController::class)->parameters(['usuarios' => 'user'])->names('users')->only(['index', 'store', 'update']);
    Route::post('usuarios/{user}/link-de-acesso', UserPasswordLinkController::class)
        ->middleware('throttle:6,1')->name('users.access-link');
});

Route::middleware(['auth', 'verified', 'staff'])->prefix('painel')->group(function () {
    Route::get('estoque/balancos', [InventoryCountController::class, 'index'])->name('inventory.index');
    Route::post('estoque/balancos', [InventoryCountController::class, 'store'])->name('inventory.store');
    Route::get('estoque/balancos/{inventory}', [InventoryCountController::class, 'show'])->name('inventory.show');
    Route::put('estoque/balancos/{inventory}/sacos/{item}', [InventoryCountController::class, 'update'])->name('inventory.update');
    Route::post('estoque/balancos/{inventory}/sacos/{item}/atualizar', [InventoryCountController::class, 'refreshItem'])->name('inventory.refresh-item');
    Route::post('estoque/balancos/{inventory}/confirmar', [InventoryCountController::class, 'confirm'])->name('inventory.confirm');
    Route::post('estoque/balancos/{inventory}/cancelar', [InventoryCountController::class, 'cancel'])->name('inventory.cancel');
    Route::resource('produtos', ProductController::class)
        ->names('products')
        ->parameters(['produtos' => 'product'])
        ->except('show');
    Route::post('produtos/{product}/ajustes-estoque', ProductStockAdjustmentController::class)
        ->name('products.stock-adjustments.store');
    Route::resource('aparencias', ProductAppearanceController::class)
        ->names('product-appearances')
        ->parameters(['aparencias' => 'productAppearance'])
        ->only(['index', 'store', 'update']);
    Route::resource('modelos', ProductModelController::class)
        ->names('product-models')
        ->parameters(['modelos' => 'productModel'])
        ->only(['index', 'store', 'update']);
    Route::resource('cores', ProductColorController::class)
        ->names('product-colors')
        ->parameters(['cores' => 'productColor'])
        ->only(['index', 'store', 'update']);
    Route::resource('lavagens', WashTypeController::class)
        ->names('wash-types')
        ->parameters(['lavagens' => 'washType'])
        ->except('show');
    Route::resource('categorias', CategoryController::class)
        ->names('categories')
        ->parameters(['categorias' => 'category'])
        ->except('show');
    Route::resource('pedidos', OrderController::class)
        ->names('orders')
        ->parameters(['pedidos' => 'order'])
        ->except('destroy');
    Route::resource('lojas', StoreController::class)
        ->names('stores')
        ->parameters(['lojas' => 'store'])
        ->only(['index', 'store', 'update']);
    Route::post('pedidos/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('pedidos/{order}/complete', [OrderController::class, 'complete'])->name('orders.complete');
    Route::post('pedidos/{order}/itens/{item}/separate', [OrderController::class, 'separate'])
        ->scopeBindings()
        ->name('orders.items.separate');
    Route::post('pedidos/{order}/itens/{item}/undo-separation', [OrderController::class, 'undoSeparation'])
        ->scopeBindings()
        ->name('orders.items.undo-separation');
    Route::post('pedidos/{order}/itens/{item}/check', [OrderController::class, 'check'])
        ->scopeBindings()
        ->name('orders.items.check');
    Route::post('pedidos/{order}/itens/{item}/undo-check', [OrderController::class, 'undoCheck'])
        ->scopeBindings()
        ->name('orders.items.undo-check');
    Route::post('pedidos/{order}/itens/{item}/divergence', [OrderController::class, 'reportDivergence'])
        ->scopeBindings()
        ->name('orders.items.report-divergence');
    Route::post('pedidos/{order}/itens/{item}/resolve-divergence', [OrderController::class, 'resolveDivergence'])
        ->scopeBindings()
        ->name('orders.items.resolve-divergence');
    Route::get('movimentacoes', [StockMovementController::class, 'index'])->name('stock-movements.index');
    Route::get('movimentacoes/{movement}', [StockMovementController::class, 'show'])->name('stock-movements.show');
    Route::get('estoque/entradas/nova', [StockEntryController::class, 'create'])->name('stock-entries.create');
    Route::post('estoque/entradas', [StockEntryController::class, 'store'])->name('stock-entries.store');
    Route::get('estoque/saidas/nova', [StockExitController::class, 'create'])->name('stock-exits.create');
    Route::post('estoque/saidas', [StockExitController::class, 'store'])->name('stock-exits.store');
    Route::post('movimentacoes/{movement}/estornar', [StockMovementReversalController::class, 'store'])
        ->name('stock-movements.reverse');
});

require __DIR__.'/settings.php';
