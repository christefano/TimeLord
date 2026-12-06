<?php

namespace Kanboard\Plugin\TimeLord\Model;

use Kanboard\Core\Base;

/**
 * The TimeLord settings, stored in Kanboard's settings table. Only the quick-add times (the +1m, +5m bubbles) so far.
 * They are stored as whole minutes, "1,2,5,15,30,60,120", and always rebuilt from what an admin typed.
 */
class Settings extends Base
{
    const CHIPS = 'timelord_chips';
    const MAX_CHIPS = 12;
    const MAX_MINUTES = 1440;

    public static function defaultChips()
    {
        return array(1, 2, 5, 15, 30, 60, 120);
    }

    /** The quick-add times in minutes, in the order an admin set. */
    public function chips()
    {
        $stored = (string) $this->configModel->get(self::CHIPS, '');
        $minutes = array();

        foreach (explode(',', $stored) as $part) {
            $part = (int) trim($part);

            if ($part > 0 && $part <= self::MAX_MINUTES) {
                $minutes[] = $part;
            }
        }

        return $minutes ?: self::defaultChips();
    }

    /** What the settings field shows: "1m, 2m, 5m, 15m, 30m, 1h, 2h". */
    public function chipsText()
    {
        return implode(', ', array_map(array(__CLASS__, 'label'), $this->chips()));
    }

    /** [label, minutes] pairs for the dialog. */
    public function chipPairs()
    {
        return array_map(function ($m) {
            return array(self::label($m), $m);
        }, $this->chips());
    }

    /** 90 gives "1h 30m", 120 gives "2h", 5 gives "5m". */
    public static function label($minutes)
    {
        return Duration::format($minutes / 60);
    }

    /**
     * Turn typed text ("1m, 5m, 15m, 1h, 1.5h") into minutes. Returns [minutes, error]. Empty text means the defaults.
     * Blank, repeated, and zero entries are dropped. Anything that is not a time is an error, so a typo is never saved.
     */
    public static function parseChips($text)
    {
        $text = trim((string) $text);

        if ($text === '') {
            return array(self::defaultChips(), '');
        }

        $minutes = array();

        // A comma is the separator, so a decimal needs a dot ("1.5h"). Semicolons and line breaks work too.
        foreach (preg_split('/[;,\r\n]+/', $text) as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            $part = ltrim($part, '+');
            $hours = Duration::parse($part);

            if ($hours === false || $hours === null) {
                return array(array(), t('"%s" is not a time. Use 5m, 1h, 1h 30m, or 1.5h.', $part));
            }

            $m = (int) round($hours * 60);

            if ($m < 1 || $m > self::MAX_MINUTES) {
                return array(array(), t('"%s" is outside 1 minute to 24 hours.', $part));
            }

            if (! in_array($m, $minutes, true)) {
                $minutes[] = $m;
            }
        }

        if (count($minutes) > self::MAX_CHIPS) {
            return array(array(), t('Use at most %d times.', self::MAX_CHIPS));
        }

        return array($minutes, '');
    }

    /** Returns an error message, or '' when saved. */
    public function save($text)
    {
        list($minutes, $error) = self::parseChips($text);

        if ($error !== '') {
            return $error;
        }

        return $this->configModel->save(array(self::CHIPS => implode(',', $minutes))) ? '' : t('Unable to save your settings.');
    }
}
