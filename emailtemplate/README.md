# local_emailtemplate (Moodle 4.4.5)

Custom HTML email templates for Moodle system events (user created, user enrolled, course completed, certificate issued).
- Multilingual templates
- Mustache-style placeholders (e.g., `{{user.firstname}}`)
- Fallback to Moodle defaults if no active template / language match
- Admin UI: Site administration > Messaging > Email Templates
- Uses message_send() via provider `customtemplate`

## Install
1. Place into `local/emailtemplate`
2. Purge caches
3. Visit admin notifications to install DB tables (or CLI upgrade).

## Capabilities
- `local/emailtemplate:view`
- `local/emailtemplate:edit`

## Events observed
- `\core\event\user_created`
- `\core\event\user_enrolled`
- `\core\event\course_completed`
- `\mod_certificate\event\certificate_issued`

## Message provider
- `customtemplate` (in `db/messages.php`)

