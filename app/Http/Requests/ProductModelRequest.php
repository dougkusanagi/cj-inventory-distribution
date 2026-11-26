<?php

namespace App\Http\Requests;

use App\Models\ProductModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => $this->route('productModel') instanceof ProductModel
                ? ['prohibited']
                : ['required', 'string', 'regex:/^[A-Z]{3}$/D', Rule::unique(ProductModel::class)],
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'distinct'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Str::upper(trim($this->string('code')->toString()))]);
        }

        if (is_string($this->input('name'))) {
            $this->merge(['name' => Str::squish($this->string('name')->toString())]);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.regex' => 'Informe um código com três letras de A a Z.',
            'code.unique' => 'Este código já identifica outro modelo.',
            'code.prohibited' => 'O código do modelo não pode ser alterado.',
            'category_ids.required' => 'Selecione ao menos uma categoria.',
            'category_ids.min' => 'Selecione ao menos uma categoria.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'code' => 'código do modelo',
            'name' => 'nome do modelo',
            'is_active' => 'situação do modelo',
            'category_ids' => 'categorias',
            'category_ids.*' => 'categoria',
        ];
    }
}
