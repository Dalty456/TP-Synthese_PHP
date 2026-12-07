<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Réserve une route aux utilisateurs connectés.
 *
 * Remplace le test « est connecté ? » qui était recopié au début de chaque
 * méthode de contrôleur. Un visiteur non connecté est renvoyé vers le login,
 * puis ramené sur la page demandée une fois identifié.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $auth = service('auth');

        if ($auth->isConnected() || $auth->loginFromCookie()) {
            return null;
        }

        if ($request->is('get') && ! $request->isAJAX()) {
            session()->setTempdata('redirect_after_login', $request->getUri()->getRoutePath(), 300);
        }

        return redirect()->to(site_url('connecter'))
            ->with('error', 'Vous devez être connecté pour accéder à cette page.')
            ->withCookies();
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
