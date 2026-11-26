import type { BaggingBatch } from '@/components/products/stock-entry-form';
import { Head } from '@inertiajs/react';
import { TShirtIcon } from '@phosphor-icons/react';
import { useState } from 'react';
import { ProductForm } from '@/components/products/product-form';
import { StockAdjustmentModal } from '@/components/products/stock-adjustment-modal';
import { StockEntryModal } from '@/components/products/stock-entry-modal';
import { StockRemovalDrawer } from '@/components/products/stock-removal-drawer';
import { index as productsIndex } from '@/routes/products';
import type { Category, Product, ProductSkuOptions, WashType } from '@/types';

export default function EditProduct({
    product,
    categories,
    washTypes,
    skuOptions,
    baggingBatches,
}: {
    skuOptions: ProductSkuOptions;
    baggingBatches: BaggingBatch[];
    product: Product;
    categories: Category[];
    washTypes: WashType[];
}) {
    const [isAdjustmentOpen, setIsAdjustmentOpen] = useState(false);
    const [isEntryOpen, setIsEntryOpen] = useState(false);
    const [isRemovalOpen, setIsRemovalOpen] = useState(false);

    return (
        <>
            <Head title={`Editar ${product.name}`} />

            <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                <header className="flex flex-col gap-5 sm:flex-row sm:items-end">
                    <div className="flex min-w-0 items-start gap-3 sm:gap-4">
                        <span className="mt-1 flex size-11 shrink-0 items-center justify-center rounded-xl bg-featured-card text-featured-card-foreground">
                            <TShirtIcon className="size-6" />
                        </span>
                        <div className="grid gap-1.5">
                            <p className="font-mono text-xs font-semibold tracking-[0.16em] text-highlight uppercase">
                                {product.code}
                            </p>
                            <h1 className="text-2xl font-semibold tracking-tight text-balance sm:text-3xl">
                                Editar produto
                            </h1>
                            <p className="hidden max-w-2xl text-sm leading-6 text-pretty text-muted-foreground sm:block">
                                Atualize os dados da peça mantendo seu código e
                                histórico de movimentações.
                            </p>
                        </div>
                    </div>
                </header>

                <ProductForm
                    product={product}
                    categories={categories}
                    washTypes={washTypes}
                    skuOptions={skuOptions}
                    onAdjustStock={() => setIsAdjustmentOpen(true)}
                    onRegisterEntry={() => setIsEntryOpen(true)}
                    onRemoveStock={() => setIsRemovalOpen(true)}
                />
                <StockRemovalDrawer
                    key={isRemovalOpen ? 'open' : 'closed'}
                    product={product}
                    open={isRemovalOpen}
                    onOpenChange={setIsRemovalOpen}
                />
                <StockEntryModal
                    baggingBatches={baggingBatches}
                    product={product}
                    open={isEntryOpen}
                    onOpenChange={setIsEntryOpen}
                />
                <StockAdjustmentModal
                    key={isAdjustmentOpen ? 'adjust-open' : 'adjust-closed'}
                    product={product}
                    open={isAdjustmentOpen}
                    onOpenChange={setIsAdjustmentOpen}
                />
            </div>
        </>
    );
}

EditProduct.layout = {
    breadcrumbs: [
        {
            title: 'Produtos',
            href: productsIndex(),
        },
        {
            title: 'Editar produto',
            href: productsIndex(),
        },
    ],
};
