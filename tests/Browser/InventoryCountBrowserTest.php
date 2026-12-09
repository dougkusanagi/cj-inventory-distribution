<?php

use App\Enums\StockMovementSource;
use App\Enums\StockMovementType;
use App\Enums\StockOfferType;
use App\Models\InventoryCount;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\Vite;

beforeEach(function (): void {
    config(['inertia.ssr.enabled' => false]);
    Vite::useHotFile(storage_path('framework/testing-hot-file'));
});

it('selects, counts, and confirms a stock balance, applying its adjustment', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Calça para conferir']);
    $product->update(['stock_offer_type' => StockOfferType::Replenishment]);
    $volume = $product->stockVolumes()->create(['total_quantity' => 10]);
    $size = $volume->items()->create([
        'size' => 'M',
        'sort_order' => 0,
        'is_active' => true,
        'quantity' => 10,
    ]);

    $this->actingAs($user);

    $page = visit(route('inventory.index', [], false))
        ->assertSee('Nova contagem')
        ->assertSee('Calça para conferir')
        ->click('button[aria-label="Selecionar SC-'.str_pad((string) $volume->id, 6, '0', STR_PAD_LEFT).'"]')
        ->assertScript(elementVisible('[data-testid="inventory-selection"]'))
        ->assertVisible('[data-testid="inventory-selection"]')
        ->assertSee('1 saco selecionado')
        ->type('#inventory-reason', 'Conferência guiada')
        ->press('Começar a contar');

    $page->assertSee('Conte o que está no saco');

    $count = InventoryCount::query()->sole();
    $countItem = $count->items()->sole();

    $page
        ->assertRoute('inventory.show', [$count->id])
        ->assertSee('0 de 1 sacos contados')
        ->assertSee('Conte o que está no saco')
        ->assertDisabled('Confirmar balanço')
        ->clear("#count-{$countItem->id}-0")
        ->fill("#count-{$countItem->id}-0", '8')
        ->press('Salvar e continuar')
        ->assertSee('Contagem concluída')
        ->assertSee('Diferença total: -2 peças')
        ->assertEnabled('Confirmar balanço')
        ->assertNoJavaScriptErrors();

    expect($size->fresh()->quantity)->toBe(10)
        ->and($countItem->fresh()->counted_total)->toBe(8);

    $page
        ->press('Confirmar balanço')
        ->assertVisible('[role="dialog"]')
        ->click('[role="dialog"] button:has-text("Voltar")')
        ->assertNotPresent('[role="dialog"]')
        ->assertSee('Em andamento')
        ->assertEnabled('Confirmar balanço');

    expect($count->refresh()->status)->toBe('draft');
    expect(StockMovement::query()->count())->toBe(0);
    expect($volume->refresh()->total_quantity)->toBe(10);

    $page
        ->press('Confirmar balanço')
        ->assertVisible('[role="dialog"]')
        ->click('[role="dialog"] button:has-text("Confirmar balanço")')
        ->assertSee('Confirmado');

    $movement = StockMovement::query()->sole();

    expect($count->refresh()->status)->toBe('confirmed');
    expect($count->confirmed_by)->toBe($user->id);
    expect($volume->refresh()->total_quantity)->toBe(8);
    expect($size->refresh()->quantity)->toBe(8);
    expect($countItem->refresh()->stock_movement_id)->toBe($movement->id);
    expect($movement->source)->toBe(StockMovementSource::Adjustment);
    expect($movement->type)->toBe(StockMovementType::Out);

    $page
        ->assertSee('Ver ajuste #'.$movement->id)
        ->assertNoJavaScriptErrors();
});
