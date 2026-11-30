<?php

namespace App\Actions\Orders;

use App\Enums\OrderEventType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A loja confirma quais sacos de um pedido finalizado chegaram (ADR 0046).
 */
class ConfirmOrderReceipt
{
    public function __construct(private readonly RecordOrderEvent $recordOrderEvent) {}

    /**
     * @param  list<int>  $missingItemIds
     */
    public function handle(Order $order, User $actor, array $missingItemIds, ?string $note): Order
    {
        return DB::transaction(function () use ($order, $actor, $missingItemIds, $note): Order {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedOrder->store_id === null || $lockedOrder->store_id !== $actor->store_id) {
                abort(403);
            }

            if ($lockedOrder->status !== OrderStatus::Completed) {
                throw ValidationException::withMessages(['receipt' => 'Só é possível confirmar o recebimento de pedidos finalizados pela fábrica.']);
            }

            if ($lockedOrder->received_at !== null) {
                throw ValidationException::withMessages(['receipt' => 'O recebimento deste pedido já foi confirmado.']);
            }

            $items = $lockedOrder->items()->orderBy('id')->lockForUpdate()->get();
            $missingItemIds = array_values(array_unique($missingItemIds));
            $missingItems = $items->whereIn('id', $missingItemIds);

            if ($missingItems->count() !== count($missingItemIds)) {
                throw ValidationException::withMessages(['missing_item_ids' => 'Um dos sacos marcados não pertence a este pedido. Atualize a página.']);
            }

            $note = $note !== null && trim($note) !== '' ? trim($note) : null;

            if ($missingItems->isNotEmpty() && $note === null) {
                throw ValidationException::withMessages(['receipt_note' => 'Conte o que aconteceu com os sacos que não chegaram.']);
            }

            $missingItems->each(fn ($item) => $item->update(['missing_at_receipt' => true]));

            $lockedOrder->update([
                'received_at' => now(),
                'received_by' => $actor->id,
                'receipt_note' => $note,
            ]);

            $this->recordOrderEvent->handle(
                $lockedOrder,
                OrderEventType::Received,
                $actor,
                $note,
                [
                    'received_item_ids' => $items->whereNotIn('id', $missingItemIds)->pluck('id')->values()->all(),
                    'missing_item_ids' => $missingItems->pluck('id')->values()->all(),
                ],
            );

            return $lockedOrder;
        });
    }
}
