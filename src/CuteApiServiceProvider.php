<?php

namespace CuteApi;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CuteApiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cute-api.php', 'cute-api');
    }

    public static function active(): bool
    {
        return app()->environment('local', 'testing', 'staging') && config('cute-api.enabled');
    }

    public function boot(): void
    {
        if (!$this->app->environment('local', 'testing', 'staging')) {
            return;
        }
        $this->publishes([__DIR__.'/../config/cute-api.php' => config_path('cute-api.php')], 'cute-api-config');
        if (!self::active()) {
            return;
        }
        config([
            'auth.guards.cute-api' => ['driver' => 'session', 'provider' => 'cute-api'],
            'auth.providers.cute-api' => ['driver' => 'eloquent', 'model' => Member::class],
        ]);
        $this->loadMigrationsFrom(__DIR__.'/../migrations');
        $this->loadViewsFrom(__DIR__.'/../views', 'cute-api');
        if (!$this->app->routesAreCached()) {
            Route::middleware('web')->prefix('cute-api')->name('cute-api.')->group(function () {
                Route::get('login', [Account::class, 'form'])->name('login');
                Route::post('login', [Account::class, 'login'])->name('authenticate');
                Route::get('register', [Account::class, 'registrationForm'])->name('register');
                Route::post('register', [Account::class, 'register'])->name('signup');
                Route::post('logout', [Account::class, 'logout'])->name('logout');
                Route::get('/', [Board::class, 'index'])->name('index');
                Route::post('done', [Board::class, 'done'])->name('done');
                Route::post('feedback', [Board::class, 'feedback'])->name('feedback');
                Route::post('resolve', [Board::class, 'resolve'])->name('resolve');
                Route::get('export/{format}', [Board::class, 'export'])->name('export');
            });
        }
    }
}
