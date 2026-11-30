<?php

namespace Database\Seeders;

use App\Actions\Orders\CompleteOrder;
use App\Actions\Orders\ConfirmOrderReceipt;
use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\UpdateOrderItemProgress;
use App\Enums\OrderItemProgress;
use App\Enums\StockOfferType;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockOfferVolume;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Loja e conta de vendedora de demonstração com pedidos finalizados para
 * ensaiar a confirmação de recebimento (ADR 0046). Só em local e testing.
 */
class StoreReceiptDemoSeeder extends Seeder
{
    public const STORE_NAME = 'Loja Demonstração Centro — Galeria Shopping Avenida Principal';

    public const EMAIL = 'loja@example.com';

    public function run(
        CreateOrder $createOrder,
        UpdateOrderItemProgress $updateOrderItemProgress,
        CompleteOrder $completeOrder,
        ConfirmOrderReceipt $confirmOrderReceipt,
    ): void {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $admin = User::query()->where('email', 'test@example.com')->firstOrFail();
        // O DatabaseSeeder desliga os eventos; a chave do nome é gravada aqui.
        $store = Store::query()->where('name_key', Store::nameKey(self::STORE_NAME))->first()
            ?? tap((new Store)->forceFill([
                'name' => self::STORE_NAME,
                'name_key' => Store::nameKey(self::STORE_NAME),
                'is_active' => true,
            ]))->save();
        $seller = User::query()->where('email', self::EMAIL)->first()
            ?? tap((new User)->forceFill([
                'name' => 'Vendedora Demonstração',
                'email' => self::EMAIL,
                'password' => 'password',
                'role' => UserRole::Store,
                'store_id' => $store->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]))->save();

        foreach ([
            ['demo-receipt-pending', 3, 'Pedido aguardando a confirmação da loja.', null],
            ['demo-receipt-missing', 2, 'Pedido recebido com um saco faltando.', 'O saco não veio na remessa de terça.'],
            ['demo-receipt-ok', 1, 'Pedido recebido completo.', ''],
        ] as [$key, $sacks, $notes, $receiptNote]) {
            if (Order::query()->where('notes', $notes)->where('store_id', $store->id)->exists()) {
                continue;
            }

            $volumeIds = StockOfferVolume::query()
                ->whereNull('current_order_id')->whereNull('consumed_at')
                // Não reutiliza sacos que já passaram por pedidos de outros cenários.
                ->whereNotIn('id', OrderItem::query()->select('stock_offer_volume_id'))
                ->where('total_quantity', '>', 0)
                ->whereHas('product', fn ($query) => $query->where('is_active', true)
                    ->where('stock_offer_type', '!=', StockOfferType::NewGrade))
                ->orderBy('id')->limit($sacks)->pluck('id')->all();

            if (count($volumeIds) < $sacks) {
                return;
            }

            $order = $createOrder->handle([
                'store_name' => $store->name,
                'requester_name' => $seller->name,
                'whatsapp' => '5511999999999',
                'notes' => $notes,
                'volume_ids' => $volumeIds,
                'idempotency_key' => $key,
            ], $admin);

            foreach ($order->items as $item) {
                $updateOrderItemProgress->handle($order, $item, OrderItemProgress::Separate, $admin);
                $updateOrderItemProgress->handle($order, $item, OrderItemProgress::Check, $admin);
            }

            $completeOrder->handle($order, $admin);

            if ($receiptNote !== null) {
                $missing = $receiptNote === '' ? [] : [$order->items->first()->id];
                $confirmOrderReceipt->handle($order, $seller, $missing, $receiptNote);
            }
        }
    }
}
