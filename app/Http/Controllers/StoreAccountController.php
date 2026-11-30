<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class StoreAccountController extends Controller
{
    public function invite(Request $request, User $user): \Symfony\Component\HttpFoundation\Response
    {
        $this->validateInvite($request, $user);

        $response = Inertia::render('auth/store-invite', [
            'accountId' => $user->id,
            'query' => $request->only(['expires', 'token', 'signature']),
        ])->toResponse($request);
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    public function accept(Request $request, User $user): RedirectResponse
    {
        $this->validateInvite($request, $user);
        $validated = $request->validate(['password' => ['required', 'string', 'confirmed', Password::default()]]);

        $account = DB::transaction(function () use ($request, $user, $validated): User {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->validateInvite($request, $account);

            $account->forceFill([
                'password' => $validated['password'],
                'store_invite_hash' => null,
                'remember_token' => null,
            ])->save();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $account->id)->delete();
            }

            return $account;
        });

        Auth::login($account);
        $request->session()->regenerate();
        $request->session()->passwordConfirmed();

        return to_route('store-account.show');
    }

    public function confirmPasskeys(): RedirectResponse
    {
        return to_route('store-account.show');
    }

    public function show(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->role === UserRole::Store, 403);

        $canManagePasskeys = Features::canManagePasskeys();
        $confirmed = now()->unix() - $request->session()->get('auth.password_confirmed_at', 0) <= config('auth.password_timeout');

        return Inertia::render('store-account', [
            'storeName' => $user->store?->name,
            'orders' => Order::query()->where('store_id', $user->store_id)
                ->with(['items' => fn ($query) => $query->orderBy('id')])
                ->latest('id')->paginate(15)->through(fn (Order $order): array => [
                    'code' => $order->code,
                    'status' => $order->status->label(),
                    'submitted_at' => $order->submitted_at->toDateString(),
                    'completed_at' => $order->completed_at?->toDateString(),
                    'can_confirm_receipt' => $order->status === OrderStatus::Completed && $order->received_at === null,
                    'received_at' => $order->received_at?->toDateString(),
                    'receipt_note' => $order->receipt_note,
                    'total_quantity' => $order->items->sum('total_quantity'),
                    'items' => $order->items->map(fn (OrderItem $item): array => [
                        'id' => $item->id,
                        'volume_code' => $item->volume_code_snapshot,
                        'product_code' => $item->product_code_snapshot,
                        'product_name' => $item->product_name_snapshot,
                        'total_quantity' => $item->total_quantity,
                        'missing_at_receipt' => $item->missing_at_receipt,
                    ])->values()->all(),
                ]),
            'canManagePasskeys' => $canManagePasskeys && $confirmed,
            'needsPasskeyConfirmation' => $canManagePasskeys && ! $confirmed,
            'passkeys' => $user->passkeys()->latest()->get()->map(fn ($key): array => [
                'id' => $key->id,
                'name' => $key->name,
                'authenticator' => $key->authenticator,
                'created_at_diff' => $key->created_at->diffForHumans(),
                'last_used_at_diff' => $key->last_used_at?->diffForHumans(),
            ]),
        ]);
    }

    private function validateInvite(Request $request, User $user): void
    {
        abort_unless(
            $user->role === UserRole::Store && $user->hasActiveAccess()
                && $user->store_invite_hash !== null
                && hash_equals($user->store_invite_hash, hash('sha256', $request->string('token')->toString())),
            410,
            'Este convite não está mais disponível. Peça um novo à equipe.',
        );
    }
}
