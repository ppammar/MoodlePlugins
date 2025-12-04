<?php
// Arabic strings.

$string['pluginname'] = 'رفع المقررات: تسجيل معلم محرر';
$string['logpagetitle'] = 'سجل تسجيل المعلم المحرر';

$string['setting:enabled'] = 'تفعيل المعالجة';
$string['setting:enabled_desc'] = 'عند التفعيل، سيقرأ المكوّن الحقل المخصّص للمقرر "editingteacher_email" ويُسجل المستخدم كـمعلم محرر عند إنشاء/تحديث المقرر.';
$string['setting:clearcustomfield'] = 'مسح الحقل بعد النجاح/التخطي';
$string['setting:clearcustomfield_desc'] = 'عند التفعيل، سيتم مسح الحقل "editingteacher_email" بعد نجاح التسجيل أو تخطيه لتجنب إعادة المعالجة.';
$string['setting:fallbackroleshortname'] = 'الاسم القصير للدور البديل';
$string['setting:fallbackroleshortname_desc'] = 'يُستخدم إذا لم يُعثر على دور "editingteacher". اتركه "editingteacher" في أغلب المواقع.';

$string['event:editingteacher_enrolled'] = 'تمت معالجة تسجيل المعلم المحرر';

$string['loghelp'] = 'يعرض هذا التقرير أحدث نتائج المعالجة التي ينشئها المكوّن عند إنشاء/تحديث المقررات ووجود الحقل المخصّص "editingteacher_email" في CSV.';
$string['unknowncourse'] = 'معرّف المقرر {$a}';

$string['capability:manage'] = 'إدارة التسجيلات عبر مراقب رفع المقررات';
$string['capability:viewlogs'] = 'عرض سجلات المكوّن';

$string['status'] = 'الحالة';
$string['reason'] = 'السبب';
$string['status:success'] = 'نجاح';
$string['status:failed'] = 'فشل';
$string['status:skipped'] = 'تخطي';

$string['reason:invalidemail'] = 'بريد إلكتروني غير صالح';
$string['reason:usernotfound'] = 'لم يتم العثور على مستخدم بهذا البريد';
$string['reason:rolenotfound'] = 'لم يتم العثور على الدور المطلوب';
$string['reason:manualplugindisabled'] = 'مكوّن التسجيل اليدوي معطّل';
$string['reason:couldnotcreatemanualinstance'] = 'تعذّر إنشاء مثيل التسجيل اليدوي';
$string['reason:alreadyhasrole'] = 'المستخدم لديه هذا الدور بالفعل في المقرر';
$string['reason:capabilitymissing'] = 'الرافع لا يملك الصلاحيات المطلوبة';

$string['nav:report'] = 'سجل تسجيل المعلم المحرر';
