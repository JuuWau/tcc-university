<?php

namespace Tests\Unit;

use App\Models\Address;
use App\Models\Person;
use App\Models\User;
use App\Services\ActivityLogService;
use Tests\TestCase;

class ActivityLogServiceTest extends TestCase
{
    public function test_created_changes_omit_identifiers_and_secrets(): void
    {
        $user = new User();
        $user->forceFill([
            'email' => 'aluno@teste.com',
            'university_id' => 4,
            'password' => 'hashed-secret',
            'remember_token' => 'token',
            'two_factor_secret' => 'secret',
        ]);

        $userChanges = ActivityLogService::getCreatedChanges($user, 'user');

        $this->assertSame(['user.email'], array_keys($userChanges));

        $address = new Address();
        $address->forceFill([
            'addressable_id' => 9,
            'addressable_type' => Person::class,
            'street' => 'Rua das Flores',
            'number' => '10',
        ]);

        $addressChanges = ActivityLogService::getCreatedChanges($address, 'address');

        $this->assertSame(
            ['address.street', 'address.number'],
            array_keys($addressChanges),
        );
    }

    public function test_updated_changes_omit_foreign_keys(): void
    {
        $address = new Address();
        $address->forceFill([
            'street' => 'Rua Antiga',
            'addressable_id' => 3,
        ]);
        $address->syncOriginal();

        $address->street = 'Rua Nova';
        $address->addressable_id = 8;

        $changes = ActivityLogService::getChanges($address, 'address');

        $this->assertSame(['address.street'], array_keys($changes));
        $this->assertSame('Rua Antiga', $changes['address.street']['old']);
        $this->assertSame('Rua Nova', $changes['address.street']['new']);
    }
}
