import { Link, router, useForm } from '@inertiajs/react';
import { index as stockMovementsIndex } from '@/routes/stock-movements';
import {
    CameraPlusIcon,
    PencilSimpleLineIcon,
    DotsThreeIcon,
    FileTextIcon,
    FloppyDiskIcon,
    ImagesIcon,
    MinusCircleIcon,
    PlusCircleIcon,
    StackSimpleIcon,
    TrashIcon,
} from '@phosphor-icons/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import {
    update,
    store,
} from '@/actions/App/Http/Controllers/ProductController';
import { ConfirmationDialog } from '@/components/confirmation-dialog';
import { ProductDeleteDialog } from '@/components/products/product-delete-dialog';
import { WashTypeSelector } from '@/components/wash-types/wash-type-selector';
import InputError from '@/components/input-error';
import { PaperBag } from '@/components/icons/paper-bag';
import { StockSizeBreakdown } from '@/components/stock-size-breakdown';
import { create as stockExit } from '@/routes/stock-exits';
import { index as productsIndex } from '@/routes/products';
import { ProductPhotoManager } from '@/components/products/product-photo-manager';
import { ProductSkuFields } from '@/components/products/product-sku-fields';
import type { ProductCoverPreview } from '@/components/products/product-photo-manager';
import {
    StockOfferTotalsFields,
    volumesForOfferType,
} from '@/components/products/stock-offer-totals-fields';
import {
    StockOfferTypeSelector,
    stockOfferTypeTracksSizes,
} from '@/components/products/stock-offer-type-selector';
import { StockOfferVolumeEditor } from '@/components/products/stock-offer-volume-editor';
import type { StockOfferVolumeFormItem } from '@/components/products/stock-offer-volume-editor';
import { Button } from '@/components/ui/button';
import { CompactTabs } from '@/components/ui/compact-tabs';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioCardGroup } from '@/components/ui/radio-card-group';
import { SlimTee, PlusTee, SlimPlusTee } from '@/components/icons/shirt-fit';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import type {
    Category,
    Product,
    ProductLine,
    ProductSkuOptions,
    StockOfferType,
    WashType,
} from '@/types';

type ProductFormData = {
    name: string;
    model: string;
    wash_type_id: string;
    category_id: string;
    product_model_id: string;
    product_color_id: string;
    sku_sizes: string[];
    line: ProductLine | '';
    notes: string;
    is_active: boolean;
    stock_offer_type: StockOfferType | '';
    stock_volumes: StockOfferVolumeFormItem[];
    images: File[];
    image_order: string[];
    remove_media_ids: number[];
    _method?: 'PUT';
};

type ProductFormProps = {
    product?: Product;
    categories: Category[];
    washTypes: WashType[];
    skuOptions: ProductSkuOptions;
    onAdjustStock?: () => void;
    onRegisterEntry?: () => void;
    onRemoveStock?: () => void;
};

type ProductFormTab = 'details' | 'photos' | 'stock';

const formTabs = [
    { id: 'details', label: 'Detalhes', icon: FileTextIcon },
    { id: 'photos', label: 'Fotos', icon: ImagesIcon },
    { id: 'stock', label: 'Estoque', icon: PaperBag },
] as const;

/**
 * Explains what saving a new stock type changes for the product.
 */
function stockTypeChangeNotice(
    initialType: StockOfferType,
    type: StockOfferType,
    hasVolumes: boolean,
): string | null {
    if (type === initialType) {
        return type === 'new_grade'
            ? 'Grade Nova é só para uso interno: o produto não aparece no catálogo nem entra em pedidos.'
            : null;
    }

    const effect =
        type === 'new_grade'
            ? 'Ao salvar, o produto deixa de aparecer no catálogo. Sacos reservados em pedidos impedem a mudança.'
            : initialType === 'new_grade'
              ? 'Ao salvar, o produto passa a aparecer no catálogo se estiver ativo e com estoque.'
              : type === 'broken_grade'
                ? 'Ao salvar, os sacos passam a ter tamanhos; detalhe-os pela recontagem quando quiser.'
                : 'Ao salvar, os sacos passam a ser registrados só pelo total; os tamanhos já informados continuam guardados.';

    return hasVolumes
        ? `${effect} A mudança fica registrada no histórico de estoque.`
        : effect;
}

function tabForError(field: string): ProductFormTab {
    if (
        field === 'images' ||
        field.startsWith('images.') ||
        field === 'image_order' ||
        field.startsWith('image_order.') ||
        field === 'remove_media_ids' ||
        field.startsWith('remove_media_ids.')
    ) {
        return 'photos';
    }

    return field.startsWith('stock_') ? 'stock' : 'details';
}

type ProductErrorField =
    | keyof ProductFormData
    | `stock_volumes.${number}.total_quantity`
    | `stock_volumes.${number}.items.${number}.size`
    | `stock_volumes.${number}.items.${number}.quantity`;

function initialStockVolumes(product?: Product): StockOfferVolumeFormItem[] {
    if (product?.stock_volumes?.length) {
        return product.stock_volumes.map((volume) => ({
            id: volume.id,
            sort_order: volume.sort_order,
            total_quantity: volume.total_quantity,
            items: volume.items.map((item) => ({
                id: item.id,
                size: item.size,
                sort_order: item.sort_order,
                is_active: item.is_active,
                quantity: item.is_active ? item.quantity : null,
            })),
        }));
    }

    return [];
}

function hasKnownVolumeQuantity(volume: StockOfferVolumeFormItem): boolean {
    return volume.items.some(
        (item) =>
            item.is_active &&
            item.quantity !== null &&
            item.quantity !== '' &&
            !Number.isNaN(Number(item.quantity)),
    );
}

function volumeTotal(volume: StockOfferVolumeFormItem): number {
    if (hasKnownVolumeQuantity(volume)) {
        return volume.items.reduce(
            (total, item) =>
                item.is_active && item.quantity !== null && item.quantity !== ''
                    ? total + Number(item.quantity)
                    : total,
            0,
        );
    }

    return Number(volume.total_quantity) || 0;
}

export function ProductForm({
    product,
    categories,
    washTypes,
    skuOptions,
    onAdjustStock,
    onRegisterEntry,
    onRemoveStock,
}: ProductFormProps) {
    const isEditing = product !== undefined;
    const skuIdentityLocked = (product?.variants?.length ?? 0) > 0;
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [processingImages, setProcessingImages] = useState(false);
    const [activeTab, setActiveTab] = useState<ProductFormTab>('details');
    const [clearStockConfirmationOpen, setClearStockConfirmationOpen] =
        useState(false);
    const [stockFieldsVersion, setStockFieldsVersion] = useState(0);
    const [coverPreview, setCoverPreview] =
        useState<ProductCoverPreview | null>(() => {
            const cover = product?.images[0];

            return cover
                ? {
                      url: cover.thumb_url ?? cover.url,
                      name: cover.name,
                      kind: 'existing',
                  }
                : null;
        });
    const formRef = useRef<HTMLFormElement>(null);
    const submittingRef = useRef(false);

    const form = useForm<ProductFormData>({
        name: product?.name ?? '',
        model: product?.model ?? '',
        category_id: product?.category_id?.toString() ?? '',
        wash_type_id: product?.wash_type_id?.toString() ?? '',
        product_model_id: product?.product_model_id?.toString() ?? '',
        product_color_id: product?.product_color_id?.toString() ?? '',
        sku_sizes: [],
        line: product?.line ?? '',
        notes: product?.notes ?? '',
        is_active: product?.is_active ?? true,
        stock_offer_type: product?.stock_offer_type ?? 'new_grade',
        stock_volumes: initialStockVolumes(product),
        images: [],
        image_order: product?.images.map((image) => 'media:' + image.id) ?? [],
        remove_media_ids: [],
        ...(isEditing ? { _method: 'PUT' as const } : {}),
    });

    const error = (field: ProductErrorField): string | undefined =>
        form.errors[field] as string | undefined;

    const hasErrors = Object.keys(form.errors).length > 0;
    const errorEntries = Object.entries(form.errors).filter(([, message]) =>
        Boolean(message),
    );

    const changeTab = (tab: ProductFormTab) => {
        setActiveTab(tab);
    };

    const handleCoverChange = useCallback(
        (cover: ProductCoverPreview | null) => {
            setCoverPreview(cover);
        },
        [],
    );

    useEffect(() => {
        const handleBeforeUnload = (event: BeforeUnloadEvent) => {
            if (!form.isDirty || submittingRef.current) {
                return;
            }

            event.preventDefault();
            event.returnValue = true;
        };

        window.addEventListener('beforeunload', handleBeforeUnload);

        return () =>
            window.removeEventListener('beforeunload', handleBeforeUnload);
    }, [form.isDirty]);

    useEffect(() => {
        const removeBeforeVisitListener = router.on('before', (event) => {
            if (event.detail.visit.prefetch) {
                return;
            }

            if (!form.isDirty || form.processing || submittingRef.current) {
                return;
            }

            return window.confirm(
                'Você tem alterações não salvas. Deseja sair mesmo assim?',
            );
        });

        return removeBeforeVisitListener;
    }, [form.isDirty, form.processing]);

    useEffect(() => {
        if (!hasErrors || form.processing) {
            return;
        }

        window.requestAnimationFrame(() => {
            const firstInvalidField =
                formRef.current?.querySelector<HTMLElement>(
                    '#product-identity [aria-invalid="true"], [role="tabpanel"]:not([hidden]) [aria-invalid="true"]',
                );

            firstInvalidField?.scrollIntoView({ block: 'center' });
            firstInvalidField?.focus({ preventScroll: true });
        });
    }, [form.errors, form.processing, hasErrors]);

    const toggleProductActive = (isActive: boolean) => {
        form.setData('is_active', isActive);
    };

    const hasPositiveTotal = form.data.stock_volumes.some(
        (volume) => volumeTotal(volume) > 0,
    );
    const lockedVolumeIds =
        product?.stock_volumes
            .filter((volume) => volume.is_locked)
            .map((volume) => volume.id) ?? [];
    const hasLockedVolumes = lockedVolumeIds.length > 0;
    const hasAvailableVolumes = form.data.stock_volumes.length > 0;
    const tracksSizes = stockOfferTypeTracksSizes(form.data.stock_offer_type);
    const isVisibleToSellers =
        form.data.is_active &&
        hasAvailableVolumes &&
        hasPositiveTotal &&
        form.data.stock_offer_type !== 'new_grade';
    const distributionStatus = !form.data.is_active
        ? 'Não aparece para as vendedoras: produto oculto.'
        : !hasAvailableVolumes
          ? 'Não aparece para as vendedoras: sem estoque disponível.'
          : form.data.stock_offer_type === 'new_grade'
            ? 'Não aparece para as vendedoras: Grade Nova é somente para uso interno.'
            : !hasPositiveTotal
              ? 'Não aparece para as vendedoras: estoque zerado.'
              : 'Aparece para as vendedoras.';

    const stockTypeNotice = product
        ? stockTypeChangeNotice(
              product.stock_offer_type ?? 'new_grade',
              form.data.stock_offer_type || 'new_grade',
              product.stock_volumes.length > 0,
          )
        : null;

    const changeOfferType = (type: StockOfferType) => {
        form.setData((previousData) => ({
            ...previousData,
            stock_offer_type: type,
            stock_volumes: volumesForOfferType(
                previousData.stock_volumes,
                stockOfferTypeTracksSizes(type),
            ),
        }));
    };

    const clearCurrentStock = () => {
        if (hasLockedVolumes) {
            return;
        }

        setClearStockConfirmationOpen(true);
    };

    const confirmClearCurrentStock = () => {
        form.setData((previousData) => ({
            ...previousData,
            stock_volumes: [],
        }));
        setStockFieldsVersion((version) => version + 1);
        setClearStockConfirmationOpen(false);
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const invalidField = formRef.current?.querySelector<HTMLInputElement>(
            'input:invalid, textarea:invalid, select:invalid',
        );

        if (invalidField) {
            setActiveTab(
                invalidField.closest('[data-form-tab="stock"]')
                    ? 'stock'
                    : invalidField.closest('[data-form-tab="photos"]')
                      ? 'photos'
                      : 'details',
            );
            window.requestAnimationFrame(() => {
                invalidField.focus();
                invalidField.reportValidity();
            });

            return;
        }

        submittingRef.current = true;

        form.transform((data) => {
            if (!isEditing) return data;
            const payload: Partial<ProductFormData> = { ...data };
            delete payload.stock_volumes;
            return payload;
        });

        form.post(isEditing ? update.url(product.id) : store.url(), {
            forceFormData: form.data.images.length > 0,
            preserveState: true,
            preserveScroll: true,
            onError: (errors) => {
                const firstField = Object.keys(errors)[0];

                if (firstField) {
                    setActiveTab(tabForError(firstField));
                }
            },
            onFinish: () => {
                submittingRef.current = false;
            },
        });
    };

    return (
        <form
            ref={formRef}
            onSubmit={submit}
            noValidate
            className="grid min-w-0 scroll-mt-4 gap-5 pb-[calc(7rem+env(safe-area-inset-bottom))]"
        >
            <p className="hidden text-sm text-muted-foreground sm:block">
                Campos marcados com <span className="text-destructive">*</span>{' '}
                são obrigatórios. As quantidades por tamanho podem ficar em
                branco.
            </p>

            {hasErrors && (
                <div
                    role="alert"
                    aria-labelledby="product-form-errors"
                    className="grid gap-2 rounded-2xl border border-destructive/30 bg-destructive/10 p-4 text-sm text-destructive"
                >
                    <p id="product-form-errors" className="font-semibold">
                        Não foi possível salvar o produto.
                    </p>
                    <p>
                        Revise os campos destacados antes de tentar novamente.
                    </p>
                    <ul className="grid list-disc gap-1 pl-5">
                        {errorEntries.slice(0, 5).map(([field, message]) => (
                            <li key={field}>{message}</li>
                        ))}
                    </ul>
                </div>
            )}

            <section
                id="product-identity"
                aria-labelledby="product-identity-title"
                className="grid grid-cols-[5rem_minmax(0,1fr)] items-center gap-4 rounded-2xl rounded-b-none border border-b-0 border-border bg-card p-4 sm:grid-cols-[6rem_minmax(0,1fr)] sm:gap-5 sm:p-5"
            >
                <div className="grid gap-1.5">
                    <p
                        id="product-identity-title"
                        className="sr-only text-xs font-semibold tracking-[0.14em] text-muted-foreground uppercase sm:not-sr-only"
                    >
                        Capa
                    </p>
                    <button
                        id="product-cover"
                        type="button"
                        onClick={() => changeTab('photos')}
                        className="group relative aspect-[4/5] w-full overflow-hidden rounded-xl bg-muted text-left transition-colors hover:bg-muted/70 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                        aria-label={
                            coverPreview
                                ? 'Abrir fotos do produto'
                                : 'Adicionar capa nas fotos do produto'
                        }
                    >
                        {coverPreview?.url ? (
                            <img
                                id="product-cover-image"
                                src={coverPreview.url}
                                alt=""
                                className="size-full object-cover"
                                decoding="async"
                            />
                        ) : (
                            <span className="flex size-full flex-col items-center justify-center gap-1 text-muted-foreground">
                                <CameraPlusIcon className="size-6" />
                                <span className="text-[10px] font-semibold">
                                    Adicionar
                                </span>
                            </span>
                        )}
                        <span className="absolute inset-0 bg-foreground/0 transition-colors group-hover:bg-foreground/10" />
                        {coverPreview && (
                            <span className="absolute inset-x-1 bottom-1 rounded-md bg-background/75 px-1 py-1 text-center text-[9px] font-bold tracking-[0.08em] text-foreground uppercase backdrop-blur-sm">
                                Capa
                            </span>
                        )}
                    </button>
                </div>

                <div className="grid min-w-0 gap-2">
                    <Label
                        htmlFor="product-name"
                        className="text-sm font-medium"
                    >
                        Nome do produto{' '}
                        <span className="text-destructive">*</span>
                    </Label>
                    <Input
                        id="product-name"
                        name="name"
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        aria-invalid={error('name') ? true : undefined}
                        placeholder="Ex.: Calça Wide Leg"
                        maxLength={80}
                        className="text-base sm:text-sm"
                        required
                    />
                    <InputError message={error('name')} />
                </div>
            </section>

            <CompactTabs
                className="-mt-5 rounded-t-none"
                tabs={formTabs}
                activeTab={activeTab}
                onChange={changeTab}
                idPrefix="product-tab"
                panelIdPrefix="product-panel"
                errorCount={(tab) =>
                    errorEntries.filter(([field]) => tabForError(field) === tab)
                        .length
                }
            />

            <section
                id="product-panel-details"
                role="tabpanel"
                aria-labelledby="product-tab-details"
                data-form-tab="details"
                hidden={activeTab !== 'details'}
                className={cn(
                    'min-w-0 gap-6',
                    activeTab === 'details' ? 'grid' : 'hidden',
                )}
            >
                <Card className="gap-0 rounded-2xl border-border p-0 shadow-none">
                    <label
                        htmlFor="is-active"
                        className="flex min-h-12 cursor-pointer items-center justify-between gap-4 p-4 select-none sm:px-6"
                    >
                        <div className="grid gap-0.5">
                            <p className="text-sm font-semibold text-foreground">
                                Produto ativo
                            </p>
                            <p className="text-xs leading-5 text-muted-foreground sm:text-sm">
                                {form.data.is_active
                                    ? 'Aparece no catálogo quando houver estoque.'
                                    : 'Oculto do catálogo. O estoque não muda.'}
                            </p>
                        </div>
                        <Switch
                            id="is-active"
                            checked={form.data.is_active}
                            onCheckedChange={toggleProductActive}
                            aria-label={
                                form.data.is_active
                                    ? 'Desativar produto'
                                    : 'Ativar produto'
                            }
                        />
                    </label>
                </Card>

                <div className="grid items-start gap-6">
                    {/* Informações complementares */}
                    <Card className="gap-0 rounded-2xl border-border p-0 shadow-none">
                        <CardHeader className="p-5 sm:p-6">
                            <h2 className="text-xl font-semibold tracking-tight">
                                Informações do produto
                            </h2>
                            <CardDescription className="hidden text-sm leading-6 sm:block">
                                Modelo, categoria, linha comercial e observações
                                da peça.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-5 p-5 pt-0 sm:p-6 sm:pt-0">
                            {isEditing && (
                                <dl className="grid gap-0.5 rounded-xl bg-muted px-4 py-3">
                                    <dt className="text-[11px] font-semibold tracking-[0.12em] text-muted-foreground uppercase">
                                        Código interno
                                    </dt>
                                    <dd className="font-mono text-lg font-semibold text-foreground">
                                        {product.code}
                                    </dd>
                                </dl>
                            )}

                            <div className="grid gap-5 sm:grid-cols-2 sm:gap-4">
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="product-model"
                                        className="text-sm font-medium"
                                    >
                                        Modelo{' '}
                                        <span className="text-xs font-normal text-muted-foreground">
                                            (opcional)
                                        </span>
                                    </Label>
                                    <Input
                                        id="product-model"
                                        name="model"
                                        value={form.data.model}
                                        onChange={(event) =>
                                            form.setData(
                                                'model',
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={
                                            error('model') ? true : undefined
                                        }
                                        placeholder="Ex.: 2451"
                                        className="text-base sm:text-sm"
                                    />
                                    <InputError message={error('model')} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="product-category">
                                        Categoria
                                    </Label>
                                    <Select
                                        disabled={skuIdentityLocked}
                                        value={form.data.category_id || 'none'}
                                        onValueChange={(value) =>
                                            form.setData(
                                                'category_id',
                                                value === 'none' ? '' : value,
                                            )
                                        }
                                    >
                                        <SelectTrigger
                                            id="product-category"
                                            className="w-full text-base sm:text-sm"
                                            aria-invalid={
                                                error('category_id')
                                                    ? true
                                                    : undefined
                                            }
                                        >
                                            <SelectValue placeholder="Sem categoria" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="none">
                                                Sem categoria
                                            </SelectItem>
                                            {categories.map((category) => (
                                                <SelectItem
                                                    key={category.id}
                                                    value={category.id.toString()}
                                                >
                                                    {category.name}
                                                    {!category.is_active
                                                        ? ' (inativa)'
                                                        : ''}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={error('category_id')}
                                    />
                                </div>
                                <WashTypeSelector
                                    washTypes={washTypes}
                                    value={form.data.wash_type_id}
                                    onValueChange={(value) =>
                                        form.setData('wash_type_id', value)
                                    }
                                    error={error('wash_type_id')}
                                    disabled={
                                        form.processing || skuIdentityLocked
                                    }
                                />
                            </div>
                            {skuIdentityLocked && (
                                <p className="text-sm text-muted-foreground">
                                    Categoria e tipo de lavagem fazem parte dos
                                    SKUs emitidos e não podem mudar.
                                </p>
                            )}

                            <fieldset className="min-w-0">
                                <legend className="mb-2 text-sm font-medium">
                                    Linha comercial
                                </legend>
                                <RadioCardGroup
                                    value={form.data.line || 'none'}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'line',
                                            value === 'none'
                                                ? ''
                                                : (value as ProductLine),
                                        )
                                    }
                                    aria-label="Linha comercial"
                                    aria-invalid={
                                        error('line') ? true : undefined
                                    }
                                    idPrefix="product-line"
                                    options={[
                                        {
                                            value: 'none',
                                            label: 'Não informada',
                                            icon: SlimPlusTee,
                                        },
                                        {
                                            value: 'slim',
                                            label: 'Slim',
                                            icon: SlimTee,
                                        },
                                        {
                                            value: 'plus',
                                            label: 'Plus',
                                            icon: PlusTee,
                                        },
                                    ]}
                                />
                                <InputError
                                    message={error('line')}
                                    className="mt-2"
                                />
                            </fieldset>

                            <div className="grid gap-2">
                                <Label
                                    htmlFor="product-notes"
                                    className="text-sm font-medium"
                                >
                                    Observações{' '}
                                    <span className="text-xs font-normal text-muted-foreground">
                                        (opcional)
                                    </span>
                                </Label>
                                <Textarea
                                    id="product-notes"
                                    name="notes"
                                    value={form.data.notes}
                                    onChange={(event) =>
                                        form.setData(
                                            'notes',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={
                                        error('notes') ? true : undefined
                                    }
                                    placeholder="Cor, lavagem ou algum detalhe importante..."
                                    rows={3}
                                    className="text-base sm:text-sm"
                                />
                                <InputError message={error('notes')} />
                            </div>
                        </CardContent>
                    </Card>
                    <ProductSkuFields
                        data={form.data}
                        options={skuOptions}
                        categories={categories}
                        washTypes={washTypes}
                        variants={product?.variants ?? []}
                        errors={form.errors as Record<string, string>}
                        disabled={form.processing}
                        onChange={(field, value) =>
                            form.setData((previousData) => ({
                                ...previousData,
                                [field]: value,
                            }))
                        }
                    />
                </div>
            </section>

            <section
                id="product-panel-photos"
                role="tabpanel"
                aria-labelledby="product-tab-photos"
                data-form-tab="photos"
                hidden={activeTab !== 'photos'}
                className={cn(
                    'min-w-0 gap-6',
                    activeTab === 'photos' ? 'grid' : 'hidden',
                )}
            >
                <Card className="gap-0 rounded-2xl border-border p-0 shadow-none">
                    <CardHeader className="p-5 sm:p-6">
                        <h2 className="text-xl font-semibold tracking-tight">
                            Galeria de fotos
                        </h2>
                        <CardDescription className="text-sm leading-6">
                            Adicione até 5 fotos, escolha a capa e ajuste a
                            ordem de exibição.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="p-5 pt-0 sm:p-6 sm:pt-0">
                        <ProductPhotoManager
                            value={form.data.images}
                            existingImages={product?.images ?? []}
                            error={error('images') ?? error('image_order')}
                            errors={form.errors as Record<string, string>}
                            onChange={(change) => {
                                form.setData((previousData) => ({
                                    ...previousData,
                                    images: change.files,
                                    image_order: change.imageOrder,
                                    remove_media_ids: change.removeMediaIds,
                                }));
                            }}
                            onCoverChange={handleCoverChange}
                            onProcessingChange={setProcessingImages}
                        />
                    </CardContent>
                </Card>
            </section>

            <section
                id="product-panel-stock"
                role="tabpanel"
                aria-labelledby="product-tab-stock"
                data-form-tab="stock"
                hidden={activeTab !== 'stock'}
                className={cn(
                    'min-w-0 gap-6',
                    activeTab === 'stock' ? 'grid' : 'hidden',
                )}
            >
                {product ? (
                    <div className="grid gap-5">
                        <Card className="gap-0 rounded-2xl border-border p-0 shadow-none">
                            <CardHeader className="grid grid-cols-[1fr_auto] gap-x-2 gap-y-4 p-5 sm:grid-cols-[1fr_auto_auto_auto] sm:items-start sm:gap-x-2 sm:p-6">
                                <div className="grid gap-1.5">
                                    <h2 className="text-xl font-semibold tracking-tight">
                                        Estoque do produto
                                    </h2>
                                    <CardDescription className="text-sm leading-6">
                                        Todos os sacos do produto. Entradas,
                                        saídas e recontagens ficam registradas
                                        no histórico.
                                    </CardDescription>
                                </div>
                                <div className="col-start-2 row-start-1 sm:col-start-4">
                                    {(onAdjustStock || onRemoveStock) && (
                                        <DropdownMenu>
                                            <DropdownMenuTrigger asChild>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="icon"
                                                    className="size-11 sm:size-9"
                                                    aria-label="Mais ações de estoque"
                                                    data-testid="stock-more-actions"
                                                >
                                                    <DotsThreeIcon weight="bold" />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent
                                                align="end"
                                                className="min-w-72"
                                            >
                                                {onAdjustStock && (
                                                    <DropdownMenuItem
                                                        className="items-start gap-3 py-2"
                                                        onSelect={onAdjustStock}
                                                    >
                                                        <PencilSimpleLineIcon className="mt-0.5" />
                                                        <span className="grid gap-0.5">
                                                            <span>
                                                                Corrigir
                                                                contagem
                                                            </span>
                                                            <span className="text-xs text-muted-foreground">
                                                                Ajuste contagens
                                                                ou remova
                                                                cadastros
                                                                incorretos de
                                                                sacos.
                                                            </span>
                                                        </span>
                                                    </DropdownMenuItem>
                                                )}
                                                {onAdjustStock &&
                                                    onRemoveStock && (
                                                        <DropdownMenuSeparator />
                                                    )}
                                                {onRemoveStock && (
                                                    <DropdownMenuItem
                                                        variant="destructive"
                                                        className="items-start gap-3 py-2"
                                                        onSelect={onRemoveStock}
                                                    >
                                                        <TrashIcon className="mt-0.5" />
                                                        <span className="grid gap-0.5">
                                                            <span>
                                                                Excluir sacos
                                                            </span>
                                                            <span className="text-xs text-muted-foreground">
                                                                Cadastrados por
                                                                engano. Correção
                                                                no histórico.
                                                            </span>
                                                        </span>
                                                    </DropdownMenuItem>
                                                )}
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    )}
                                </div>
                                <div className="col-span-2 grid grid-cols-2 gap-2 sm:contents">
                                    {onRegisterEntry && (
                                        <Button
                                            type="button"
                                            onClick={onRegisterEntry}
                                            data-testid="open-stock-entry"
                                            className="h-11 sm:col-start-2 sm:row-start-1 sm:h-9"
                                        >
                                            <PlusCircleIcon />
                                            Entrada
                                        </Button>
                                    )}
                                    <Button
                                        asChild
                                        variant="secondary"
                                        className="h-11 sm:col-start-3 sm:row-start-1 sm:h-9"
                                    >
                                        <Link
                                            href={stockExit({
                                                query: { product: product.id },
                                            })}
                                        >
                                            <MinusCircleIcon />
                                            Saída
                                        </Link>
                                    </Button>
                                </div>
                                <dl className="col-span-2 grid grid-cols-3 gap-2 sm:col-span-4">
                                    {(
                                        [
                                            [
                                                'Disponível',
                                                product.available_quantity ?? 0,
                                            ],
                                            [
                                                'Reservado',
                                                product.reserved_quantity ?? 0,
                                            ],
                                            [
                                                'Sacos',
                                                product.stock_volumes.length,
                                            ],
                                        ] as const
                                    ).map(([label, value]) => (
                                        <div
                                            key={label}
                                            className="grid gap-0.5 rounded-xl bg-muted/60 px-3 py-2.5"
                                        >
                                            <dt className="truncate text-[10px] font-semibold tracking-wider text-muted-foreground uppercase sm:text-[11px] sm:tracking-[0.12em]">
                                                {label}
                                            </dt>
                                            <dd className="font-mono text-xl font-semibold text-foreground tabular-nums">
                                                {value}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            </CardHeader>
                        </Card>

                        <Card
                            className="gap-0 rounded-2xl border-border p-0 shadow-none"
                            data-testid="product-stock-type"
                        >
                            <CardContent className="grid gap-4 p-5 sm:p-6">
                                <StockOfferTypeSelector
                                    idPrefix="product-stock-type"
                                    value={form.data.stock_offer_type}
                                    onChange={(type) =>
                                        form.setData('stock_offer_type', type)
                                    }
                                    error={error('stock_offer_type')}
                                />
                                {stockTypeNotice && (
                                    <p
                                        className="rounded-xl bg-muted/60 px-3 py-2.5 text-sm leading-5 text-muted-foreground"
                                        aria-live="polite"
                                    >
                                        {stockTypeNotice}
                                    </p>
                                )}
                            </CardContent>
                        </Card>

                        {product.stock_volumes.length > 0 ? (
                            <div className="grid gap-3 md:grid-cols-2">
                                {product.stock_volumes.map((volume) => {
                                    const activeSizes = volume.items.filter(
                                        (item) => item.is_active,
                                    );

                                    return (
                                        <div
                                            key={volume.id}
                                            className={cn(
                                                'grid content-start gap-3 rounded-2xl border bg-card p-4',
                                                volume.status === 'Disponível'
                                                    ? 'border-emerald-600/70 dark:border-emerald-500/40'
                                                    : 'border-border',
                                            )}
                                        >
                                            <div className="flex items-start justify-between gap-3 border-b border-border pb-3">
                                                <div className="grid min-w-0 gap-0.5">
                                                    <h3 className="font-semibold">
                                                        Saco{' '}
                                                        {volume.sort_order + 1}
                                                    </h3>
                                                    <p className="truncate text-sm text-muted-foreground">
                                                        {volume.offer_type}
                                                        <span className="font-mono text-xs">
                                                            {' '}
                                                            · {volume.code}
                                                        </span>
                                                    </p>
                                                </div>
                                                <div className="grid shrink-0 justify-items-end gap-1">
                                                    <span
                                                        className={cn(
                                                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                                                            volume.status ===
                                                                'Disponível'
                                                                ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                                                : 'bg-muted text-muted-foreground',
                                                        )}
                                                    >
                                                        {volume.status}
                                                    </span>
                                                    <span className="text-xs text-muted-foreground tabular-nums">
                                                        {volume.total_quantity}{' '}
                                                        peças
                                                    </span>
                                                </div>
                                            </div>
                                            {activeSizes.length > 0 ? (
                                                <StockSizeBreakdown
                                                    sizes={activeSizes}
                                                />
                                            ) : (
                                                <p className="text-xs text-muted-foreground">
                                                    Sem quantidade por tamanho.
                                                </p>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        ) : (
                            <div className="grid justify-items-center gap-2 rounded-2xl border border-dashed border-border p-8 text-center">
                                <PaperBag className="size-8 text-muted-foreground" />
                                <p className="text-sm text-muted-foreground">
                                    Nenhum saco em estoque. Registre uma entrada
                                    para disponibilizar estoque.
                                </p>
                            </div>
                        )}
                        <Button variant="outline" asChild>
                            <Link
                                href={stockMovementsIndex({
                                    query: { product: product.id },
                                })}
                            >
                                Ver histórico de movimentações
                            </Link>
                        </Button>
                    </div>
                ) : (
                    <>
                        <Card className="gap-0 rounded-2xl border-border p-0 shadow-none">
                            <CardHeader className="p-5 sm:p-6">
                                <div className="grid gap-1.5">
                                    <div className="flex items-center gap-2">
                                        <span className="flex size-7 items-center justify-center rounded-lg bg-accent text-highlight">
                                            <StackSimpleIcon className="size-5" />
                                        </span>
                                        <p className="text-xs font-semibold tracking-[0.18em] text-highlight uppercase">
                                            Estoque inicial (opcional)
                                        </p>
                                    </div>
                                    <h2 className="text-xl font-semibold tracking-tight">
                                        Estoque organizado por sacos
                                    </h2>
                                    <CardDescription className="text-sm leading-6">
                                        Escolha o tipo de grade e informe os
                                        sacos. Se preferir, deixe em branco e
                                        registre uma entrada depois.
                                    </CardDescription>
                                </div>
                            </CardHeader>
                            <CardContent className="grid gap-6 p-5 pt-0 sm:p-6 sm:pt-0">
                                <StockOfferTypeSelector
                                    value={form.data.stock_offer_type}
                                    onChange={changeOfferType}
                                    disabled={hasLockedVolumes}
                                    error={error('stock_offer_type')}
                                />

                                {!tracksSizes && (
                                    <StockOfferTotalsFields
                                        key={`${form.data.stock_offer_type}-${stockFieldsVersion}`}
                                        volumes={form.data.stock_volumes}
                                        errors={
                                            form.errors as Record<
                                                string,
                                                string
                                            >
                                        }
                                        onChange={(volumes) =>
                                            form.setData(
                                                'stock_volumes',
                                                volumes,
                                            )
                                        }
                                    />
                                )}

                                <p
                                    className={cn(
                                        'flex items-center gap-2 text-sm font-medium',
                                        isVisibleToSellers
                                            ? 'text-foreground'
                                            : 'text-muted-foreground',
                                    )}
                                    aria-live="polite"
                                >
                                    <span
                                        className={cn(
                                            'size-2 shrink-0 rounded-full',
                                            isVisibleToSellers
                                                ? 'bg-emerald-600 dark:bg-emerald-400'
                                                : 'bg-muted-foreground/60',
                                        )}
                                        aria-hidden="true"
                                    />
                                    {distributionStatus}
                                </p>
                            </CardContent>
                        </Card>

                        {tracksSizes && (
                            <StockOfferVolumeEditor
                                key={stockFieldsVersion}
                                volumes={form.data.stock_volumes}
                                errors={form.errors as Record<string, string>}
                                lockedVolumeIds={lockedVolumeIds}
                                onChange={(volumes) =>
                                    form.setData('stock_volumes', volumes)
                                }
                            />
                        )}

                        {form.data.stock_volumes.length > 0 && (
                            <div className="flex flex-col gap-3 rounded-2xl border border-dashed border-border p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div className="grid gap-1">
                                    <p className="text-sm font-semibold text-foreground">
                                        Cadastrar sem estoque
                                    </p>
                                    <p className="text-sm leading-5 text-muted-foreground">
                                        Remove os sacos informados. Você pode
                                        registrar uma entrada depois.
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    data-testid="end-current-stock"
                                    onClick={clearCurrentStock}
                                    disabled={hasLockedVolumes}
                                    className="h-11 shrink-0 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                >
                                    <PaperBag />
                                    Remover sacos
                                </Button>
                            </div>
                        )}
                    </>
                )}
            </section>

            {/* 5. Ações inferiores (Mobile-First) */}
            <div className="fixed inset-x-0 bottom-0 z-30 border-t border-border/70 bg-card px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] sm:px-6 sm:pt-4 sm:pb-[calc(1rem+env(safe-area-inset-bottom))] lg:px-8">
                <div className="mx-auto flex w-full max-w-7xl items-center justify-center gap-2 sm:justify-end">
                    {product && (
                        <Button
                            type="button"
                            variant="destructive"
                            className="h-12 shrink-0"
                            aria-label="Excluir produto"
                            onClick={() => setDeleteOpen(true)}
                            disabled={form.processing || processingImages}
                        >
                            <TrashIcon />
                            <span className="hidden sm:inline">
                                Excluir produto
                            </span>
                        </Button>
                    )}
                    {form.isDirty && (
                        <p className="mr-auto hidden text-sm text-muted-foreground sm:block">
                            Alterações não salvas
                        </p>
                    )}
                    <Button
                        asChild
                        variant="ghost"
                        className="h-12 shrink-0 text-base sm:text-sm"
                    >
                        <Link href={productsIndex()}>Cancelar</Link>
                    </Button>
                    <Button
                        type="submit"
                        disabled={form.processing || processingImages}
                        className="h-12 min-w-0 flex-1 text-base font-semibold sm:w-auto sm:min-w-44 sm:flex-none sm:text-sm"
                    >
                        {form.processing || processingImages ? (
                            <Spinner />
                        ) : (
                            <FloppyDiskIcon className="hidden sm:block" />
                        )}
                        {form.processing ? (
                            'Salvando...'
                        ) : processingImages ? (
                            'Preparando fotos...'
                        ) : isEditing ? (
                            <>
                                Salvar
                                <span className="hidden sm:inline">
                                    {' '}
                                    alterações
                                </span>
                            </>
                        ) : (
                            'Cadastrar produto'
                        )}
                        {form.isDirty && !form.processing && (
                            <>
                                <span className="sr-only sm:hidden">
                                    Há alterações não salvas
                                </span>
                            </>
                        )}
                    </Button>
                </div>
            </div>
            <ProductDeleteDialog
                product={deleteOpen && product ? product : null}
                onClose={() => setDeleteOpen(false)}
                onDeletingChange={(deleting) => {
                    submittingRef.current = deleting;
                }}
            />
            <ConfirmationDialog
                open={clearStockConfirmationOpen}
                onOpenChange={setClearStockConfirmationOpen}
                title="Remover os sacos informados?"
                description="O produto será cadastrado sem estoque. Você pode registrar uma entrada depois."
                confirmLabel="Remover sacos"
                destructive
                onConfirm={confirmClearCurrentStock}
            />
        </form>
    );
}
