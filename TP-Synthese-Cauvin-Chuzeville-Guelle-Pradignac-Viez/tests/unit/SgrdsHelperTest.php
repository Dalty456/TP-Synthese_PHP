<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Tests des fonctions utilitaires de app/Helpers/sgrds_helper.php
 * (aucune base de données nécessaire).
 *
 * @internal
 */
final class SgrdsHelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('sgrds');
    }

    public function testDureeEnMinutes(): void
    {
        $this->assertSame(90, duree_en_minutes('01:30'));
        $this->assertSame(0, duree_en_minutes('00:00'));
        $this->assertSame(1439, duree_en_minutes('23:59'));
    }

    public function testMinutesEnDuree(): void
    {
        $this->assertSame('01:30', minutes_en_duree(90));
        $this->assertSame('00:05', minutes_en_duree(5));
        $this->assertSame('03:00', minutes_en_duree(180));
    }

    public function testConversionAllerRetour(): void
    {
        foreach (['00:45', '02:00', '10:15'] as $duree) {
            $this->assertSame($duree, minutes_en_duree(duree_en_minutes($duree)));
        }
    }

    public function testTypesExamenCorrespondentALaBase(): void
    {
        $this->assertSame(['MACHINE', 'PAPIER', 'ORAL'], array_keys(types_examen()));
    }

    public function testEtatBadgeEchappeEtChoisitLaClasse(): void
    {
        $badge = etat_badge('REFUSE', etats_ds());

        $this->assertStringContainsString('etat-refuse', $badge);
        $this->assertStringContainsString('Non-rattrapé', $badge);
    }

    public function testEtatInconnuAfficheEnAttente(): void
    {
        $badge = etat_badge('<script>', etats_rattrapage());

        $this->assertStringContainsString('etat-en-attente', $badge);
        $this->assertStringNotContainsString('<script>', $badge);
    }

    public function testPhotoEtudiantUrl(): void
    {
        $this->assertStringContainsString('assets/images/avatar-defaut.svg', photo_etudiant_url([]));
        $this->assertStringContainsString('assets/images/avatar-defaut.svg', photo_etudiant_url(['code' => 'ab123456', 'photo' => null]));

        $url = photo_etudiant_url(['code' => 'ab123456', 'photo' => 'ab123456.png']);
        $this->assertStringContainsString('etudiants/photo/ab123456', $url);
        $this->assertStringNotContainsString('assets/', $url);
    }
}
