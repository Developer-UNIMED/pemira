<?php

namespace App\Services\Auth;

use App\DTOs\KeycloakUser;
use App\Enums\UserRole;
use App\Exceptions\VotingException;
use App\Models\User;
use App\Repositories\Contracts\FacultyRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class KeycloakAuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly FacultyRepositoryInterface $faculties,
    ) {}

    public function handleCallback(KeycloakUser $kcUser): User
    {
        $allowedGroup = trim((string) config('services.keycloak.allowed_student_group', '/Mahasiswa'));

        if ($allowedGroup !== '' && ! $this->hasAllowedStudentGroup($kcUser->userGroups, $allowedGroup)) {
            throw new VotingException('Akses ditolak. Hanya akun dengan grup Mahasiswa yang diperbolehkan login ke PEMIRA UNIMED.');
        }

        if ($kcUser->email === '' && $kcUser->kodeIdentitas === '' && $kcUser->sub === '') {
            throw new VotingException('Data identitas akun SSO UNIMED tidak lengkap.');
        }

        $existing = $this->findExistingUser($kcUser);

        if ($existing && $existing->role === UserRole::ADMIN) {
            throw new VotingException('Akun Admin wajib login menggunakan formulir login resmi.');
        }

        $facultyId = $this->resolveFacultyId($kcUser, $existing?->faculty_id);

        $attributes = [
            'name' => $kcUser->fullName !== '' ? $kcUser->fullName : ($kcUser->preferredUsername ?: $kcUser->email),
            'email' => $kcUser->email !== '' ? $kcUser->email : ($kcUser->kodeIdentitas.'@mhs.unimed.ac.id'),
            'email_verified_at' => $kcUser->emailVerified ? now() : $existing?->email_verified_at,
            'role' => UserRole::MAHASISWA,
            'keycloak_sub' => $kcUser->sub !== '' ? $kcUser->sub : $existing?->keycloak_sub,
            'kode_identitas' => $kcUser->kodeIdentitas !== '' ? $kcUser->kodeIdentitas : $existing?->kode_identitas,
            'nik' => $kcUser->nik ?? $existing?->nik,
            'preferred_username' => $kcUser->preferredUsername !== '' ? $kcUser->preferredUsername : $existing?->preferred_username,
            'mobile' => $kcUser->mobile !== '' ? $kcUser->mobile : $existing?->mobile,
            'user_groups' => $kcUser->userGroups,
            'faculty_id' => $facultyId,
        ];

        $user = $existing
            ? $this->users->update($existing, $attributes)
            : $this->users->create($attributes);

        Auth::login($user, true);

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        return $user;
    }

    public function getLogoutRedirectUrl(): string
    {
        $baseUrl = config('services.keycloak.base_url');
        $realm = config('services.keycloak.realms');
        $clientId = config('services.keycloak.client_id');

        if (! empty($baseUrl) && ! empty($realm) && ! empty($clientId)) {
            /** @var \SocialiteProviders\Keycloak\Provider $driver */
            $driver = Socialite::driver('keycloak');

            return $driver->getLogoutUrl(route('home'), (string) $clientId);
        }

        return route('home');
    }

    private function findExistingUser(KeycloakUser $kcUser): ?User
    {
        if ($kcUser->sub !== '') {
            $bySub = $this->users->findByKeycloakSub($kcUser->sub);
            if ($bySub) {
                return $bySub;
            }
        }

        if ($kcUser->kodeIdentitas !== '') {
            $byKode = $this->users->findByKodeIdentitas($kcUser->kodeIdentitas);
            if ($byKode) {
                return $byKode;
            }
        }

        if ($kcUser->email !== '') {
            return $this->users->findByEmail($kcUser->email);
        }

        return null;
    }

    /**
     * @param  array<int, string>  $userGroups
     */
    private function hasAllowedStudentGroup(array $userGroups, string $allowedGroupConfig): bool
    {
        $allowedList = array_values(array_filter(array_map(
            fn (string $group): string => $this->normalizeGroupName($group),
            explode(',', $allowedGroupConfig)
        )));

        if ($allowedList === []) {
            return true;
        }

        foreach ($userGroups as $group) {
            if (in_array($this->normalizeGroupName($group), $allowedList, true)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeGroupName(string $group): string
    {
        return mb_strtolower(ltrim(trim($group), '/'));
    }

    private function resolveFacultyId(KeycloakUser $kcUser, ?int $fallbackFacultyId): ?int
    {
        if ($kcUser->kodeIdentitas !== '') {
            $prefix = mb_substr(trim($kcUser->kodeIdentitas), 0, 1);
            if ($prefix !== '') {
                $faculty = $this->faculties->findByNimPrefix($prefix);
                if ($faculty) {
                    return $faculty->id;
                }
            }
        }

        foreach ($kcUser->userGroups as $group) {
            $faculty = $this->faculties->findByCodeOrName($group);
            if ($faculty) {
                return $faculty->id;
            }
        }

        return $fallbackFacultyId;
    }
}
