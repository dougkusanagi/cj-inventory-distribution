<?php

namespace App\Http\Requests;

use App\Models\ProductColor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class ProductColorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (is_string($name)) {
            $this->merge(['name' => Str::squish($name)]);
        }
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nome da cor', 'is_active' => 'situação da cor'];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('name')) {
                return;
            }

            $color = $this->route('productColor');
            $colors = ProductColor::query()
                ->where('name_key', ProductColor::nameKey($this->string('name')->toString()));

            if ($color instanceof ProductColor) {
                $colors->whereKeyNot($color->id);
            }

            if ($colors->exists()) {
                $validator->errors()->add('name', 'Já existe uma cor com esse nome.');
            }
        }];
    }
}
