<?php

namespace App\Models;

use Database\Factories\ProductModelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Modelo controlado que forma o SKU pai com o código da categoria.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property bool $is_active
 * @property-read Collection<int, Category> $categories
 */
#[Fillable(['code', 'name', 'is_active'])]
class ProductModel extends Model
{
    /** @use HasFactory<ProductModelFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            $model->name = Str::squish($model->name);
        });
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withTrashed();
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
