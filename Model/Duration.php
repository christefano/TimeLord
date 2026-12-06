<?php

namespace Kanboard\Plugin\TimeLord\Model;

/**
 * Turns what a person types ("1h30m", "1:30", "90m", "1.5") into hours, the unit core stores, and back.
 */
class Duration
{
    const MAX_HOURS = 999;

    /**
     * Hours as a float, null for an empty string, false for text that is not a duration.
     * A plain number is hours.
     */
    public static function parse($text)
    {
        $text = strtolower(trim((string) $text));

        if ($text === '') {
            return null;
        }

        $text = str_replace(',', '.', $text);
        $hours = false;

        if (preg_match('/^\d+(\.\d+)?$/', $text)) {
            $hours = (float) $text;
        } elseif (preg_match('/^(\d+):([0-5]?\d)$/', $text, $m)) {
            $hours = (int) $m[1] + (int) $m[2] / 60;
        } elseif ($text !== '' && preg_match('/^(?:(\d+(?:\.\d+)?)\s*h(?:ours?|rs?)?)?\s*(?:(\d+(?:\.\d+)?)\s*m(?:in(?:ute)?s?)?)?$/', $text, $m)
            && (isset($m[1]) && $m[1] !== '' || isset($m[2]) && $m[2] !== '')) {
            $hours = (isset($m[1]) ? (float) $m[1] : 0.0) + (isset($m[2]) ? (float) $m[2] / 60 : 0.0);
        }

        if ($hours === false || $hours > self::MAX_HOURS) {
            return false;
        }

        return round($hours, 2);
    }

    /** Hours as "1h 30m", "45m", or "0m". */
    public static function format($hours)
    {
        $minutes = (int) round(((float) $hours) * 60);
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        if ($h > 0 && $m > 0) {
            return $h.'h '.$m.'m';
        }

        return $h > 0 ? $h.'h' : $m.'m';
    }
}
