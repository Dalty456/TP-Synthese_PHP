<?php

namespace App\Controllers;

use App\Models\StudentsModel;
use App\Models\TeachersModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Sert la photo d'un étudiant ou d'un enseignant.
 *
 * Les photos sont rangées hors de public/ : elles ne sont accessibles que par
 * ces routes, protégées par le filtre « auth ».
 */
class Photo extends BaseController
{
    public function etudiant(string $code)
    {
        $student = model(StudentsModel::class)->find($code);

        return $this->servir(service('studentPhotos')->path($student['photo'] ?? null));
    }

    public function enseignant(string $code)
    {
        $teacher = model(TeachersModel::class)->find($code);
        $photo   = $teacher['photo'] ?? null;
        $photos  = service('teacherPhotos');
        $path    = $photos->path($photo);

        // Les anciennes versions rangeaient la photo dans public/assets/images/profil
        // (valeur en base « assets/images/profil/<fichier> ») : on la déplace hors
        // de public/ à sa première consultation.
        if ($path === null && $photo !== null && str_starts_with($photo, 'assets/images/profil/')) {
            $path = $photos->reprendre(FCPATH . 'assets/images/profil/' . basename($photo));
        }

        return $this->servir($path);
    }

    private function servir(?string $path)
    {
        if ($path === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setContentType(mime_content_type($path) ?: 'application/octet-stream', '')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }
}
