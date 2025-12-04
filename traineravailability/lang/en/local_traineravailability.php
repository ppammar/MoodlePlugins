<?php
$string['pluginname'] = 'Trainer availability check';

$string['enabled'] = 'Enable trainer availability check';
$string['enabled_desc'] = 'If enabled, trainer schedule conflicts will be checked on enrolment or role assignment.';

$string['mode'] = 'Mode';
$string['mode_desc'] = 'Choose whether conflicts will block enrolment or allow it with a warning.';
$string['mode_restrict'] = 'Restrict (block)';
$string['mode_warn'] = 'Warn only (allow)';

$string['bufferminutes'] = 'Buffer (minutes)';
$string['bufferminutes_desc'] = 'Minutes added before/after course time when checking conflicts.';

$string['trainerroles'] = 'Trainer roles';
$string['trainerroles_desc'] = 'Roles that are treated as trainers.';

$string['timesource'] = 'Time source';
$string['timesource_desc'] = 'Where course time is obtained.';
$string['timesource_coursedates'] = 'Course start/end dates';

$string['missingtimepolicy'] = 'Missing time policy';
$string['missingtimepolicy_desc'] = 'What to do when course time data is missing.';
$string['missingtimepolicy_allow'] = 'Allow enrolment';
$string['missingtimepolicy_block'] = 'Block enrolment';

$string['logconflicts'] = 'Log conflicts';
$string['logconflicts_desc'] = 'If enabled, all conflicts will be logged.';

$string['error_missing_time_block'] = 'Cannot assign trainer because the course "{$a->coursename}" has no valid start/end dates.';
$string['error_conflict_restrict'] = 'Trainer conflict: {$a->username} cannot be assigned to "{$a->coursename}" due to conflict with: {$a->conflicts} (buffer {$a->buffer} minutes).';

$string['warn_conflict'] = 'Trainer availability warning: {$a->username} has a conflict with "{$a->coursename}" ({$a->conflicts}, buffer {$a->buffer} minutes). Enrolment was allowed.';

$string['traineravailability:override'] = 'Override trainer conflict restrictions';
$string['traineravailability:viewlogs'] = 'View trainer availability logs';

