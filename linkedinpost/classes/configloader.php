<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Loads branding messages and images for LinkedIn post sharing.
 *
 * @package    local_linkedinpost
 * @category   classes
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_linkedinpost;

defined('MOODLE_INTERNAL') || die();

class configloader {
    private static $cache = null;

    /**
     * Load branding JSON and admin settings.
     *
     * @return array Array with 'json' and 'settings' keys.
     */
    public static function load(): array {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $settings = [
            'clientid'     => (string) get_config('local_linkedinpost', 'clientid'),
            'clientsecret' => (string) get_config('local_linkedinpost', 'clientsecret'),
            'brandname'    => (string) get_config('local_linkedinpost', 'brandname'),
        ];

        $config = ['json' => null, 'settings' => $settings];

        $jsonpath = __DIR__ . '/../config/branding.json';
        if (file_exists($jsonpath) && is_readable($jsonpath)) {
            $raw = file_get_contents($jsonpath);
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $config['json'] = $decoded;
            } else {
                debugging('Invalid JSON format in branding.json', DEBUG_DEVELOPER);
            }
        } else {
            debugging('branding.json not found or unreadable: ' . $jsonpath, DEBUG_DEVELOPER);
        }

        self::$cache = $config;
        return self::$cache;
    }

    /**
     * Get brand name (fallback to 'Moodle').
     */
    public static function get_brandname(): string {
        $cfg = self::load();
        $bn = trim($cfg['settings']['brandname'] ?? '');
        return $bn !== '' ? $bn : 'Moodle';
    }

    /**
     * Get client ID from settings.
     */
    public static function get_client_id(): string {
        $cfg = self::load();
        return (string) ($cfg['settings']['clientid'] ?? '');
    }

    /**
     * Get client secret from settings.
     */
    public static function get_client_secret(): string {
        $cfg = self::load();
        return (string) ($cfg['settings']['clientsecret'] ?? '');
    }

    /**
     * Normalise language code to 'en' or 'ar' (first 2 chars).
     */
    public static function normalise_lang(?string $lang): string {
        $l = strtolower((string) $lang);
        $l = substr($l, 0, 2);
        return in_array($l, ['ar', 'en'], true) ? $l : 'en';
    }

    /**
     * Return message text for course/lang with placeholders replaced.
     * Placeholders: {coursename}, {brandname}.
     */
    public static function get_message(int $courseid, string $lang, string $coursename, ?string $brandname = null): string {
        $lang = self::normalise_lang($lang);
        $brand = $brandname ?? self::get_brandname();

        $cfg = self::load();
        $json = $cfg['json'];
        $template = null;
        $coursekey = 'courseid_' . $courseid;

        if (is_array($json) && isset($json[$coursekey][$lang]['message'])) {
            $template = (string) $json[$coursekey][$lang]['message'];
        } elseif (is_array($json) && isset($json['default'][$lang]['message'])) {
            $template = (string) $json['default'][$lang]['message'];
        }

        // Built-in defaults if no JSON or missing key.
        if (!$template) {
            debugging("No message template found for course {$courseid} and lang {$lang}", DEBUG_DEVELOPER);
            $template = ($lang === 'ar')
                ? 'فخور بإتمام دورة {coursename} عبر {brandname} 🎓'
                : 'Proud to complete {coursename} via {brandname} 🎓';
        }

        return str_replace(
            ['{coursename}', '{brandname}'],
            [trim($coursename), $brand],
            $template
        );
    }

    /**
     * Get absolute image path for course/lang.
     * Fallbacks to images/default(-ar).jpg if available.
     */
    public static function get_image_abspath(int $courseid, string $lang): string {
        $lang = self::normalise_lang($lang);
        $base = dirname(__DIR__); // plugin root.
        $cfg = self::load();
        $json = $cfg['json'];

        $rel = null;
        $coursekey = 'courseid_' . $courseid;

        if (is_array($json) && isset($json[$coursekey][$lang]['image'])) {
            $rel = (string) $json[$coursekey][$lang]['image'];
        } elseif (is_array($json) && isset($json['default'][$lang]['image'])) {
            $rel = (string) $json['default'][$lang]['image'];
        }

        // Fallback chain.
        $candidates = [];
        if ($rel) {
            $candidates[] = $base . '/' . ltrim($rel, '/');
        }
        if ($lang === 'ar') {
            $candidates[] = $base . '/images/default-ar.jpg';
        }
        $candidates[] = $base . '/images/default.jpg';

        foreach ($candidates as $p) {
            if ($p && file_exists($p) && is_readable($p)) {
                return $p;
            }
        }

        debugging("No image found for course {$courseid} lang {$lang}", DEBUG_DEVELOPER);
        return $base . '/images/default.jpg'; // May not exist, caller should handle.
    }
}
