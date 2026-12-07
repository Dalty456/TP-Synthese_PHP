<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Réserve une route à un ou plusieurs rôles : 'role:DE' ou 'role:ENS'.
 * À utiliser après le filtre 'auth'.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $roles = $arguments ?? [];

        if (in_array(session()->get('fonction'), $roles, true)) {
            return null;
        }

        if ($request->isAJAX()) {
            return service('response')->setStatusCode(403);
        }

        return redirect()->to(site_url('rattrapage'))
            ->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
