<?php

namespace App\Actions\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UpdateUserAccount
{
    public function __construct(
        private readonly ProtectAdministratorAccess $protectAdministratorAccess,
        private readonly SyncProductionStages $syncProductionStages,
    ) {}

    /** @param array{name: string, email: string|null, whatsapp?: string|null, store_id?: int|null, role: string, is_active: bool|int|string, production_stages?: array<int, string>} $data */
    public function handle(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor): User {
            Gate::forUser($actor->fresh())->authorize('update', $user);
            $role = UserRole::from($data['role']);
            $active = (bool) $data['is_active'];
            $lockedUser = $this->protectAdministratorAccess->handle($user, $role, $active);
            Gate::forUser($actor->fresh())->authorize('update', $lockedUser);

            if ($actor->is($lockedUser) && ($role !== UserRole::Admin || ! $active)) {
                throw ValidationException::withMessages(['role' => 'Você não pode remover o próprio acesso de administrador.']);
            }

            if (($lockedUser->role === UserRole::Store) !== ($role === UserRole::Store)) {
                throw ValidationException::withMessages(['role' => 'Crie uma conta separada para trocar entre acesso de loja e acesso interno.']);
            }

            $whatsapp = $data['whatsapp'] ?? null;
            $storeId = isset($data['store_id']) ? (int) $data['store_id'] : null;
            $storeIdentityChanged = $lockedUser->whatsapp !== $whatsapp || $lockedUser->store_id !== $storeId;
            $stages = $role === UserRole::Production ? ($data['production_stages'] ?? []) : [];
            sort($stages);
            $previousStages = $lockedUser->productionStages()->orderBy('stage')->pluck('stage')->all();
            $accessChanged = $lockedUser->role !== $role || $lockedUser->is_active !== $active || $lockedUser->email !== $data['email'] || $previousStages !== $stages || $storeIdentityChanged;
            if ($previousStages !== $stages) {
                $this->syncProductionStages->handle($lockedUser, $stages);
            }
            if ($accessChanged && $lockedUser->email !== null) {
                Password::broker()->deleteToken($lockedUser);
            }
            $lockedUser->fill(['name' => $data['name'], 'email' => $data['email']]);
            if ($lockedUser->isDirty('email')) {
                $lockedUser->email_verified_at = null;
            }
            $lockedUser->forceFill(['role' => $role, 'is_active' => $active, 'whatsapp' => $whatsapp, 'store_id' => $storeId]);
            if ($accessChanged) {
                $lockedUser->store_invite_hash = null;
                $lockedUser->remember_token = Str::random(60);
            }
            if ($storeIdentityChanged) {
                $lockedUser->password = Str::password(64);
                $lockedUser->passkeys()->delete();
            }

            $lockedUser->save();

            if ($accessChanged && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $lockedUser->id)->delete();
            }

            return $lockedUser;
        }, 5);
    }
}
