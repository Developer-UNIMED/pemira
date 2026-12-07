<?php

namespace App\Support;

class AvatarGenerator
{
    /**
     * Curated modern gradient palettes for candidate avatars.
     *
     * @var array<int, array{start: string, end: string, accent: string}>
     */
    private const PALETTES = [
        ['start' => '#006837', 'end' => '#10b981', 'accent' => '#d1fae5'],
        ['start' => '#1e3a8a', 'end' => '#3b82f6', 'accent' => '#dbeafe'],
        ['start' => '#0f766e', 'end' => '#14b8a6', 'accent' => '#ccfbf1'],
        ['start' => '#4338ca', 'end' => '#6366f1', 'accent' => '#e0e7ff'],
        ['start' => '#b45309', 'end' => '#f59e0b', 'accent' => '#fef3c7'],
        ['start' => '#0e7490', 'end' => '#06b6d4', 'accent' => '#cffafe'],
    ];

    public static function svg(string $name, ?int $seed = null): string
    {
        $index = ($seed !== null ? abs($seed) : abs(crc32($name))) % count(self::PALETTES);
        $palette = self::PALETTES[$index];
        $initials = htmlspecialchars(self::initials($name), ENT_QUOTES, 'UTF-8');
        $gradId = 'grad_'.substr(md5($name.'_'.$index), 0, 8);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" width="400" height="400" role="img" aria-label="{$initials}">
  <defs>
    <linearGradient id="{$gradId}" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$palette['start']}" />
      <stop offset="100%" stop-color="{$palette['end']}" />
    </linearGradient>
  </defs>
  <rect width="400" height="400" fill="url(#{$gradId})" />
  <circle cx="340" cy="64" r="76" fill="#ffffff" fill-opacity="0.08" />
  <circle cx="52" cy="340" r="92" fill="#ffffff" fill-opacity="0.07" />
  <circle cx="200" cy="148" r="64" fill="#ffffff" fill-opacity="0.92" />
  <path d="M84 368c0-66 52-112 116-112s116 46 116 112" fill="#ffffff" fill-opacity="0.92" />
  <rect x="24" y="24" width="66" height="36" rx="18" fill="#ffffff" fill-opacity="0.22" />
  <text x="57" y="48" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-size="16" font-weight="700" fill="#ffffff">{$initials}</text>
</svg>
SVG;
    }

    public static function dataUri(string $name, ?int $seed = null): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($name, $seed));
    }

    private static function initials(string $name): string
    {
        $parts = array_values(array_filter(explode(' ', trim($name))));

        if ($parts === []) {
            return 'CL';
        }

        $first = mb_strtoupper(mb_substr($parts[0], 0, 1));
        $second = count($parts) > 1 ? mb_strtoupper(mb_substr($parts[count($parts) - 1], 0, 1)) : '';

        return $first.$second;
    }
}
