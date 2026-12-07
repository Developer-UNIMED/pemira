<?php

namespace App\DTOs;

use Laravel\Socialite\Contracts\User as SocialiteUserContract;

class KeycloakUser
{
    /**
     * @param  array<int, string>  $userGroups
     */
    public function __construct(
        public string $id,
        public string $sub,
        public ?string $nik,
        public array $userGroups,
        public bool $emailVerified,
        public string $mobile,
        public string $fullName,
        public string $preferredUsername,
        public string $kodeIdentitas,
        public string $firstName,
        public string $lastName,
        public string $email,
    ) {}

    /**
     * @param  array<string, mixed>  $user
     */
    public static function fromArray(array $user): self
    {
        $userGroups = $user['user_group'] ?? [];

        return new self(
            id: (string) ($user['kode_identitas'] ?? $user['preferred_username'] ?? $user['sub'] ?? ''),
            sub: (string) ($user['sub'] ?? ''),
            nik: isset($user['NIK']) ? (string) $user['NIK'] : null,
            userGroups: is_array($userGroups) ? array_values(array_map('strval', $userGroups)) : [],
            emailVerified: (bool) ($user['email_verified'] ?? false),
            mobile: (string) ($user['mobile'] ?? ''),
            fullName: (string) ($user['name'] ?? ''),
            preferredUsername: (string) ($user['preferred_username'] ?? ''),
            kodeIdentitas: (string) ($user['kode_identitas'] ?? $user['preferred_username'] ?? $user['sub'] ?? ''),
            firstName: (string) ($user['given_name'] ?? ''),
            lastName: (string) ($user['family_name'] ?? ''),
            email: (string) ($user['email'] ?? ''),
        );
    }

    public static function fromSocialiteUser(SocialiteUserContract $socialiteUser): self
    {
        $raw = [];

        if (method_exists($socialiteUser, 'getRaw')) {
            $rawData = $socialiteUser->getRaw();
            if (is_array($rawData)) {
                $raw = $rawData;
            }
        } elseif (property_exists($socialiteUser, 'user') && is_array($socialiteUser->user)) {
            $raw = $socialiteUser->user;
        }

        $merged = array_merge([
            'sub' => $socialiteUser->getId(),
            'name' => $socialiteUser->getName(),
            'email' => $socialiteUser->getEmail(),
            'preferred_username' => $socialiteUser->getNickname(),
        ], $raw);

        return self::fromArray($merged);
    }
}
