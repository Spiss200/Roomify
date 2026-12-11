<?php
namespace App\Providers;

use App\Http\Controllers\AccountLiveController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AccountLiveServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware(['web','auth'])->prefix('account')->name('account.live.')->group(function () {
            Route::get('me',              [AccountLiveController::class, 'me'])->name('me');
            Route::get('bookings',        [AccountLiveController::class, 'bookings'])->name('bookings');
            Route::post('profile',        [AccountLiveController::class, 'updateProfile'])->name('profile');
            Route::post('avatar',         [AccountLiveController::class, 'uploadAvatar'])->name('avatar');
            Route::delete('avatar',       [AccountLiveController::class, 'removeAvatar'])->name('avatar.remove');
            Route::post('reset-history',  [AccountLiveController::class, 'resetHistory'])->name('reset');
            Route::post('restore-history',[AccountLiveController::class, 'restoreHistory'])->name('restore');
        });
    }
}
