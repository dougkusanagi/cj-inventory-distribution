<?php

namespace Database\Seeders;

use App\Actions\Products\SyncProductVariants;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAppearance;
use App\Models\ProductColor;
use App\Models\ProductModel;
use App\Models\WashType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Cadastros de exemplo para ensaiar o piloto de SKU (ADR 0045): códigos de
 * categoria, modelos, cores, aparências, produtos com SKUs numéricos e por
 * letras e um produto com aparência pendente.
 */
class SkuPilotDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(SyncProductVariants $syncProductVariants): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $categories = $this->categories();

        $washes = [];

        foreach (['stone' => 'Stone', 'clara' => 'Clara', 'escura' => 'Escura'] as $slug => $name) {
            $washes[$slug] = WashType::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }

        $colors = [];

        foreach (['Azul', 'Preto', 'Off-white Areia Extremamente Clara', 'Verde Militar'] as $name) {
            // Os eventos ficam desligados no seed; a chave do nome é gravada aqui.
            $colors[$name] = ProductColor::query()->where('name_key', ProductColor::nameKey($name))->first()
                ?? tap((new ProductColor)->forceFill([
                    'name' => $name,
                    'name_key' => ProductColor::nameKey($name),
                    'is_active' => $name !== 'Verde Militar',
                ]))->save();
        }

        foreach ([
            ['AZS', 'Azul', 'stone', true],
            ['PRC', 'Preto', 'clara', true],
            ['AZE', 'Azul', 'escura', false],
        ] as [$code, $color, $wash, $active]) {
            ProductAppearance::query()->firstOrCreate(
                ['product_color_id' => $colors[$color]->id, 'wash_type_id' => $washes[$wash]->id],
                ['code' => $code, 'is_active' => $active],
            );
        }

        $models = $this->models($categories);

        foreach ([
            ['DEMO-SKU-0001', 'Calça Skinny Azul Stone', 'SKI', 'calca', 'Azul', 'stone', ['34', '36', '38']],
            ['DEMO-SKU-0002', 'Short Mom Preto Clara Cintura Alta com Barra Desfiada', 'MOM', 'short', 'Preto', 'clara', ['PP', 'M', 'GG']],
            ['DEMO-SKU-0003', 'Calça Skinny com aparência pendente', 'SKI', 'calca', 'Off-white Areia Extremamente Clara', 'stone', []],
        ] as [$code, $name, $model, $category, $color, $wash, $sizes]) {
            DB::transaction(function () use ($syncProductVariants, $code, $name, $model, $category, $color, $wash, $sizes, $models, $categories, $colors, $washes): void {
                $product = Product::query()->firstOrCreate(['code' => $code], [
                    'name' => $name,
                    'category_id' => $categories[$category]->id,
                    'wash_type_id' => $washes[$wash]->id,
                    'product_model_id' => $models[$model]->id,
                    'product_color_id' => $colors[$color]->id,
                    'is_active' => true,
                ]);

                $syncProductVariants->handle($product, ['sku_sizes' => $sizes]);
            });
        }
    }

    /**
     * @return array<string, Category>
     */
    private function categories(): array
    {
        $categories = [];

        foreach (['calca' => ['Calça', '01'], 'bermuda' => ['Bermuda', '02'], 'short' => ['Short', '03']] as $slug => [$name, $code]) {
            $category = Category::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);

            if ($category->sku_code === null && ! Category::query()->where('sku_code', $code)->exists()) {
                $category->update(['sku_code' => $code]);
            }

            $categories[$slug] = $category;
        }

        return $categories;
    }

    /**
     * @param  array<string, Category>  $categories
     * @return array<string, ProductModel>
     */
    private function models(array $categories): array
    {
        $models = [];

        foreach ([
            ['SKI', 'Skinny', ['calca'], true],
            ['MOM', 'Mom', ['calca', 'short', 'bermuda'], true],
            ['PAL', 'Pantalona Cintura Altíssima com Pregas Duplas e Barra Italiana', ['calca'], true],
            ['WID', 'Wide Leg Descontinuado', ['calca'], false],
        ] as [$code, $name, $slugs, $active]) {
            $models[$code] = ProductModel::query()->firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => $active]);
            $models[$code]->categories()->syncWithoutDetaching(
                collect($slugs)->map(fn (string $slug): int => $categories[$slug]->id)->all(),
            );
        }

        return $models;
    }
}
