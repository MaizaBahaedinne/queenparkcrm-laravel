<?php

namespace App\Http\Middleware;

use App\Services\Vitrine\SiteVitrine;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/** 🌐 Site vitrine : la langue vient de l'adresse (/fr, /ar, /en) ; les liens générés la gardent. */
class LangueVitrine
{
    public function handle(Request $request, Closure $next): Response
    {
        $langue = (string) $request->route('langue');
        abort_unless(in_array($langue, SiteVitrine::LANGUES, true), 404);
        app()->setLocale($langue);
        URL::defaults(['langue' => $langue]);

        return $next($request);
    }
}
