<?php

use App\Models\RessourceModel;
use App\Models\StudentsModel;
use App\Models\TeachersModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Règles de validation portées par les modèles. Seules les saisies invalides
 * sont testées : une saisie valide déclencherait les règles d'unicité, qui
 * interrogent la base de données.
 *
 * @internal
 */
final class ModelValidationTest extends CIUnitTestCase
{
    public function testRessourceCodeAuMauvaisFormat(): void
    {
        $model = new RessourceModel();

        $this->assertFalse($model->insert(['coderessource' => 'MATHS', 'nomressource' => 'Maths']));
        $this->assertStringContainsString('R1.01', $model->errors()['coderessource']);
    }

    public function testRessourceSemestreHorsBorne(): void
    {
        $model = new RessourceModel();

        $this->assertFalse($model->insert(['coderessource' => 'R7.01', 'nomressource' => 'Maths']));
        $this->assertArrayHasKey('coderessource', $model->errors());
    }

    public function testRessourceNomTropCourt(): void
    {
        $model = new RessourceModel();

        $this->assertFalse($model->update('R1.01', ['nomressource' => 'M']));
        $this->assertArrayHasKey('nomressource', $model->errors());
    }

    public function testEtudiantChampsObligatoires(): void
    {
        $model = new StudentsModel();

        $this->assertFalse($model->insert(['code' => 'e1', 'nom' => '', 'email' => 'pas-un-mail']));

        $errors = $model->errors();
        foreach (['code', 'nom', 'prenom', 'email', 'id_semestre'] as $champ) {
            $this->assertArrayHasKey($champ, $errors, "Erreur attendue sur « {$champ} »");
        }
    }

    public function testEtudiantPlaceholderDeclare(): void
    {
        // CI4 lève une LogicException si le champ d'un {placeholder} n'a pas de règles
        $this->assertArrayHasKey('code_actuel', (new StudentsModel())->getValidationRules());
    }

    public function testEnseignantFonctionInconnue(): void
    {
        $model = new TeachersModel();

        $this->assertFalse($model->update('de000000', ['code_actuel' => 'de000000', 'fonction' => 'ADMIN']));
        $this->assertArrayHasKey('fonction', $model->errors());
    }

    public function testEnseignantReglesDeclarees(): void
    {
        // « code_actuel » doit avoir des règles : CI4 lève une LogicException
        // quand le champ d'un {placeholder} n'en a pas
        $this->assertSame(
            ['code', 'nom', 'prenom', 'email', 'fonction', 'code_actuel'],
            array_keys((new TeachersModel())->getValidationRules())
        );
    }
}
