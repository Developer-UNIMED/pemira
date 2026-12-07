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
        $rawGroups = $user['user_group'] ?? [];

        if (is_string($rawGroups)) {
            $userGroups = array_values(array_filter(array_map('trim', explode(',', $rawGroups))));
        } elseif (is_array($rawGroups)) {
            $userGroups = array_values(array_map('strval', $rawGroups));
        } else {
            $userGroups = [];
        }

        return new self(
            id: (string) ($user['kode_identitas'] ?? $user['preferred_username'] ?? $user['sub'] ?? ''),
            sub: (string) ($user['sub'] ?? ''),
            nik: isset($user['NIK']) ? (string) $user['NIK'] : null,
            userGroups: $userGroups,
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

        $tokenClaims = [];
        if (property_exists($socialiteUser, 'token') && is_string($socialiteUser->token) && $socialiteUser->token !== '') {
            $tokenClaims = self::decodeJwtPayload($socialiteUser->token);
        }

        // Remove empty/null values from /userinfo so they don't overwrite valid claims from the JWT access token
        $nonEmptyRaw = array_filter($raw, static fn ($value): bool => $value !== null && $value !== '' && $value !== []);

        $merged = array_merge([
            'sub' => $socialiteUser->getId(),
            'name' => $socialiteUser->getName(),
            'email' => $socialiteUser->getEmail(),
            'preferred_username' => $socialiteUser->getNickname(),
        ], $tokenClaims, $nonEmptyRaw);

        return self::fromArray($merged);
    }

    /**
     * Decode the payload segment of a Keycloak JWT access token without external calls.
     *
     * @return array<string, mixed>
     */
    private static function decodeJwtPayload(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return [];
        }

        $payload = strtr($parts[1], '-_', '+/');
        $padding = strlen($payload) % 4;
        if ($padding > 0) {
            $payload .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($payload, true);
        if ($decoded === false) {
            return [];
        }

        $json = json_decode($decoded, true);

        return is_array($json) ? $json : [];
    }
}
