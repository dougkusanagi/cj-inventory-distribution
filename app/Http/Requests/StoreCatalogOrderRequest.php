<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Http\Requests\Orders\StoreOrderRequest;

class StoreCatalogOrderRequest extends StoreOrderRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->canUsePublicCatalog() ?? ($this->user() !== null);
    }

    /** @return array<string, array<int, mixed>|string> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'idempotency_key' => [
                'required',
                'string',
                'max:64',
                'regex:/^[A-Za-z0-9._:-]+$/',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        if ($user?->role === UserRole::Store) {
            $this->merge([
                'store_name' => $user->store?->name,
                'requester_name' => $user->name,
                'whatsapp' => $user->whatsapp,
            ]);
        }

        parent::prepareForValidation();

        if (! $this->input('idempotency_key')) {
            $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
        }
    }
}
