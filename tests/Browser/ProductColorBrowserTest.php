<?php

use App\Models\ProductColor;
use App\Models\User;

it('creates a color through the responsive catalog editor', function (int $width) {
    $this->actingAs(User::factory()->stock()->create());
    visit(route('product-colors.index', [], false))->resize($width, 844)
        ->click('Nova cor')
        ->fill('#product-color-name', 'Azul petróleo')
        ->screenshot(filename: "cadastro-cor-$width")
        ->click('Salvar cor')
        ->assertSee('Azul petróleo')
        ->assertScript('document.documentElement.scrollWidth <= innerWidth')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: "cores-$width");

    expect(ProductColor::query()->sole()->name)->toBe('Azul petróleo');
})->with([390, 768, 1366]);
