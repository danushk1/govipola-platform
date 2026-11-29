<?php

namespace Modules\Advertising\Services;

use App\Services\ContentGuard;
use InvalidArgumentException;
use Modules\Advertising\Models\AdPolicy;

class AdSecurityService
{
    public function __construct(
        protected ContentGuard $contentGuard
    ) {}

    /**
     * Validate creative destination URL strictly: https only (or tel:/wa.me for call/whatsapp),
     * no javascript/data schemes, no private/loopback IP literals, and checks policy domain blocklist.
     */
    public function validateTargetUrl(string $url, string $ctaType = 'link', ?AdPolicy $policy = null): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Target URL is required.');
        }

        if ($ctaType === 'call') {
            if (! preg_match('/^tel:\+?[\d\-\s]{7,20}$/', $trimmed)) {
                throw new InvalidArgumentException('Call CTA must use a valid tel: phone URI.');
            }

            return $trimmed;
        }

        $lower = strtolower($trimmed);
        foreach (['javascript:', 'data:', 'vbscript:', 'file:'] as $blockedScheme) {
            if (str_starts_with($lower, $blockedScheme)) {
                throw new InvalidArgumentException('Unsafe URL scheme detected.');
            }
        }

        $parsed = parse_url($trimmed);
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            throw new InvalidArgumentException('Invalid URL format.');
        }

        if (strtolower($parsed['scheme']) !== 'https') {
            throw new InvalidArgumentException('Only HTTPS destination URLs are permitted.');
        }

        $host = strtolower(trim($parsed['host'], '[]'));
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Local or internal hostnames are forbidden.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $isPublic = filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
            if ($isPublic === false) {
                throw new InvalidArgumentException('Private or reserved IP addresses are forbidden.');
            }
        }

        if ($ctaType === 'whatsapp' && ! in_array($host, ['wa.me', 'api.whatsapp.com'], true)) {
            throw new InvalidArgumentException('WhatsApp CTA must link to https://wa.me/... or https://api.whatsapp.com/...');
        }

        $policy = $policy ?? AdPolicy::where('is_active', true)->first();
        $blocklist = $policy?->domain_blocklist ?? [];
        foreach ($blocklist as $blockedDomain) {
            $d = strtolower(trim((string) $blockedDomain));
            if ($d !== '' && ($host === $d || str_ends_with($host, '.' . $d))) {
                throw new InvalidArgumentException("Domain '{$host}' is blocked by advertising policy.");
            }
        }

        return $trimmed;
    }

    /**
     * Validate creative copy through existing read-only ContentGuard.
     */
    public function assertSafeCopy(string $title, ?string $body = null): void
    {
        $combined = trim($title . ' ' . ($body ?? ''));
        if ($combined === '') {
            return;
        }

        if ($this->contentGuard->containsContactDetails($combined)) {
            throw new InvalidArgumentException('Ad title and description cannot contain raw phone numbers, emails, or external URLs. Use the dedicated CTA button instead.');
        }
    }
}
