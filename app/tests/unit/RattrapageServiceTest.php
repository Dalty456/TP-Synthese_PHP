<?php

use App\Libraries\MailService;
use App\Libraries\RattrapageService;
use App\Libraries\RegleMetierException;
use App\Models\DsModel;
use App\Models\RattrapageModel;
use App\Models\StudentsModel;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Règles métier des rattrapages, modèles simulés (aucune base de données nécessaire).
 *
 * @internal
 */
final class RattrapageServiceTest extends CIUnitTestCase
{
    private RattrapageModel&MockObject $rattrapageModel;
    private StudentsModel&MockObject $studentModel;
    private MailService&MockObject $notifier;
    private RattrapageService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rattrapageModel = $this->createMock(RattrapageModel::class);
        $this->studentModel    = $this->createMock(StudentsModel::class);
        $this->notifier        = $this->createMock(MailService::class);

        $this->service = new RattrapageService(
            $this->rattrapageModel,
            $this->createMock(DsModel::class),
            $this->studentModel,
            $this->notifier
        );
    }

    public function testConvoquesLimitesAuxCandidats(): void
    {
        $candidats = [
            ['id' => 'ab000001', 'email' => 'a@x.fr'],
            ['id' => 'cd000002', 'email' => 'c@x.fr'],
        ];

        $convoques = $this->service->convoques($candidats, ['cd000002' => '1', 'intrus99' => '1']);

        $this->assertSame([['id' => 'cd000002', 'email' => 'c@x.fr']], $convoques);
    }

    public function testCreationRefuseeSansConvoque(): void
    {
        $this->studentModel->method('getCandidatsRattrapage')->willReturn([['id' => 'ab000001', 'email' => 'a@x.fr']]);
        $this->rattrapageModel->expects($this->never())->method('createWithStudents');

        $this->expectException(RegleMetierException::class);

        $this->service->creer(['id_ds' => 7, 'enseignant_code' => 'lp000001'], [], []);
    }

    public function testCreationConvoqueApresEnregistrement(): void
    {
        $this->studentModel->method('getCandidatsRattrapage')->willReturn([
            ['id' => 'ab000001', 'email' => 'a@x.fr'],
            ['id' => 'cd000002', 'email' => 'c@x.fr'],
        ]);

        // L'enseignant vient du DS, pas du formulaire
        $this->rattrapageModel->expects($this->once())->method('createWithStudents')
            ->with($this->callback(static fn (array $d): bool => $d['code'] === 'lp000001' && $d['id_ds'] === 7), ['ab000001'])
            ->willReturn(12);
        $this->rattrapageModel->method('getRattrapageWithDetails')->willReturn(['date_rattrapage' => '2026-06-10']);

        $this->notifier->expects($this->once())->method('send')
            ->with('a@x.fr', 'Rattrapage le 10/06/2026', 'rattrapage_cree')
            ->willReturn(true);
        $this->rattrapageModel->expects($this->once())->method('markMailSent')->with(12, true);

        $id = $this->service->creer(
            ['id_ds' => 7, 'enseignant_code' => 'lp000001'],
            ['date_rattrapage' => '2026-06-10', 'code' => 'pirate'],
            ['ab000001' => '1']
        );

        $this->assertSame(12, $id);
    }

    public function testHeureFin(): void
    {
        $this->assertSame('11:30', $this->service->heureFin(['heure_debut' => '09:00:00', 'duree_minutes' => 150]));
    }
}
