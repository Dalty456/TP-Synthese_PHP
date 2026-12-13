<?php

use App\Filters\ThrottleFilter;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Limitation des tentatives de connexion (filtre « throttle »).
 *
 * @internal
 */
final class ThrottleFilterTest extends CIUnitTestCase
{
    private ThrottleFilter $filter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filter = new ThrottleFilter();
        cache()->clean();
    }

    protected function tearDown(): void
    {
        cache()->clean();
        parent::tearDown();
    }

    public function testLesPremieresTentativesPassent(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->assertNull($this->filter->before(service('request'), ['3', '60']));
        }
    }

    public function testAuDelaDeLaLimiteLaRequeteEstBloquee(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->filter->before(service('request'), ['3', '60']);
        }

        $result = $this->filter->before(service('request'), ['3', '60']);

        $this->assertInstanceOf(RedirectResponse::class, $result);
        $this->assertStringContainsString('Trop de tentatives', (string) session()->getFlashdata('error'));
    }
}
