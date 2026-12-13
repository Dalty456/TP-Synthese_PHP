<?php

use App\Filters\RoleFilter;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Contrôle d'accès par rôle (filtre « role:DE » / « role:ENS »).
 *
 * @internal
 */
final class RoleFilterTest extends CIUnitTestCase
{
    private RoleFilter $filter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filter = new RoleFilter();
        session()->remove('fonction');
    }

    public function testLeRoleAutoriseLaissePasserLaRequete(): void
    {
        session()->set('fonction', 'DE');

        $this->assertNull($this->filter->before(service('request'), ['DE']));
    }

    public function testUnAutreRoleEstRedirigeAvecUnMessage(): void
    {
        session()->set('fonction', 'ENS');

        $result = $this->filter->before(service('request'), ['DE']);

        $this->assertInstanceOf(RedirectResponse::class, $result);
        $this->assertStringContainsString('rattrapage', $result->getHeaderLine('Location'));
    }

    public function testSansSessionLAccesEstRefuse(): void
    {
        $this->assertInstanceOf(RedirectResponse::class, $this->filter->before(service('request'), ['DE', 'ENS']));
    }

    public function testSansRoleDemandeLAccesEstRefuse(): void
    {
        session()->set('fonction', 'DE');

        $this->assertInstanceOf(RedirectResponse::class, $this->filter->before(service('request'), null));
    }
}
