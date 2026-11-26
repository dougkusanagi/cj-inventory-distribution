<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductColorRequest;
use App\Models\ProductColor;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductColorController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        $colors = ProductColor::query()
            ->when($search !== '', fn ($query) => $query->where('name_key', 'like', '%'.ProductColor::nameKey($search).'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('product-colors/index', ['colors' => $colors, 'search' => $search]);
    }

    public function store(ProductColorRequest $request): RedirectResponse
    {
        try {
            ProductColor::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Já existe uma cor com esse nome.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cor cadastrada.', 'position' => 'top-center']);

        return to_route('product-colors.index');
    }

    public function update(ProductColorRequest $request, ProductColor $productColor): RedirectResponse
    {
        try {
            $productColor->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Já existe uma cor com esse nome.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cor atualizada.', 'position' => 'top-center']);

        return to_route('product-colors.index');
    }
}
