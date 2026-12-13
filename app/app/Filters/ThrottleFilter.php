<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Limite le nombre de requêtes par adresse IP sur une route sensible
 * (connexion, mot de passe oublié) pour freiner les attaques par force brute.
 *
 * Usage : 'throttle' (5 essais par minute) ou 'throttle:10,300' (10 essais par 5 minutes).
 * Repose sur le Throttler de CodeIgniter (seau de jetons stocké dans le cache).
 */
class ThrottleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $capacite = (int) ($arguments[0] ?? 5);
        $secondes = (int) ($arguments[1] ?? MINUTE);

        // Une limite par IP et par route : se tromper de mot de passe ne bloque pas « mot de passe oublié »
        $cle = 'throttle_' . md5($request->getIPAddress() . '|' . $request->getUri()->getPath());

        $throttler = service('throttler');

        if ($throttler->check($cle, $capacite, $secondes)) {
            return null;
        }

        $attente = max(1, $throttler->getTokenTime());

        return redirect()->back()
            ->withInput()
            ->with('error', "Trop de tentatives. Réessayez dans {$attente} seconde(s).");
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
