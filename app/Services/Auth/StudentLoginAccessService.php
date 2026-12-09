<?php

namespace App\Services\Auth;

use App\Repositories\Contracts\SettingRepositoryInterface;
use App\Services\Landing\LandingDataService;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Support\Facades\Cache;

class StudentLoginAccessService
{
    public const MODE_AUTO = 'auto';

    public const MODE_FORCE_OPEN = 'force_open';

    public const MODE_FORCE_CLOSED = 'force_closed';

    public const KEY_MODE = 'student_login_mode';

    public const KEY_ALLOW_UPCOMING = 'student_login_allow_upcoming';

    public const KEY_CLOSED_MESSAGE = 'student_login_closed_message';

    public const CACHE_KEY = 'pemira:student_login_settings:v1';

    public const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly SettingRepositoryInterface $settings,
        private readonly ElectionScheduleService $scheduleService,
    ) {}

    /**
     * @return array{mode: string, allow_upcoming: bool, closed_message: ?string}
     */
    public function getSettings(): array
    {
        /** @var array{mode: string, allow_upcoming: bool, closed_message: ?string} $cached */
        $cached = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            $raw = $this->settings->getMany([
                self::KEY_MODE,
                self::KEY_ALLOW_UPCOMING,
                self::KEY_CLOSED_MESSAGE,
            ]);

            $mode = $raw[self::KEY_MODE] ?? self::MODE_AUTO;
            if (! in_array($mode, self::validModes(), true)) {
                $mode = self::MODE_AUTO;
            }

            $allowUpcomingRaw = $raw[self::KEY_ALLOW_UPCOMING];
            $allowUpcoming = $allowUpcomingRaw === null
                ? true
                : in_array($allowUpcomingRaw, ['1', 'true', 'yes', 'on'], true);

            $closedMessage = trim((string) ($raw[self::KEY_CLOSED_MESSAGE] ?? ''));

            return [
                'mode' => $mode,
                'allow_upcoming' => $allowUpcoming,
                'closed_message' => $closedMessage !== '' ? $closedMessage : null,
            ];
        });

        return $cached;
    }

    /**
     * @param  ?array{schedule: ?\App\Models\ElectionSchedule, status: string, is_open: bool, message: string}  $scheduleState
     * @return array{is_enabled: bool, mode: string, allow_upcoming: bool, reason: string}
     */
    public function resolveState(?array $scheduleState = null): array
    {
        $scheduleState ??= $this->scheduleService->getScheduleState();
        $settings = $this->getSettings();
        $mode = $settings['mode'];
        $allowUpcoming = $settings['allow_upcoming'];
        $customMessage = $settings['closed_message'];

        if ($mode === self::MODE_FORCE_OPEN) {
            return [
                'is_enabled' => true,
                'mode' => $mode,
                'allow_upcoming' => $allowUpcoming,
                'reason' => 'Akses login mahasiswa sedang dibuka secara manual oleh Admin.',
            ];
        }

        if ($mode === self::MODE_FORCE_CLOSED) {
            return [
                'is_enabled' => false,
                'mode' => $mode,
                'allow_upcoming' => $allowUpcoming,
                'reason' => $customMessage ?? 'Akses login mahasiswa saat ini sedang dinonaktifkan oleh panitia PEMIRA.',
            ];
        }

        $status = $scheduleState['status'] ?? 'none';

        if ($status === 'open') {
            return [
                'is_enabled' => true,
                'mode' => $mode,
                'allow_upcoming' => $allowUpcoming,
                'reason' => 'Jadwal voting sedang berlangsung. Mahasiswa dapat login dan menyalurkan suara.',
            ];
        }

        if ($status === 'upcoming') {
            if ($allowUpcoming) {
                return [
                    'is_enabled' => true,
                    'mode' => $mode,
                    'allow_upcoming' => $allowUpcoming,
                    'reason' => 'Jadwal voting akan segera dibuka. Mahasiswa dapat login untuk melihat daftar calon.',
                ];
            }

            return [
                'is_enabled' => false,
                'mode' => $mode,
                'allow_upcoming' => $allowUpcoming,
                'reason' => $customMessage ?? 'Akses login mahasiswa belum dibuka hingga jadwal voting dimulai.',
            ];
        }

        if ($status === 'closed') {
            return [
                'is_enabled' => false,
                'mode' => $mode,
                'allow_upcoming' => $allowUpcoming,
                'reason' => $customMessage ?? 'Akses login mahasiswa dinonaktifkan karena jadwal voting telah selesai.',
            ];
        }

        return [
            'is_enabled' => false,
            'mode' => $mode,
            'allow_upcoming' => $allowUpcoming,
            'reason' => $customMessage ?? 'Akses login mahasiswa dinonaktifkan karena belum ada jadwal voting yang aktif saat ini.',
        ];
    }

    public function isEnabled(): bool
    {
        return $this->resolveState()['is_enabled'];
    }

    /**
     * @param  array{mode: string, allow_upcoming?: bool, closed_message?: ?string}  $data
     */
    public function updateSettings(array $data): void
    {
        $mode = in_array($data['mode'] ?? '', self::validModes(), true)
            ? (string) $data['mode']
            : self::MODE_AUTO;

        $allowUpcoming = array_key_exists('allow_upcoming', $data)
            ? (bool) $data['allow_upcoming']
            : $this->getSettings()['allow_upcoming'];
        $closedMessage = trim((string) ($data['closed_message'] ?? ''));

        $this->settings->setMany([
            self::KEY_MODE => $mode,
            self::KEY_ALLOW_UPCOMING => $allowUpcoming ? '1' : '0',
            self::KEY_CLOSED_MESSAGE => $closedMessage !== '' ? $closedMessage : null,
        ]);

        self::clearCache();
        LandingDataService::clearCache();
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return list<string>
     */
    public static function validModes(): array
    {
        return [
            self::MODE_AUTO,
            self::MODE_FORCE_OPEN,
            self::MODE_FORCE_CLOSED,
        ];
    }
}
