import { Head, Link, router, useForm } from '@inertiajs/react';
import { PlusCircleIcon } from '@phosphor-icons/react';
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
import { SearchableSelect } from '@/components/ui/searchable-select';
import { useIsMobile } from '@/hooks/use-mobile';
import { index, store, update } from '@/routes/product-appearances';
import { index as colorsIndex } from '@/routes/product-colors';
import { index as washesIndex } from '@/routes/wash-types';
import type { Paginated } from '@/types';

type Option = { id: number; name: string };
type Source = Option & { is_active: boolean };
type Appearance = {
    id: number;
    code: string;
    color: Source;
    wash_type: Source;
    is_active: boolean;
};

function AppearanceEditor({
    colors,
    washTypes,
    onClose,
}: {
    colors: Option[];
    washTypes: Option[];
    onClose: () => void;
}) {
    const side = useIsMobile() ? 'bottom' : 'right';
    const form = useForm({ product_color_id: '', wash_type_id: '', code: '' });
    const fields = [
        { field: 'product_color_id', label: 'Cor', options: colors },
        { field: 'wash_type_id', label: 'Tipo de lavagem', options: washTypes },
    ] as const;

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(store.url(), { preserveScroll: true, onSuccess: onClose });
    }

    return (
        <Drawer
            open
            direction={side}
            dismissible={!form.processing}
            onOpenChange={(open) => {
                if (!open) onClose();
            }}
        >
            <DrawerContent side={side}>
                <DrawerHeader>
                    <DrawerTitle>Cadastrar aparência</DrawerTitle>
                    <DrawerDescription>
                        Use o código de três letras aprovado para esta
                        combinação.
                    </DrawerDescription>
                </DrawerHeader>
                <form
                    onSubmit={submit}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    <div className="grid gap-4 overflow-y-auto px-6 pb-6">
                        {fields.map(({ field, label, options }) => (
                            <div className="grid gap-2" key={field}>
                                <Label htmlFor={field}>{label}</Label>
                                <SearchableSelect
                                    id={field}
                                    label={label}
                                    value={form.data[field]}
                                    options={options.map(({ id, name }) => ({
                                        value: String(id),
                                        label: name,
                                    }))}
                                    onValueChange={(value) =>
                                        form.setData(field, value)
                                    }
                                    disabled={form.processing}
                                    invalid={Boolean(form.errors[field])}
                                />
                                <InputError message={form.errors[field]} />
                            </div>
                        ))}
                        <div className="grid gap-2">
                            <Label htmlFor="appearance-code">
                                Código da aparência
                            </Label>
                            <Input
                                id="appearance-code"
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
                                disabled={form.processing}
                                aria-invalid={Boolean(form.errors.code)}
                            />
                            <InputError message={form.errors.code} />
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
                            {form.processing ? 'Salvando…' : 'Salvar aparência'}
                        </Button>
                    </DrawerFooter>
                </form>
            </DrawerContent>
        </Drawer>
    );
}

export default function ProductAppearancesIndex({
    appearances,
    colors,
    washTypes,
    search,
}: {
    appearances: Paginated<Appearance>;
    colors: Option[];
    washTypes: Option[];
    search: string;
}) {
    const [editor, setEditor] = useState(false);
    const [statusError, setStatusError] = useState<string>();
    const [pending, setPending] = useState<number | null>(null);
    const ready = colors.length > 0 && washTypes.length > 0;

    function filter(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const term = new FormData(event.currentTarget).get('search');
        router.get(index.url(), {
            search: typeof term === 'string' ? term : '',
        });
    }

    return (
        <div className="mx-auto grid w-full max-w-5xl gap-6 px-4 py-8 sm:px-6">
            <Head title="Aparências" />
            <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <h1 className="text-3xl font-semibold tracking-tight">
                    Aparências
                </h1>
                <Button
                    className="h-11"
                    disabled={!ready}
                    onClick={() => setEditor(true)}
                >
                    <PlusCircleIcon /> Nova aparência
                </Button>
            </header>
            {!ready && (
                <div className="flex flex-wrap items-center gap-2">
                    <p className="text-sm text-muted-foreground">
                        Cadastre ou ative uma cor e um tipo de lavagem para
                        criar uma aparência.
                    </p>
                    {!colors.length && (
                        <Button asChild variant="outline">
                            <Link href={colorsIndex()}>Gerenciar cores</Link>
                        </Button>
                    )}
                    {!washTypes.length && (
                        <Button asChild variant="outline">
                            <Link href={washesIndex()}>Gerenciar lavagens</Link>
                        </Button>
                    )}
                </div>
            )}
            <form onSubmit={filter} className="flex items-end gap-2">
                <div className="grid min-w-0 flex-1 gap-2 sm:max-w-md">
                    <Label htmlFor="appearance-search">
                        Buscar por código, cor ou lavagem
                    </Label>
                    <Input
                        id="appearance-search"
                        name="search"
                        defaultValue={search}
                    />
                </div>
                <Button type="submit" variant="secondary">
                    Buscar
                </Button>
            </form>
            <InputError message={statusError} />
            <ul className="grid gap-3">
                {appearances.data.map((appearance) => {
                    const blocked =
                        !appearance.color.is_active ||
                        !appearance.wash_type.is_active;

                    return (
                        <li
                            key={appearance.id}
                            className="grid gap-3 rounded-xl border bg-card p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center"
                        >
                            <div className="grid gap-1">
                                <strong>{appearance.code}</strong>
                                <span className="wrap-anywhere">
                                    {appearance.color.name} ·{' '}
                                    {appearance.wash_type.name}
                                </span>
                                <Badge variant="secondary">
                                    {!appearance.is_active
                                        ? 'Inativa'
                                        : blocked
                                          ? 'Cor ou lavagem inativa'
                                          : 'Ativa'}
                                </Badge>
                            </div>
                            <Button
                                variant="outline"
                                className="h-11"
                                disabled={
                                    pending !== null ||
                                    (!appearance.is_active && blocked)
                                }
                                onClick={() => {
                                    setPending(appearance.id);
                                    setStatusError(undefined);
                                    router.put(
                                        update.url(appearance.id),
                                        { is_active: !appearance.is_active },
                                        {
                                            preserveScroll: true,
                                            onError: (errors) =>
                                                setStatusError(
                                                    errors.product_color_id ??
                                                        errors.wash_type_id ??
                                                        errors.is_active,
                                                ),
                                            onFinish: () => setPending(null),
                                        },
                                    );
                                }}
                            >
                                {pending === appearance.id
                                    ? 'Salvando…'
                                    : appearance.is_active
                                      ? 'Desativar'
                                      : 'Reativar'}
                            </Button>
                        </li>
                    );
                })}
            </ul>
            {appearances.data.length === 0 && (
                <p className="text-muted-foreground">
                    {search
                        ? 'Nenhuma aparência encontrada.'
                        : 'Nenhuma aparência cadastrada.'}
                </p>
            )}
            {appearances.links.length > 3 && (
                <Pagination links={appearances.links} />
            )}
            {editor && (
                <AppearanceEditor
                    colors={colors}
                    washTypes={washTypes}
                    onClose={() => setEditor(false)}
                />
            )}
        </div>
    );
}

ProductAppearancesIndex.layout = {
    breadcrumbs: [{ title: 'Aparências', href: index() }],
};
