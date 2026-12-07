<?php

use Illuminate\Support\Facades\Route;

/**
 * ecomxFashion3d engine — storefront routes.
 *
 * Owns WHAT the ecomxFashion3d storefront does. Route names are stable
 * (ecomx-fashion3d.*) across every theme this engine has. ecomxFashion3d is the
 * active theme/engine, so its routes live at the site root (no URL prefix) —
 * route *names* still carry the ecomx-fashion3d. prefix so nothing that calls
 * route('ecomx-fashion3d.xxx') needs to change.
 *
 * Loaded once per request by EngineManager::loadActiveThemeRoute(), called
 * from routes/web.php — never require this file directly.
 */
Route::name('ecomx-fashion3d.')
    ->middleware([
        \App\Http\Middleware\SetFrontendLocale::class,
        \App\Http\Middleware\PreventPublicMaintenanceForStaff::class,
    ])
    ->group(function () {
        Route::get('/', \App\Livewire\EcomxFashion3d\Home::class)->name('home');
        Route::get('/shop', \App\Livewire\EcomxFashion3d\Shop::class)->name('shop');
        Route::get('/category/{slug?}', \App\Livewire\EcomxFashion3d\Category::class)->name('category');
        Route::get('/product/{slug?}', \App\Livewire\EcomxFashion3d\Product::class)->name('product');
        Route::get('/reviews', \App\Livewire\EcomxFashion3d\Reviews::class)->name('reviews');
        Route::get('/track', \App\Livewire\EcomxFashion3d\Track::class)->name('track')->middleware('block.scope:orders');
        Route::get('/checkout', \App\Livewire\EcomxFashion3d\Checkout::class)->name('checkout')->middleware('block.scope:checkout');
        Route::get('/checkout/order-received', \App\Livewire\EcomxFashion3d\Checkout::class)->name('checkout.order-received')->middleware('block.scope:checkout');
    });
