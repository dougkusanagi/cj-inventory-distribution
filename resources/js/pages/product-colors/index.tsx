import { Head, router, useForm } from '@inertiajs/react';
import { PencilSimpleIcon, PlusCircleIcon } from '@phosphor-icons/react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { index, store, update } from '@/routes/product-colors';
import type { Paginated } from '@/types';

type ProductColor = {
    id: number;
    name: string;
    is_active: boolean;
};

function ProductColorEditor({
    selected,
    onClose,
}: {
    selected: ProductColor | null;
    onClose: () => void;
}) {
    const mobile = useIsMobile();
    const side = mobile ? 'bottom' : 'right';
    const form = useForm({
        name: selected?.name ?? '',
        is_active: selected?.is_active ?? true,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (selected) {
            form.put(update.url(selected.id), options);
        } else {
            form.post(store.url(), options);
        }
    }

    return (
        <Drawer
            direction={side}
            open
            dismissible={!form.processing}
            onOpenChange={(open) => {
                if (!open && !form.processing) onClose();
            }}
        >
            <DrawerContent side={side}>
                <DrawerHeader>
                    <DrawerTitle>
                        {selected ? 'Editar cor' : 'Cadastrar cor'}
                    </DrawerTitle>
                    <DrawerDescription>
                        Identifique a cor usada na aparência da peça.
                    </DrawerDescription>
                </DrawerHeader>
                <form
                    onSubmit={submit}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    <div className="grid gap-5 overflow-y-auto px-6 pb-6">
                        <div className="grid gap-2">
                            <Label htmlFor="product-color-name">
                                Nome da cor
                            </Label>
                            <Input
                                id="product-color-name"
                                required
                                maxLength={100}
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                aria-invalid={Boolean(form.errors.name)}
                                aria-describedby={
                                    form.errors.name
                                        ? 'product-color-name-error'
                                        : undefined
                                }
                                disabled={form.processing}
                            />
                            <InputError
                                id="product-color-name-error"
                                message={form.errors.name}
                            />
                        </div>
                        <div className="grid gap-2">
                            <div className="flex items-center justify-between gap-3">
                                <Label htmlFor="product-color-active">
                                    Cor ativa
                                </Label>
                                <Switch
                                    id="product-color-active"
                                    checked={form.data.is_active}
                                    onCheckedChange={(value) =>
                                        form.setData('is_active', value)
                                    }
                                    disabled={form.processing}
                                />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                Cores inativas ficam fora de novas seleções.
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
                            {form.processing ? 'Salvando…' : 'Salvar cor'}
                        </Button>
                    </DrawerFooter>
                </form>
            </DrawerContent>
        </Drawer>
    );
}

export default function ProductColorsIndex({
    colors,
    search,
}: {
    colors: Paginated<ProductColor>;
    search: string;
}) {
    const [editor, setEditor] = useState<{ color: ProductColor | null } | null>(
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
            <Head title="Cores" />
            <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <h1 className="text-3xl font-semibold tracking-tight">Cores</h1>
                <Button
                    className="h-11"
                    onClick={() => setEditor({ color: null })}
                >
                    <PlusCircleIcon /> Nova cor
                </Button>
            </header>
            <form onSubmit={filter} className="flex items-end gap-2">
                <div className="grid min-w-0 flex-1 gap-2 sm:max-w-md">
                    <Label htmlFor="color-search">Buscar cor</Label>
                    <Input
                        id="color-search"
                        name="search"
                        defaultValue={search}
                    />
                </div>
                <Button type="submit" variant="secondary">
                    Buscar
                </Button>
            </form>
            <ul className="grid gap-3">
                {colors.data.map((color) => (
                    <li
                        key={color.id}
                        className="flex items-center justify-between gap-3 rounded-xl border bg-card p-4"
                    >
                        <div className="grid min-w-0 gap-2">
                            <span className="font-semibold wrap-anywhere">
                                {color.name}
                            </span>
                            <Badge
                                variant={
                                    color.is_active ? 'secondary' : 'outline'
                                }
                            >
                                {color.is_active ? 'Ativa' : 'Inativa'}
                            </Badge>
                        </div>
                        <Button
                            variant="outline"
                            className="h-11"
                            aria-label={`Editar ${color.name}`}
                            onClick={() => setEditor({ color })}
                        >
                            <PencilSimpleIcon /> Editar
                        </Button>
                    </li>
                ))}
            </ul>
            {colors.data.length === 0 && (
                <p className="text-muted-foreground">
                    {search
                        ? 'Nenhuma cor encontrada.'
                        : 'Nenhuma cor cadastrada.'}
                </p>
            )}
            {colors.links.length > 3 && <Pagination links={colors.links} />}
            {editor && (
                <ProductColorEditor
                    selected={editor.color}
                    onClose={() => setEditor(null)}
                />
            )}
        </div>
    );
}

ProductColorsIndex.layout = {
    breadcrumbs: [{ title: 'Cores', href: index() }],
};
