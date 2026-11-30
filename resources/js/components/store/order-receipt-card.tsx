import { useForm } from '@inertiajs/react';
import { PackageIcon, WarningIcon } from '@phosphor-icons/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { receipt } from '@/routes/store-account';

export type StoreOrderItem = {
    id: number;
    volume_code: string;
    product_code: string;
    product_name: string;
    total_quantity: number;
    missing_at_receipt: boolean;
};

const pieces = (n: number) => `${n} ${n === 1 ? 'peça' : 'peças'}`;
const sacks = (n: number) => `${n} ${n === 1 ? 'saco' : 'sacos'}`;

export function OrderReceiptCard({
    code,
    completedAt,
    items,
    locale,
}: {
    code: string;
    completedAt: string | null;
    items: StoreOrderItem[];
    locale: string;
}) {
    const [arrived, setArrived] = useState<Set<number>>(
        () => new Set(items.map((item) => item.id)),
    );
    const form = useForm<{ missing_item_ids: number[]; receipt_note: string }>({
        missing_item_ids: [],
        receipt_note: '',
    });
    const missing = items.filter((item) => !arrived.has(item.id));
    const errors = form.errors as Record<string, string | undefined>;

    const toggle = (id: number, checked: boolean) => {
        const next = new Set(arrived);

        if (checked) {
            next.add(id);
        } else {
            next.delete(id);
        }

        setArrived(next);
        form.setData(
            'missing_item_ids',
            items.filter((item) => !next.has(item.id)).map((item) => item.id),
        );
    };

    return (
        <form
            aria-label={`Recebimento do pedido ${code}`}
            className="grid gap-4 rounded-xl border border-primary/40 bg-primary/5 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.submit(receipt(code), { preserveScroll: true });
            }}
        >
            <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h3 className="font-semibold">Pedido {code}</h3>
                <p className="text-sm text-muted-foreground">
                    {sacks(items.length)} ·{' '}
                    {pieces(
                        items.reduce(
                            (sum, item) => sum + item.total_quantity,
                            0,
                        ),
                    )}
                    {completedAt &&
                        ` · enviado em ${new Date(completedAt + 'T00:00:00').toLocaleDateString(locale)}`}
                </p>
            </div>
            <fieldset className="grid gap-2">
                <legend className="mb-2 text-sm font-medium">
                    Desmarque os sacos que não chegaram
                </legend>
                {items.map((item) => {
                    const checked = arrived.has(item.id);

                    return (
                        <Label
                            key={item.id}
                            className={`flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border bg-card px-3 py-2 font-normal ${checked ? '' : 'border-destructive/60 bg-destructive/5'}`}
                        >
                            <Checkbox
                                checked={checked}
                                onCheckedChange={(value) =>
                                    toggle(item.id, value === true)
                                }
                                aria-label={`Saco ${item.volume_code} chegou`}
                            />
                            <PackageIcon
                                aria-hidden
                                className="size-5 shrink-0 text-muted-foreground"
                            />
                            <span className="grid min-w-0 flex-1">
                                <span
                                    className="truncate text-sm font-medium"
                                    title={item.product_name}
                                >
                                    {item.product_name}
                                </span>
                                <span
                                    className="truncate font-mono text-xs text-muted-foreground"
                                    title={`${item.volume_code} · ${item.product_code}`}
                                >
                                    {item.volume_code} · {item.product_code}
                                </span>
                            </span>
                            <span className="shrink-0 text-right text-sm tabular-nums">
                                {checked
                                    ? pieces(item.total_quantity)
                                    : 'Não chegou'}
                            </span>
                        </Label>
                    );
                })}
                <InputError message={errors.missing_item_ids} />
            </fieldset>
            {missing.length > 0 && (
                <div className="grid gap-2">
                    <Label
                        htmlFor={`receipt-note-${code}`}
                        className="flex items-center gap-2"
                    >
                        <WarningIcon
                            aria-hidden
                            className="size-4 text-destructive"
                        />
                        O que aconteceu com{' '}
                        {missing.length === 1
                            ? 'o saco que não chegou'
                            : `os ${missing.length} sacos que não chegaram`}
                        ?
                    </Label>
                    <Textarea
                        id={`receipt-note-${code}`}
                        value={form.data.receipt_note}
                        onChange={(event) =>
                            form.setData('receipt_note', event.target.value)
                        }
                        maxLength={1000}
                        required
                        placeholder="Ex.: o saco não veio na remessa."
                    />
                    <InputError message={errors.receipt_note} />
                </div>
            )}
            <InputError message={errors.receipt} />
            <div className="flex flex-wrap items-center gap-3">
                <Button
                    type="submit"
                    className="h-11"
                    disabled={form.processing}
                >
                    {form.processing && <Spinner />}
                    {missing.length === 0
                        ? 'Confirmar que tudo chegou'
                        : `Confirmar com ${sacks(missing.length)} faltando`}
                </Button>
                <p className="text-xs text-muted-foreground">
                    Confira antes de enviar: depois de confirmado, a loja não
                    consegue alterar.
                </p>
            </div>
        </form>
    );
}
