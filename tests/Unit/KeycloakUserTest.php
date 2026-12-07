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

    public function test_it_falls_back_to_jwt_access_token_claims_when_userinfo_lacks_user_group(): void
    {
        $header = rtrim(strtr(base64_encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode((string) json_encode([
            'sub' => 'kc-jwt-sub',
            'kode_identitas' => '4223250011',
            'user_group' => ['/Mahasiswa'],
            'NIK' => '1271000000000001',
        ])), '+/', '-_'), '=');
        $fakeJwt = "{$header}.{$payload}.signature";

        $socialiteUser = (new \Laravel\Socialite\Two\User)
            ->setToken($fakeJwt)
            ->setRaw([
                'sub' => 'kc-jwt-sub',
                'name' => 'Rizky Mahasiswa',
                'email' => 'rizky@mhs.unimed.ac.id',
            ])
            ->map([
                'id' => 'kc-jwt-sub',
                'name' => 'Rizky Mahasiswa',
                'email' => 'rizky@mhs.unimed.ac.id',
            ]);

        $kcUser = KeycloakUser::fromSocialiteUser($socialiteUser);

        $this->assertSame(['/Mahasiswa'], $kcUser->userGroups);
        $this->assertSame('4223250011', $kcUser->kodeIdentitas);
        $this->assertSame('1271000000000001', $kcUser->nik);
        $this->assertSame('Rizky Mahasiswa', $kcUser->fullName);
    }
}
