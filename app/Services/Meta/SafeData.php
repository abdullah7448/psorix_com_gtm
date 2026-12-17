<?php

namespace App\Services\Meta;

/**
 * Meta's Business Tools terms do not allow health information in events, not even implied.
 * Everything descriptive that goes to Meta passes through here; anything about a condition is left out
 * (left out, not renamed). Visitor analytics in our own admin still has the full data.
 */
class SafeData
{
    private const HEALTH = '/psori|derma(?!fis)|eczema|fung|infect|ringworm|dandruff|itch|disease|symptom|treat|cure|medic|heal|সোরিয়াসিস|সোরিয়াসিস|একজিমা|ফাঙ্গাল|ফাংগাল|ফাঙ্গাস|ছত্রাক|দাদ|ইনফেকশন|সংক্রমণ|খুশকি|চুলকানি|রোগ|চিকিৎসা|লক্ষণ/iu';

    /** The text, or null when it mentions a health topic. */
    public static function text(?string $v): ?string
    {
        return $v === null || $v === '' || preg_match(self::HEALTH, $v) ? null : $v;
    }

    /** Page address without query string: campaign and ad names can mention a condition. fbclid is sent separately as fbc. */
    public static function url(string $url): string
    {
        return strtok($url, '?#') ?: $url;
    }
}
