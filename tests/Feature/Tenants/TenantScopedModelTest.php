<?php

use App\Models\Tenant;
use App\Models\TenantScopedModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TestEntity extends TenantScopedModel
{
    protected $table = 'test_entities';

    protected $guarded = [];
}

beforeEach(function () {
    Schema::create('test_entities', function (Blueprint $table) {
        $table->ulid('id')->primary();
        $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
        $table->string('name');
        $table->timestamps();
    });

    $this->tenantA = Tenant::factory()->create();
    $this->tenantB = Tenant::factory()->create();
});

afterEach(function () {
    tenancy()->end();
    Schema::dropIfExists('test_entities');
});

test('it auto-generates ULIDs for new entities', function () {
    tenancy()->initialize($this->tenantA);

    $entity = TestEntity::create(['name' => 'test']);

    expect($entity->id)
        ->toBeString()
        ->toHaveLength(26)
        ->and(Str::isUlid($entity->id))->toBeTrue()
        ->and($entity->getKeyType())->toBe('string')
        ->and($entity->getIncrementing())->toBeFalse();
});

test('it preserves a client-provided ULID', function () {
    tenancy()->initialize($this->tenantA);
    $ulid = (string) Str::ulid();

    $entity = TestEntity::create([
        'id' => $ulid,
        'name' => 'offline entity',
    ]);

    expect($entity->id)->toBe($ulid)
        ->and($entity->fresh()->id)->toBe($ulid);
});

test('it scopes queries to the current tenant', function () {
    tenancy()->initialize($this->tenantA);
    TestEntity::create(['name' => 'tenant A']);
    TestEntity::withoutTenancy()->create([
        'tenant_id' => $this->tenantB->id,
        'name' => 'tenant B',
    ]);

    expect(TestEntity::all())->toHaveCount(1)
        ->and(TestEntity::first()->name)->toBe('tenant A');
});

test('it allows withoutTenancy queries to return all tenants', function () {
    tenancy()->initialize($this->tenantA);
    TestEntity::create(['name' => 'tenant A']);
    TestEntity::withoutTenancy()->create([
        'tenant_id' => $this->tenantB->id,
        'name' => 'tenant B',
    ]);

    expect(TestEntity::withoutTenancy()->get())->toHaveCount(2);
});

test('it fills tenant_id from the current tenant', function () {
    tenancy()->initialize($this->tenantA);

    $entity = TestEntity::create(['name' => 'tenant A']);

    expect($entity->tenant_id)->toBe($this->tenantA->id);
});

test('it isolates records after switching tenants', function () {
    tenancy()->initialize($this->tenantA);
    TestEntity::create(['name' => 'tenant A']);
    TestEntity::withoutTenancy()->create([
        'tenant_id' => $this->tenantB->id,
        'name' => 'tenant B',
    ]);

    tenancy()->end();
    tenancy()->initialize($this->tenantB);

    expect(TestEntity::all())->toHaveCount(1)
        ->and(TestEntity::first()->name)->toBe('tenant B');
});
