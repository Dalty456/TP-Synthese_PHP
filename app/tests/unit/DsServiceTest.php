<?php

use App\Libraries\DsService;
use App\Libraries\MailService;
use App\Libraries\RegleMetierException;
use App\Models\DsModel;
use App\Models\RattrapageModel;
use App\Models\StudentsModel;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Règles métier des DS, modèles simulés (aucune base de données nécessaire).
 *
 * @internal
 */
final class DsServiceTest extends CIUnitTestCase
{
    private DsModel&MockObject $dsModel;
    private StudentsModel&MockObject $studentModel;
    private RattrapageModel&MockObject $rattrapageModel;
    private DsService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dsModel         = $this->createMock(DsModel::class);
        $this->studentModel    = $this->createMock(StudentsModel::class);
        $this->rattrapageModel = $this->createMock(RattrapageModel::class);

        $this->service = new DsService(
            $this->dsModel,
            $this->studentModel,
            $this->rattrapageModel,
            $this->createMock(MailService::class)
        );
    }

    public function testAbsencesLimiteesAuSemestre(): void
    {
        $this->studentModel->method('getCodesBySemesterId')->with(1)->willReturn(['ab000001', 'cd000002']);

        $absences = $this->service->absences(
            1,
            ['ab000001' => '1', 'cd000002' => '1', 'intrus99' => '1'],
            ['cd000002' => '1', 'intrus99' => '1']
        );

        $this->assertSame(['ab000001' => false, 'cd000002' => true], $absences);
    }

    public function testRefusBloqueSiUnRattrapageEstPrevu(): void
    {
        $this->rattrapageModel->method('hasPrevuForDs')->willReturn(true);
        $this->dsModel->expects($this->never())->method('refuser');

        $this->expectException(RegleMetierException::class);
        $this->expectExceptionMessage('annulez-le d\'abord');

        $this->service->refuser(['id_ds' => 7, 'etat' => 'EN ATTENTE'], null);
    }

    public function testRefusBloqueSiLeDsNEstPlusEnAttente(): void
    {
        $this->rattrapageModel->method('hasPrevuForDs')->willReturn(false);
        $this->dsModel->expects($this->never())->method('refuser');

        $this->expectException(RegleMetierException::class);

        $this->service->refuser(['id_ds' => 7, 'etat' => 'TERMINE'], null);
    }

    public function testRefusEnregistreAvecLeCommentaire(): void
    {
        $this->rattrapageModel->method('hasPrevuForDs')->willReturn(false);
        $this->dsModel->expects($this->once())->method('refuser')->with(7, 'Note de TP à la place')->willReturn(true);

        $this->service->refuser(['id_ds' => 7, 'etat' => 'EN ATTENTE'], 'Note de TP à la place');
    }
}
