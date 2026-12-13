<?php

use App\Libraries\StudentCsvImporter;
use App\Models\SemestersModel;
use App\Models\StudentsModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Lecture du fichier CSV d'import des étudiants (sans base de données).
 *
 * @internal
 */
final class StudentCsvImporterTest extends CIUnitTestCase
{
    private StudentCsvImporter $importer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->importer = new StudentCsvImporter(
            $this->createMock(StudentsModel::class),
            $this->createMock(SemestersModel::class),
        );
    }

    public function testLeFichierModeleEstLuSansErreur(): void
    {
        $lecture = $this->importer->lire(StudentCsvImporter::modele());

        $this->assertSame([], $lecture['erreurs']);
        $this->assertSame('ab123456', $lecture['lignes'][2]['code']);
        $this->assertSame('S1', $lecture['lignes'][2]['semestre']);
    }

    public function testLeSeparateurVirguleEtLesEspacesSontAcceptes(): void
    {
        $lecture = $this->importer->lire("code, nom , Prénom,EMAIL,semestre\nab123456, Dupont ,Jeanne,a@b.fr,S2\n\n");

        $this->assertSame([], $lecture['erreurs']);
        $this->assertSame('Dupont', $lecture['lignes'][2]['nom']);
        $this->assertSame('Jeanne', $lecture['lignes'][2]['prenom']);
        $this->assertCount(1, $lecture['lignes']);
    }

    public function testUnFichierExcelWindows1252AvecBomEstConvertiEnUtf8(): void
    {
        $lecture = $this->importer->lire("\xEF\xBB\xBFcode;nom;prenom;email;semestre\r\n");
        $this->assertSame(['Le fichier ne contient aucun étudiant.'], $lecture['erreurs']);

        $lecture = $this->importer->lire("code;nom;prenom;email;semestre\r\nab123456;H\xE9bert;Z\xE9lie;a@b.fr;S1\r\n");
        $this->assertSame('Hébert', $lecture['lignes'][2]['nom']);
    }

    public function testUneColonneManquanteEstSignalee(): void
    {
        $lecture = $this->importer->lire("code;nom;prenom;semestre\nab123456;Dupont;Jeanne;S1\n");

        $this->assertSame([], $lecture['lignes']);
        $this->assertStringContainsString('email', $lecture['erreurs'][0]);
    }

    public function testUneLigneAvecUnMauvaisNombreDeValeursDonneSonNumero(): void
    {
        $lecture = $this->importer->lire("code;nom;prenom;email;semestre\nab123456;Dupont;Jeanne;a@b.fr;S1\ncd654321;Martin\n");

        $this->assertSame(['Ligne 3 : 2 valeur(s) au lieu de 5.'], $lecture['erreurs']);
    }
}
