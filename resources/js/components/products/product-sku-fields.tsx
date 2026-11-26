import { Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { SearchableSelect } from '@/components/ui/searchable-select';
import { index as appearancesIndex } from '@/routes/product-appearances';
import type { Category, ProductSkuOptions, ProductVariant } from '@/types';

export type ProductSkuData = {
    category_id: string;
    wash_type_id: string;
    product_model_id: string;
    product_color_id: string;
    sku_sizes: string[];
};

type SkuField = 'product_model_id' | 'product_color_id' | 'sku_sizes';

/**
 * Seleciona modelo, cor e tamanhos e mostra a prévia dos SKUs por variante.
 * O servidor confere os cadastros e gera os códigos ao salvar.
 */
export function ProductSkuFields({
    data,
    options,
    categories,
    variants,
    errors,
    disabled,
    onChange,
}: {
    data: ProductSkuData;
    options: ProductSkuOptions;
    categories: Category[];
    variants: ProductVariant[];
    errors: Record<string, string | undefined>;
    disabled?: boolean;
    onChange: <K extends SkuField>(field: K, value: ProductSkuData[K]) => void;
}) {
    const locked = variants.length > 0;
    const category = categories.find(
        ({ id }) => String(id) === data.category_id,
    );
    const model = options.models.find(
        ({ id }) => String(id) === data.product_model_id,
    );
    const models = options.models.filter(
        ({ id, category_ids }) =>
            String(id) === data.product_model_id ||
            (category !== undefined && category_ids.includes(category.id)),
    );
    const appearance = options.appearances.find(
        ({ product_color_id, wash_type_id }) =>
            String(product_color_id) === data.product_color_id &&
            String(wash_type_id) === data.wash_type_id,
    );
    const emittedSizes = variants.map(({ size }) => size);
    const pending = [
        !category?.sku_code &&
            'Selecione uma categoria com código de SKU nas informações do produto.',
        !model && 'Selecione o modelo do SKU.',
        model &&
            category &&
            !model.category_ids.includes(category.id) &&
            `O modelo ${model.code} não está liberado para a categoria ${category.name}.`,
        !data.product_color_id && 'Selecione a cor.',
        !data.wash_type_id &&
            'Selecione o tipo de lavagem nas informações do produto.',
    ].filter((message): message is string => Boolean(message));
    const missingAppearance =
        Boolean(data.product_color_id && data.wash_type_id) && !appearance;
    const prefix =
        pending.length === 0 && appearance && model && category?.sku_code
            ? model.code + category.sku_code + appearance.code
            : null;
    const newVariants = options.sizes.filter(
        ({ size }) =>
            data.sku_sizes.includes(size) && !emittedSizes.includes(size),
    );
    const sizeError =
        errors.sku_sizes ??
        Object.entries(errors).find(([key]) =>
            key.startsWith('sku_sizes.'),
        )?.[1];

    function toggleSize(size: string, checked: boolean) {
        onChange(
            'sku_sizes',
            checked
                ? [...data.sku_sizes, size]
                : data.sku_sizes.filter((value) => value !== size),
        );
    }

    return (
        <Card className="gap-0 rounded-2xl border-border p-0 shadow-none">
            <CardHeader className="p-5 sm:p-6">
                <h2 className="text-xl font-semibold tracking-tight">
                    SKU por tamanho
                </h2>
                <CardDescription className="text-sm leading-6">
                    {locked
                        ? 'Os SKUs emitidos não mudam. Você pode acrescentar tamanhos.'
                        : 'Opcional. Escolha modelo, cor e tamanhos para gerar um SKU por variante ao salvar.'}
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-5 p-5 pt-0 sm:p-6 sm:pt-0">
                <div className="grid gap-5 sm:grid-cols-2 sm:gap-4">
                    <div className="grid gap-2">
                        <Label htmlFor="product-sku-model">Modelo do SKU</Label>
                        <SearchableSelect
                            id="product-sku-model"
                            label="Modelo do SKU"
                            value={data.product_model_id || 'none'}
                            options={[
                                { value: 'none', label: 'Sem modelo do SKU' },
                                ...models.map((option) => ({
                                    value: String(option.id),
                                    label:
                                        `${option.code} · ${option.name}` +
                                        (option.is_active ? '' : ' (inativo)'),
                                })),
                            ]}
                            onValueChange={(value) =>
                                onChange(
                                    'product_model_id',
                                    value === 'none' ? '' : value,
                                )
                            }
                            disabled={disabled || locked}
                            invalid={Boolean(errors.product_model_id)}
                        />
                        <InputError message={errors.product_model_id} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="product-sku-color">Cor</Label>
                        <SearchableSelect
                            id="product-sku-color"
                            label="Cor"
                            value={data.product_color_id || 'none'}
                            options={[
                                { value: 'none', label: 'Sem cor informada' },
                                ...options.colors.map((color) => ({
                                    value: String(color.id),
                                    label:
                                        color.name +
                                        (color.is_active ? '' : ' (inativa)'),
                                })),
                            ]}
                            onValueChange={(value) =>
                                onChange(
                                    'product_color_id',
                                    value === 'none' ? '' : value,
                                )
                            }
                            disabled={disabled || locked}
                            invalid={Boolean(errors.product_color_id)}
                        />
                        <InputError message={errors.product_color_id} />
                    </div>
                </div>

                <fieldset className="grid min-w-0 gap-2">
                    <legend className="mb-2 text-sm font-medium">
                        Tamanhos
                    </legend>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(4.5rem,1fr))] gap-2">
                        {options.sizes.map(({ size }) => {
                            const emitted = emittedSizes.includes(size);

                            return (
                                <label
                                    key={size}
                                    className="flex min-h-11 items-center gap-2 rounded-lg border px-3 has-[button:disabled]:opacity-70"
                                >
                                    <Checkbox
                                        aria-label={`Tamanho ${size}`}
                                        checked={
                                            emitted ||
                                            data.sku_sizes.includes(size)
                                        }
                                        onCheckedChange={(checked) =>
                                            toggleSize(size, checked === true)
                                        }
                                        disabled={disabled || emitted}
                                    />
                                    <span>{size}</span>
                                </label>
                            );
                        })}
                    </div>
                    <InputError message={sizeError} />
                </fieldset>

                {(variants.length > 0 || newVariants.length > 0) && (
                    <section
                        aria-labelledby="product-sku-preview"
                        className="grid gap-3 rounded-xl bg-muted p-4"
                    >
                        <h3
                            id="product-sku-preview"
                            className="text-sm font-semibold"
                        >
                            SKUs da peça
                        </h3>
                        {newVariants.length > 0 && !prefix && (
                            <div className="grid gap-1 text-sm text-muted-foreground">
                                {pending.map((message) => (
                                    <p key={message}>{message}</p>
                                ))}
                                {pending.length === 0 && missingAppearance && (
                                    <p>
                                        Esta cor e lavagem ainda não têm
                                        aparência ativa.{' '}
                                        <Link
                                            href={appearancesIndex()}
                                            className="font-medium text-foreground underline underline-offset-4"
                                        >
                                            Cadastrar aparência
                                        </Link>
                                    </p>
                                )}
                            </div>
                        )}
                        <ul
                            className="grid gap-2"
                            aria-label="SKUs por tamanho"
                        >
                            {variants.map((variant) => (
                                <li
                                    key={variant.id}
                                    className="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span>Tamanho {variant.size}</span>
                                    <span className="flex items-center gap-2">
                                        <code className="font-mono font-semibold wrap-anywhere">
                                            {variant.sku}
                                        </code>
                                        <Badge variant="secondary">
                                            Emitido
                                        </Badge>
                                    </span>
                                </li>
                            ))}
                            {prefix &&
                                newVariants.map(({ size, code }) => (
                                    <li
                                        key={size}
                                        className="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <span>Tamanho {size}</span>
                                        <span className="flex items-center gap-2">
                                            <code className="font-mono font-semibold wrap-anywhere">
                                                {prefix + code}
                                            </code>
                                            <Badge variant="outline">
                                                Gerado ao salvar
                                            </Badge>
                                        </span>
                                    </li>
                                ))}
                        </ul>
                    </section>
                )}
            </CardContent>
        </Card>
    );
}
