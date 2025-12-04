<?php
// Arabic strings.
$string['pluginname'] = 'تحليل رضا العملاء والاستبيانات';
$string['privacy:metadata'] = 'يخزن مكون تحليل رضا العملاء والاستبيانات النتائج الإجمالية فقط.';

// Settings.
$string['setting_enablefeedback'] = 'تفعيل مصدر التغذية الراجعة';
$string['setting_enablefeedback_desc'] = 'تضمين البيانات من أنشطة التغذية الراجعة الأساسية (النوع: اختيار متعدد مصنّف).';
$string['setting_enablequestionnaire'] = 'تفعيل مصدر الاستبيان';
$string['setting_enablequestionnaire_desc'] = 'تضمين البيانات من مكون الاستبيان (أسئلة التقييم/ليكرت).';
$string['setting_scheduleruntime'] = 'وقت تشغيل المجدول (ساعة:دقيقة)';
$string['setting_scheduleruntime_desc'] = 'وقت التشغيل اليومي المطلوب لمهمة تحديث ذاكرة التخزين المؤقت (حسب توقيت الخادم).';

// Capabilities.
$string['csatreport:view'] = 'عرض تقرير رضا العملاء والاستبيانات';

// Navigation / UI.
$string['navreport'] = 'تقرير رضا العملاء';
$string['sitereporttitle'] = 'تحليل رضا العملاء والاستبيانات (جميع المقررات)';
$string['coursereporttitle'] = 'تحليل رضا العملاء والاستبيانات: {$a}';
$string['noactivitydata'] = 'لم يتم العثور على بيانات استبيان وفقًا لعوامل التصفية المحددة.';
$string['datasource_warning'] = 'بعض مصادر البيانات غير مفعّلة أو غير مثبتة: {$a}';
$string['export'] = 'تصدير';
$string['export_csv'] = 'تصدير CSV';
$string['export_xls'] = 'تصدير Excel';
$string['export_pdf'] = 'تصدير PDF';
$string['filters'] = 'عوامل التصفية';
$string['applyfilters'] = 'تطبيق التصفية';
$string['resetfilters'] = 'إعادة التعيين';
$string['course'] = 'المقرر';
$string['category'] = 'الفئة';
$string['instructor'] = 'المدرب';
$string['daterange'] = 'النطاق الزمني';
$string['targetsector'] = 'القطاع المستهدف';
$string['public'] = 'عام';
$string['private'] = 'خاص';

// Tables / Charts.
$string['satisfied'] = 'راضٍ (4–5)';
$string['neutral'] = 'محايد (3)';
$string['dissatisfied'] = 'غير راضٍ (1–2)';
$string['total'] = 'الإجمالي';
$string['csatpercent'] = 'نسبة رضا العملاء';
$string['likertaverages'] = 'متوسطات ليكرت';
$string['csatdistribution'] = 'توزيع رضا العملاء';
$string['coursecol'] = 'المقرر';
$string['downloadfilename'] = 'تقرير_رضا_العملاء';

// Error / notices.
$string['invalidcourseid'] = 'معرّف المقرر غير صالح';
$string['permissiondenied'] = 'ليست لديك صلاحية عرض هذا التقرير.';
$string['exportinvalidformat'] = 'تنسيق التصدير غير صالح.';
$string['csrfinvalid'] = 'مفتاح الجلسة غير صالح.';

$string['adminreportmenu'] = 'تقرير رضا العملاء والاستبيانات';

// Filters.
$string['filtercategory'] = 'الفئة';
$string['filtercourse'] = 'المقرر (بحث)';
$string['filterapply'] = 'تطبيق التصفية';
$string['filterreset'] = 'إعادة التصفية';
$string['allcategories'] = 'جميع الفئات';
$string['nosearchresults'] = 'لا توجد مقررات تطابق عوامل التصفية.';

$string['filterdepartment'] = 'القسم';
$string['alldepartments'] = 'جميع الأقسام';

// Dimension reporting.
$string['bydimension'] = 'حسب البُعد';
$string['dimension'] = 'البُعد';
$string['summary'] = 'الملخص';
$string['platform'] = 'المنصة (إجمالي)';
$string['general'] = 'الرضا العام عن الورشة';
$string['trainer'] = 'الرضا عن المدربين';
$string['content'] = 'جودة المحتوى والمواد';

$string['exportsummary'] = 'الملخص';
$string['exportbydimension'] = 'حسب البُعد';
$string['exportcourses'] = 'المقررات';

$string['mappingtitle'] = 'ربط أسئلة الاستبيان بالأبعاد';
$string['mappingsaved'] = 'تم حفظ الربط بنجاح.';
$string['noquestionsfound'] = 'لم يتم العثور على أسئلة ليكرت لهذا المقرر.';

$string['dimension_general'] = 'الرضا العام عن الورشة';
$string['dimension_trainer'] = 'الرضا عن المدربين';
$string['dimension_content'] = 'جودة المحتوى والمواد';
$string['dimension_platform'] = 'الرضا العام عن المنصة';

$string['choose'] = 'اختر...';

$string['dimension_1'] = 'الرضا العام عن الورشة';
$string['dimension_2'] = 'الرضا عن المدربين';
$string['dimension_3'] = 'جودة المحتوى والمواد';

$string['likertbydimension'] = 'متوسط ليكرت حسب البُعد';
$string['satisfactionbreakdown'] = 'تفصيل الرضا حسب البُعد';

$string['scoredpoints'] = 'النقاط المحصلة';
$string['totalpoints'] = 'إجمالي النقاط';
$string['submissions'] = 'العينة';
$string['satisfactionrate'] = 'معدل الرضا';

$string['nomappings'] = 'لم يتم العثور على أي تعيينات لأسئلة CSAT لهذه الدورة';
$string['metric'] = 'المؤشر';
$string['value'] = 'القيمة';

$string['mapquestions'] = 'ربط أسئلة الاستبيان بالأبعاد';
$string['coursereportmenu'] = 'تقرير تحليل رضا العملاء والاستبيانات';

$string['filterdatefrom'] = 'تاريخ بدء المقرر من';
$string['filterdateto']   = 'تاريخ بدء المقرر إلى';
$string['filtertrainer'] = 'المدرب';
$string['alltrainers'] = 'جميع المدربين';

