<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Rangement des photos (étudiants, enseignants).
 *
 * Les fichiers sont gardés hors de public/ (writable/uploads/...) : une photo
 * est une donnée personnelle, elle n'est servie qu'aux utilisateurs connectés
 * (contrôleur Photo). La base ne contient que le nom du fichier.
 */
class PhotoStorage
{
    /** Règles de validation CI4 d'une photo envoyée dans le champ « photo ». */
    public const RULES = 'uploaded[photo]|max_size[photo,2048]|is_image[photo]|mime_in[photo,image/jpeg,image/png,image/webp]';

    private string $directory;

    public function __construct(string $directory)
    {
        $this->directory = rtrim($directory, '/\\');
    }

    /**
     * Enregistre la photo envoyée pour une personne et supprime l'ancienne.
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

        if ($ancienFichier !== null && basename($ancienFichier) !== $name) {
            $this->delete($ancienFichier);
        }

        $file->move($this->directory, $name, true);

        return $name;
    }

    /**
     * Range dans le dossier des photos un fichier existant ailleurs (photo
     * enregistrée par une ancienne version de l'application).
     *
     * @return string|null chemin de la photo rangée, null si le fichier n'existe pas
     */
    public function reprendre(string $source): ?string
    {
        if (! is_file($source)) {
            return null;
        }

        if (! is_dir($this->directory)) {
            mkdir($this->directory, 0775, true);
        }

        $path = $this->directory . DIRECTORY_SEPARATOR . basename($source);

        return rename($source, $path) ? $path : null;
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
