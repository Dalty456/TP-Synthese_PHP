<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Rangement des photos des étudiants.
 *
 * Les fichiers sont gardés hors de public/ (writable/uploads/etudiants) : une
 * photo est une donnée personnelle, elle n'est servie qu'aux utilisateurs
 * connectés (contrôleur PhotoEtudiant). La base ne contient que le nom du fichier.
 */
class StudentPhotoStorage
{
    /** Règles de validation CI4 d'une photo envoyée dans le champ « photo ». */
    public const RULES = 'uploaded[photo]|max_size[photo,2048]|is_image[photo]|mime_in[photo,image/jpeg,image/png,image/webp]';

    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = rtrim($directory ?? WRITEPATH . 'uploads/etudiants', '/\\');
    }

    /**
     * Enregistre la photo envoyée pour un étudiant et supprime l'ancienne.
     *
     * @return string nom du fichier à enregistrer en base
     */
    public function store(UploadedFile $file, string $code, ?string $ancienFichier = null): string
    {
        if (! is_dir($this->directory)) {
            mkdir($this->directory, 0775, true);
        }

        // L'extension est déduite du contenu du fichier, pas du nom envoyé
        $name = $code . '.' . $file->guessExtension();

        if ($ancienFichier !== null && $ancienFichier !== $name) {
            $this->delete($ancienFichier);
        }

        $file->move($this->directory, $name, true);

        return $name;
    }

    /**
     * Supprime le fichier d'une photo (sans erreur s'il n'existe plus).
     */
    public function delete(?string $fichier): void
    {
        $path = $this->path($fichier);

        if ($path !== null) {
            unlink($path);
        }
    }

    /**
     * Chemin complet d'une photo, ou null si elle n'existe pas.
     *
     * Seul le nom du fichier est pris en compte : une valeur contenant un
     * chemin ne peut pas faire sortir du dossier des photos.
     */
    public function path(?string $fichier): ?string
    {
        if ($fichier === null || $fichier === '') {
            return null;
        }

        $path = $this->directory . DIRECTORY_SEPARATOR . basename($fichier);

        return is_file($path) ? $path : null;
    }
}
