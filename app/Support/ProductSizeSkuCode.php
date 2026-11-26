<?php

namespace App\Support;

use Illuminate\Support\Str;

class ProductSizeSkuCode
{
    public static function forSize(string $size): ?string
    {
        $size = Str::upper(trim($size));

        if (preg_match('/^(?:3[4-9]|[45][0-9]|60)$/D', $size)) {
            return $size;
        }

        return match ($size) {
            'ÚNICO', 'UNICO' => '00',
            'PP' => '01',
            'P' => '02',
            'M' => '03',
            'G' => '04',
            'GG' => '05',
            'G1' => '11',
            'G2' => '12',
            'G3' => '13',
            'G4' => '14',
            'G5' => '15',
            default => null,
        };
    }
}
