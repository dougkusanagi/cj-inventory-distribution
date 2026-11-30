<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property string $code
 * @property string|null $idempotency_key
 * @property string|null $idempotency_payload_hash
 * @property int|null $store_id
 * @property string $store_name
 * @property string $requester_name
 * @property string|null $whatsapp
 * @property string|null $notes
 * @property OrderStatus $status
 * @property Carbon|null $received_at
 * @property int|null $received_by
 * @property string|null $receipt_note
 * @property string|null $cancellation_reason
 * @property Carbon $submitted_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $canceled_at
 */
#[Fillable(['code', 'idempotency_key', 'idempotency_payload_hash', 'store_id', 'store_name', 'requester_name', 'whatsapp', 'notes', 'status', 'cancellation_reason', 'submitted_at', 'completed_at', 'received_at', 'received_by', 'receipt_note', 'canceled_at'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (self $order): void {
            if (! $order->isForceDeleting() && $order->status === OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'order' => 'Pedidos pendentes não podem ser excluídos enquanto mantêm uma reserva.',
                ]);
            }

            $order->items()->withTrashed()->get()
                ->filter(fn (OrderItem $item): bool => ! $item->trashed())
                ->each(fn (OrderItem $item): ?bool => $order->isForceDeleting()
                    ? $item->forceDelete()
                    : $item->delete());
        });

        static::restored(function (self $order): void {
            $order->items()->withTrashed()->get()
                ->filter(fn (OrderItem $item): bool => $item->trashed())
                ->each->restore();
        });
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    /** @return HasMany<StockOfferVolume, $this> */
    public function reservedVolumes(): HasMany
    {
        return $this->hasMany(StockOfferVolume::class, 'current_order_id');
    }

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->latest('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'received_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }
}
