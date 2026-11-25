<?php

namespace App\Http\Controllers;

use App\Actions\Users\SendUserAccessLink;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UserPasswordLinkController extends Controller
{
    public function __invoke(User $user, SendUserAccessLink $sendUserAccessLink): RedirectResponse
    {
        Gate::authorize('sendAccessLink', $user);
        if ($user->role === UserRole::Store) {
            $link = DB::transaction(function () use ($user): string {
                $seller = User::query()->lockForUpdate()->findOrFail($user->id);
                abort_unless($seller->role === UserRole::Store && $seller->hasActiveAccess(), 403);

                $token = Str::random(64);
                $seller->forceFill(['store_invite_hash' => hash('sha256', $token)])->save();
                $url = URL::temporarySignedRoute('store-account.invite', now()->addDay(), ['user' => $seller->id, 'token' => $token], absolute: false);
                $url = url($url);

                return 'https://wa.me/'.$seller->whatsapp.'?text='.rawurlencode('Use este link para acessar o catálogo da Crônicas Jeans. O convite vale por 24 horas: '.$url);
            });
            Inertia::flash('storeInvite', $link);

            return back();
        }
        $sendUserAccessLink->handle($user);

        return back();
    }
}
