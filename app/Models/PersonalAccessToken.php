<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Les jetons de connexion restent toujours dans la vraie base, même en mode
 * simulation : la session de l'utilisateur reste valable dans les deux modes,
 * et l'utilisateur connecté est lu depuis la vraie base.
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    protected $connection = 'pgsql';
}
