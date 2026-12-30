<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureCommands();
        $this->configureMacros();
        $this->configureViews();

        if (config('app.debug')) {
            RequestException::dontTruncate();
        }
    }

    protected function configureCommands(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }

    protected function configureViews(): void
    {
        View::composer('components.layouts.header', function (ViewInstance $view): void {
            $view->with('hiddenRoutes', Setting::hiddenRoutes());
        });

        View::composer('components.layouts.dashboard', function (ViewInstance $view): void {
            $view->with('sectionVisibility', Setting::publicSectionVisibility());
        });
    }

    protected function configureMacros(): void
    {
        Builder::macro('whereLikes', function ($attributes, string $searchTerm) {
            $this->where(function (Builder $query) use ($attributes, $searchTerm) {
                foreach (Arr::wrap($attributes) as $attribute) {
                    $query->orWhere($attribute, 'LIKE', "%{$searchTerm}%");
                }
            });

            return $this;
        });
    }
}
