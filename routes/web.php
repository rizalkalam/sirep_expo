<?php

use App\Http\Controllers\KelompokController;
use App\Http\Controllers\Panitia\DashboardController;
use App\Http\Controllers\Panitia\DisputeController;
use App\Http\Controllers\Panitia\GroupController;
use App\Http\Controllers\Panitia\GroupImportController;
use App\Http\Controllers\Panitia\GroupLinkController;
use App\Http\Controllers\Panitia\GroupTokenController;
use App\Http\Controllers\Panitia\LoginController;
use App\Http\Controllers\Panitia\MessageController;
use App\Http\Controllers\Panitia\PaymentController;
use App\Http\Controllers\Panitia\RecapController;
use App\Http\Controllers\Panitia\SemesterController;
use App\Http\Controllers\Panitia\SettingController;
use App\Http\Controllers\Panitia\SubmissionController;
use App\Http\Controllers\Panitia\UserController;
use App\Http\Middleware\EnsureGroupLinkIsOpen;
use App\Http\Middleware\PrivateGroupPage;
use App\Http\Middleware\SetPageLanguage;
use App\Models\Group;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('beranda', ['semester' => Semester::current()]))->middleware(SetPageLanguage::class)->name('beranda');

Route::controller(KelompokController::class)->prefix('k/{group:token}')->name('kelompok.')
    ->middleware([PrivateGroupPage::class, 'throttle:kelompok', SetPageLanguage::class, EnsureGroupLinkIsOpen::class])->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'store')->name('store');
        Route::put('/', 'update')->name('update');
        Route::post('sanggahan', 'dispute')->name('sanggahan');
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

        Route::controller(SubmissionController::class)->prefix('pengajuan')->name('pengajuan.')->group(function () {
            Route::get('/', 'index')->name('index')->can('viewAny', Submission::class);
            Route::get('{submission}', 'show')->name('show')->can('view', 'submission');
            Route::get('{submission}/berkas/{jenis}', 'file')->name('berkas')->can('view', 'submission')->whereIn('jenis', ['nota', 'poster', 'bukti', 'izin']);
            Route::post('{submission}/setujui', 'approve')->name('setujui')->can('review', 'submission');
            Route::post('{submission}/minta-revisi', 'revise')->name('minta-revisi')->can('review', 'submission');
            Route::post('{submission}/tolak', 'reject')->name('tolak')->can('review', 'submission');
            Route::post('{submission}/batalkan-persetujuan', 'cancelApproval')->name('batalkan-persetujuan')->can('review', 'submission');
            Route::post('{submission}/buka-kembali', 'reopen')->name('buka-kembali')->can('review', 'submission');
        });

        Route::controller(PaymentController::class)->prefix('pengajuan/{submission}')->name('pengajuan.')->group(function () {
            Route::middleware('can:pay,submission')->group(function () {
                Route::get('bayar', 'show')->name('bayar');
                Route::post('bayar', 'store')->name('bayar.catat');
                Route::post('bayar/mulai', 'start')->name('bayar.mulai');
                Route::post('bayar/batal', 'release')->name('bayar.batal');
                Route::get('tanda-terima', 'receipt')->name('tanda-terima');
            });

            Route::post('batalkan-pembayaran', 'void')->name('batalkan-pembayaran')->can('voidPayment', 'submission');
        });

        Route::get('sanggahan', [DisputeController::class, 'index'])->name('sanggahan')->can('viewAny', Submission::class);
        Route::post('pengajuan/{submission}/sanggahan/{dispute}', [DisputeController::class, 'answer'])->name('pengajuan.sanggahan')
            ->can('communicate', 'submission')->scopeBindings();
        Route::get('pesan', MessageController::class)->name('pesan')->can('viewAny', Submission::class);

        Route::controller(RecapController::class)->prefix('rekap')->name('rekap.')->group(function () {
            Route::get('/', 'index')->name('index')->can('closeCash', Submission::class);
            Route::post('/', 'store')->name('tutup')->can('closeCash', Submission::class);
            Route::get('ekspor', 'export')->name('ekspor')->can('export', Submission::class);
        });

        Route::controller(SettingController::class)->prefix('pengaturan')->name('pengaturan.')->can('update', Semester::class)->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });

        Route::controller(SemesterController::class)->prefix('semester')->name('semester.')->can('create', Semester::class)->group(function () {
            Route::get('baru', 'create')->name('create');
            Route::post('/', 'store')->name('store');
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
