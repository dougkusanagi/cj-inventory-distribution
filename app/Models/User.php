<?php

namespace App\Models;

use App\Enums\ProductionStage;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string|null $whatsapp
 * @property int|null $store_id
 * @property Store|null $store
 * @property string|null $store_invite_hash
 * @property UserRole|null $role
 * @property bool $is_active
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'store_invite_hash'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    /** @var array<string, bool> */
    protected $attributes = ['is_active' => true];

    public function isAdmin(): bool
    {
        return $this->is_active && $this->role === UserRole::Admin;
    }

    /**
     * Whether the user operates products, stock, orders and catalog settings.
     */
    public function isStaff(): bool
    {
        return $this->is_active && ($this->role?->managesOperations() ?? false);
    }

    /**
     * Whether the user can enter the internal panel with any role.
     */
    public function hasPanelAccess(): bool
    {
        return $this->is_active && $this->role !== null && $this->role !== UserRole::Store;
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function hasActiveAccess(): bool
    {
        return $this->is_active && ($this->role !== UserRole::Store || $this->store()->where('is_active', true)->exists());
    }

    public function getPasskeyUsername(): string
    {
        return $this->email ?? $this->whatsapp ?? (string) $this->id;
    }

    public function canManageProductionStage(ProductionStage $stage): bool
    {
        return $this->isAdmin() || ($this->is_active && $this->role === UserRole::Production
            && $this->productionStages()->where('stage', $stage->value)->exists());
    }

    public function productionStages(): Builder
    {
        return DB::table('production_stage_user')->where('user_id', $this->id)->whereNull('deleted_at');
    }

    public function canManagePhotos(): bool
    {
        return $this->is_active && ($this->role?->managesPhotos() ?? false);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
