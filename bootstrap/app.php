<?php

use App\Exceptions\ActionNotAllowed;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias(['aktif' => EnsureUserIsActive::class]);
        $middleware->redirectGuestsTo(fn () => route('panitia.login'));
        $middleware->redirectUsersTo(fn () => route('panitia.dasbor'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Pelanggaran aturan proyek kembali ke halaman sebelumnya dengan pesan yang jelas.
        $exceptions->dontReport(ActionNotAllowed::class);

        // Pesan bawaan memuat nilai query, yang bisa berisi token atau data rekening.
        $exceptions->report(function (QueryException $e): bool {
            Log::error('Query database gagal.', [
                'sql' => $e->getSql(),
                'kode' => $e->getCode(),
                'lokasi' => collect($e->getTrace())
                    ->first(fn (array $frame): bool => str_starts_with($frame['file'] ?? '', app_path()))['file'] ?? null,
            ]);

            return false;
        });
        $exceptions->render(fn (ActionNotAllowed $e, Request $request) => $request->expectsJson()
            ? response()->json(['message' => $e->getMessage()], 422)
            : back()->withInput($request->except('password'))->with('error', $e->getMessage()));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
