<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\CatalogSetting;
use App\Models\Category;
use App\Models\CostItem;
use App\Models\Material;
use App\Models\MaterialPrice;
use App\Models\Product;
use App\Models\ProductAppearance;
use App\Models\ProductColor;
use App\Models\ProductionBatch;
use App\Models\ProductionBatchItem;
use App\Models\ProductionStageAssignment;
use App\Models\ProductModel;
use App\Models\ProductVariant;
use App\Models\StockOfferVolume;
use App\Models\StockOfferVolumeItem;
use App\Models\Store;
use App\Models\TechnicalSheet;
use App\Models\TechnicalSheetCost;
use App\Models\TechnicalSheetMaterial;
use App\Models\User;
use App\Models\WashType;
use App\Models\Workshop;
use App\Observers\ModelAuditObserver;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(ModelAuditObserver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('manageTechnicalCosts', fn (User $user): bool => $user->isAdmin());
        Gate::define('manageOwnInternalProfile', fn (User $user): bool => $user->role !== UserRole::Store);

        RateLimiter::for('catalog-orders', fn (Request $request): array => [
            Limit::perMinute(10)->by('catalog-minute:'.$request->ip()),
            Limit::perHour(30)->by('catalog-hour:'.$request->ip()),
            Limit::perHour(10)->by('catalog-session:'.$request->session()->getId()),
        ]);

        foreach ([
            TechnicalSheet::class,
            TechnicalSheetCost::class,
            TechnicalSheetMaterial::class,
            Material::class,
            MaterialPrice::class,
            CostItem::class,
            Product::class,
            ProductionBatch::class,
            ProductionBatchItem::class,
            ProductionStageAssignment::class,
            Category::class,
            WashType::class,
            ProductColor::class,
            ProductAppearance::class,
            ProductModel::class,
            ProductVariant::class,
            Workshop::class,
            Store::class,
            StockOfferVolume::class,
            StockOfferVolumeItem::class,
            CatalogSetting::class,
            User::class,
        ] as $model) {
            $model::observe(ModelAuditObserver::class);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
