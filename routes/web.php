<?php

use App\Http\Controllers\KelompokController;
use App\Http\Controllers\Panitia\DashboardController;
use App\Http\Controllers\Panitia\GroupController;
use App\Http\Controllers\Panitia\GroupImportController;
use App\Http\Controllers\Panitia\GroupLinkController;
use App\Http\Controllers\Panitia\GroupTokenController;
use App\Http\Controllers\Panitia\LoginController;
use App\Http\Controllers\Panitia\SettingController;
use App\Http\Controllers\Panitia\UserController;
use App\Http\Middleware\PrivateGroupPage;
use App\Models\Group;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('beranda', ['setting' => Setting::current()]))->name('beranda');

Route::controller(KelompokController::class)->prefix('k/{group:token}')->name('kelompok.')
    ->middleware([PrivateGroupPage::class, 'throttle:kelompok'])->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'store')->name('store');
        Route::put('/', 'update')->name('update');
        Route::get('berkas/{jenis}', 'file')->name('berkas')->whereIn('jenis', ['nota', 'poster', 'bukti']);
    });

Route::prefix('panitia')->name('panitia.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'auth.session', 'aktif'])->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dasbor');

        Route::controller(SettingController::class)->prefix('pengaturan')->name('pengaturan.')->can('update', Setting::class)->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });

        Route::prefix('kelompok')->name('kelompok.')->group(function () {
            Route::middleware('can:create,'.Group::class)->group(function () {
                Route::get('impor', [GroupImportController::class, 'create'])->name('impor.create');
                Route::post('impor', [GroupImportController::class, 'store'])->name('impor.store');
                Route::get('tambah', [GroupController::class, 'create'])->name('create');
                Route::post('/', [GroupController::class, 'store'])->name('store');
            });

            Route::get('/', [GroupController::class, 'index'])->name('index')->can('viewAny', Group::class);
            Route::get('tautan', GroupLinkController::class)->name('tautan')->can('viewAny', Group::class);
            Route::get('{group}/ubah', [GroupController::class, 'edit'])->name('edit')->can('update', 'group');
            Route::put('{group}', [GroupController::class, 'update'])->name('update')->can('update', 'group');
            Route::put('{group}/tautan', [GroupTokenController::class, 'update'])->name('tautan.update')->can('update', 'group');
            Route::delete('{group}', [GroupController::class, 'destroy'])->name('destroy')->can('delete', 'group');
        });

        Route::controller(UserController::class)->prefix('akun')->name('akun.')->group(function () {
            Route::get('/', 'index')->name('index')->can('viewAny', User::class);
            Route::get('tambah', 'create')->name('create')->can('create', User::class);
            Route::post('/', 'store')->name('store')->can('create', User::class);
            Route::get('{user}/ubah', 'edit')->name('edit')->can('update', 'user');
            Route::put('{user}', 'update')->name('update')->can('update', 'user');
        });
    });
});
