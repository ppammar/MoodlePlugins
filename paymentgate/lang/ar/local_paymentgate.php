<?php
// General.
$string['pluginname'] = 'بوابة الدفع';
$string['nav_paynow'] = 'ادفع الآن';
$string['settings_nelc_title'] = 'NELC Gateway Settings';
$string['cfg_amount'] = 'Site-wide payment amount';

// Global settings.
$string['cfg_amount'] = 'مبلغ الدفع على مستوى الموقع';
$string['cfg_amount_desc'] = 'رسم لمرة واحدة مطلوب قبل الوصول إلى أي مقرر أو الالتحاق به.';
$string['cfg_currency'] = 'العملة';
$string['cfg_currency_desc'] = 'رمز العملة (مثل SAR).';
$string['cfg_activegateway'] = 'مزود الدفع النشط';
$string['cfg_activegateway_desc'] = 'يتم استخدام المزود المحدد فقط أثناء التشغيل.';
$string['cfg_showpaybanner'] = 'عرض شريط تذكير لعدم الدفع';
$string['cfg_showpaybanner_desc'] = 'يعرض تذكيراً للمستخدمين غير المسددين لإكمال الدفع.';

// NELC settings.
$string['settings_nelc_title'] = 'إعدادات بوابة NELC';
$string['cfg_gatewayname'] = 'اسم البوابة';
$string['cfg_gatewayname_desc'] = 'يظهر في السجلات والواجهة؛ مفيد عند وجود عدة مزودين.';
$string['cfg_environment'] = 'بيئة العمل';
$string['cfg_environment_desc'] = 'Sandbox للاختبار و Production للإطلاق.';
$string['env_sandbox'] = 'وضع الاختبار';
$string['env_production'] = 'وضع الإنتاج';
$string['cfg_clientid'] = 'معرّف العميل';
$string['cfg_clientsecret'] = 'سر العميل';
$string['cfg_scope'] = 'نطاق الصلاحيات';
$string['cfg_scope_desc'] = 'نطاق OAuth2 (الافتراضي: pay).';
$string['cfg_paymentmethod'] = 'طريقة الدفع الافتراضية';
$string['cfg_paymentmethod_desc'] = 'يجب أن تتوافق مع العلامات المفعلة في الواجهة.';
$string['cfg_brands'] = 'علامات وسائل الدفع';
$string['cfg_brands_desc'] = 'قائمة مفصولة بمسافات (مثل: VISA MASTER MADA APPLEPAY).';

// UI.
$string['pay_title'] = 'أكمل عملية الدفع';
$string['pay_amount'] = 'المبلغ';
$string['pay_summary'] = 'يتطلب دفعًا لمرة واحدة';
$string['pay_summary_desc'] = 'اضغط على الزر للانتقال إلى صفحة الدفع الآمنة.';
$string['btn_paynow'] = 'ادفع الآن';
$string['hpp_title'] = 'صفحة الدفع الآمنة';
$string['hpp_note'] = 'قد يُطلب منك إتمام تحقق إضافي.';
$string['result_title'] = 'حالة الدفع';
$string['result_code'] = 'رمز النتيجة';

// Messages.
$string['msg_payment_required'] = 'لم يتم إكمال الدفع. يرجى الدفع للمتابعة.';
$string['msg_already_paid'] = 'لقد أكملت عملية الدفع مسبقًا.';
$string['msg_payment_success'] = 'شكرًا لك! تم الدفع بنجاح وتم فتح الوصول.';
$string['msg_payment_failed'] = 'تعذر التحقق من الدفع أو تم رفضه.';
$string['error_user_not_paid'] = 'المستخدم لم يقم بالدفع.';
$string['error_checkout_create'] = 'تعذر إنشاء جلسة الدفع.';
$string['error_oauth_token'] = 'تعذر الحصول على رمز OAuth.';

// Privacy.
$string['privacy:metadata:table'] = 'يقوم الملحق بتخزين محاولات الدفع للتدقيق والمطابقة.';
$string['privacy:metadata:timecreated'] = 'وقت محاولة الدفع.';
$string['privacy:metadata:userid'] = 'المستخدم الذي قام بمحاولة الدفع.';
$string['privacy:metadata:courseid'] = 'رقم المقرر المرتبط بالدفع (0 على مستوى الموقع).';
$string['privacy:metadata:gateway'] = 'معرّف مزود الدفع المستخدم.';
$string['privacy:metadata:status'] = 'الحالة (نجاح/فشل/قيد الانتظار).';
$string['privacy:metadata:amount'] = 'المبلغ المستخدم في الدفع.';
$string['privacy:metadata:currency'] = 'العملة المستخدمة.';
$string['privacy:metadata:payment_method'] = 'طريقة الدفع المختارة للدفع.';
$string['privacy:metadata:checkoutid'] = 'معرّف جلسة الدفع لدى المزود.';
$string['privacy:metadata:orderid'] = 'رقم الطلب/المرجع إن وجد.';
$string['privacy:metadata:response_text'] = 'الاستجابة الكاملة من واجهة مزود الدفع.';
$string['privacy:metadata:userpref_paid'] = 'تشير إلى ما إذا كان المستخدم قد أكمل الدفع على مستوى الموقع.';
$string['globalsettings'] = 'Global settings';

$string['showbanner_profile'] = 'إظهار الشريط في صفحة الملف الشخصي';
$string['showbanner_profile_desc'] = 'عند عدم الدفع، اعرض زر "ادفع الآن" في /user/profile.php.';
$string['showbanner_mycourses'] = 'إظهار الشريط في صفحة مقرراتي';
$string['showbanner_mycourses_desc'] = 'عند عدم الدفع، اعرض زر "ادفع الآن" في /my/courses.php.';

$string['msg_payment_required_global'] = 'لم تكتمل عملية الدفع. يرجى الدفع للمتابعة.';
$string['paynow'] = 'ادفع الآن'; // إن لم تكن موجودة مسبقًا.

// Web Hook
$string['webhook_heading'] = 'الربط عبر الويب (Webhook)';
$string['webhook_enabled'] = 'تفعيل معالجة الاستدعاءات';
$string['webhook_enabled_desc'] = 'عند التفعيل، سيستقبل المكون طرفية الاستدعاءات على رابط الاستدعاء ويتحقق من حالة الدفع عبر المزود.';
$string['orderprefix'] = 'بادئة رقم العملية';
$string['orderprefix_desc'] = 'البادئة المستخدمة في merchant_transaction_id عند إنشاء عملية الدفع (مثلاً: IHFX_).';
$string['webhook_token'] = 'رمز الاستدعاء';
$string['webhook_token_desc'] = 'رمز Bearer المطلوب في ترويسة Authorization لطلبات الاستدعاء. احتفظ به سرياً.';
$string['callback_url'] = 'رابط الاستدعاء:';
$string['generate_token'] = 'توليد الرمز';
$string['copy'] = 'نسخ الرابط';
$string['copy_token'] = 'نسخ الرمز';
$string['copy_token_hint'] = 'اضغط "نسخ الرمز" بعد الحفظ أو التوليد؛ الحقل مخفي لأمانك.';
$string['copied'] = 'تم النسخ إلى الحافظة.';
$string['token_not_visible'] = 'الرمز غير ظاهر. احفظ أو ولّد رمزاً أولاً.';
$string['token_generated'] = 'تم توليد رمز الاستدعاء بنجاح.';

$string['enforce_manual_enrol_payment'] = 'فرض الدفع على المستخدمين المسجلين يدويًا';
$string['enforce_manual_enrol_payment_desc'] =
    'في حال التفعيل، يجب على المستخدمين الذين يتم تسجيلهم يدويًا من قِبل المعلمين أو المشرفين إتمام الدفع قبل الوصول إلى المقررات الدراسية.
    في حال التعطيل، يمكن للمسجلين يدويًا الدخول بدون دفع.';

