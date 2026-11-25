<?php

use App\Enums\StockMovementSource;
use App\Enums\StockMovementType;
use App\Enums\StockOfferType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Vite;

beforeEach(function (): void {
    config(['inertia.ssr.enabled' => false]);
    Vite::useHotFile(storage_path('framework/testing-hot-file'));
});

it('redirects a guest away from the product creation form', function () {
    visit(route('products.create', [], false))
        ->assertRoute('login')
        ->assertSee('Entrar')
        ->assertNoJavaScriptErrors();
});

it('shows the grade type, commercial line, and category in product cards and table', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['name' => 'Calças']);
    $product = Product::factory()
        ->inCategory($category)
        ->slim()
        ->create(['name' => 'Produto classificado E2E']);
    $product->update(['stock_offer_type' => StockOfferType::BrokenGrade]);
    $product->stockVolumes()->create(['total_quantity' => 3]);

    $this->actingAs($user);

    visit(route('products.index', [], false))
        ->assertPresent('table[aria-label="Produtos cadastrados"]')
        ->assertSee('Grade Furada')
        ->assertSee('Linha Slim')
        ->assertSee('Calças')
        ->assertSee('3 peças')
        ->assertSee('1 saco')
        ->assertSee('3 peças em estoque físico')
        ->click('button[aria-label="Visualização em cards"]')
        ->assertSee('Grade Furada')
        ->assertSee('Slim')
        ->assertSee('Calças')
        ->assertNoJavaScriptErrors();
});

it('renders compact product cards with stock details on mobile', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['name' => 'Calças femininas']);
    $product = Product::factory()
        ->inCategory($category)
        ->slim()
        ->create([
            'name' => 'Calça em card compacto',
            'model' => '9999',
            'notes' => 'Observação curta para comparação visual.',
        ]);
    $product->addMedia(UploadedFile::fake()->image('calca-compacta.jpg', 800, 1000))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $product->update(['stock_offer_type' => StockOfferType::BrokenGrade]);
    $volume = $product->stockVolumes()->create(['total_quantity' => 24]);
    $volume->items()->createMany([
        ['size' => '36', 'sort_order' => 0, 'is_active' => true, 'quantity' => 8],
        ['size' => '38', 'sort_order' => 1, 'is_active' => true, 'quantity' => 8],
        ['size' => '40', 'sort_order' => 2, 'is_active' => true, 'quantity' => 8],
    ]);

    Product::factory()->create(['name' => 'Bermuda em card compacto']);

    $this->actingAs($user);

    visit(route('products.index', [], false))
        ->resize(390, 844)
        ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
        ->click('button[aria-label="Visualização com 2 cards por linha"]')
        ->assertPresent('[data-testid="product-cards-compact"]')
        ->assertCount('[data-testid="product-card-compact"]', 2)
        ->assertScript("(() => { const [first, second] = document.querySelectorAll('[data-testid=\"product-card-compact\"]'); return first.offsetTop === second.offsetTop && first.offsetLeft !== second.offsetLeft; })()")
        ->assertSee('Calça em card compacto')
        ->assertSee('Mod. 9999')
        ->assertSee('Grade Furada')
        ->assertSee('Slim')
        ->assertSee('Calças femininas')
        ->assertSee('24')
        ->assertSee('Disponível')
        ->assertPresent('a[aria-label="Editar Calça em card compacto"]')
        ->assertMissing('table[aria-label="Produtos cadastrados"]')
        ->assertNoJavaScriptErrors();
});

it('filters active and inactive products on desktop and resets the mobile filter to active', function () {
    Product::factory()->create(['name' => 'Produto ativo do filtro', 'is_active' => true]);
    Product::factory()->create(['name' => 'Produto inativo do filtro', 'is_active' => false]);
    $this->actingAs(User::factory()->create());

    visit(route('products.index', [], false))
        ->resize(1440, 900)
        ->assertSee('Produto ativo do filtro')
        ->assertDontSee('Produto inativo do filtro')
        ->click('#product-filter-status')
        ->click('Inativos')
        ->assertSee('Produto inativo do filtro')
        ->assertDontSee('Produto ativo do filtro')
        ->resize(390, 844)
        ->click('button[aria-label="Abrir filtros de produtos"]')
        ->click('label[for="mobile-product-filter-status-all"]')
        ->click('button[aria-label="Fechar filtros de produtos"]')
        ->assertSee('Produto ativo do filtro')
        ->assertSee('Produto inativo do filtro')
        ->click('button[aria-label="Abrir filtros de produtos"]')
        ->click('#product-filter-filter-drawer button:has-text("Limpar filtros")')
        ->click('button[aria-label="Fechar filtros de produtos"]')
        ->assertSee('Produto ativo do filtro')
        ->assertDontSee('Produto inativo do filtro')
        ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
        ->assertNoJavaScriptErrors();
});

it('renders the product card with the catalog pattern', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['name' => 'Card v3 category']);
    $product = Product::factory()
        ->inCategory($category)
        ->slim()
        ->create([
            'name' => 'Produto no card v3',
            'model' => '9999',
            'notes' => 'Observação curta para comparação visual.',
        ]);
    $product->addMedia(UploadedFile::fake()->image('v3-card.jpg', 800, 1000))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $product->addMedia(UploadedFile::fake()->image('v3-card-back.jpg', 800, 1000))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $product->update(['stock_offer_type' => StockOfferType::BrokenGrade]);
    $volume = $product->stockVolumes()->create(['total_quantity' => 24]);
    $volume->items()->createMany([
        ['size' => '36', 'sort_order' => 0, 'is_active' => true, 'quantity' => 8],
        ['size' => '38', 'sort_order' => 1, 'is_active' => true, 'quantity' => 8],
        ['size' => '40', 'sort_order' => 2, 'is_active' => true, 'quantity' => 8],
    ]);

    $this->actingAs($user);

    visit(route('products.index', [], false))
        ->resize(390, 844)
        ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
        ->assertPresent('[data-testid="product-cards"]')
        ->assertPresent('[data-testid="product-card-v3"]')
        ->assertScript('document.querySelector(\'[data-testid="product-card-v3"]\').getBoundingClientRect().height < 950')
        ->assertSee('Produto no card v3')
        ->assertSee('Mod. 9999')
        ->assertSee('Grade Furada')
        ->assertSee('Slim')
        ->assertSee('Card v3 category')
        ->assertSee('24')
        ->assertSee('Disponível')
        ->assertDontSee('Estoque físico')
        ->click('button[aria-label="Próxima imagem de Produto no card v3"]')
        ->assertAttribute('[role="group"][aria-label^="Imagem "]', 'aria-label', 'Imagem 2 de 2')
        ->assertPresent('button[aria-label="Ver observação de Produto no card v3"]')
        ->click('button[aria-label="Ver observação de Produto no card v3"]')
        ->assertVisible('[data-slot="popover-content"]')
        ->assertSee('Observação curta para comparação visual.')
        ->assertMissing('[data-slot="drawer-overlay"]')
        ->click('button[aria-label="Ver observação de Produto no card v3"]')
        ->assertMissing('[data-slot="popover-content"]')
        ->assertSee('Mais')
        ->assertPresent('button[aria-label="Ver mais informações de Produto no card v3"]')
        ->assertMissing('[data-testid="product-card-v3-details"]')
        ->assertPresent('a[aria-label="Editar Produto no card v3"]')
        ->click('button[aria-label="Ver mais informações de Produto no card v3"]')
        ->assertDontSee('Quantidade por tamanho')
        ->assertSee('Sacos em estoque')
        ->assertSee('Ver histórico de movimentações')
        ->assertSee('Estoque físico')
        ->assertPresent('button[aria-label="Excluir Produto no card v3"]')
        ->assertVisible('[data-slot="drawer-content"]')
        ->assertPresent('[data-testid="product-card-v3"]')
        ->assertMissing('table[aria-label="Produtos cadastrados"]')
        ->assertNoJavaScriptErrors();
});

it('collapses product filters into a mobile drawer', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['name' => 'Categoria filtrada']);
    $otherCategory = Category::factory()->create(['name' => 'Outra categoria']);
    $matchingProduct = Product::factory()
        ->inCategory($category)
        ->create(['name' => 'Produto filtrado no mobile']);
    $otherProduct = Product::factory()
        ->inCategory($otherCategory)
        ->create(['name' => 'Produto fora do filtro mobile']);

    $this->actingAs($user);

    visit(route('products.index', [], false))
        ->resize(390, 844)
        ->assertPresent('[data-testid="product-filter-filters"]')
        ->assertScript('document.querySelector(\'[data-testid="product-filter-filters"]\').getBoundingClientRect().height < 140')
        ->click('button[aria-label="Abrir filtros de produtos"]')
        ->assertVisible('[data-slot="drawer-content"]')
        ->assertSee('Filtrar produtos')
        ->assertPresent('#mobile-product-filter-category')
        ->click('#mobile-product-filter-category')
        ->click('[role="option"]:has-text("Categoria filtrada")')
        ->click('Ver 1 resultado')
        ->assertSee($matchingProduct->name)
        ->assertDontSee($otherProduct->name)
        ->assertNoJavaScriptErrors();
});

it('uses only product cards on mobile', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Produto em card no mobile',
    ]);

    $this->actingAs($user);

    visit(route('products.index', [], false))
        ->resize(390, 844)
        ->assertPresent('[data-testid="product-cards"]')
        ->assertPresent('[data-testid="product-card-v3"]')
        ->assertSee($product->name)
        ->assertMissing('table[aria-label="Produtos cadastrados"]')
        ->assertMissing('button[aria-label="Visualização em tabela"]')
        ->assertPresent('button[aria-label="Visualização em cards"]')
        ->assertPresent('button[aria-label="Visualização com 2 cards por linha"]')
        ->assertNoJavaScriptErrors();
});

it('shows two product cards per row and remembers the chosen view', function () {
    $user = User::factory()->create();
    Product::factory()->count(3)->create();

    $this->actingAs($user);

    $page = visit(route('products.index', [], false))
        ->resize(390, 844)
        ->click('button[aria-label="Visualização com 2 cards por linha"]')
        ->assertPresent('[data-testid="product-cards-compact"]')
        ->assertMissing('[data-testid="product-card-v3"]')
        ->assertScript("(() => { const cards = [...document.querySelectorAll('[data-testid=\"product-card-compact\"]')]; return cards.length === 3 && Math.round(cards[0].getBoundingClientRect().top) === Math.round(cards[1].getBoundingClientRect().top) && cards[2].getBoundingClientRect().top > cards[0].getBoundingClientRect().top; })()")
        ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth');

    $page->navigate(route('products.index', [], false))
        ->assertPresent('[data-testid="product-cards-compact"]')
        ->resize(1280, 900)
        ->assertMissing('[data-testid="product-card-compact"]')
        ->assertMissing('button[aria-label="Visualização com 2 cards por linha"]')
        ->assertPresent('[data-testid="product-card-v3"]')
        ->assertNoJavaScriptErrors();
});

it('creates a grade nova product with only the sack and piece totals', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $page = visit(route('products.create', [], false))
        ->type('#product-name', 'Calça grade nova E2E')
        ->click('#product-tab-stock')
        ->type('#stock-totals-bag-count', '2')
        ->type('#stock-totals-piece-count', '25')
        ->assertSee('25 peças em 2 sacos');

    $page->submit();

    $page
        ->assertRoute('products.index')
        ->assertSee('Calça grade nova E2E')
        ->assertSee('Produto cadastrado.')
        ->assertNoJavaScriptErrors();

    $offer = Product::query()->with('stockVolumes.items')->sole();

    expect($offer->stock_offer_type)->toBe(StockOfferType::NewGrade)
        ->and($offer->stockVolumes->pluck('total_quantity')->sort()->values()->all())->toBe([12, 13])
        ->and($offer->stockVolumes->flatMap->items)->toBeEmpty();
});

it('opens a product image gallery and changes the selected image', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Produto com galeria E2E',
    ]);
    $product->addMedia(UploadedFile::fake()->image('gallery-one.jpg', 800, 1000))
        ->toMediaCollection(Product::MEDIA_COLLECTION);
    $product->addMedia(UploadedFile::fake()->image('gallery-two.jpg', 800, 1000))
        ->toMediaCollection(Product::MEDIA_COLLECTION);

    $this->actingAs($user);

    $page = visit(route('products.index', [], false))
        ->resize(390, 844)
        ->assertSee('Produto com galeria E2E')
        ->assertPresent('[data-testid="abrir-galeria-produto-'.$product->id.'"]')
        ->click('[data-testid="abrir-galeria-produto-'.$product->id.'"]')
        ->assertPresent('[data-testid="galeria-produto-'.$product->id.'"]')
        ->assertPresent('#galeria-zoom-'.$product->id)
        ->assertValue('#galeria-zoom-'.$product->id, '1');

    $page->script('() => { const input = document.querySelector(\'#galeria-zoom-'.$product->id.'\'); const setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, \'value\').set; setter.call(input, \'2\'); input.dispatchEvent(new Event(\'input\', { bubbles: true })); input.dispatchEvent(new Event(\'change\', { bubbles: true })); }');

    $page
        ->assertSee('1 de 2')
        ->assertSee('200%')
        ->click('[data-testid="galeria-produto-'.$product->id.'"] button[aria-label="Próxima imagem de Produto com galeria E2E"]')
        ->assertSee('2 de 2')
        ->assertSee('100%')
        ->click(
            'button[aria-label="Ver imagem 1 de Produto com galeria E2E"]:visible',
        )
        ->assertSee('1 de 2')
        ->click('[data-testid="galeria-produto-'.$product->id.'"] > button')
        ->click('[data-testid="abrir-galeria-produto-'.$product->id.'"]')
        ->assertPresent('[data-testid="galeria-produto-'.$product->id.'"]')
        ->assertNoJavaScriptErrors();
});

it('requires confirmation before deleting a product', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Produto para excluir E2E']);

    $this->actingAs($user);

    visit(route('products.index', [], false))
        ->click('button[aria-label="Excluir Produto para excluir E2E"]')
        ->assertSee('Excluir produto?')
        ->assertSee('Produto para excluir E2E')
        ->assertSee('Excluir produto')
        ->assertSee('Cancelar')
        ->assertNoJavaScriptErrors();

    $this->assertModelExists($product);
});

it('renders the product creation form for an authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    visit(route('products.create', [], false))
        ->assertRoute('products.create')
        ->assertSee('Cadastrar produto')
        ->assertPresent('#product-name')
        ->assertPresent('#product-cover')
        ->click('#product-tab-photos')
        ->assertSee('Galeria de fotos')
        ->click('#product-tab-stock')
        ->assertSee('Estoque organizado por sacos')
        ->assertDontSee('O estoque é organizado por saco')
        ->assertSee('Distribuição em sacos.')
        ->assertSee('Grade completa.')
        ->assertSee('Grade incompleta.')
        ->assertDontSee('Mostrar oferta no catálogo')
        ->assertDontSee('Oferta de estoque ativa')
        ->assertScript("document.querySelector('label[for^=\"stock-offer-type-\"]').getAttribute('for') === 'stock-offer-type-new_grade'")
        ->assertAttribute('#stock-offer-type-new_grade', 'aria-checked', 'true')
        ->assertPresent('#stock-totals-bag-count')
        ->assertPresent('#stock-totals-piece-count')
        ->assertMissing('#stock-size-preset-numeric-female')
        ->click('#stock-offer-type-broken_grade')
        ->assertAttribute(
            '#stock-size-preset-numeric-female',
            'aria-checked',
            'true',
        )
        ->press('Adicionar saco')
        ->assertPresent('#volume-0-active-0')
        ->assertNoJavaScriptErrors();
});

it('creates a product without a stock offer from the form', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $page = visit(route('products.create', [], false))
        ->type('#product-name', 'Blusa básica E2E')
        ->type('#product-model', 'MOD-E2E-001')
        ->type('#product-notes', 'Produto criado pelo fluxo principal.');

    $page
        ->submit()
        ->assertRoute('products.index')
        ->assertSee('Produto cadastrado.')
        ->assertSee('Blusa básica E2E');

    $product = Product::query()->with('stockVolumes')->sole();

    $page
        ->assertSee($product->code)
        ->assertSee('Sem estoque')
        ->assertNoJavaScriptErrors();

    $this->assertModelExists($product);
    expect($product->code)->toBe('CJ-'.str_pad((string) $product->id, 6, '0', STR_PAD_LEFT));
    expect($product->model)->toBe('MOD-E2E-001');
    expect($product->notes)->toBe('Produto criado pelo fluxo principal.');
    expect($product->stockVolumes)->toBeEmpty();
});

it('keeps a stock quantity when disabling a size is cancelled', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $page = visit(route('products.create', [], false))
        ->type('#product-name', 'Blusa com grade E2E')
        ->click('#product-tab-stock')
        ->click('#stock-offer-type-broken_grade')
        ->press('Adicionar saco')
        ->click('#stock-size-preset-letters')
        ->click('#volume-0-active-2')
        ->type('#volume-0-quantity-2', '7')
        ->assertAttribute('#stock-size-preset-letters', 'aria-checked', 'true')
        ->assertAttribute('#volume-0-active-2', 'aria-checked', 'true')
        ->assertValue('#volume-0-quantity-2', '7')
        ->assertValue('#volume-total-0', '7')
        ->assertAttribute('#volume-total-0', 'aria-readonly', 'true')
        ->assertPresent('button[aria-label="Mais ações para o Saco 1"]');

    $page
        ->click('#volume-0-active-2')
        ->assertVisible('[role="dialog"]')
        ->click('[role="dialog"] button:has-text("Voltar")')
        ->assertAttribute('#volume-0-active-2', 'aria-checked', 'true')
        ->assertValue('#volume-0-quantity-2', '7');

    $page->submit();

    $page
        ->assertRoute('products.index')
        ->assertSee('Blusa com grade E2E')
        ->assertSee('Grade Furada')
        ->assertSee('7 peças')
        ->assertSee('1 saco')
        ->assertSee('Produto cadastrado.')
        ->assertNoJavaScriptErrors();

    $product = Product::query()->with('stockVolumes.items')->sole();

    $this->assertModelExists($product);
    expect($product->stockVolumes)->not->toBeEmpty();
    expect($product->stock_offer_type)->toBe(StockOfferType::BrokenGrade);
    expect($product->stockVolumes->sum('total_quantity'))->toBe(7);
    expect($product->stockVolumes)->toHaveCount(1);

    $medium = $product->stockVolumes->sole()->items->firstWhere('size', 'M');

    expect($medium)->not->toBeNull();
    expect($medium->is_active)->toBeTrue();
    expect($medium->quantity)->toBe(7);
});

it('edits product details while keeping existing stock read only', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create([
        'name' => 'Produto antigo E2E',
        'model' => 'MODELO-ANTIGO',
    ]);
    $originalCode = $product->code;
    $product->update(['stock_offer_type' => StockOfferType::NewGrade]);
    $volume = $product->stockVolumes()->create([
        'sort_order' => 0,
        'total_quantity' => 4,
    ]);
    $volume->items()->createMany([
        ['size' => 'PP', 'sort_order' => 0, 'is_active' => false, 'quantity' => null],
        ['size' => 'P', 'sort_order' => 1, 'is_active' => false, 'quantity' => null],
        ['size' => 'M', 'sort_order' => 2, 'is_active' => true, 'quantity' => 4],
        ['size' => 'G', 'sort_order' => 3, 'is_active' => false, 'quantity' => null],
        ['size' => 'GG', 'sort_order' => 4, 'is_active' => false, 'quantity' => null],
    ]);

    $this->actingAs($user);

    visit(route('products.edit', [$product->id], false))
        ->assertRoute('products.edit', [$product->id])
        ->assertValue('#product-name', 'Produto antigo E2E')
        ->assertValue('#product-model', 'MODELO-ANTIGO')
        ->assertSee($product->code)
        ->click('#product-tab-stock')
        ->assertSee('Estoque do produto')
        ->assertSee('4 peças')
        ->assertSee('Disponível')
        ->assertSee('Entrada')
        ->assertSee('Saída')
        ->assertDontSee('Adicionar saco')
        ->click('#product-tab-details')
        ->type('#product-name', 'Produto atualizado E2E')
        ->submit()
        ->assertRoute('products.index')
        ->assertSee('Produto atualizado E2E')
        ->assertSee('Oculto para lojistas')
        ->assertSee('4 peças em estoque físico')
        ->assertSee('Produto atualizado.')
        ->assertNoJavaScriptErrors();

    $product->refresh()->load('stockVolumes.items');

    expect($product->code)->toBe($originalCode);
    expect($product->name)->toBe('Produto atualizado E2E');
    expect($product->stockVolumes)->not->toBeEmpty();
    expect($product->stock_offer_type)->toBe(StockOfferType::NewGrade);
    expect($product->stockVolumes->sum('total_quantity'))->toBe(4);
    expect($product->stockVolumes)->toHaveCount(1);
});

it('saves a product recount and records its stock adjustment', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Produto com tamanho editável E2E']);
    $product->update(['stock_offer_type' => StockOfferType::NewGrade]);
    $volume = $product->stockVolumes()->create([
        'sort_order' => 0,
        'total_quantity' => 4,
    ]);
    $item = $volume->items()->create([
        'size' => 'M',
        'sort_order' => 0,
        'is_active' => true,
        'quantity' => 4,
    ]);

    $this->actingAs($user);

    $page = visit(route('products.edit', [$product->id], false))
        ->click('#product-tab-stock')
        ->assertSee('Saco 1')
        ->assertSee('4 peças')
        ->assertSee('Disponível')
        ->assertMissing('#volume-0-quantity-0')
        ->click('[data-testid="stock-more-actions"]')
        ->click('[role="menuitem"]:has-text("Corrigir contagem")')
        ->assertVisible('[data-testid="stock-adjustment-drawer"]');

    $selector = 'button[aria-label="Selecionar SC-'.str_pad((string) $volume->id, 6, '0', STR_PAD_LEFT).'"]';
    $page->page()->locator($selector)->click(['timeout' => 10000]);
    $page->assertScript('document.activeElement?.getAttribute("aria-label") === '.json_encode('Selecionar SC-'.str_pad((string) $volume->id, 6, '0', STR_PAD_LEFT)))
        ->assertPresent('#recount-'.$volume->id.'-0')
        ->assertValue('#recount-'.$volume->id.'-0', '4')
        ->clear('#recount-'.$volume->id.'-0')
        ->fill('#recount-'.$volume->id.'-0', '3')
        ->assertValue('#recount-'.$volume->id.'-total', '3')
        ->click('#recount-reason')
        ->click('[role="option"]:has-text("Balanço ou inventário")')
        ->press('Confirmar correções')
        ->assertRoute('products.edit', [$product->id])
        ->assertSee('3 peças')
        ->assertSee('Disponível')
        ->assertSee('Correção de estoque registrada.')
        ->assertNoJavaScriptErrors();

    $movement = StockMovement::query()->sole();
    $movementItem = $movement->items()->sole();

    expect($item->fresh()->quantity)->toBe(3);
    expect($volume->fresh()->total_quantity)->toBe(3);
    expect($movement->source)->toBe(StockMovementSource::Adjustment);
    expect($movement->type)->toBe(StockMovementType::Out);
    expect($movement->reason)->toBe('Balanço ou inventário');
    expect($movementItem->previous_state['total_quantity'])->toBe(4);
    expect($movementItem->resulting_state['total_quantity'])->toBe(3);
});

it('keeps zero stock history read only in the product form', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Produto sem saldo E2E']);
    $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
    $volume = $product->stockVolumes()->create([
        'sort_order' => 0,
        'total_quantity' => 0,
    ]);
    $volume->items()->create([
        'size' => 'M',
        'sort_order' => 0,
        'is_active' => false,
        'quantity' => null,
    ]);

    $this->actingAs($user);

    visit(route('products.edit', [$product->id], false))
        ->click('#product-tab-stock')
        ->assertSee('0 peças')
        ->assertSee('Disponível')
        ->assertSee('Entrada')
        ->assertSee('Saída')
        ->assertMissing('[data-testid="end-current-stock"]')
        ->assertNoJavaScriptErrors();
});

it('rejects an invalid image without adding it to the form', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    visit(route('products.create', [], false))
        ->click('#product-tab-photos')
        ->attach('#product-images-gallery', base_path('README.md'))
        ->assertSee('README.md: use JPG, PNG, WebP, HEIC ou HEIF.')
        ->assertSee('0/5')
        ->assertNotPresent('Cortar e usar foto')
        ->assertNoJavaScriptErrors();

    expect(Product::query()->count())->toBe(0);
});

it('crops a gallery image before adding it to the product form', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    visit(route('products.create', [], false))
        ->type('#product-name', 'Produto com foto E2E')
        ->attach('#product-images-gallery', base_path('public/apple-touch-icon.png'))
        ->assertEnabled('Cortar e usar foto')
        ->press('Cortar e usar foto')
        ->click('#product-tab-stock')
        ->click('#product-tab-photos')
        ->assertSee('1/5')
        ->assertSee('Capa')
        ->click('#product-tab-details')
        ->assertPresent('#product-cover-image')
        ->assertNoJavaScriptErrors();

    expect(Product::query()->count())->toBe(0);
});

it('asks for confirmation before removing a product photo', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    visit(route('products.create', [], false))
        ->click('#product-tab-photos')
        ->attach('#product-images-gallery', base_path('public/apple-touch-icon.png'))
        ->press('Cortar e usar foto')
        ->click('[aria-label="Remover a foto 1"]')
        ->assertSee('Remover foto?')
        ->assertSee('A foto será descartada do formulário.')
        ->assertSee('Cancelar')
        ->assertSee('Remover foto')
        ->assertNoJavaScriptErrors();
});

it('keeps the product form usable on a narrow mobile viewport', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    visit(route('products.create', [], false))
        ->resize(390, 844)
        ->assertRoute('products.create')
        ->assertPresent('#product-name')
        ->assertVisible('#product-tab-details')
        ->assertVisible('#product-tab-photos')
        ->assertVisible('#product-tab-stock')
        ->assertVisible('button[type="submit"]')
        ->assertScript("(() => { const modelInput = document.querySelector('#product-model'); const categoryLabel = document.querySelector('label[for=\"product-category\"]'); const categoryInput = document.querySelector('#product-category'); const washLabel = document.querySelector('label[for=\"product-wash-type\"]'); const washInput = document.querySelector('#product-wash-type'); const lineLabel = [...document.querySelectorAll('legend')].find((element) => element.textContent?.trim() === 'Linha comercial'); const lineInput = document.querySelector('[aria-label=\"Linha comercial\"]'); if (!modelInput || !categoryLabel || !categoryInput || !washLabel || !washInput || !lineLabel || !lineInput) { return false; } const closeTo = (value, expected) => Math.abs(value - expected) <= 1; return closeTo(categoryLabel.getBoundingClientRect().top - modelInput.getBoundingClientRect().bottom, 20) && closeTo(washLabel.getBoundingClientRect().top - categoryInput.getBoundingClientRect().bottom, 20) && closeTo(washInput.getBoundingClientRect().top - washLabel.getBoundingClientRect().bottom, 8) && closeTo(lineLabel.getBoundingClientRect().top - washInput.getBoundingClientRect().bottom, 20) && closeTo(categoryInput.getBoundingClientRect().top - categoryLabel.getBoundingClientRect().bottom, 8) && closeTo(lineInput.getBoundingClientRect().top - lineLabel.getBoundingClientRect().bottom, 8); })()")
        ->type('#product-name', 'Produto mobile')
        ->click('#product-tab-stock')
        ->assertSee('Tipo de Grade')
        ->assertSee('Nova')
        ->assertSee('Furada')
        ->click('#stock-offer-type-broken_grade')
        ->assertScript("(() => { const cards = [...document.querySelectorAll('label[for^=\"stock-offer-type-\"]')]; return cards.length === 3 && new Set(cards.map((card) => Math.round(card.getBoundingClientRect().top))).size === 1; })()")
        ->assertScript("(() => { const cards = [...document.querySelectorAll('label[for^=\"stock-offer-type-\"]')]; return cards.every((card) => { const radio = card.querySelector('[role=\"radio\"]'); const content = card.querySelector('span.grid'); if (!radio || !content) { return false; } const cardRect = card.getBoundingClientRect(); const radioRect = radio.getBoundingClientRect(); const contentRect = content.getBoundingClientRect(); const paddingLeft = Number.parseFloat(getComputedStyle(card).paddingLeft); return Math.abs((radioRect.left + radioRect.width / 2) - (cardRect.left + cardRect.width / 2)) <= 1 && contentRect.top >= radioRect.bottom && Math.abs(contentRect.left - (cardRect.left + paddingLeft)) <= 1 && getComputedStyle(content).textAlign === 'left'; }); })()")
        ->press('Adicionar saco')
        ->type('#volume-total-0', '9')
        ->assertAttribute('#volume-total-0', 'type', 'number')
        ->assertScript("(() => { const controls = ['Mover Saco 1 para cima', 'Mover Saco 1 para baixo', 'Mais ações para o Saco 1'].map((label) => document.querySelector('button[aria-label=\"' + label + '\"]')); return controls.every((control) => control && control.getBoundingClientRect().width >= 36 && control.getBoundingClientRect().height >= 36); })()")
        ->assertScript('document.querySelector("#volume-total-0").closest("[data-slot=card]").parentElement.closest("[data-slot=card]") === null')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->click('#product-tab-details')
        ->assertValue('#product-name', 'Produto mobile')
        ->click('#product-tab-stock')
        ->assertValue('#volume-total-0', '9')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->assertNoJavaScriptErrors();
});

it('filters physical stock with desktop select and mobile radio cards', function () {
    Product::factory()->create(['name' => 'Produto sem estoque E2E']);
    $product = Product::factory()->create(['name' => 'Produto com estoque E2E']);
    $product->update(['stock_offer_type' => StockOfferType::NewGrade]);
    $product->stockVolumes()->create(['total_quantity' => 5]);
    $this->actingAs(User::factory()->create());

    visit(route('products.index', [], false))
        ->resize(1440, 900)
        ->click('#product-filter-stock')
        ->click('[role="option"]:has-text("Com estoque")')
        ->assertSee('Produto com estoque E2E')
        ->assertDontSee('Produto sem estoque E2E')
        ->resize(390, 844)
        ->click('button[aria-label="Abrir filtros de produtos"]')
        ->click('label[for="mobile-product-filter-stock-without"]')
        ->click('button[aria-label="Fechar filtros de produtos"]')
        ->assertSee('Produto sem estoque E2E')
        ->assertDontSee('Produto com estoque E2E')
        ->click('button[aria-label="Abrir filtros de produtos"]')
        ->click('label[for="mobile-product-filter-stock-all"]')
        ->click('button[aria-label="Fechar filtros de produtos"]')
        ->assertSee('Produto sem estoque E2E')
        ->assertSee('Produto com estoque E2E')
        ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
        ->assertNoJavaScriptErrors();
});

it('changes products per page and keeps the selection when filtering', function () {
    Product::factory()->count(25)->create();
    $this->actingAs(User::factory()->create());

    visit(route('products.index', [], false))
        ->assertSee('12 de 25 produtos')
        ->click('button[aria-label="Produtos por página"]')
        ->click('[role="option"]:has-text("24 produtos")')
        ->assertSee('24 de 25 produtos')
        ->click('#product-filter-stock')
        ->click('[role="option"]:has-text("Sem estoque")')
        ->assertSee('24 de 25 produtos')
        ->click('button[aria-label="Produtos por página"]')
        ->click('[role="option"]:has-text("100 produtos")')
        ->assertSee('25 de 25 produtos')
        ->assertNoJavaScriptErrors();
});

it('removes a product from the card actions after confirmation', function (bool $compact) {
    $product = Product::factory()->create(['name' => 'Produto removido pelo card']);
    $this->actingAs(User::factory()->create());
    $page = visit(route('products.index', [], false))->resize($compact ? 390 : 1440, 900);
    $page->click($compact ? 'button[aria-label="Visualização com 2 cards por linha"]' : 'button[aria-label="Visualização em cards"]');

    $page
        ->screenshot(fullPage: false, filename: $compact ? 'produtos-cards-390' : 'produtos-cards-1440')
        ->click('button[aria-label="Ver mais informações de Produto removido pelo card"]')
        ->click('button[aria-label="Excluir Produto removido pelo card"]')
        ->assertSee('Excluir produto?')
        ->press('Cancelar')
        ->assertNotPresent('[role="dialog"][data-state="closed"]')
        ->assertVisible('button[aria-label="Excluir Produto removido pelo card"]')
        ->click('button[aria-label="Excluir Produto removido pelo card"]')
        ->click('button:has-text("Excluir produto"):not([aria-label])')
        ->assertSee('Produto excluído.')
        ->assertDontSee($product->name)
        ->assertNoJavaScriptErrors();

    $this->assertSoftDeleted('products', ['id' => $product->id]);
})->with(['desktop cards' => false, 'mobile compact cards' => true]);

it('labels inactive products in normal and compact cards', function (bool $compact) {
    $product = Product::factory()->create(['name' => 'Produto inativo com badge', 'is_active' => false]);
    $this->actingAs(User::factory()->create());

    visit(route('products.index', ['status' => 'all'], false))
        ->resize($compact ? 390 : 1440, 900)
        ->click($compact ? 'button[aria-label="Visualização com 2 cards por linha"]' : 'button[aria-label="Visualização em cards"]')
        ->assertSee($product->name)
        ->assertVisible('article[aria-label="Produto inativo com badge"] [data-slot="badge"]:has-text("Inativo")')
        ->assertNoJavaScriptErrors();
})->with(['desktop cards' => false, 'mobile compact cards' => true]);

it('keeps mobile filter radio labels on one line at 360 pixels', function () {
    $this->actingAs(User::factory()->create());

    visit(route('products.index', [], false))
        ->resize(360, 800)
        ->click('button[aria-label="Abrir filtros de produtos"]')
        ->assertVisible('label[for="mobile-product-filter-stock-with"]')
        ->assertScript("Array.from(document.querySelectorAll('[data-slot=radio-card]')).every((card) => { const label = card.querySelector(':scope > span:last-of-type'); return label && label.getBoundingClientRect().height <= parseFloat(getComputedStyle(label).lineHeight) + 1 && label.scrollWidth <= card.clientWidth; })")
        ->assertNoJavaScriptErrors();
});
