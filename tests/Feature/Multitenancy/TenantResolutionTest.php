<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Team::forgetCurrent();
});

test('tenant route resolves the current tenant via Team::current()', function () {
    $user = User::factory()->create();
    $team = $user->personalTeam();

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard', $team));

    $response->assertOk();

    expect(Team::current())->toBeInstanceOf(Team::class);
    expect(Team::current()->id)->toEqual($team->id);
});

test('no-tenant route does not throw and Team::current() returns null', function () {
    $response = $this->get(route('home'));

    $response->assertOk();

    expect(Team::current())->toBeNull();
});

test('Team::forgetCurrent clears the tenant binding', function () {
    $user = User::factory()->create();
    $team = $user->personalTeam();

    $this
        ->actingAs($user)
        ->get(route('dashboard', $team))
        ->assertOk();

    expect(Team::current())->not->toBeNull();

    Team::forgetCurrent();

    expect(Team::current())->toBeNull();
});

test('no-tenant route does not throw after visiting tenant route', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('home'))
        ->assertOk();

    expect(Team::current())->toBeNull();
});
