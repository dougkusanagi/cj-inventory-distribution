import { Head, Link, router, useForm } from '@inertiajs/react';
import { PencilSimpleIcon, PlusCircleIcon } from '@phosphor-icons/react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Drawer,
    DrawerContent,
    DrawerDescription,
    DrawerFooter,
    DrawerHeader,
    DrawerTitle,
} from '@/components/ui/drawer';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { useIsMobile } from '@/hooks/use-mobile';
import { index as categoriesIndex } from '@/routes/categories';
import { index, store, update } from '@/routes/product-models';
import type { Paginated } from '@/types';

type CategoryOption = { id: number; name: string; sku_code: string };
type LinkedCategory = CategoryOption & {
    is_active: boolean;
    deleted_at: string | null;
};
type ProductModel = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
    categories: LinkedCategory[];
};

function categoryLabel(category: CategoryOption) {
    return `${category.sku_code} · ${category.name}`;
}

function ProductModelEditor({
    selected,
    categories,
    onClose,
}: {
    selected: ProductModel | null;
    categories: CategoryOption[];
    onClose: () => void;
}) {
    const side = useIsMobile() ? 'bottom' : 'right';
    const form = useForm({
        code: selected?.code ?? '',
        name: selected?.name ?? '',
        is_active: selected?.is_active ?? true,
        category_ids: selected?.categories.map(({ id }) => id) ?? [],
    });
    const options = [
        ...categories,
        ...(selected?.categories.filter(
            ({ id }) => !categories.some((category) => category.id === id),
        ) ?? []),
    ];

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const visit = { preserveScroll: true, onSuccess: onClose };

        if (selected) {
            form.transform(({ code: _code, ...data }) => data);
            form.put(update.url(selected.id), visit);
        } else {
            form.post(store.url(), visit);
        }
    }

    function toggle(id: number, checked: boolean) {
        form.setData(
            'category_ids',
            checked
                ? [...form.data.category_ids, id]
                : form.data.category_ids.filter((value) => value !== id),
        );
    }

    return (
        <Drawer
            open
            direction={side}
            dismissible={!form.processing}
            onOpenChange={(open) => {
                if (!open && !form.processing) onClose();
            }}
        >
            <DrawerContent side={side}>
                <DrawerHeader>
                    <DrawerTitle>
                        {selected ? 'Editar modelo' : 'Cadastrar modelo'}
                    </DrawerTitle>
                    <DrawerDescription>
                        O código do modelo e o da categoria formam o SKU pai.
                    </DrawerDescription>
                </DrawerHeader>
                <form
                    onSubmit={submit}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    <div className="grid gap-5 overflow-y-auto px-6 pb-6">
                        <div className="grid gap-2">
                            <Label htmlFor="product-model-code">
                                Código do modelo
                            </Label>
                            <Input
                                id="product-model-code"
                                required
                                maxLength={3}
                                pattern="[A-Za-z]{3}"
                                value={form.data.code}
                                onChange={(event) =>
                                    form.setData(
                                        'code',
                                        event.target.value.toUpperCase(),
                                    )
                                }
                                readOnly={Boolean(selected)}
                                disabled={form.processing}
                                aria-invalid={Boolean(form.errors.code)}
                                aria-describedby="product-model-code-help"
                            />
                            <p
                                id="product-model-code-help"
                                className="text-sm text-muted-foreground"
                            >
                                {selected
                                    ? 'O código fica fixo para preservar os SKUs.'
                                    : 'Use as três letras aprovadas, como SKI.'}
                            </p>
                            <InputError message={form.errors.code} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="product-model-name">
                                Nome do modelo
                            </Label>
                            <Input
                                id="product-model-name"
                                required
                                maxLength={100}
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                disabled={form.processing}
                                aria-invalid={Boolean(form.errors.name)}
                            />
                            <InputError message={form.errors.name} />
                        </div>
                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">
                                Categorias válidas
                            </legend>
                            {options.map((category) => (
                                <label
                                    key={category.id}
                                    className="flex min-h-11 items-center gap-3"
                                >
                                    <Checkbox
                                        checked={form.data.category_ids.includes(
                                            category.id,
                                        )}
                                        onCheckedChange={(checked) =>
                                            toggle(
                                                category.id,
                                                checked === true,
                                            )
                                        }
                                        disabled={form.processing}
                                    />
                                    <span className="wrap-anywhere">
                                        {categoryLabel(category)}
                                    </span>
                                </label>
                            ))}
                            <InputError
                                message={
                                    form.errors.category_ids ??
                                    Object.entries(form.errors).find(([key]) =>
                                        key.startsWith('category_ids.'),
                                    )?.[1]
                                }
                            />
                        </fieldset>
                        <div className="grid gap-2">
                            <div className="flex items-center justify-between gap-3">
                                <Label htmlFor="product-model-active">
                                    Modelo ativo
                                </Label>
                                <Switch
                                    id="product-model-active"
                                    checked={form.data.is_active}
                                    onCheckedChange={(value) =>
                                        form.setData('is_active', value)
                                    }
                                    disabled={form.processing}
                                />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                Modelos inativos ficam fora de novas seleções.
                            </p>
                            <InputError message={form.errors.is_active} />
                        </div>
                    </div>
                    <DrawerFooter className="border-t pt-4 sm:flex-row sm:justify-end">
                        <Button
                            type="button"
                            variant="ghost"
                            className="h-11"
                            disabled={form.processing}
                            onClick={onClose}
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            className="h-11"
                            disabled={form.processing}
                        >
                            {form.processing ? 'Salvando…' : 'Salvar modelo'}
                        </Button>
                    </DrawerFooter>
                </form>
            </DrawerContent>
        </Drawer>
    );
}

export default function ProductModelsIndex({
    models,
    categories,
    search,
}: {
    models: Paginated<ProductModel>;
    categories: CategoryOption[];
    search: string;
}) {
    const [editor, setEditor] = useState<{ model: ProductModel | null } | null>(
        null,
    );

    function filter(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const term = new FormData(event.currentTarget).get('search');
        router.get(index.url(), {
            search: typeof term === 'string' ? term : '',
        });
    }

    return (
        <div className="mx-auto grid w-full max-w-5xl gap-6 px-4 py-8 sm:px-6">
            <Head title="Modelos" />
            <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <h1 className="text-3xl font-semibold tracking-tight">
                    Modelos
                </h1>
                <Button
                    className="h-11"
                    disabled={categories.length === 0}
                    onClick={() => setEditor({ model: null })}
                >
                    <PlusCircleIcon /> Novo modelo
                </Button>
            </header>
            {categories.length === 0 && (
                <div className="flex flex-wrap items-center gap-2">
                    <p className="text-sm text-muted-foreground">
                        Informe o código de SKU em uma categoria ativa para
                        cadastrar um modelo.
                    </p>
                    <Button asChild variant="outline">
                        <Link href={categoriesIndex()}>
                            Gerenciar categorias
                        </Link>
                    </Button>
                </div>
            )}
            <form onSubmit={filter} className="flex items-end gap-2">
                <div className="grid min-w-0 flex-1 gap-2 sm:max-w-md">
                    <Label htmlFor="product-model-search">
                        Buscar por código ou nome
                    </Label>
                    <Input
                        id="product-model-search"
                        name="search"
                        defaultValue={search}
                    />
                </div>
                <Button type="submit" variant="secondary">
                    Buscar
                </Button>
            </form>
            <ul className="grid gap-3">
                {models.data.map((model) => (
                    <li
                        key={model.id}
                        className="flex items-start justify-between gap-3 rounded-xl border bg-card p-4"
                    >
                        <div className="grid min-w-0 gap-2">
                            <div className="flex flex-wrap items-center gap-2">
                                <strong>{model.code}</strong>
                                <span className="wrap-anywhere">
                                    {model.name}
                                </span>
                            </div>
                            <div className="flex flex-wrap gap-1">
                                <Badge
                                    variant={
                                        model.is_active
                                            ? 'secondary'
                                            : 'outline'
                                    }
                                >
                                    {model.is_active ? 'Ativo' : 'Inativo'}
                                </Badge>
                                {model.categories.map((category) => (
                                    <Badge
                                        key={category.id}
                                        variant="outline"
                                        className="max-w-full wrap-anywhere whitespace-normal"
                                    >
                                        {categoryLabel(category)}
                                        {(!category.is_active ||
                                            category.deleted_at) &&
                                            ' (inativa)'}
                                    </Badge>
                                ))}
                            </div>
                        </div>
                        <Button
                            variant="outline"
                            className="h-11"
                            aria-label={`Editar ${model.code} ${model.name}`}
                            onClick={() => setEditor({ model })}
                        >
                            <PencilSimpleIcon /> Editar
                        </Button>
                    </li>
                ))}
            </ul>
            {models.data.length === 0 && (
                <p className="text-muted-foreground">
                    {search
                        ? 'Nenhum modelo encontrado.'
                        : 'Nenhum modelo cadastrado.'}
                </p>
            )}
            {models.links.length > 3 && <Pagination links={models.links} />}
            {editor && (
                <ProductModelEditor
                    selected={editor.model}
                    categories={categories}
                    onClose={() => setEditor(null)}
                />
            )}
        </div>
    );
}

ProductModelsIndex.layout = {
    breadcrumbs: [{ title: 'Modelos', href: index() }],
};
