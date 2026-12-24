<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\UserAgentParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserAgentParserTest extends TestCase
{
    /**
     * @return array<string, array{string, ?string, ?string, string}>
     */
    public static function userAgents(): array
    {
        return [
            'Chrome on macOS' => [
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                'Chrome', 'macOS', UserAgentParser::DEVICE_DESKTOP,
            ],
            'Safari on iPhone' => [
                'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1',
                'Safari', 'iOS', UserAgentParser::DEVICE_MOBILE,
            ],
            'Edge on Windows' => [
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0',
                'Edge', 'Windows', UserAgentParser::DEVICE_DESKTOP,
            ],
            'Chrome on Android phone' => [
                'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
                'Chrome', 'Android', UserAgentParser::DEVICE_MOBILE,
            ],
            'Chrome on Android tablet' => [
                'Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                'Chrome', 'Android', UserAgentParser::DEVICE_TABLET,
            ],
            'Firefox on Linux' => [
                'Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0',
                'Firefox', 'Linux', UserAgentParser::DEVICE_DESKTOP,
            ],
            'Googlebot' => [
                'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
                null, null, UserAgentParser::DEVICE_BOT,
            ],
            'curl' => [
                'curl/8.5.0',
                null, null, UserAgentParser::DEVICE_BOT,
            ],
        ];
    }

    #[DataProvider('userAgents')]
    public function test_it_parses_known_user_agents(string $userAgent, ?string $browser, ?string $os, string $deviceType): void
    {
        $parsed = (new UserAgentParser)->parse($userAgent);

        $this->assertSame($browser, $parsed->browser);
        $this->assertSame($os, $parsed->os);
        $this->assertSame($deviceType, $parsed->deviceType);
    }

    public function test_empty_or_missing_user_agent_returns_nulls(): void
    {
        $parser = new UserAgentParser;

        foreach ([null, ''] as $userAgent) {
            $parsed = $parser->parse($userAgent);

            $this->assertNull($parsed->browser);
            $this->assertNull($parsed->os);
            $this->assertNull($parsed->deviceType);
        }
    }
}
