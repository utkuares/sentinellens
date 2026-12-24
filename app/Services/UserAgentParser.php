<?php

declare(strict_types=1);

namespace App\Services;

final class UserAgentParser
{
    public const DEVICE_DESKTOP = 'desktop';

    public const DEVICE_MOBILE = 'mobile';

    public const DEVICE_TABLET = 'tablet';

    public const DEVICE_BOT = 'bot';

    /**
     * Sıra önemli: Edge ve Opera da "Chrome" yazar, Chrome da "Safari" yazar.
     *
     * @var array<string, string>
     */
    private const BROWSERS = [
        '/Edg(e|A|iOS)?\//' => 'Edge',
        '/OPR\/|Opera/' => 'Opera',
        '/SamsungBrowser\//' => 'Samsung Internet',
        '/Firefox\/|FxiOS\//' => 'Firefox',
        '/Chrome\/|CriOS\//' => 'Chrome',
        '/Safari\//' => 'Safari',
    ];

    /**
     * Sıra önemli: iPad/iPhone UA'sı "Mac OS X", Android UA'sı "Linux" içerir.
     *
     * @var array<string, string>
     */
    private const OPERATING_SYSTEMS = [
        '/iPhone|iPad|iPod/' => 'iOS',
        '/Android/' => 'Android',
        '/Windows/' => 'Windows',
        '/Mac OS X|Macintosh/' => 'macOS',
        '/CrOS/' => 'ChromeOS',
        '/Linux/' => 'Linux',
    ];

    private const BOT_PATTERN = '/bot|crawler|spider|crawling|headless|curl|wget|python-requests/i';

    private const TABLET_PATTERN = '/iPad|Tablet|Android(?!.*Mobile)/';

    private const MOBILE_PATTERN = '/Mobile|iPhone|iPod/';

    public function parse(?string $userAgent): ParsedUserAgent
    {
        if ($userAgent === null || $userAgent === '') {
            return new ParsedUserAgent(null, null, null);
        }

        return new ParsedUserAgent(
            browser: $this->firstMatch(self::BROWSERS, $userAgent),
            os: $this->firstMatch(self::OPERATING_SYSTEMS, $userAgent),
            deviceType: $this->deviceType($userAgent),
        );
    }

    /**
     * @param  array<string, string>  $patterns
     */
    private function firstMatch(array $patterns, string $userAgent): ?string
    {
        foreach ($patterns as $pattern => $name) {
            if (preg_match($pattern, $userAgent) === 1) {
                return $name;
            }
        }

        return null;
    }

    private function deviceType(string $userAgent): string
    {
        return match (true) {
            preg_match(self::BOT_PATTERN, $userAgent) === 1 => self::DEVICE_BOT,
            preg_match(self::TABLET_PATTERN, $userAgent) === 1 => self::DEVICE_TABLET,
            preg_match(self::MOBILE_PATTERN, $userAgent) === 1 => self::DEVICE_MOBILE,
            default => self::DEVICE_DESKTOP,
        };
    }
}
