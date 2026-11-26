<?php

use App\Support\ProductSizeSkuCode;

it('maps sizes defined by the SKU standard', function (string $size, ?string $code) {
    expect(ProductSizeSkuCode::forSize($size))->toBe($code);
})->with([
    ['34', '34'], ['60', '60'], [' 38 ', '38'], ['gg', '05'], ['g1', '11'],
    ['G5', '15'], ['Único', '00'], ['33', null], ['61', null], ['3G', null], ['03', null],
]);
