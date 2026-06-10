<?php

use App\Models\Team;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function skipIfSuperuser(): void
{
    $isSuperuser = DB::select('SELECT rolsuper FROM pg_roles WHERE rolname = current_user')[0]->rolsuper ?? false;
    if ($isSuperuser) {
        test()->markTestSkipped('RLS behavioral tests require a non-superuser connection.');
    }
}

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('RLS tests require PostgreSQL.');
    }
});

test('RLS blocks cross-tenant reads', function () {
    skipIfSuperuser();

    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    DB::statement('CREATE TEMP TABLE rls_test_read (id BIGSERIAL PRIMARY KEY, team_id BIGINT NOT NULL, title TEXT)');
    DB::statement('ALTER TABLE rls_test_read ENABLE ROW LEVEL SECURITY');
    DB::statement("CREATE POLICY tenant_isolation ON rls_test_read FOR ALL USING (team_id = current_setting('app.current_team_id', true)::bigint) WITH CHECK (team_id = current_setting('app.current_team_id', true)::bigint)");

    DB::insert('INSERT INTO rls_test_read (team_id, title) VALUES (?, ?)', [$teamA->id, 'Team A Post']);
    DB::insert('INSERT INTO rls_test_read (team_id, title) VALUES (?, ?)', [$teamB->id, 'Team B Post']);

    DB::statement('SET SESSION app.current_team_id = '.$teamA->id);

    $rows = DB::select('SELECT * FROM rls_test_read');

    expect($rows)->toHaveCount(1);
    expect($rows[0]->title)->toEqual('Team A Post');
});

test('RLS blocks cross-tenant inserts', function () {
    skipIfSuperuser();

    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    DB::statement('CREATE TEMP TABLE rls_test_insert (id BIGSERIAL PRIMARY KEY, team_id BIGINT NOT NULL, title TEXT)');
    DB::statement('ALTER TABLE rls_test_insert ENABLE ROW LEVEL SECURITY');
    DB::statement("CREATE POLICY tenant_isolation ON rls_test_insert FOR ALL USING (team_id = current_setting('app.current_team_id', true)::bigint) WITH CHECK (team_id = current_setting('app.current_team_id', true)::bigint)");

    DB::statement('SET SESSION app.current_team_id = '.$teamA->id);

    $this->expectException(QueryException::class);

    DB::insert('INSERT INTO rls_test_insert (team_id, title) VALUES (?, ?)', [$teamB->id, 'Cross-tenant insert']);
});

test('unset session variable results in empty results (fail-closed)', function () {
    skipIfSuperuser();

    $teamA = Team::factory()->create();

    DB::statement('CREATE TEMP TABLE rls_test_unset (id BIGSERIAL PRIMARY KEY, team_id BIGINT NOT NULL, title TEXT)');
    DB::statement('ALTER TABLE rls_test_unset ENABLE ROW LEVEL SECURITY');
    DB::statement("CREATE POLICY tenant_isolation ON rls_test_unset FOR ALL USING (team_id = current_setting('app.current_team_id', true)::bigint) WITH CHECK (team_id = current_setting('app.current_team_id', true)::bigint)");

    DB::insert('INSERT INTO rls_test_unset (team_id, title) VALUES (?, ?)', [$teamA->id, 'Team A Post']);

    DB::statement('RESET app.current_team_id');

    $rows = DB::select('SELECT * FROM rls_test_unset');

    expect($rows)->toHaveCount(0);
});

test('current_setting with missing_ok returns null for unset variable', function () {
    DB::purge('pgsql');
    $freshConnection = DB::connection('pgsql');

    $result = $freshConnection->select("SELECT current_setting('app.current_team_id', true) AS val");

    expect($result[0]->val)->toBeNull();
});

test('super_admin role bypasses RLS', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    DB::statement('CREATE TEMP TABLE rls_test_bypass (id BIGSERIAL PRIMARY KEY, team_id BIGINT NOT NULL, title TEXT)');
    DB::statement('ALTER TABLE rls_test_bypass ENABLE ROW LEVEL SECURITY');
    DB::statement("CREATE POLICY tenant_isolation ON rls_test_bypass FOR ALL USING (pg_has_role('super_admin', 'MEMBER') OR team_id = current_setting('app.current_team_id', true)::bigint) WITH CHECK (pg_has_role('super_admin', 'MEMBER') OR team_id = current_setting('app.current_team_id', true)::bigint)");

    DB::insert('INSERT INTO rls_test_bypass (team_id, title) VALUES (?, ?)', [$teamA->id, 'Team A Post']);
    DB::insert('INSERT INTO rls_test_bypass (team_id, title) VALUES (?, ?)', [$teamB->id, 'Team B Post']);

    DB::statement('RESET app.current_team_id');

    $rows = DB::select('SELECT * FROM rls_test_bypass');

    expect($rows)->toHaveCount(2);
});
