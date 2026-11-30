import { Form, Head, Link, usePage } from '@inertiajs/react';
import ManagePasskeys from '@/components/manage-passkeys';
import { Pagination } from '@/components/pagination';
import type { StoreOrderItem } from '@/components/store/order-receipt-card';
import { OrderReceiptCard } from '@/components/store/order-receipt-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { home, logout } from '@/routes';
import { confirmPasskeys } from '@/routes/store-account';
import type { Paginated, Passkey } from '@/types';

type StoreOrder = {
    code: string;
    status: string;
    submitted_at: string | null;
    completed_at: string | null;
    can_confirm_receipt: boolean;
    received_at: string | null;
    receipt_note: string | null;
    total_quantity: number;
    items: StoreOrderItem[];
};

export default function StoreAccount({
    storeName,
    orders,
    passkeys,
    canManagePasskeys,
    needsPasskeyConfirmation,
}: {
    storeName: string;
    orders: Paginated<StoreOrder>;
    passkeys: Passkey[];
    canManagePasskeys: boolean;
    needsPasskeyConfirmation: boolean;
}) {
    const { locale } = usePage().props;
    const awaiting = orders.data.filter((order) => order.can_confirm_receipt);
    const formatDate = (date: string) =>
        new Date(date + 'T00:00:00').toLocaleDateString(locale);

    return (
        <main className="mx-auto grid max-w-3xl gap-6 px-4 py-6 sm:px-6">
            <Head title="Minha loja" />
            <header className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="min-w-0 text-2xl font-semibold break-words">
                    {storeName}
                </h1>
                <div className="flex gap-2">
                    <Button asChild variant="outline" className="h-11">
                        <Link href={home()}>Catálogo</Link>
                    </Button>
                    <Form {...logout.form()}>
                        <Button type="submit" variant="ghost" className="h-11">
                            Sair
                        </Button>
                    </Form>
                </div>
            </header>
            {(canManagePasskeys || needsPasskeyConfirmation) && (
                <Card className="gap-4 p-4 sm:p-6">
                    {needsPasskeyConfirmation ? (
                        <>
                            <h2 className="text-lg font-semibold">
                                Chaves de acesso
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Confirme sua senha para adicionar ou remover uma
                                chave de acesso.
                            </p>
                            <Button
                                variant="outline"
                                className="self-start"
                                asChild
                            >
                                <Link href={confirmPasskeys()}>
                                    Confirmar senha
                                </Link>
                            </Button>
                        </>
                    ) : (
                        <ManagePasskeys passkeys={passkeys} canManagePasskeys />
                    )}
                </Card>
            )}
            {awaiting.length > 0 && (
                <Card className="gap-4 p-4 sm:p-6">
                    <div className="grid gap-1">
                        <h2 className="text-lg font-semibold">
                            Confirme o que chegou
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            A fábrica enviou{' '}
                            {awaiting.length === 1
                                ? 'um pedido'
                                : `${awaiting.length} pedidos`}
                            . Confira os sacos quando a remessa chegar.
                        </p>
                    </div>
                    {awaiting.map((order) => (
                        <OrderReceiptCard
                            key={order.code}
                            code={order.code}
                            completedAt={order.completed_at}
                            items={order.items}
                            locale={locale}
                        />
                    ))}
                </Card>
            )}
            <Card className="gap-4 p-4 sm:p-6">
                <h2 className="text-lg font-semibold">Pedidos da loja</h2>
                {orders.data.length ? (
                    <ul className="divide-y divide-border">
                        {orders.data.map((order) => {
                            const missing = order.items.filter(
                                (item) => item.missing_at_receipt,
                            );

                            return (
                                <li
                                    key={order.code}
                                    className="grid gap-1 py-3"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                                        <span className="flex flex-wrap items-baseline gap-x-3">
                                            <span className="font-medium">
                                                {order.code}
                                            </span>
                                            {order.submitted_at && (
                                                <time
                                                    dateTime={
                                                        order.submitted_at
                                                    }
                                                    className="text-sm text-muted-foreground"
                                                >
                                                    {formatDate(
                                                        order.submitted_at,
                                                    )}
                                                </time>
                                            )}
                                        </span>
                                        <span className="flex flex-wrap gap-2">
                                            <Badge variant="outline">
                                                {order.status}
                                            </Badge>
                                            {order.can_confirm_receipt && (
                                                <Badge>A conferir</Badge>
                                            )}
                                            {order.received_at &&
                                                (missing.length > 0 ? (
                                                    <Badge variant="destructive">
                                                        Recebido com{' '}
                                                        {missing.length}{' '}
                                                        {missing.length === 1
                                                            ? 'saco faltando'
                                                            : 'sacos faltando'}
                                                    </Badge>
                                                ) : (
                                                    <Badge variant="secondary">
                                                        Recebido
                                                    </Badge>
                                                ))}
                                        </span>
                                    </div>
                                    {order.received_at && (
                                        <p className="text-sm text-muted-foreground">
                                            Recebimento confirmado em{' '}
                                            {formatDate(order.received_at)}
                                            {missing.length > 0 &&
                                                `. Faltou: ${missing.map((item) => item.volume_code).join(', ')}`}
                                            {order.receipt_note &&
                                                ` — “${order.receipt_note}”`}
                                        </p>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                ) : (
                    <p className="text-muted-foreground">
                        Sua loja ainda não tem pedidos registrados.
                    </p>
                )}
                {orders.links.length > 3 && <Pagination links={orders.links} />}
            </Card>
        </main>
    );
}
