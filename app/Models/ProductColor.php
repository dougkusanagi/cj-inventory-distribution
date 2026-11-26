<?php

namespace App\Models;

use Database\Factories\ProductColorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $name_key
 * @property bool $is_active
 */
#[Fillable(['name', 'is_active'])]
class ProductColor extends Model
{
    /** @use HasFactory<ProductColorFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $store): void {
            $store->name = Str::squish($store->name);
            $store->name_key = self::nameKey($store->name);
        });
    }

    public static function nameKey(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
