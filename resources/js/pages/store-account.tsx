import { Form, Head, Link, usePage } from '@inertiajs/react';
import ManagePasskeys from '@/components/manage-passkeys';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { home, logout } from '@/routes';
import { confirmPasskeys } from '@/routes/store-account';
import type { Paginated, Passkey } from '@/types';

type StoreOrder = {
    code: string;
    status: string;
    submitted_at: string | null;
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
            <Card className="gap-4 p-4 sm:p-6">
                <h2 className="text-lg font-semibold">Pedidos da loja</h2>
                {orders.data.length ? (
                    <ul className="divide-y divide-border">
                        {orders.data.map((order) => (
                            <li
                                key={order.code}
                                className="flex flex-wrap justify-between gap-x-4 gap-y-1 py-3"
                            >
                                <span className="font-medium">
                                    {order.code}
                                </span>
                                {order.submitted_at && (
                                    <time dateTime={order.submitted_at}>
                                        {new Date(
                                            order.submitted_at + 'T00:00:00',
                                        ).toLocaleDateString(locale)}
                                    </time>
                                )}
                                <span>{order.status}</span>
                            </li>
                        ))}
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
