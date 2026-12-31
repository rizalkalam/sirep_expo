<?php

namespace App\Http\Middleware;

use App\Models\Semester;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Tautan semester lama mati setelah masa bacanya habis. Halamannya tidak memuat data kelompok. */
class EnsureGroupLinkIsOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->route('group')->semester->isClosed()) {
            return response()->view('kelompok.ditutup', ['kontak' => Semester::current()->kontak], Response::HTTP_GONE);
        }

        return $next($request);
    }
}
