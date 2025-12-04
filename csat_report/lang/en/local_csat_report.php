<?php
// English strings.
$string['pluginname'] = 'CSAT & Survey Analysis';
$string['privacy:metadata'] = 'The CSAT & Survey Analysis plugin stores aggregate results only.';

// Settings.
$string['setting_enablefeedback'] = 'Enable Feedback source';
$string['setting_enablefeedback_desc'] = 'Include data from core Feedback activities (type: multichoicerated).';
$string['setting_enablequestionnaire'] = 'Enable Questionnaire source';
$string['setting_enablequestionnaire_desc'] = 'Include data from the Questionnaire plugin (Rate/Likert questions).';
$string['setting_scheduleruntime'] = 'Scheduler run time (HH:MM)';
$string['setting_scheduleruntime_desc'] = 'Desired daily run time for the cache refresh task (server timezone).';

// Capabilities (string id convention).
$string['csatreport:view'] = 'View CSAT & Survey Analysis';

// Navigation / UI.
$string['navreport'] = 'CSAT Report';
$string['sitereporttitle'] = 'CSAT & Survey Analysis (All Courses)';
$string['coursereporttitle'] = 'CSAT & Survey Analysis: {$a}';
$string['noactivitydata'] = 'No survey data found for the selected filters.';
$string['datasource_warning'] = 'Some data sources are disabled or not installed: {$a}';
$string['export'] = 'Export';
$string['export_csv'] = 'Export CSV';
$string['export_xls'] = 'Export Excel';
$string['export_pdf'] = 'Export PDF';
$string['filters'] = 'Filters';
$string['applyfilters'] = 'Apply filters';
$string['resetfilters'] = 'Reset';
$string['course'] = 'Course';
$string['category'] = 'Category';
$string['instructor'] = 'Instructor';
$string['daterange'] = 'Date range';
$string['targetsector'] = 'Target sector';
$string['public'] = 'Public';
$string['private'] = 'Private';

// Tables / Charts.
$string['satisfied'] = 'Satisfied (4–5)';
$string['neutral'] = 'Neutral (3)';
$string['dissatisfied'] = 'Dissatisfied (1–2)';
$string['total'] = 'Total';
$string['csatpercent'] = 'CSAT %';
$string['likertaverages'] = 'Likert Averages';
$string['csatdistribution'] = 'CSAT Distribution';
$string['coursecol'] = 'Course';
$string['downloadfilename'] = 'csat_report';

// Error / notices.
$string['invalidcourseid'] = 'Invalid course ID';
$string['permissiondenied'] = 'You do not have permission to view this report.';
$string['exportinvalidformat'] = 'Invalid export format.';
$string['csrfinvalid'] = 'Invalid session key.';

$string['adminreportmenu'] = 'CSAT & Survey Analysis Report';

$string['filtercategory'] = 'Category';
$string['filtercourse'] = 'Course (search)';
$string['filterapply'] = 'Apply filters';
$string['filterreset'] = 'Reset';
$string['allcategories'] = 'All categories';
$string['nosearchresults'] = 'No courses match your filters.';

$string['filterdepartment'] = 'Department';
$string['alldepartments'] = 'All departments';

// Dimension reporting.
$string['bydimension'] = 'By Dimension';
$string['dimension'] = 'Dimension';
$string['summary'] = 'Summary';
$string['platform'] = 'Platform (overall)';
$string['general'] = 'General satisfaction with the workshop';
$string['trainer'] = 'Satisfaction with trainers';
$string['content'] = 'Quality of content and materials';

// Export sections.
$string['exportsummary'] = 'Summary';
$string['exportbydimension'] = 'By Dimension';
$string['exportcourses'] = 'Courses';

$string['mappingtitle'] = 'Map survey questions to dimensions';
$string['mappingsaved'] = 'Mappings have been saved successfully.';
$string['noquestionsfound'] = 'No Likert questions found for this course.';
$string['dimension_general'] = 'General satisfaction with the workshop';
$string['dimension_trainer'] = 'Satisfaction with trainers';
$string['dimension_content'] = 'Quality of content and materials';
$string['dimension_platform'] = 'Platform (overall satisfaction)';

$string['dimension_platform'] = 'Overall platform satisfaction';
$string['choose'] = 'Choose...';

$string['dimension_1'] = 'General satisfaction with the workshop';
$string['dimension_2'] = 'Satisfaction with trainers';
$string['dimension_3'] = 'Quality of content and materials';

$string['likertbydimension'] = 'Average Likert by Dimension';
$string['dimension_general']  = 'General satisfaction';
$string['dimension_trainer']  = 'Trainer satisfaction';
$string['dimension_content']  = 'Content quality';
$string['dimension_platform'] = 'Platform satisfaction';
$string['satisfactionbreakdown'] = 'Satisfaction Breakdown by Dimension';

$string['scoredpoints'] = 'Scored Points';
$string['totalpoints'] = 'Total Points';
$string['submissions'] = 'Samples';
$string['satisfactionrate'] = 'Satisfaction Rate';

$string['metric'] = 'Metric';
$string['value'] = 'Value';
$string['nomappings'] = 'No CSAT question mappings found for this course.';

$string['mapquestions'] = 'Map survey questions to dimensions';
$string['coursereportmenu'] = 'CSAT & Survey Analysis Report';

$string['filterdatefrom'] = 'Course start date from';
$string['filterdateto']   = 'Course start date to';
$string['filtertrainer'] = 'Trainer';
$string['alltrainers'] = 'All trainers';
$string['filtercourseshortname'] = 'Course Shortname';
$string['err_requiredselect'] = 'Please choose a value.';
$string['copyfromcourse'] = 'Copy mappings from course';
$string['mapquestions'] = 'Map Questions';
$string['err_requiredselect'] = 'Please choose a value.';
$string['invalidcourse'] = 'Invalid course selected.';
$string['cannotcopyfromsame'] = 'You cannot copy mappings from the same course.';
$string['copymappings_done'] = 'Applied {$a->applied} mappings from {$a->source} (skipped {$a->skipped}).';
$string['choose'] = 'Choose...'; // if not already present
$string['section_copytitle'] = 'Copy mappings from another course';
$string['section_copydesc'] = 'Select a course that already has CSAT mappings. We will match questions by name and apply the same dimensions here.';
$string['section_copyempty'] = 'There are no other courses with CSAT mappings you can access.';
$string['section_manualtitle'] = 'Map survey questions to dimensions';
$string['section_manualdesc'] = 'Choose a dimension for each question. All fields are required.';
$string['copyform_frozen_note'] = 'This course already has CSAT mappings. To change them, use the form below.';
$string['copyfromcourse'] = 'Copy mappings from course';
$string['mapquestions'] = 'Map Questions';
$string['err_requiredselect'] = 'Please choose a value.';
$string['invalidcourse'] = 'Invalid course selected.';
$string['cannotcopyfromsame'] = 'You cannot copy mappings from the same course.';

