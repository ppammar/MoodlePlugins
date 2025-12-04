<?php
$string['pluginname'] = 'التحقق من توفر المدرب';

$string['enabled'] = 'تفعيل التحقق من توفر المدرب';
$string['enabled_desc'] = 'عند التفعيل، يقوم النظام بفحص تعارض أوقات المدرب عند التسجيل أو إسناد دور مدرب.';

$string['mode'] = 'الوضع';
$string['mode_desc'] = 'اختر بين منع التسجيل عند وجود تعارض أو السماح مع عرض تحذير.';
$string['mode_restrict'] = 'منع (إيقاف)';
$string['mode_warn'] = 'تحذير فقط (السماح)';

$string['bufferminutes'] = 'هامش الوقت (بالدقائق)';
$string['bufferminutes_desc'] = 'عدد الدقائق قبل وبعد وقت المقرر عند فحص التعارض.';

$string['trainerroles'] = 'أدوار المدرب';
$string['trainerroles_desc'] = 'الأدوار التي يتم التعامل معها كمدرب.';

$string['timesource'] = 'مصدر وقت المقرر';
$string['timesource_desc'] = 'مصدر تحديد وقت المقرر.';
$string['timesource_coursedates'] = 'تاريخ بداية ونهاية المقرر';

$string['missingtimepolicy'] = 'سياسة عدم وجود وقت';
$string['missingtimepolicy_desc'] = 'ماذا يحدث عند عدم وجود بيانات وقت للمقرر.';
$string['missingtimepolicy_allow'] = 'السماح بالتسجيل';
$string['missingtimepolicy_block'] = 'منع التسجيل';

$string['logconflicts'] = 'تسجيل التعارضات';
$string['logconflicts_desc'] = 'عند التفعيل، يتم تسجيل جميع التعارضات.';

$string['error_missing_time_block'] = 'لا يمكن إسناد المدرب لأن المقرر "{$a->coursename}" لا يحتوي على وقت صالح.';
$string['error_conflict_restrict'] = 'تعارض توفر المدرب: لا يمكن إسناد {$a->username} إلى "{$a->coursename}" بسبب التعارض مع: {$a->conflicts} (هامش {$a->buffer} دقيقة).';

$string['warn_conflict'] = 'تحذير: لدى {$a->username} تعارض مع "{$a->coursename}" ({$a->conflicts}، هامش {$a->buffer} دقيقة). تم السماح بالتسجيل.';

$string['traineravailability:override'] = 'تجاوز قيود توفر المدرب';
$string['traineravailability:viewlogs'] = 'عرض سجلات توفر المدرب';

