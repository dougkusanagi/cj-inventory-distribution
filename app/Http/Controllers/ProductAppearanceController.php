<?php

namespace App\Http\Controllers;

use App\Models\ProductAppearance;
use App\Models\ProductColor;
use App\Models\WashType;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductAppearanceController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $appearances = ProductAppearance::query()->with(['color', 'washType'])
            ->when($search !== '', fn ($query) => $query
                ->where(fn ($query) => $query
                    ->where('code', 'like', '%'.Str::upper($search).'%')
                    ->orWhereHas('color', fn ($query) => $query->whereLike('name', "%{$search}%"))
                    ->orWhereHas('washType', fn ($query) => $query->whereLike('name', "%{$search}%"))))
            ->orderBy('code')->paginate(15)->withQueryString();

        return Inertia::render('product-appearances/index', [
            'appearances' => $appearances,
            'colors' => ProductColor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'washTypes' => WashType::options(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => $request->string('code')->trim()->upper()->toString()]);
        }
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[A-Z]{3}$/D', 'unique:product_appearances,code'],
            'product_color_id' => ['required', 'integer'],
            'wash_type_id' => ['required', 'integer'],
        ], [
            'code.regex' => 'Informe um código com três letras de A a Z.',
            'code.unique' => 'Este código já identifica outra aparência.',
        ], ['code' => 'código da aparência', 'product_color_id' => 'cor', 'wash_type_id' => 'tipo de lavagem']);

        try {
            DB::transaction(function () use ($data): void {
                $this->validateActiveOptions($data['product_color_id'], $data['wash_type_id']);
                if (ProductAppearance::query()->where('product_color_id', $data['product_color_id'])->where('wash_type_id', $data['wash_type_id'])->exists()) {
                    throw ValidationException::withMessages(['wash_type_id' => 'Esta combinação de cor e lavagem já tem uma aparência.']);
                }
                ProductAppearance::create($data);
            });
        } catch (UniqueConstraintViolationException) {
            if (ProductAppearance::query()->where('code', $data['code'])->exists()) {
                throw ValidationException::withMessages(['code' => 'Este código já identifica uma aparência.']);
            }

            throw ValidationException::withMessages(['wash_type_id' => 'Esta combinação de cor e lavagem já tem uma aparência.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aparência cadastrada.']);

        return to_route('product-appearances.index');
    }

    public function update(Request $request, ProductAppearance $productAppearance): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);

        DB::transaction(function () use ($request, $productAppearance): void {
            if ($request->boolean('is_active')) {
                $this->validateActiveOptions($productAppearance->product_color_id, $productAppearance->wash_type_id);
            }
            $productAppearance->update(['is_active' => $request->boolean('is_active')]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Situação da aparência atualizada.']);

        return back();
    }

    private function validateActiveOptions(int $colorId, int $washTypeId): void
    {
        if (! ProductColor::query()->where('is_active', true)->sharedLock()->find($colorId)) {
            throw ValidationException::withMessages(['product_color_id' => 'Selecione uma cor ativa.']);
        }
        if (! WashType::query()->where('is_active', true)->sharedLock()->find($washTypeId)) {
            throw ValidationException::withMessages(['wash_type_id' => 'Selecione um tipo de lavagem ativo.']);
        }
    }
}
