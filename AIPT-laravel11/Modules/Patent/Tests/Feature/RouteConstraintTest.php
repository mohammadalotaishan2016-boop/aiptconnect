<?php

namespace Modules\Patent\Tests\Feature;

use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Tests\TestCase;

/**
 * Id parameters of the Patent routes must be digits (the numeric.ids middleware on the route group in Routes/web.php),
 * so a non-numeric id gives a 404 instead of a TypeError (500) in the actions that type-hint int.
 * Runs inside a rolled-back transaction (only the test user is written).
 */
class RouteConstraintTest extends TestCase
{
    use RollsBackDatabase;

    /** At least one int-typed action of each of the 13 controllers. */
    private const URLS = [
        ['GET', '/patents/applicants/edit/abc'],
        ['PUT', '/patents/applicants/abc'],
        ['DELETE', '/patents/applicants/abc'],
        ['GET', '/patents/associates/edit/abc'],
        ['GET', '/patents/clients/edit/abc'],
        ['PUT', '/patents/client-types/abc'],
        ['GET', '/patents/design/abc/edit'],
        ['GET', '/patents/design/country-details/abc/edit'],
        ['GET', '/patents/official-fees/abc'],
        ['GET', '/patents/procedures/procedures-by-method/abc'],
        ['GET', '/patents/requests/abc/edit'],
        ['POST', '/patents/requirments/approve/abc'],
        ['GET', '/patents/service-types/edit/abc'],
        ['GET', '/patents/methodes/edit/abc'],
        ['GET', '/patents/teams/abc/edit'],
        ['GET', '/patents/changes/application/abc'],
        ['GET', '/patents/changes/export/abc'],
        ['GET', '/patents/changes/compare/abc'],

    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['users']);
        config(['access_control.enabled' => false]);

        $this->actingAs($this->makeUser())->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        parent::tearDown();
    }

    public function test_non_numeric_ids_give_404(): void
    {
        $statuses = [];
        foreach (self::URLS as [$method, $url]) {
            $statuses["$method $url"] = $this->call($method, $url)->getStatusCode();
        }

        $this->assertSame(array_fill_keys(array_keys($statuses), 404), $statuses);
    }

    public function test_numeric_ids_and_text_parameters_still_match(): void
    {
        // a numeric id that does not exist still reaches the action (empty JSON, as before)
        $this->getJson('/patents/applicants/edit/999999999')->assertOk();

        // {locale} is not an id: it keeps its own constraint (ar|en)
        $this->get('/patents/locale/ar')->assertRedirect();
    }
}
