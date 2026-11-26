<?php

use App\Models\ProductColor;
use App\Models\User;
use App\Models\WashType;

it('registers a color and wash combination through the drawer', function (int $width) {
    ProductColor::factory()->create(['name' => 'Azul petróleo']);
    WashType::factory()->create(['name' => 'Stone']);
    $this->actingAs(User::factory()->stock()->create());

    visit(route('product-appearances.index', [], false))->resize($width, 844)
        ->click('Nova aparência')
        ->click('#product_color_id')
        ->click('[cmdk-item]:has-text("Azul petróleo")')
        ->click('#wash_type_id')
        ->click('[cmdk-item]:has-text("Stone")')
        ->fill('#appearance-code', 'azs')
        ->screenshot(filename: "cadastro-aparencia-$width")
        ->click('Salvar aparência')
        ->assertSee('Azul petróleo · Stone')
        ->assertSee('AZS')
        ->assertNoJavaScriptErrors()
        ->assertScript('document.documentElement.scrollWidth <= innerWidth')
        ->screenshot(filename: "aparencias-$width");
})->with([390, 768, 1366]);
