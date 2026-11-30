<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

it('activates a seller and reaches the protected catalog from her store', function (int $width, int $height) {
    $store = Store::factory()->create(['name' => 'Loja Centro · Crônicas Jeans']);
    $token = Str::random(64);
    $seller = User::factory()->create([
        'role' => UserRole::Store,
        'email' => null,
        'whatsapp' => '5521999999999',
        'store_id' => $store->id,
        'store_invite_hash' => hash('sha256', $token),
    ]);
    $path = URL::temporarySignedRoute('store-account.invite', now()->addDay(), [
        'user' => $seller->id,
        'token' => $token,
    ], absolute: false);

    $page = visit(route('home', [], false))->resize($width, $height);
    $page->assertSee('E-mail ou WhatsApp')->screenshot(filename: "acesso-loja-login-{$width}");
    $page->navigate($path)
        ->assertSee('Convite da sua loja')
        ->screenshot(filename: "acesso-loja-convite-{$width}")
        ->type('#password', 'senha-do-piloto')
        ->type('#password_confirmation', 'senha-do-piloto')
        ->click('Aceitar convite')
        ->assertSee($store->name)
        ->assertSee('Pedidos da loja')
        ->assertDontSee('Usuários')
        ->assertDontSee('Painel')
        ->assertSee('Sua loja ainda não tem pedidos registrados.')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: "acesso-loja-historico-{$width}")
        ->click('Catálogo')
        ->assertSee('Reabasteça sua loja')
        ->assertSee('Minha loja')
        ->screenshot(filename: "acesso-loja-catalogo-{$width}");
})->with([
    'celular' => [390, 844],
    'desktop' => [1366, 900],
]);

it('lets an administrator create a seller and prepare the WhatsApp invite', function (int $width, int $height) {
    Store::factory()->create(['name' => 'Loja Centro']);
    $this->actingAs(User::factory()->admin()->create());

    visit(route('users.index', [], false))->resize($width, $height)
        ->press('Novo usuário')
        ->fill('#account-name', 'Vendedora do piloto')
        ->click('[data-testid="user-account-drawer"] label:has-text("Loja")')
        ->fill('#account-whatsapp', '(21) 99999-9999')
        ->click('#account-store')
        ->click('[role="option"]:has-text("Loja Centro")')
        ->screenshot(filename: "acesso-loja-cadastro-{$width}")
        ->press('Criar conta')
        ->assertMissing('[data-testid="user-account-drawer"]')
        ->click('button[aria-label="Gerar convite para Vendedora do piloto"]')
        ->assertPresent('a[href^="https://wa.me/5521999999999"]')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: "acesso-loja-envio-{$width}");
})->with([
    'celular' => [390, 844],
    'desktop' => [1366, 900],
]);

it('lets the store confirm a delivery and report a missing sack', function (int $width, int $height) {
    $store = Store::factory()->create(['name' => 'Loja Centro · Crônicas Jeans']);
    $seller = User::factory()->create(['role' => UserRole::Store, 'store_id' => $store->id]);
    $order = Order::factory()->create([
        'store_id' => $store->id,
        'store_name' => $store->name,
        'status' => OrderStatus::Completed,
        'completed_at' => now(),
    ]);
    $items = collect(['SC-000101', 'SC-000102'])->map(fn (string $code) => OrderItem::factory()->create([
        'order_id' => $order->id,
        'volume_code_snapshot' => $code,
        'product_name_snapshot' => 'Calça Pantalona Cintura Altíssima com Pregas Duplas',
    ]));
    $this->actingAs($seller);

    visit(route('store-account.show', [], false))->resize($width, $height)
        ->assertSee('Confirme o que chegou')
        ->assertSee('Confirmar que tudo chegou')
        ->click('[aria-label="Saco SC-000102 chegou"]')
        ->assertSee('Confirmar com 1 saco faltando')
        ->fill("#receipt-note-{$order->code}", 'Veio só um saco na remessa.')
        ->screenshot(filename: "recebimento-loja-faltando-{$width}")
        ->press('Confirmar com 1 saco faltando')
        ->assertSee('Recebido com 1 saco faltando')
        ->assertSee('Faltou: SC-000102')
        ->assertDontSee('Confirme o que chegou')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: "recebimento-loja-confirmado-{$width}");

    expect($items[1]->refresh()->missing_at_receipt)->toBeTrue()
        ->and($items[0]->refresh()->missing_at_receipt)->toBeFalse();
})->with([
    'celular' => [390, 844],
    'desktop' => [1366, 900],
]);
