<?php

namespace App\Actions\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAppearance;
use App\Models\ProductColor;
use App\Models\ProductModel;
use App\Models\ProductVariant;
use App\Models\WashType;
use App\Support\ProductSizeSkuCode;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Emite os SKUs por tamanho do produto conforme o ADR 0045.
 */
class SyncProductVariants
{
    /** @var list<string> */
    public const IDENTITY_FIELDS = ['product_model_id', 'category_id', 'product_color_id', 'wash_type_id'];

    /**
     * Impede mudar os dados que compõem SKUs já emitidos.
     *
     * @param  array<string, mixed>  $data
     */
    public function ensureIdentityKept(Product $product, array $data): void
    {
        if (! $product->variants()->exists()) {
            return;
        }

        foreach (self::IDENTITY_FIELDS as $field) {
            // A edição limpa a categoria ausente; os demais campos ausentes ficam como estão.
            if (! array_key_exists($field, $data) && $field !== 'category_id') {
                continue;
            }

            $value = ($data[$field] ?? null) === null ? null : (int) $data[$field];

            if ($value !== $product->getAttribute($field)) {
                throw ValidationException::withMessages([
                    $field => 'Este produto já tem SKUs emitidos. Modelo, categoria, cor e lavagem não podem mudar.',
                ]);
            }
        }
    }

    /**
     * Gera os SKUs dos tamanhos novos e preserva os já emitidos.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Product $product, array $data): void
    {
        $requested = collect(is_array($data['sku_sizes'] ?? null) ? $data['sku_sizes'] : [])
            ->filter(fn (mixed $size): bool => is_string($size))
            ->map(fn (string $size): string => self::normalizeSize($size))
            ->unique()
            ->values();
        $emitted = $product->variants()->pluck('size')->all();
        $sizes = $requested->reject(fn (string $size): bool => in_array($size, $emitted, true))->values();

        if ($sizes->isEmpty()) {
            return;
        }

        $prefix = $this->prefix($product);
        $appearance = $this->appearance($product);
        $variants = [];

        foreach ($sizes as $size) {
            $code = ProductSizeSkuCode::forSize($size);

            if ($code === null) {
                throw ValidationException::withMessages(['sku_sizes' => "O tamanho {$size} ainda não tem código de SKU."]);
            }

            $variants[] = ['size' => $size, 'sku' => $prefix.$appearance->code.$code];
        }

        $existing = ProductVariant::query()->with('product:id,code,name')
            ->whereIn('sku', array_column($variants, 'sku'))->first();

        if ($existing !== null) {
            throw ValidationException::withMessages([
                'sku_sizes' => "O SKU {$existing->sku} já pertence ao produto {$existing->product->code} ({$existing->product->name}).",
            ]);
        }

        try {
            foreach ($variants as $variant) {
                $product->variants()->create([...$variant, 'product_appearance_id' => $appearance->id]);
            }
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['sku_sizes' => 'Outro cadastro emitiu este SKU ao mesmo tempo. Revise os tamanhos e salve novamente.']);
        }
    }

    public static function normalizeSize(string $size): string
    {
        return Str::upper(Str::squish($size));
    }

    /**
     * Confere o modelo e a categoria e devolve o SKU pai.
     */
    private function prefix(Product $product): string
    {
        $model = $product->product_model_id === null
            ? null
            : ProductModel::query()->sharedLock()->find($product->product_model_id);

        if ($model === null || ! $model->is_active) {
            throw ValidationException::withMessages(['product_model_id' => 'Selecione um modelo ativo para gerar os SKUs.']);
        }

        $category = $product->category_id === null
            ? null
            : Category::query()->sharedLock()->find($product->category_id);

        if ($category === null || ! $category->is_active || $category->sku_code === null) {
            throw ValidationException::withMessages(['category_id' => 'Selecione uma categoria ativa com código de SKU.']);
        }

        if (! $model->categories()->whereKey($category->id)->exists()) {
            throw ValidationException::withMessages(['product_model_id' => "O modelo {$model->code} não está liberado para a categoria {$category->name}."]);
        }

        return $model->code.$category->sku_code;
    }

    /**
     * Confere a cor, a lavagem e a aparência cadastrada para o par.
     */
    private function appearance(Product $product): ProductAppearance
    {
        if ($product->product_color_id === null || ! ProductColor::query()->where('is_active', true)->sharedLock()->find($product->product_color_id)) {
            throw ValidationException::withMessages(['product_color_id' => 'Selecione uma cor ativa para gerar os SKUs.']);
        }

        if ($product->wash_type_id === null || ! WashType::query()->where('is_active', true)->sharedLock()->find($product->wash_type_id)) {
            throw ValidationException::withMessages(['wash_type_id' => 'Selecione um tipo de lavagem ativo para gerar os SKUs.']);
        }

        $appearance = ProductAppearance::query()
            ->where('product_color_id', $product->product_color_id)
            ->where('wash_type_id', $product->wash_type_id)
            ->sharedLock()
            ->first();

        if ($appearance === null || ! $appearance->is_active) {
            throw ValidationException::withMessages(['product_color_id' => 'Esta cor e lavagem ainda não têm uma aparência ativa. Cadastre a aparência antes de gerar os SKUs.']);
        }

        return $appearance;
    }
}
