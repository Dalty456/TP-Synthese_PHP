<?php

namespace App\Controllers;

use App\Models\StudentsModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Sert la photo d'un étudiant.
 *
 * Les photos sont rangées hors de public/ : elles ne sont accessibles que par
 * cette route, protégée par le filtre « auth ».
 */
class PhotoEtudiant extends BaseController
{
    public function show(string $code)
    {
        $student = model(StudentsModel::class)->find($code);
        $path    = service('studentPhotos')->path($student['photo'] ?? null);

        if ($path === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setContentType(mime_content_type($path) ?: 'application/octet-stream', '')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }
}
