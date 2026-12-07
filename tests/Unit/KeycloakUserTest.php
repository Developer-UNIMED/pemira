<?php

namespace Tests\Unit;

use App\DTOs\KeycloakUser;
use PHPUnit\Framework\TestCase;

class KeycloakUserTest extends TestCase
{
    public function test_it_maps_all_keycloak_claims_correctly(): void
    {
        $claims = [
            'sub' => 'kc-sub-12345',
            'NIK' => '1271012345670001',
            'user_group' => ['mahasiswa', 'FMIPA'],
            'email_verified' => true,
            'mobile' => '081234567890',
            'name' => 'Budi Santoso',
            'preferred_username' => '4213250001',
            'kode_identitas' => '4213250001',
            'given_name' => 'Budi',
            'family_name' => 'Santoso',
            'email' => 'budi@mhs.unimed.ac.id',
        ];

        $user = KeycloakUser::fromArray($claims);

        $this->assertSame('4213250001', $user->id);
        $this->assertSame('kc-sub-12345', $user->sub);
        $this->assertSame('1271012345670001', $user->nik);
        $this->assertSame(['mahasiswa', 'FMIPA'], $user->userGroups);
        $this->assertTrue($user->emailVerified);
        $this->assertSame('081234567890', $user->mobile);
        $this->assertSame('Budi Santoso', $user->fullName);
        $this->assertSame('4213250001', $user->preferredUsername);
        $this->assertSame('4213250001', $user->kodeIdentitas);
        $this->assertSame('Budi', $user->firstName);
        $this->assertSame('Santoso', $user->lastName);
        $this->assertSame('budi@mhs.unimed.ac.id', $user->email);
    }

    public function test_it_applies_fallbacks_when_optional_claims_are_missing(): void
    {
        $claims = [
            'sub' => 'kc-sub-fallback',
            'preferred_username' => '5213250099',
            'name' => 'Siti Aminah',
            'email' => 'siti@mhs.unimed.ac.id',
        ];

        $user = KeycloakUser::fromArray($claims);

        $this->assertSame('5213250099', $user->id);
        $this->assertSame('5213250099', $user->kodeIdentitas);
        $this->assertNull($user->nik);
        $this->assertSame([], $user->userGroups);
        $this->assertFalse($user->emailVerified);
        $this->assertSame('', $user->mobile);
    }
}
