import { Link } from '@inertiajs/react';
import {
    ArrowRightIcon,
    BarcodeIcon,
    CheckIcon,
    CopyIcon,
    LockSimpleIcon,
    SealCheckIcon,
    WarningCircleIcon,
} from '@phosphor-icons/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { SearchableSelect } from '@/components/ui/searchable-select';
import { useClipboard } from '@/hooks/use-clipboard';
import { cn } from '@/lib/utils';
import { index as categoriesIndex } from '@/routes/categories';
import { index as appearancesIndex } from '@/routes/product-appearances';
import { index as modelsIndex } from '@/routes/product-models';
import type { Category, ProductSkuOptions, ProductVariant } from '@/types';

export type ProductSkuData = {
    category_id: string;
    wash_type_id: string;
    product_model_id: string;
    product_color_id: string;
    sku_sizes: string[];
};

type SkuField = 'product_model_id' | 'product_color_id' | 'sku_sizes';

type Segment = {
    label: string;
    code: string | null;
    placeholder: string;
    detail: string;
    blocked: boolean;
};

type Blocker = { message: string; href: string; action: string };

const segmentLabel =
    'text-[11px] font-semibold tracking-[0.12em] uppercase text-featured-card-muted';

/**
 * Seleciona modelo, cor e tamanhos e mostra a prévia dos SKUs por variante.
 * O servidor confere os cadastros e gera os códigos ao salvar.
 */
export function ProductSkuFields({
    data,
    options,
    categories,
    washTypes,
    variants,
    errors,
    disabled,
    onChange,
}: {
    data: ProductSkuData;
    options: ProductSkuOptions;
    categories: Category[];
    washTypes: { id: number; name: string }[];
    variants: ProductVariant[];
    errors: Record<string, string | undefined>;
    disabled?: boolean;
    onChange: <K extends SkuField>(field: K, value: ProductSkuData[K]) => void;
}) {
    const [copiedText, copy] = useClipboard();
    const [copyFailed, setCopyFailed] = useState<string | null>(null);
    const locked = variants.length > 0;
    const category = categories.find(
        ({ id }) => String(id) === data.category_id,
    );
    const wash = washTypes.find(({ id }) => String(id) === data.wash_type_id);
    const color = options.colors.find(
        ({ id }) => String(id) === data.product_color_id,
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
    const modelNotAllowed = Boolean(
        model && category && !model.category_ids.includes(category.id),
    );
    const missingAppearance = Boolean(color && wash && !appearance);
    const prefix =
        model && !modelNotAllowed && category?.sku_code && appearance
            ? model.code + category.sku_code + appearance.code
            : null;
    const emittedSizes = variants.map(({ size }) => size);
    const newVariants = options.sizes.filter(
        ({ size }) =>
            data.sku_sizes.includes(size) && !emittedSizes.includes(size),
    );
    const sizeGroups = [
        {
            label: 'Numéricos',
            sizes: options.sizes.filter(({ size }) => /^\d+$/.test(size)),
        },
        {
            label: 'Letras',
            sizes: options.sizes.filter(({ size }) => !/^\d+$/.test(size)),
        },
    ].filter(({ sizes }) => sizes.length > 0);
    const sizeError =
        errors.sku_sizes ??
        Object.entries(errors).find(([key]) =>
            key.startsWith('sku_sizes.'),
        )?.[1];
    const started = Boolean(
        locked ||
        data.product_model_id ||
        data.product_color_id ||
        data.sku_sizes.length > 0,
    );

    const segments: Segment[] = [
        {
            label: 'Modelo',
            code: model?.code ?? null,
            placeholder: '···',
            detail: model
                ? modelNotAllowed
                    ? 'Não liberado para a categoria'
                    : model.name
                : 'Escolha abaixo',
            blocked: modelNotAllowed,
        },
        {
            label: 'Categoria',
            code: category?.sku_code ?? null,
            placeholder: '··',
            detail: category
                ? category.sku_code
                    ? category.name
                    : `${category.name} sem código`
                : 'Defina acima',
            blocked: Boolean(category && !category.sku_code),
        },
        {
            label: 'Aparência',
            code: appearance?.code ?? null,
            placeholder: '···',
            detail:
                color && wash
                    ? `${color.name} · ${wash.name}`
                    : !color
                      ? 'Escolha a cor abaixo'
                      : 'Defina a lavagem acima',
            blocked: missingAppearance,
        },
        {
            label: 'Tamanho',
            code:
                newVariants.length + variants.length === 1
                    ? (newVariants[0]?.code ?? variants[0].sku.slice(-2))
                    : null,
            placeholder: '··',
            detail:
                newVariants.length + variants.length > 0
                    ? `${newVariants.length + variants.length} ${newVariants.length + variants.length === 1 ? 'tamanho' : 'tamanhos'}`
                    : 'Marque abaixo',
            blocked: false,
        },
    ];
    const sizeCount = newVariants.length + variants.length;

    const pending = [
        !category?.sku_code &&
            'Selecione uma categoria com código de SKU nas informações do produto.',
        !model && 'Selecione o modelo do SKU.',
        !data.product_color_id && 'Selecione a cor.',
        !data.wash_type_id &&
            'Selecione o tipo de lavagem nas informações do produto.',
    ].filter((message): message is string => Boolean(message));

    const blockers: Blocker[] = [
        category &&
            !category.sku_code && {
                message: `A categoria ${category.name} ainda não tem código de SKU.`,
                href: categoriesIndex().url,
                action: 'Informar código',
            },
        modelNotAllowed &&
            model &&
            category && {
                message: `O modelo ${model.code} não está liberado para a categoria ${category.name}.`,
                href: modelsIndex().url,
                action: 'Liberar modelo',
            },
        missingAppearance && {
            message: 'Esta cor e lavagem ainda não têm aparência ativa.',
            href: appearancesIndex().url,
            action: 'Cadastrar aparência',
        },
    ].filter((blocker): blocker is Blocker => Boolean(blocker));

    function setSizes(sizes: string[]) {
        onChange('sku_sizes', sizes);
    }

    function toggleSize(size: string, checked: boolean) {
        setSizes(
            checked
                ? [...data.sku_sizes, size]
                : data.sku_sizes.filter((value) => value !== size),
        );
    }

    async function copySku(sku: string) {
        setCopyFailed((await copy(sku)) ? null : sku);
    }

    return (
        <Card className="gap-0 overflow-hidden rounded-2xl border-border p-0 shadow-none">
            <CardHeader className="flex flex-row items-start gap-3 p-5 sm:p-6">
                <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-accent text-accent-foreground">
                    <BarcodeIcon size={24} />
                </span>
                <div className="grid min-w-0 flex-1 gap-1">
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <h2 className="text-xl font-semibold tracking-tight">
                            SKU por tamanho
                        </h2>
                        {locked ? (
                            <Badge variant="secondary">
                                <SealCheckIcon />
                                {variants.length}{' '}
                                {variants.length === 1 ? 'emitido' : 'emitidos'}
                            </Badge>
                        ) : (
                            <Badge variant="outline">Opcional</Badge>
                        )}
                    </div>
                    <p className="text-sm leading-6 text-muted-foreground">
                        {locked ? (
                            <>
                                <LockSimpleIcon
                                    size={16}
                                    className="mr-1 inline align-[-3px]"
                                />
                                Modelo, categoria, cor e lavagem ficam fixos
                                depois da emissão. Você pode acrescentar
                                tamanhos.
                            </>
                        ) : (
                            'O sistema monta um código por tamanho com modelo, categoria, aparência e tamanho.'
                        )}
                    </p>
                </div>
            </CardHeader>

            <CardContent className="grid gap-6 p-5 pt-0 sm:p-6 sm:pt-0">
                <figure
                    aria-label="Composição do SKU"
                    className="grid gap-3 rounded-xl bg-featured-card p-3 text-featured-card-foreground sm:p-4"
                >
                    <div className="grid gap-1 px-1">
                        <span className={segmentLabel}>Código da peça</span>
                        <span className="font-mono text-2xl font-semibold tracking-[0.14em] wrap-anywhere sm:text-3xl">
                            {segments.map((segment) => (
                                <span
                                    key={segment.label}
                                    className={cn(
                                        !segment.code &&
                                            (segment.blocked
                                                ? 'text-primary'
                                                : 'text-featured-card-muted'),
                                    )}
                                >
                                    {segment.code ?? segment.placeholder}
                                </span>
                            ))}
                        </span>
                    </div>
                    <ol className="grid grid-cols-2 gap-1.5 sm:grid-cols-4 sm:gap-2">
                        {segments.map((segment) => (
                            <li
                                key={segment.label}
                                className={cn(
                                    'grid min-w-0 content-start gap-1 rounded-lg border px-2 py-2.5 sm:px-3 sm:py-3',
                                    segment.blocked
                                        ? 'border-dashed border-primary bg-primary/10'
                                        : segment.code ||
                                            (segment.label === 'Tamanho' &&
                                                sizeCount > 1)
                                          ? 'border-featured-card-foreground/15 bg-featured-card-foreground/5'
                                          : 'border-dashed border-featured-card-foreground/25',
                                )}
                            >
                                <span className={segmentLabel}>
                                    {segment.label}
                                </span>
                                <span
                                    className={cn(
                                        'flex items-center gap-1 font-mono text-lg leading-7 font-semibold tracking-wider sm:text-xl',
                                        !segment.code &&
                                            'text-featured-card-muted',
                                    )}
                                >
                                    {segment.code ?? segment.placeholder}
                                    {segment.blocked && (
                                        <WarningCircleIcon
                                            size={18}
                                            className="shrink-0 text-primary"
                                        />
                                    )}
                                </span>
                                <span
                                    title={segment.detail}
                                    className="line-clamp-2 text-xs leading-4 wrap-anywhere text-featured-card-muted"
                                >
                                    {segment.detail}
                                </span>
                            </li>
                        ))}
                    </ol>
                </figure>

                {started && blockers.length > 0 && (
                    <div
                        role="status"
                        className="grid gap-2 rounded-xl border border-dashed border-primary bg-accent/50 p-4"
                    >
                        <p className="flex items-center gap-2 text-sm font-semibold">
                            <WarningCircleIcon
                                size={20}
                                className="text-highlight"
                            />
                            Falta um cadastro para gerar os SKUs
                        </p>
                        <ul className="grid gap-2">
                            {blockers.map((blocker) => (
                                <li
                                    key={blocker.action}
                                    className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-sm"
                                >
                                    <span>{blocker.message}</span>
                                    <Link
                                        href={blocker.href}
                                        className="inline-flex min-h-11 items-center gap-1 font-semibold text-highlight underline-offset-4 hover:underline sm:min-h-0"
                                    >
                                        {blocker.action}
                                        <ArrowRightIcon size={16} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}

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
                        {!category && !locked && (
                            <p className="text-sm text-muted-foreground">
                                Defina a categoria para ver os modelos
                                liberados.
                            </p>
                        )}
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
                                ...options.colors.map((option) => ({
                                    value: String(option.id),
                                    label:
                                        option.name +
                                        (option.is_active ? '' : ' (inativa)'),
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

                <fieldset className="grid min-w-0 gap-4">
                    <legend className="mb-3 flex w-full flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                        <span className="text-sm font-medium">Tamanhos</span>
                        <span className="text-sm text-muted-foreground">
                            {[
                                newVariants.length > 0 &&
                                    `${newVariants.length} ${newVariants.length === 1 ? 'novo' : 'novos'}`,
                                variants.length > 0 &&
                                    `${variants.length} ${variants.length === 1 ? 'emitido' : 'emitidos'}`,
                            ]
                                .filter(Boolean)
                                .join(' · ') || 'Nenhum marcado'}
                        </span>
                    </legend>
                    {sizeGroups.map((group) => {
                        const available = group.sizes
                            .map(({ size }) => size)
                            .filter((size) => !emittedSizes.includes(size));
                        const allMarked =
                            available.length > 0 &&
                            available.every((size) =>
                                data.sku_sizes.includes(size),
                            );

                        return (
                            <div key={group.label} className="grid gap-2">
                                <div className="flex items-center justify-between gap-3">
                                    <p className="text-xs font-semibold tracking-[0.12em] text-muted-foreground uppercase">
                                        {group.label}
                                    </p>
                                    {available.length > 0 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="h-9 text-highlight"
                                            disabled={disabled}
                                            onClick={() =>
                                                setSizes(
                                                    allMarked
                                                        ? data.sku_sizes.filter(
                                                              (size) =>
                                                                  !available.includes(
                                                                      size,
                                                                  ),
                                                          )
                                                        : [
                                                              ...new Set([
                                                                  ...data.sku_sizes,
                                                                  ...available,
                                                              ]),
                                                          ],
                                                )
                                            }
                                        >
                                            {allMarked
                                                ? `Desmarcar ${group.label.toLowerCase()}`
                                                : `Marcar ${group.label.toLowerCase()}`}
                                        </Button>
                                    )}
                                </div>
                                <div className="grid grid-cols-[repeat(auto-fill,minmax(4.75rem,1fr))] gap-2">
                                    {group.sizes.map(({ size, code }) => {
                                        const emitted =
                                            emittedSizes.includes(size);

                                        return (
                                            <label
                                                key={size}
                                                title={
                                                    emitted
                                                        ? `Tamanho ${size} já emitido`
                                                        : undefined
                                                }
                                                className={cn(
                                                    'flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border bg-card px-3 transition-colors select-none hover:border-input',
                                                    'has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/10',
                                                    emitted &&
                                                        'cursor-default border-transparent bg-muted hover:border-transparent has-[[data-state=checked]]:border-transparent has-[[data-state=checked]]:bg-muted',
                                                )}
                                            >
                                                <Checkbox
                                                    aria-label={`Tamanho ${size}`}
                                                    checked={
                                                        emitted ||
                                                        data.sku_sizes.includes(
                                                            size,
                                                        )
                                                    }
                                                    onCheckedChange={(
                                                        checked,
                                                    ) =>
                                                        toggleSize(
                                                            size,
                                                            checked === true,
                                                        )
                                                    }
                                                    disabled={
                                                        disabled || emitted
                                                    }
                                                />
                                                <span className="font-medium">
                                                    {size}
                                                </span>
                                                {!emitted && code !== size && (
                                                    <span className="ml-auto font-mono text-xs text-muted-foreground">
                                                        {code}
                                                    </span>
                                                )}
                                            </label>
                                        );
                                    })}
                                </div>
                            </div>
                        );
                    })}
                    <InputError message={sizeError} />
                </fieldset>

                <section
                    aria-labelledby="product-sku-preview"
                    className="grid gap-3"
                >
                    <div className="flex items-baseline justify-between gap-3">
                        <h3
                            id="product-sku-preview"
                            className="text-base font-semibold"
                        >
                            SKUs da peça
                        </h3>
                        {variants.length + newVariants.length > 0 && (
                            <span className="text-sm text-muted-foreground">
                                {variants.length + newVariants.length}{' '}
                                {variants.length + newVariants.length === 1
                                    ? 'código'
                                    : 'códigos'}
                            </span>
                        )}
                    </div>

                    {variants.length === 0 && newVariants.length === 0 ? (
                        <p className="rounded-xl border border-dashed px-4 py-6 text-center text-sm text-muted-foreground">
                            Marque os tamanhos para ver os códigos antes de
                            salvar.
                        </p>
                    ) : (
                        <>
                            {newVariants.length > 0 &&
                                !prefix &&
                                blockers.length === 0 && (
                                    <div className="grid gap-1 text-sm text-muted-foreground">
                                        {pending.map((message) => (
                                            <p key={message}>{message}</p>
                                        ))}
                                    </div>
                                )}
                            <ul
                                className="divide-y overflow-hidden rounded-xl border"
                                aria-label="SKUs por tamanho"
                            >
                                {variants.map((variant) => (
                                    <SkuRow
                                        key={variant.id}
                                        size={variant.size}
                                        sku={variant.sku}
                                        status="emitted"
                                        copied={copiedText === variant.sku}
                                        onCopy={() => copySku(variant.sku)}
                                    />
                                ))}
                                {newVariants.map(({ size, code }) => (
                                    <SkuRow
                                        key={size}
                                        size={size}
                                        sku={prefix ? prefix + code : null}
                                        status="new"
                                    />
                                ))}
                            </ul>
                            <p
                                aria-live="polite"
                                className="text-sm text-muted-foreground empty:hidden"
                            >
                                {copyFailed
                                    ? `Não foi possível copiar ${copyFailed}. Toque no código para selecioná-lo.`
                                    : copiedText
                                      ? `SKU ${copiedText} copiado.`
                                      : ''}
                            </p>
                        </>
                    )}
                </section>
            </CardContent>
        </Card>
    );
}

function SkuRow({
    size,
    sku,
    status,
    copied,
    onCopy,
}: {
    size: string;
    sku: string | null;
    status: 'emitted' | 'new';
    copied?: boolean;
    onCopy?: () => void;
}) {
    return (
        <li className="flex min-h-14 flex-wrap items-center gap-x-2 gap-y-1 bg-card py-2 pr-1 pl-3 sm:gap-x-3 sm:px-4">
            <span className="sr-only">Tamanho {size}</span>
            <span
                aria-hidden
                className="grid h-8 min-w-10 place-items-center rounded-md bg-muted px-2 text-sm font-semibold"
            >
                {size}
            </span>
            {sku ? (
                <code className="min-w-0 font-mono text-sm font-semibold tracking-wider wrap-anywhere select-all sm:text-base">
                    {sku}
                </code>
            ) : (
                <span className="text-sm text-muted-foreground">
                    Aguardando cadastro
                </span>
            )}
            <span className="ml-auto flex items-center gap-0.5">
                {status === 'emitted' ? (
                    <>
                        <Badge variant="secondary">
                            <SealCheckIcon />
                            Emitido
                        </Badge>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-11"
                            aria-label={`Copiar SKU ${sku}`}
                            onClick={onCopy}
                        >
                            {copied ? (
                                <CheckIcon size={20} />
                            ) : (
                                <CopyIcon size={20} />
                            )}
                        </Button>
                    </>
                ) : sku ? (
                    <Badge variant="outline">Gerado ao salvar</Badge>
                ) : (
                    <Badge
                        variant="outline"
                        className="border-dashed border-primary"
                    >
                        Pendente
                    </Badge>
                )}
            </span>
        </li>
    );
}
