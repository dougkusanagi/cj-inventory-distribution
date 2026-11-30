<?php

namespace App\Http\Controllers;

use App\Actions\Orders\ConfirmOrderReceipt;
use App\Enums\UserRole;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StoreOrderReceiptController extends Controller
{
    public function __invoke(Request $request, Order $order, ConfirmOrderReceipt $confirmOrderReceipt): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->role === UserRole::Store && $user->store_id !== null, 403);

        $validated = $request->validate([
            'missing_item_ids' => ['present', 'array'],
            'missing_item_ids.*' => ['integer', 'distinct'],
            'receipt_note' => ['nullable', 'string', 'max:1000'],
        ], attributes: [
            'missing_item_ids' => 'sacos que não chegaram',
            'receipt_note' => 'o que aconteceu',
        ]);

        $confirmOrderReceipt->handle(
            $order,
            $user,
            array_values(array_map('intval', $validated['missing_item_ids'])),
            $validated['receipt_note'] ?? null,
        );

        $missing = count($validated['missing_item_ids']);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $missing === 0
                ? "Recebimento do pedido {$order->code} confirmado."
                : "Recebimento do pedido {$order->code} confirmado com {$missing} ".($missing === 1 ? 'saco faltando' : 'sacos faltando').'. A fábrica vai ver o aviso.',
        ]);

        return to_route('store-account.show');
    }
}
