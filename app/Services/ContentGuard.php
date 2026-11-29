<?php

namespace App\Services;

class ContentGuard
{
    /**
     * Map non-ASCII digits (Sinhala, Tamil, full-width) to ASCII digits.
     */
    protected const DIGIT_MAP = [
        // Sinhala numerals / archaic
        '෦' => '0', '෧' => '1', '෨' => '2', '෩' => '3', '෪' => '4',
        '෫' => '5', '෬' => '6', '෭' => '7', '෮' => '8', '෯' => '9',
        // Tamil numerals
        '௦' => '0', '௧' => '1', '௨' => '2', '௩' => '3', '௪' => '4',
        '௫' => '5', '௬' => '6', '௭' => '7', '௮' => '8', '௯' => '9',
        // Full-width ASCII digits
        '０' => '0', '１' => '1', '２' => '2', '３' => '3', '４' => '4',
        '５' => '5', '６' => '6', '７' => '7', '８' => '8', '９' => '9',
    ];

    /**
     * Spelled-out numbers in English, Sinhala & Tamil.
     */
    protected const SPELLED_NUMBERS = [
        'zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine',
        'බිංදුව', 'එක', 'දෙක', 'තුන', 'හතර', 'පහ', 'හය', 'හත', 'අට', 'නවය',
        'பூஜ்ஜியம்', 'ஒன்று', 'இரண்டு', 'மூன்று', 'நான்கு', 'ஐந்து', 'ஆறு', 'ஏழு', 'எட்டு', 'ஒன்பது'
    ];

    /**
     * Inspect text for illegal contact details. Returns true if illicit contact details found.
     */
    public function containsContactDetails(string $text): bool
    {
        $normalized = $this->normalizeText($text);

        // 1. 9 or more digits in a row
        if (preg_match('/\d{9,}/', $normalized)) {
            return true;
        }

        // 2. Sri Lankan phone patterns: 07x or +94 or 94 7x
        if (preg_match('/(?:0|94|\+94)?7\d{8}/', $normalized)) {
            return true;
        }

        // 3. URLs, wa.me, t.me
        if (preg_match('/(?:https?:\/\/|www\.|wa\.me|t\.me|[a-z0-9\-]+\.(?:com|lk|org|net|io|me))/i', $text)) {
            return true;
        }

        // 4. Email addresses
        if (preg_match('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $text)) {
            return true;
        }

        // 5. Apps near digits (whatsapp, viber, imo)
        if (preg_match('/(?:whatsapp|viber|imo|call|msg|whtsapp|wattsap|telegram)[\s\:\-\=]*\d+/i', $text)) {
            return true;
        }

        // 6. Spelled-out numbers sequences
        $spelledCount = 0;
        $lower = mb_strtolower($text);
        foreach (self::SPELLED_NUMBERS as $numWord) {
            $spelledCount += substr_count($lower, $numWord);
        }
        if ($spelledCount >= 5) {
            return true;
        }

        return false;
    }

    /**
     * Bid-leak guard: Checks if comment looks like a bid (Rs/රු + number or per kg).
     */
    public function isBidLeak(string $text): bool
    {
        $normalized = mb_strtolower($text);

        // Matches: Rs. 150, රු. 200, 250/kg, 200 per kg, etc.
        if (preg_match('/(?:rs\.?|රු\.?|lkr)\s*\d+/ui', $normalized)) {
            return true;
        }

        if (preg_match('/\d+\s*(?:\/|\s*per\s*)(?:kg|කிலோ|கிலோ)/ui', $normalized)) {
            return true;
        }

        return false;
    }

    /**
     * Strip whitespace, punctuation, zero-width characters, and map non-ASCII digits.
     */
    public function normalizeText(string $text): string
    {
        // Replace known non-ASCII digits
        $mapped = strtr($text, self::DIGIT_MAP);

        // Lowercase
        $lower = mb_strtolower($mapped);

        // Remove dots, dashes, spaces, slashes, brackets, zero-width chars (\x{200B}-\x{200D}, \x{FEFF})
        $cleaned = preg_replace('/[\s\.\-\/\(\)\,\:\;\_\+\x{200B}-\x{200D}\x{FEFF}]+/u', '', $lower);

        return $cleaned ?? '';
    }
}
