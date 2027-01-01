<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bahasa untuk beranda dan halaman kelompok. Panel panitia tidak memakainya, jadi selalu berbahasa Indonesia.
 * Pilihan datang dari ?bahasa=en, disimpan di cookie, lalu alamatnya dibersihkan.
 */
class SetPageLanguage
{
    public const COOKIE = 'bahasa';

    private const LANGUAGES = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $choice = $request->query('bahasa');

        if ($request->isMethod('GET') && in_array($choice, self::LANGUAGES, true)) {
            return redirect($request->url())->withCookie(cookie()->forever(self::COOKIE, $choice));
        }

        $saved = $request->cookie(self::COOKIE);
        App::setLocale(in_array($saved, self::LANGUAGES, true) ? $saved : 'id');

        return $next($request);
    }
}
