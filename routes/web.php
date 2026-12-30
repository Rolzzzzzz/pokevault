<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CardWizardController;
use App\Http\Controllers\CollectorController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\PriceGuideController;
use App\Http\Controllers\VaultController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PokéVault routes
|--------------------------------------------------------------------------
| Public ... /, /marketplace, /prices, /prices/{card}, /collectors/{user}, /help
| Signed in  /vault, /vault/add, /vault/{item}, /notifications, /account
*/

// ---------- Public pages ----------
Route::get('/', LandingController::class)->name('landing');
Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');
Route::get('/prices', [PriceGuideController::class, 'index'])->name('prices.index');
Route::get('/prices/{card}', [PriceGuideController::class, 'show'])->whereNumber('card')->name('prices.show');
Route::get('/collectors/{user}', [CollectorController::class, 'show'])->whereNumber('user')->name('collectors.show');
Route::view('/help', 'help')->name('help');

// Login, register and password reset (laravel/ui)
Auth::routes(['confirm' => false, 'verify' => false]);
Route::redirect('/home', '/vault');

// ---------- Signed-in pages ----------
Route::middleware('auth')->group(function () {
    // Add card wizard (declared before /vault/{item} so "add" is not read as an id)
    Route::get('/vault/add', [CardWizardController::class, 'create'])->name('vault.create');
    Route::get('/vault/lookup', [CardWizardController::class, 'lookup'])->name('vault.lookup');
    Route::get('/vault/search', [CardWizardController::class, 'search'])->name('vault.search');
    Route::post('/vault', [CardWizardController::class, 'store'])->name('vault.store');

    // Vault dashboard and card detail
    Route::get('/vault', [VaultController::class, 'index'])->name('vault.index');
    Route::get('/vault/{item}', [VaultController::class, 'show'])->whereNumber('item')->name('vault.show');
    Route::get('/vault/{item}/edit', [VaultController::class, 'edit'])->whereNumber('item')->name('vault.edit');
    Route::put('/vault/{item}', [VaultController::class, 'update'])->whereNumber('item')->name('vault.update');
    Route::delete('/vault/{item}', [VaultController::class, 'destroy'])->whereNumber('item')->name('vault.destroy');

    // Listings
    Route::post('/vault/{item}/listing', [ListingController::class, 'store'])->whereNumber('item')->name('listings.store');
    Route::put('/listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
    Route::delete('/listings/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');
    Route::post('/listings/{listing}/buy', [ListingController::class, 'buy'])->name('listings.buy');

    // Trade offers
    Route::post('/listings/{listing}/offers', [OfferController::class, 'store'])->name('offers.store');
    Route::post('/offers/{offer}/accept', [OfferController::class, 'accept'])->name('offers.accept');
    Route::post('/offers/{offer}/decline', [OfferController::class, 'decline'])->name('offers.decline');
    Route::post('/offers/{offer}/withdraw', [OfferController::class, 'withdraw'])->name('offers.withdraw');

    // Wishlist
    Route::post('/wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/{wish}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');

    // Account settings
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/password', [AccountController::class, 'password'])->name('account.password');
});
