<?php

use App\Libraries\StudentPhotoStorage;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Rangement des photos des étudiants (aucune base de données nécessaire).
 *
 * @internal
 */
final class StudentPhotoStorageTest extends CIUnitTestCase
{
    private string $directory;
    private StudentPhotoStorage $photos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/sgrds-photos-' . bin2hex(random_bytes(4));
        mkdir($this->directory . '/etudiants', 0775, true);
        $this->photos = new StudentPhotoStorage($this->directory . '/etudiants');
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->directory . '/etudiants/*') ?: []);
        array_map('unlink', glob($this->directory . '/*.txt') ?: []);
        rmdir($this->directory . '/etudiants');
        rmdir($this->directory);

        parent::tearDown();
    }

    public function testCheminDUnePhotoExistante(): void
    {
        file_put_contents($this->directory . '/etudiants/ab123456.png', 'x');

        $this->assertSame(
            $this->directory . '/etudiants' . DIRECTORY_SEPARATOR . 'ab123456.png',
            $this->photos->path('ab123456.png')
        );
    }

    public function testSansPhotoOuFichierAbsent(): void
    {
        $this->assertNull($this->photos->path(null));
        $this->assertNull($this->photos->path(''));
        $this->assertNull($this->photos->path('inconnu.png'));
    }

    public function testUnCheminNeSortPasDuDossier(): void
    {
        file_put_contents($this->directory . '/secret.txt', 'x');

        $this->assertNull($this->photos->path('../secret.txt'));

        $this->photos->delete('../secret.txt');
        $this->assertFileExists($this->directory . '/secret.txt');
    }

    public function testSuppression(): void
    {
        file_put_contents($this->directory . '/etudiants/ab123456.png', 'x');

        $this->photos->delete('ab123456.png');
        $this->assertFileDoesNotExist($this->directory . '/etudiants/ab123456.png');

        // Supprimer une photo déjà absente ne provoque pas d'erreur
        $this->photos->delete('ab123456.png');
        $this->photos->delete(null);
    }
}
