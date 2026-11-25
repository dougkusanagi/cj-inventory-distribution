<?php

use App\Enums\StockOfferType;
use App\Enums\UserRole;
use App\Models\CatalogSetting;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockOfferVolume;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;

it('requires authentication to browse the catalog or reserve stock', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
    $this->get(route('catalog'))->assertRedirect(route('login'));
    $this->postJson(route('catalog-orders.store'))->assertUnauthorized();
    $this->assertDatabaseEmpty('orders');
});

it('provisions a seller without email and accepts only the latest invite once', function () {
    $store = Store::factory()->create();
    $this->actingAs(User::factory()->create())->post(route('users.store'), [
        'name' => 'Vendedora Centro',
        'role' => UserRole::Store->value,
        'store_id' => $store->id,
        'whatsapp' => '+55 (21) 99999-9999',
    ])->assertRedirect(route('users.index'))->assertSessionHasNoErrors();

    $seller = User::query()->where('whatsapp', '5521999999999')->sole();
    expect($seller->email)->toBeNull();

    $issue = function () use ($seller): string {
        $this->post(route('users.access-link', $seller))->assertInertiaFlash('storeInvite');
        $url = data_get(session('inertia.flash_data'), 'storeInvite');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        return substr($query['text'], strpos($query['text'], 'http'));
    };
    $old = $issue();
    $current = $issue();

    Auth::logout();
    $this->get($old)->assertGone();
    $this->get($current)->assertInertia(fn (Assert $page) => $page->component('auth/store-invite'));
    $this->post($current, ['password' => 'senha-segura', 'password_confirmation' => 'errada'])->assertInvalid('password');
    $credentials = ['password' => 'senha-segura', 'password_confirmation' => 'senha-segura'];
    $this->post($current, $credentials)->assertRedirect(route('store-account.show'));
    $this->assertAuthenticatedAs($seller);

    $this->post(route('logout'));
    $this->post($current, $credentials)->assertGone();
    $this->post(route('login.store'), [
        'email' => '(21) 99999-9999',
        'password' => 'senha-segura',
        'remember' => true,
    ])->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($seller);
    expect($seller->refresh()->remember_token)->toBeNull();
});

it('takes order identity from the seller and isolates the store order history', function () {
    $store = Store::factory()->create();
    $otherStore = Store::factory()->create();
    $seller = User::factory()->create([
        'role' => UserRole::Store,
        'email' => null,
        'store_id' => $store->id,
        'whatsapp' => '5521999999999',
    ]);
    Order::factory()->create(['store_id' => $otherStore->id]);
    CatalogSetting::factory()->create();
    $product = Product::factory()->create(['stock_offer_type' => StockOfferType::Replenishment]);
    $volume = StockOfferVolume::factory()->for($product)->withTotal(8)->create();

    $this->actingAs($seller)->from(route('home'))->post(route('catalog-orders.store'), [
        'store_name' => $otherStore->name,
        'requester_name' => 'Outra pessoa',
        'whatsapp' => '5511988888888',
        'volume_ids' => [$volume->id],
        'idempotency_key' => 'seller-checkout',
    ])->assertRedirect(route('home'))->assertSessionHasNoErrors();

    $order = Order::query()->where('store_id', $store->id)->sole();
    expect($order->store_name)->toBe($store->name)
        ->and($order->requester_name)->toBe($seller->name)
        ->and($order->whatsapp)->toBe($seller->whatsapp)
        ->and($volume->refresh()->current_order_id)->toBe($order->id);
    $this->get(route('store-account.show'))->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 1)
        ->where('orders.data.0.code', $order->code));
    $this->get(route('dashboard'))->assertForbidden();
    $this->get(route('profile.edit'))->assertForbidden();

    $store->update(['is_active' => false]);
    $this->get(route('home'))->assertForbidden();
    $this->assertGuest();
});
