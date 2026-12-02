import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArchiveIcon,
    ArrowLeftIcon,
    ArrowUUpLeftIcon,
    CheckCircleIcon,
    ClipboardTextIcon,
    ClockIcon,
    DotsThreeIcon,
    NotePencilIcon,
    PaperPlaneTiltIcon,
    PencilSimpleIcon,
    ReceiptIcon,
} from '@phosphor-icons/react';
import type { Icon as PhosphorIcon } from '@phosphor-icons/react';
import { useRef, useState } from 'react';
import ImageCarousel from '@/components/image-carousel';
import InputError from '@/components/input-error';
import { formatMoney } from '@/components/ui/amount-inputs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import {
    index,
    product as productRoute,
    transition,
} from '@/routes/technical-sheets';
import { CostEditor } from './cost-editor';
import type {
    Costs,
    MaterialLine,
    MaterialOption,
    Sheet,
    SheetProduct,
    Status,
} from './data';
import { materialRoleLabels, statusLabels } from './data';
import { PrintSheet } from './print-sheet';
import { RevisionDrawer } from './revision-drawer';
import { TechnicalEditor } from './technical-editor';

const actions = {
    draft: {
        icon: ArrowUUpLeftIcon,
        label: 'Devolver ao rascunho',
        description: 'Explique o que deve ser corrigido na ficha.',
    },
    in_review: {
        icon: PaperPlaneTiltIcon,
        label: 'Enviar para revisão',
        description:
            'O Administrador poderá conferir os custos e aprovar a ficha.',
    },
    approved: {
        icon: CheckCircleIcon,
        label: 'Aprovar revisão',
        description:
            'A ficha guardará os preços vigentes. A aprovação substitui a revisão aprovada anterior.',
    },
    obsolete: {
        icon: ArchiveIcon,
        label: 'Marcar como obsoleta',
        description: 'A revisão ficará disponível no histórico e sairá de uso.',
    },
} satisfies Record<
    Status,
    { icon: PhosphorIcon; label: string; description: string }
>;

const statusStyles = {
    draft: { icon: PencilSimpleIcon, className: '' },
    in_review: {
        icon: ClockIcon,
        className: 'bg-amber-500/12 text-amber-900 dark:text-amber-200',
    },
    approved: {
        icon: CheckCircleIcon,
        className: 'bg-emerald-500/12 text-emerald-900 dark:text-emerald-200',
    },
    obsolete: {
        icon: ArchiveIcon,
        className: 'bg-muted text-muted-foreground',
    },
} satisfies Record<Status, { icon: PhosphorIcon; className: string }>;

function TransitionForm({
    target,
    sheet,
    onClose,
}: {
    target: Status;
    sheet: Sheet;
    onClose: () => void;
}) {
    const action = actions[target];
    const form = useForm({
        version: sheet.version,
        status: target,
        reason: '',
    });

    return (
        <RevisionDrawer
            title={action.label}
            description={action.description}
            submitLabel={action.label}
            processing={form.processing}
            error={form.errors.version ?? form.errors.status}
            onClose={onClose}
            onSubmit={(event) => {
                event.preventDefault();
                form.submit(transition(sheet.id), {
                    preserveScroll: true,
                    onSuccess: onClose,
                });
            }}
        >
            {target === 'draft' && (
                <div className="grid gap-2">
                    <Label htmlFor="return-reason">Motivo da devolução</Label>
                    <Textarea
                        id="return-reason"
                        required
                        maxLength={1000}
                        value={form.data.reason}
                        onChange={(event) =>
                            form.setData('reason', event.target.value)
                        }
                    />
                    <InputError message={form.errors.reason} />
                </div>
            )}
        </RevisionDrawer>
    );
}

function CostOverview({
    costs,
    materials,
    editable,
    onEdit,
}: {
    costs: Costs;
    materials: MaterialLine[];
    editable: boolean;
    onEdit: (button: HTMLButtonElement) => void;
}) {
    const { locale } = usePage().props;
    const money = (value: string | null) =>
        value === null ? null : formatMoney(value, locale);
    const percentage = new Intl.NumberFormat(locale, {
        style: 'percent',
        maximumFractionDigits: 2,
    });
    const percent = (value: string | null) =>
        value === null ? null : percentage.format(Number(value) / 100);
    const materialNames = new Map(
        materials.map((item) => [item.id, item.material_name]),
    );

    return (
        <section aria-labelledby="sheet-costs" className="min-w-0">
            <Card className="gap-4 p-4 sm:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2
                        id="sheet-costs"
                        className="flex items-center gap-2 text-lg font-semibold"
                    >
                        <ReceiptIcon className="size-5 text-highlight" />
                        Custos
                    </h2>
                    {editable && (
                        <Button
                            variant="outline"
                            className="h-11 w-full sm:w-auto"
                            onClick={(event) => onEdit(event.currentTarget)}
                        >
                            <PencilSimpleIcon />
                            Editar custos
                        </Button>
                    )}
                </div>
                <dl className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 rounded-lg bg-muted/70 px-3 py-2.5 text-sm">
                    <dt className="font-semibold">Custo comum</dt>
                    <dd className="font-semibold text-highlight tabular-nums">
                        {costs.summary.baseTotal === null
                            ? 'Faltam preços vigentes'
                            : money(costs.summary.baseTotal)}
                    </dd>
                </dl>
                {costs.items.length > 0 && (
                    <dl className="grid gap-2 text-sm">
                        {costs.items.map((item) => (
                            <div
                                className="flex items-baseline justify-between gap-3"
                                key={item.cost_item_id}
                            >
                                <dt className="min-w-0 wrap-anywhere text-muted-foreground">
                                    {item.cost_name}
                                </dt>
                                <dd className="max-w-[70%] text-right font-medium wrap-anywhere tabular-nums">
                                    {money(item.amount)}
                                    {item.surcharge_value !== null &&
                                        ` + ${item.surcharge_type === 'fixed' ? money(item.surcharge_value) : percent(item.surcharge_value)}`}
                                </dd>
                            </div>
                        ))}
                    </dl>
                )}
                {costs.summary.lines.length > 0 && (
                    <ul className="divide-y border-t">
                        {costs.summary.lines.map((line) => {
                            const details: [string, string | null][] = [
                                [
                                    'Custo do insumo',
                                    money(line.material_cost) ??
                                        'Sem preço vigente',
                                ],
                                ['Custo total', money(line.total)],
                                ['Venda', money(line.sale_price)],
                                ['Lucro', money(line.profit)],
                                ['Margem', percent(line.margin)],
                            ];

                            return (
                                <li className="py-3.5 last:pb-0" key={line.id}>
                                    <h3 className="text-sm font-semibold wrap-anywhere">
                                        {materialNames.get(line.id)}
                                    </h3>
                                    <dl className="mt-2 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                                        {details.map(([label, value]) =>
                                            value === null ? null : (
                                                <div
                                                    key={label}
                                                    className="min-w-0"
                                                >
                                                    <dt className="text-xs text-muted-foreground">
                                                        {label}
                                                    </dt>
                                                    <dd className="font-medium wrap-anywhere tabular-nums">
                                                        {value}
                                                    </dd>
                                                </div>
                                            ),
                                        )}
                                    </dl>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </Card>
        </section>
    );
}

export default function ShowTechnicalSheet({
    product,
    sheet,
    materials,
    materialOptions,
    costs,
}: {
    product: SheetProduct;
    sheet: Sheet;
    materials: MaterialLine[];
    materialOptions?: MaterialOption[];
    costs?: Costs;
}) {
    const [editor, setEditor] = useState<'technical' | 'costs' | Status | null>(
        null,
    );
    const trigger = useRef<HTMLButtonElement | null>(null);
    const revisionMenuTrigger = useRef<HTMLButtonElement | null>(null);
    const heading = useRef<HTMLHeadingElement | null>(null);
    const { locale } = usePage().props;
    const quantity = new Intl.NumberFormat(locale, {
        maximumFractionDigits: 3,
    });
    const open = (
        target: NonNullable<typeof editor>,
        button: HTMLButtonElement,
    ) => {
        trigger.current = button;
        setEditor(target);
    };
    const close = () => {
        setEditor(null);
        requestAnimationFrame(() =>
            (trigger.current?.isConnected
                ? trigger.current
                : heading.current
            )?.focus(),
        );
    };
    const canEditCosts =
        !product.archived &&
        (sheet.status === 'draft' || sheet.status === 'in_review');
    let primaryAction: 'in_review' | 'approved' | undefined;
    let secondaryAction: 'draft' | 'obsolete' | undefined;
    if (!product.archived) {
        if (sheet.status === 'draft') {
            primaryAction = 'in_review';
        }
        if (sheet.status === 'in_review' && costs) {
            primaryAction = 'approved';
            secondaryAction = 'draft';
        }
        if (sheet.status === 'approved' && costs) {
            secondaryAction = 'obsolete';
        }
    }
    const PrimaryIcon = primaryAction && actions[primaryAction].icon;
    const SecondaryIcon = secondaryAction && actions[secondaryAction].icon;
    const { icon: StatusIcon, className: statusClassName } =
        statusStyles[sheet.status];
    const hasImages = product.images.length > 0;

    return (
        <>
            <Head title={`Ficha técnica de ${product.name}`} />
            <div className="mx-auto grid w-full max-w-6xl min-w-0 gap-4 px-4 pt-4 pb-8 sm:gap-5 sm:px-6 sm:pt-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <Button asChild variant="ghost" className="h-11">
                        <Link
                            href={
                                product.archived
                                    ? index()
                                    : productRoute(product.id)
                            }
                            aria-label={
                                product.archived
                                    ? undefined
                                    : 'Voltar às revisões'
                            }
                        >
                            <ArrowLeftIcon weight="bold" />
                            {product.archived ? 'Fichas técnicas' : 'Revisões'}
                        </Link>
                    </Button>
                    <div className="flex items-center gap-2">
                        <PrintSheet
                            product={product}
                            sheet={sheet}
                            materials={materials}
                            costs={
                                costs && {
                                    items: costs.items,
                                    summary: costs.summary,
                                    sales: [],
                                }
                            }
                            showOptions
                        />
                        {secondaryAction && SecondaryIcon && (
                            <DropdownMenu modal={false}>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        ref={revisionMenuTrigger}
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        className="size-11"
                                        aria-label="Ações da revisão"
                                    >
                                        <DotsThreeIcon weight="bold" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    onCloseAutoFocus={(event) => {
                                        if (
                                            editor &&
                                            trigger.current ===
                                                revisionMenuTrigger.current
                                        ) {
                                            event.preventDefault();
                                        }
                                    }}
                                >
                                    <DropdownMenuItem
                                        className="min-h-11"
                                        onSelect={() => {
                                            if (revisionMenuTrigger.current) {
                                                open(
                                                    secondaryAction,
                                                    revisionMenuTrigger.current,
                                                );
                                            }
                                        }}
                                    >
                                        <SecondaryIcon />
                                        {actions[secondaryAction].label}
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
                    </div>
                </div>

                <header className="ds-surface grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-4 gap-y-4 p-4 sm:gap-x-6 sm:p-6">
                    {hasImages && (
                        <div className="col-start-1 row-start-1 aspect-square w-28 overflow-hidden rounded-xl bg-muted sm:w-36 md:row-span-2 lg:w-44 [&_img]:object-contain">
                            <ImageCarousel
                                images={product.images.map(
                                    (image) => image.url,
                                )}
                                alt={product.name}
                                loading="eager"
                                compact
                            />
                        </div>
                    )}
                    <div
                        className={cn(
                            'grid min-w-0 gap-2',
                            hasImages ? 'col-start-2' : 'col-span-full',
                        )}
                    >
                        <h1
                            ref={heading}
                            tabIndex={-1}
                            className="text-2xl leading-tight font-semibold tracking-tight wrap-anywhere sm:text-3xl"
                        >
                            {product.name}
                        </h1>
                        <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                            <span className="text-sm font-medium">
                                Revisão {sheet.revision}
                            </span>
                            <Badge
                                variant="secondary"
                                className={statusClassName}
                            >
                                <StatusIcon />
                                {statusLabels[sheet.status]}
                            </Badge>
                        </div>
                    </div>
                    <div
                        className={cn(
                            'col-span-full flex min-w-0 flex-col gap-4 border-t pt-4 md:flex-row md:flex-wrap md:items-end md:justify-between',
                            hasImages && 'md:col-span-1 md:col-start-2',
                        )}
                    >
                        <dl className="grid grid-cols-[repeat(auto-fit,minmax(5rem,1fr))] gap-x-4 gap-y-2 md:flex md:flex-wrap md:gap-x-7">
                            <div className="min-w-0">
                                <dt className="text-xs text-muted-foreground">
                                    Código
                                </dt>
                                <dd className="text-sm font-medium wrap-anywhere tabular-nums">
                                    {product.code}
                                </dd>
                            </div>
                            {product.model && (
                                <div className="min-w-0">
                                    <dt className="text-xs text-muted-foreground">
                                        Modelo
                                    </dt>
                                    <dd className="text-sm font-medium wrap-anywhere">
                                        {product.model}
                                    </dd>
                                </div>
                            )}
                            <div className="min-w-0">
                                <dt className="text-xs text-muted-foreground">
                                    Lavagem
                                </dt>
                                <dd className="text-sm font-medium wrap-anywhere">
                                    {product.wash_type ?? 'Não informada'}
                                </dd>
                            </div>
                        </dl>
                        {primaryAction && PrimaryIcon && (
                            <Button
                                className="h-11"
                                onClick={(event) =>
                                    open(primaryAction, event.currentTarget)
                                }
                            >
                                <PrimaryIcon />
                                {actions[primaryAction].label}
                            </Button>
                        )}
                    </div>
                </header>

                {sheet.review_note && (
                    <section
                        aria-labelledby="sheet-review-note"
                        className="flex items-start gap-3 rounded-xl border bg-accent/45 p-4 sm:px-5"
                    >
                        <ArrowUUpLeftIcon className="mt-0.5 size-5 shrink-0 text-highlight" />
                        <div className="min-w-0">
                            <h2
                                id="sheet-review-note"
                                className="text-sm font-semibold"
                            >
                                Última devolução
                            </h2>
                            <p className="mt-1 text-sm/6 wrap-anywhere whitespace-pre-wrap">
                                {sheet.review_note}
                            </p>
                        </div>
                    </section>
                )}

                <div
                    className={cn(
                        'grid min-w-0 items-start gap-4 sm:gap-5',
                        costs && 'lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]',
                    )}
                >
                    <section
                        aria-labelledby="sheet-technical"
                        className="min-w-0"
                    >
                        <Card className="gap-4 p-4 sm:p-6">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2
                                    id="sheet-technical"
                                    className="flex items-center gap-2 text-lg font-semibold"
                                >
                                    <ClipboardTextIcon className="size-5 text-highlight" />
                                    Dados técnicos
                                </h2>
                                {materialOptions && (
                                    <Button
                                        variant="outline"
                                        className="h-11 w-full sm:w-auto"
                                        onClick={(event) =>
                                            open(
                                                'technical',
                                                event.currentTarget,
                                            )
                                        }
                                    >
                                        <PencilSimpleIcon />
                                        Editar dados técnicos
                                    </Button>
                                )}
                            </div>

                            <div className="rounded-xl bg-muted/55 px-4 py-3.5">
                                <h3 className="flex items-center gap-2 text-sm font-semibold">
                                    <NotePencilIcon className="size-4 text-muted-foreground" />
                                    Instruções
                                </h3>
                                <p
                                    className={cn(
                                        'mt-1.5 max-w-[68ch] text-sm/6 wrap-anywhere whitespace-pre-wrap',
                                        !sheet.instructions &&
                                            'text-muted-foreground',
                                    )}
                                >
                                    {sheet.instructions ||
                                        'Nenhuma instrução registrada.'}
                                </p>
                            </div>

                            <div>
                                <h3 className="text-sm font-semibold">
                                    Insumos por peça
                                </h3>
                                {materials.length === 0 ? (
                                    <p className="mt-1.5 text-sm/6 text-muted-foreground">
                                        Ainda não há insumos nesta revisão.
                                    </p>
                                ) : (
                                    <ul className="mt-2 divide-y border-t">
                                        {materials.map((item) => (
                                            <li
                                                className="flex items-start justify-between gap-3 py-3 text-sm last:pb-0"
                                                key={item.id}
                                            >
                                                <div className="min-w-0">
                                                    <p className="font-medium wrap-anywhere">
                                                        {item.material_name}
                                                    </p>
                                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                                        {
                                                            materialRoleLabels[
                                                                item.role
                                                            ]
                                                        }
                                                    </p>
                                                </div>
                                                <div className="max-w-[45%] text-right">
                                                    <p className="font-semibold wrap-anywhere tabular-nums">
                                                        {quantity.format(
                                                            Number(
                                                                item.quantity,
                                                            ),
                                                        )}
                                                    </p>
                                                    <p className="mt-0.5 text-xs wrap-anywhere text-muted-foreground">
                                                        {item.unit}
                                                    </p>
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                        </Card>
                    </section>
                    {costs && (
                        <CostOverview
                            costs={costs}
                            materials={materials}
                            editable={canEditCosts}
                            onEdit={(button) => open('costs', button)}
                        />
                    )}
                </div>
            </div>
            {editor === 'technical' && materialOptions && (
                <TechnicalEditor
                    product={product}
                    sheet={sheet}
                    materials={materials}
                    options={materialOptions}
                    onClose={close}
                />
            )}
            {editor === 'costs' && costs && (
                <CostEditor
                    product={product}
                    sheet={sheet}
                    materials={materials}
                    costs={costs}
                    onClose={close}
                />
            )}
            {editor && editor !== 'technical' && editor !== 'costs' && (
                <TransitionForm target={editor} sheet={sheet} onClose={close} />
            )}
        </>
    );
}
