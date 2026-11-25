<?php

namespace App\Http\Requests\Users;

use App\Enums\ProductionStage;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\WhatsAppNumber;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $user = $this->route('user');
        $userId = $user instanceof User ? $user->id : null;
        $currentStoreId = $user instanceof User ? $user->store_id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required_unless:role,store', 'nullable', 'email', 'max:255', Rule::unique(User::class)->ignore($userId)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'whatsapp' => ['exclude_unless:role,store', 'required', 'string', Rule::unique(User::class)->ignore($userId)],
            'store_id' => ['exclude_unless:role,store', 'required', 'integer', Rule::exists('stores', 'id')->whereNull('deleted_at')->where(fn (Builder $query) => $query->where('is_active', true)->orWhere('id', $currentStoreId))],
            'production_stages' => ['exclude_unless:role,production', 'required', 'array', 'min:1'],
            'production_stages.*' => ['required', 'distinct', Rule::enum(ProductionStage::class)->only(ProductionStage::active())],
        ];
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $email = $this->input('email');
        $whatsapp = $this->input('whatsapp');
        $this->merge([
            'whatsapp' => is_string($whatsapp) ? WhatsAppNumber::normalize($whatsapp) : null,
            'name' => is_string($name) ? Str::squish($name) : $name,
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome da pessoa.',
            'whatsapp.required' => 'Informe um WhatsApp válido com DDD.',
            'whatsapp.unique' => 'Este WhatsApp já está cadastrado.',
            'store_id.required' => 'Selecione a loja da vendedora.',
            'store_id.exists' => 'Selecione uma loja cadastrada.',
            'email.required_unless' => 'Informe o e-mail da pessoa.',
            'email.required' => 'Informe o e-mail da pessoa.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'production_stages.required' => 'Selecione pelo menos um setor.',
            'production_stages.min' => 'Selecione pelo menos um setor.',
            'production_stages.*' => 'Selecione setores válidos, sem repetições.',
            'role.required' => 'Escolha o perfil de acesso.',
            'role' => 'Escolha um perfil de acesso válido.',
        ];
    }
}
