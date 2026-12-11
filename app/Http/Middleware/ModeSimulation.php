<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Mode simulation : si le front envoie l'en-tête « X-Simulation: 1 » (appels
 * API) ou le cookie « diamant_simulation=1 » (PDF ouverts dans un onglet),
 * toute la requête travaille sur la base de simulation au lieu de la vraie.
 */
class ModeSimulation
{
    public const CONNEXION = 'pgsql_simulation';

    public static function demande(Request $request): bool
    {
        return $request->header('X-Simulation') === '1'
            || $request->cookies->get('diamant_simulation') === '1';
    }

    public function handle(Request $request, Closure $next)
    {
        if (!self::demande($request)) {
            return $next($request);
        }

        config(['database.default' => self::CONNEXION]);
        DB::setDefaultConnection(self::CONNEXION);

        try {
            DB::connection(self::CONNEXION)->getPdo();
        } catch (\Throwable $e) {
            return response()->json([
                'data'   => null,
                'errors' => 'La base de simulation est indisponible. Quittez le mode simulation.',
            ], 503);
        }

        $response = $next($request);
        $response->headers->set('X-Simulation', '1');
        return $response;
    }
}
