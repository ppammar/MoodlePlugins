# local_coursecalendarfilter

Custom Moodle local plugin to filter calendar events and display only **course start** and **course end** events in the monthly calendar view.

Developed by: **Shameer Puthuppalli**  
On behalf of: **NELC LCGPA**  
Date: **01/10/2025**

---

## 📌 Features

- Overrides `\core_calendar\external\month_exporter` using Moodle’s modern **hook API**.
- Filters events so that **only `coursestart` and `courseend` events** are displayed in the **calendar month view**.
- Implemented without editing core files (uses `db/hooks.php` + `class_alias` approach).
- Keeps core upgrade-safe.

---

## 📂 Plugin structure

local/coursecalendarfilter/
├── classes/
│ ├── external/
│ │ └── month_exporter.php # Our exporter override with custom filtering
│ └── hook/
│ └── before_http_headers.php # Hook to alias core exporter to ours
├── db/
│ └── hooks.php # Registers our hook with Moodle
├── version.php
├── README.md

## ⚙️ Installation

1. Place this plugin in:
moodle/local/coursecalendarfilter

2. Run Moodle upgrade:

```bash
php admin/cli/upgrade.php
Purge caches:
php admin/cli/purge_caches.php
Go to the calendar month view:
https://yourmoodle/calendar/view.php?view=month
You should now only see course start/end events.

 Core change (manual patch)
In addition to the plugin, the following modification was applied directly to calendar/lib.php for immediate results.
This is a core hack and may be lost after Moodle upgrades — please consider removing it once the plugin is fully stable.

File
calendar/lib.php

Function
function calendar_get_view(\calendar_information $calendar, $view, $includenavigation = true, bool $skipevents = false,
        ?int $lookahead = null)

Custom code (inserted after $events preparation and before $related = [...]):
// Custom changes By Shameer Puthuppalli - On Behalf of NELC LCGPA
// On 01/10/2025 
// Custom filter: keep only coursestart / courseend events.
$events = array_filter($events, function($event) {
    // Case 1: Plain event entity.
    if ($event instanceof \core_calendar\local\event\entities\event) {
        if (method_exists($event, 'get_type')) {
            return in_array($event->get_type(), ['coursestart', 'courseend']);
        }
    }

    // Case 2: Action_event wrapper → extract protected "event" property via Reflection.
    if ($event instanceof \core_calendar\local\event\entities\action_event) {
        try {
            $ref = new \ReflectionClass($event);
            if ($ref->hasProperty('event')) {
                $prop = $ref->getProperty('event');
                $prop->setAccessible(true);
                $base = $prop->getValue($event);
                if ($base && method_exists($base, 'get_type')) {
                    return in_array($base->get_type(), ['coursestart', 'courseend']);
                }
            }
        } catch (\ReflectionException $e) {
            return false;
        }
    }

    return false;
});
// Reindex array.
$events = array_values($events);
// End of Custom code - for Calendar Event Filter
Important
Prefer the plugin-based override (upgrade-safe).

Keep the above core change documented only if you need it temporarily.

After verifying the plugin works in all views (month/day/upcoming), remove the core hack.
