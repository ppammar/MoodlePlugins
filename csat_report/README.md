# CSAT & Survey Analysis – Moodle Local Plugin

Developed by **Shameer Puthuppalli**  
Date: **31/08/2025**  
For **National eLearning Center, Riyadh KSA**

---

## 📋 Overview

This Moodle local plugin (`local_csat_report`) provides **Customer Satisfaction (CSAT)** and **Likert Scale survey analysis** dashboards:

- **Course-level dashboard**: `/local/csat_report/view.php?id=COURSEID`
- **Site-wide dashboard**: `/local/csat_report/index.php`
- **Exports**: CSV, Excel, PDF
- **Charts**: Moodle’s Chart API (Pie for CSAT, Bar for Likert)
- **Caching**: Daily cron task stores aggregates
- **Internationalization**: English & Arabic

---

## ⚙️ Installation

1. **From Moodle root, run:**

   
   git clone <your-repo-or-copy> local/csat_report
(or copy the plugin folder into moodle/local/csat_report/)

2. Set file permissions (adjust path as needed):
chown -R www-data:www-data local/csat_report
chmod -R 755 local/csat_report
3. Login as Site Admin → Go to
Site administration → Notifications
and follow the upgrade prompt to install.

4. Purge caches after install:
Site administration → Development → Purge all caches
🚀 Usage
Site-wide report
Menu: Site administration → Reports → CSAT & Survey Analysis Report

URL: /local/csat_report/index.php

Course-level report
Inside any course, left navigation → CSAT Report

URL: /local/csat_report/view.php?id=COURSEID
📊 How to Create a Feedback Survey for CSAT
Add Feedback activity in your course.

Add CSAT question:

Type: Multiple choice (rated)

Text: “How satisfied are you overall with this course?”

Options (rated 1–5):
1=Very dissatisfied
2=Dissatisfied
3=Neutral
4=Satisfied
5=Very satisfied
Add Likert questions (also Multiple choice rated, 1–5 scale):

“The course content was useful.”

“The instructor explained concepts clearly.”

“I am confident applying what I learned.”

Collect responses → Plugin dashboards will show CSAT % + Likert averages.
=======================
Permissions
Capability: local/csat_report:view

By default allowed for:

Manager

Editing Teacher

Denied for students (unless overridden).
====================
🛠 Maintenance
Daily cache refresh runs via Moodle cron (\local_csat_report\task\refresh_cache).

If schema changes: bump version in version.php and visit Notifications.
local/csat_report/
   ├── classes/                 (calculators, renderer, tasks)
   ├── db/                      (install.xml, access.php, tasks.php, upgrade.php)
   ├── lang/en/                 (English strings)
   ├── lang/ar/                 (Arabic strings)
   ├── lib/                     (navigation + export helpers)
   ├── templates/               (Mustache UI templates)
   ├── index.php                (site dashboard)
   ├── view.php                 (course dashboard)
   ├── settings.php             (admin menus)
   └── version.php
==========================================

👤 Author
Shameer Puthuppalli
Developed on 31/08/2025
For National eLearning Center, Riyadh KSA



