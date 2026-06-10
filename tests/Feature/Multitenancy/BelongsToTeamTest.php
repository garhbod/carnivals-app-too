<?php

use App\Concerns\BelongsToTeam;
use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

class BelongsToTeamTestPost extends Model
{
    use BelongsToTeam;

    protected $table = 'belongs_to_team_test_posts';

    public $timestamps = false;

    protected $guarded = [];
}

uses(RefreshDatabase::class);

beforeEach(function () {
    Team::forgetCurrent();

    Schema::create('belongs_to_team_test_posts', function ($table) {
        $table->id();
        $table->foreignId('team_id')->constrained('teams');
        $table->string('title');
    });
});

afterEach(function () {
    Schema::dropIfExists('belongs_to_team_test_posts');
});

test('normal queries are scoped to current team', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    $teamA->makeCurrent();

    BelongsToTeamTestPost::create(['team_id' => $teamA->id, 'title' => 'Team A Post']);
    BelongsToTeamTestPost::create(['team_id' => $teamB->id, 'title' => 'Team B Post']);

    expect(BelongsToTeamTestPost::count())->toEqual(1);
    expect(BelongsToTeamTestPost::first()->title)->toEqual('Team A Post');
});

test('withoutTeam disables scoping and returns all records', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    $teamA->makeCurrent();

    BelongsToTeamTestPost::create(['team_id' => $teamA->id, 'title' => 'Team A Post']);
    BelongsToTeamTestPost::create(['team_id' => $teamB->id, 'title' => 'Team B Post']);

    $result = BelongsToTeamTestPost::withoutTeam(function () {
        return BelongsToTeamTestPost::count();
    });

    expect($result)->toEqual(2);
});

test('scoping is restored after withoutTeam callback completes', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    $teamA->makeCurrent();

    BelongsToTeamTestPost::create(['team_id' => $teamA->id, 'title' => 'Team A Post']);
    BelongsToTeamTestPost::create(['team_id' => $teamB->id, 'title' => 'Team B Post']);

    BelongsToTeamTestPost::withoutTeam(function () {
        return BelongsToTeamTestPost::count();
    });

    expect(BelongsToTeamTestPost::count())->toEqual(1);
});

test('withoutTeam returns the callback value', function () {
    $team = Team::factory()->create();

    $team->makeCurrent();

    $result = BelongsToTeamTestPost::withoutTeam(function () {
        return 'return-value';
    });

    expect($result)->toEqual('return-value');
});

test('scoping is restored even when callback throws', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    $teamA->makeCurrent();

    BelongsToTeamTestPost::create(['team_id' => $teamA->id, 'title' => 'Team A Post']);
    BelongsToTeamTestPost::create(['team_id' => $teamB->id, 'title' => 'Team B Post']);

    try {
        BelongsToTeamTestPost::withoutTeam(function () {
            throw new RuntimeException('test exception');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect(BelongsToTeamTestPost::count())->toEqual(1);
});

test('queries return zero records for wrong team id', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    $teamA->makeCurrent();

    BelongsToTeamTestPost::create(['team_id' => $teamA->id, 'title' => 'Team A Post']);

    expect(BelongsToTeamTestPost::where('team_id', $teamB->id)->count())->toEqual(0);
});
