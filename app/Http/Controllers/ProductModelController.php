<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductModelRequest;
use App\Models\Category;
use App\Models\ProductModel;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductModelController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        $models = ProductModel::query()
            ->with(['categories' => fn ($query) => $query->orderBy('sku_code')->select('categories.id', 'name', 'sku_code', 'is_active', 'deleted_at')])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('code', 'like', '%'.Str::upper($search).'%')
                ->orWhereLike('name', "%{$search}%")))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('product-models/index', [
            'models' => $models,
            'categories' => Category::query()
                ->where('is_active', true)
                ->whereNotNull('sku_code')
                ->orderBy('sku_code')
                ->get(['id', 'name', 'sku_code']),
            'search' => $search,
        ]);
    }

    public function store(ProductModelRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $categoryIds = array_map(intval(...), $data['category_ids']);

        try {
            DB::transaction(function () use ($data, $categoryIds): void {
                $this->validateCategories($categoryIds, []);
                $model = ProductModel::create($data);
                $model->categories()->sync($categoryIds);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Este código já identifica outro modelo.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modelo cadastrado.']);

        return to_route('product-models.index');
    }

    public function update(ProductModelRequest $request, ProductModel $productModel): RedirectResponse
    {
        $data = $request->validated();
        $categoryIds = array_map(intval(...), $data['category_ids']);

        DB::transaction(function () use ($data, $categoryIds, $productModel): void {
            $linkedIds = $productModel->categories()->pluck('categories.id')->map(fn (mixed $id): int => (int) $id)->values()->all();
            $this->validateCategories($categoryIds, $linkedIds);
            $productModel->update($data);
            $productModel->categories()->sync($categoryIds);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modelo atualizado.']);

        return to_route('product-models.index');
    }

    /**
     * Exige código de SKU nas categorias e categoria ativa nos novos vínculos.
     *
     * @param  array<int, int>  $categoryIds
     * @param  array<int, int>  $linkedIds
     */
    private function validateCategories(array $categoryIds, array $linkedIds): void
    {
        $categories = Category::query()->withTrashed()->sharedLock()->findMany($categoryIds);

        foreach ($categoryIds as $id) {
            $category = $categories->find($id);
            $linked = in_array($id, $linkedIds, true);

            if (! $category || $category->sku_code === null || (! $linked && (! $category->is_active || $category->trashed()))) {
                throw ValidationException::withMessages([
                    'category_ids' => 'Selecione categorias ativas com código de SKU.',
                ]);
            }
        }
    }
}
