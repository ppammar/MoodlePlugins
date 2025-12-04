# Moodle Plugin: Course Upload – Enrol Editing Teacher

**Plugin type**: Local plugin (`local_courseupload_enrolteacher`)  
**Developer**: Shameer Puthuppalli  
**Organization**: National eLearning Center – Riyadh, KSA  
**Date**: 31/08/2025  
**Compatibility**: Moodle 4.4.x  

---

## 📌 Overview

This local plugin extends Moodle’s **bulk course upload tool** (`/admin/tool/uploadcourse`) to allow automatic enrolment of teachers while uploading or updating courses.

By adding a column in your CSV named:customfield_editingteacher_email

…the plugin will automatically enrol the user with that email as an **Editing Teacher** in the created/updated course.

---

## ✨ Features

- **Automatic enrolment**: Enrols a user as `editingteacher` based on their email address during course creation or update.
- **CSV integration**: Works seamlessly with Moodle’s core **Upload courses** tool. Just include a column `customfield_editingteacher_email`.
- **Custom field–driven**: Uses a course custom field (`editingteacher_email`) to store and process the email value.
- **Robust user lookup**: Finds existing users by email (case-insensitive). Skips gracefully if user not found, suspended, or deleted.
- **Idempotent**: Skips enrolment if the user already has the role in the course.
- **Automatic instance management**: Ensures a **Manual enrolments** instance exists in the course; creates one if missing.
- **Logging & reporting**: Logs all attempts (`success`, `failed`, `skipped`) with reasons, and provides an admin report at `/local/courseupload_enrolteacher/log.php`.
- **Configurable settings**: Enable/disable the plugin globally, clear the custom field after successful enrolment, and define a fallback role shortname if `editingteacher` doesn’t exist.
- **Internationalization**: English and Arabic language packs included.
- **Standards compliant**: Follows Moodle coding guidelines, uses Moodle APIs (no raw SQL).

---

## ⚙️ How It Works

1. **Create a course custom field**:
   - Go to: *Site administration → Courses → Custom fields*.
   - Add a new **Short text** field.
   - Set **Short name** to `editingteacher_email`.

2. **Prepare your CSV** for bulk course upload:  
   Example:

   ```csv
   shortname,fullname,category,customfield_editingteacher_email
   DEMO101,Demo Course 101,Top,teacher1@example.com
   MATH201,Advanced Algebra,Top,prof.alice@example.com
Upload the CSV in Site administration → Courses → Upload courses:

Use “Create new courses” or “Create or update existing courses” (not Preview).

Ensure “Update custom fields” is enabled.

During upload:

Moodle creates/updates the course and saves the custom field.

This plugin’s observer detects the event.

At the end of the request (after custom fields are persisted), the plugin enrols the specified user as an Editing Teacher.

After upload:

Open the course → Participants.

The specified teacher will appear with the Editing Teacher role.

See logs in: Site administration → Reports → Editing teacher enrolment log.

🔒 Permissions
Two capabilities are defined:

local/courseupload_enrolteacher:manageenrolments – Required to trigger enrolments (granted to Managers by default).

local/courseupload_enrolteacher:viewlogs – Required to view the plugin’s log report (granted to Managers by default).

🛠️ Installation
Place the plugin folder in:
moodle/local/courseupload_enrolteacher/
Visit Site administration → Notifications to install.

Configure settings in:
Site administration → Plugins → Local plugins → Course upload: enrol editing teacher.

 Log Report
Available at: /local/courseupload_enrolteacher/log.php
Displays:

Time

Course

Teacher email

Role assigned

Status (success, failed, skipped)

Reason for failure/skip (e.g., user not found, role missing, already has role)

🚀 Scalability Notes
Supports hundreds or thousands of courses in one CSV upload.

Uses lightweight queuing during upload; processes all enrolments at shutdown.

Built-in caching of user records, roles, and enrol instances avoids redundant DB queries.

Each course is processed independently; one bad row does not stop the rest.

📖 Example Workflow
CSV row specifies customfield_editingteacher_email = teacher1@example.com.

Plugin finds the user teacher1@example.com.

Ensures the course has a Manual enrolments method.

Enrols the user with role editingteacher.

Logs a success event.

If the user does not exist:

Skips enrolment.

Logs a failed event with reason usernotfound.

🧰 Troubleshooting
No enrolments appear after upload
Ensure you used the correct CSV header: customfield_editingteacher_email.
Also verify the course custom field shortname is exactly editingteacher_email.

User not found
The email in CSV must match an existing Moodle user’s email. User must not be deleted or suspended.

Role not found
Ensure the role shortname editingteacher exists (default in Moodle).
You can configure a fallback role in plugin settings.

Manual enrolments disabled
Site admin → Plugins → Enrolments → Enable “Manual enrolments”.

Still no log entries
Enable Standard log store under Site admin → Plugins → Logging.
Then re-run the upload and check /local/courseupload_enrolteacher/log.php.

👨‍💻 Developer Notes
Author: Shameer Puthuppalli

Organization: National eLearning Center – Riyadh, KSA

Date: 31/08/2025

Component name: local_courseupload_enrolteacher

Moodle APIs used:

enrol_get_plugin('manual'), enrol_user()

core_user::get_user_by_email()

\core_customfield\api::get_instance_fields_data()

Event API (\core\event\course_created, \core\event\course_updated)

Logging with custom event editingteacher_enrolled.

📜 License
This plugin is released under the GNU GPL v3, the same as Moodle itself.

---

✅ Copy everything above into a `README.md` file in the plugin root.  


