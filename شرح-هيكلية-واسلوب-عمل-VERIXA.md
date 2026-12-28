# شرح هيكلية وطريقة عمل نظام VERIXA

هذا الملف شرح مبسط ومركّز لكيفية عمل مشروع VERIXA، مع ذكر الملفات المسؤولة عن كل وظيفة. الملف يصف النظام المنفّذ حاليًا، ولا يدرج وظائف مقترحة لم تُنفّذ بعد.

## 1. فكرة النظام

VERIXA نظام ويب جامعي لتسجيل الطلاب وإصدار الشهادات الأكاديمية وحفظها والتحقق منها.

الوظائف الأساسية:

1. تسجيل الطالب وتسجيل الدخول والخروج.
2. إنشاء حساب طالب بواسطة موظف التسجيل أو المدير.
3. إصدار شهادة PDF تحمل بيانات الخريج ورمز QR.
4. حساب بصمة SHA-256 للملف الصادر.
5. ربط الشهادة بحساب الطالب ومسؤول الإصدار.
6. إرسال بيانات التوثيق إلى بوابة Hyperledger Fabric الداخلية عند توفرها.
7. حفظ حالات الشهادة وأحداثها.
8. عرض الشهادات في بوابة الطالب.
9. السماح بزائر عام بالبحث والتحقق من الشهادة وسلامة ملفها.

النطاق الحالي لا يضم مؤسسات أخرى أو سوقًا إلكترونيًا أو محفظة الطالب الرقمية أو التوظيف أو مولد السيرة الذاتية.

## 2. التقنيات المستخدمة

- PHP وإطار Laravel 12.
- Blade لعرض الصفحات.
- Alpine.js للتفاعلات في المتصفح.
- Tailwind CSS وملفات CSS مخصصة للتنسيق.
- Vite لبناء أصول الواجهة.
- SQLite كقاعدة بيانات افتراضية للتطوير.
- DomPDF لإنشاء ملفات PDF.
- مكتبة QR لإنشاء رمز QR بصيغة SVG.
- HTTP API للتواصل مع بوابة Fabric الداخلية.
- PHPUnit للاختبارات البرمجية.

المراجع الرئيسية:

- [composer.json](./composer.json): اعتمادات PHP وحزم Laravel وPDF وQR.
- [package.json](./package.json): اعتمادات واجهة المستخدم وأوامر npm وVite.
- [config/app.php](./config/app.php): إعدادات التطبيق العامة.
- [config/database.php](./config/database.php): إعدادات قاعدة البيانات.
- [config/filesystems.php](./config/filesystems.php): إعدادات التخزين المحلي والخاص.
- [config/services.php](./config/services.php): إعدادات بوابة Fabric والمتغيرات الخارجية.
- [vite.config.js](./vite.config.js): إعداد تكوين Vite.

## 3. الهيكل العام للتطبيق

يستخدم المشروع نمط MVC من Laravel:

```text
المتصفح
  ↓
المسار في routes/web.php
  ↓
المتحكم في app/Http/Controllers
  ↓
النماذج في app/Models
  ↓
قاعدة البيانات أو التخزين
  ↓
قالب Blade في resources/views
```

يكون تدفق طلب الصفحة عادةً كالتالي:

1. يطلب المتصفح مسارًا مثل `/certificates/create`.
2. يفحص Laravel المصادقة والصلاحيات قبل تشغيل المتحكم.
3. يتحقق المتحكم من البيانات ويستعمل النماذج والخدمات.
4. ينفّذ Laravel الاستعلامات أو إنشاء الملفات أو الاتصال بالخدمة الخارجية.
5. يعيد المتحكم صفحة Blade أو إعادة توجيه مع رسالة نجاح أو خطأ.
6. ينفذ Alpine.js تفاعلات الصفحة بعد تحميلها.

## 4. ملفات التشغيل الأساسية

### مسارات النظام

الملف:

- [routes/web.php](./routes/web.php): يعرّف جميع صفحات النظام وإجراءات POST وGET وصلاحيات الوصول.

أهم المسارات:

| المسار | النوع | الوظيفة | المتحكم |
|---|---|---|---|
| `/` | GET | لوحة موظف الجامعة أو توجيه الطالب إلى بوابة الطالب | `DashboardController` |
| `/login` | GET/POST | عرض نموذج الدخول وتنفيذ المصادقة | `AuthController` |
| `/register` | GET/POST | تسجيل طالب بنفسه | `AuthController` |
| `/logout` | POST | إنهاء الجلسة | `AuthController` |
| `/students/create` | GET/POST | تسجيل طالب بواسطة موظف مخوّل | `AuthController` |
| `/student` | GET | عرض شهادات الطالب | `StudentController` |
| `/certificates/create` | GET | عرض نموذج إصدار الشهادة وقائمة الطلاب | `CertificateController` |
| `/certificates` | POST | إنشاء الشهادة وملفها وطلب توثيقها | `CertificateController` |
| `/certificates/{certificate}/anchor` | POST | إعادة محاولة التوثيق | `CertificateController` |
| `/certificates/{certificate}` | GET | عرض تفاصيل الشهادة المصرح بها | `CertificateController` |
| `/certificates/{certificate}/download` | GET | تنزيل PDF المصرح به | `CertificateController` |
| `/verify` | GET | التحقق العام برقم الشهادة | `VerificationController` |

### المتحكمات

- [app/Http/Controllers/AuthController.php](./app/Http/Controllers/AuthController.php):
  عرض الدخول والتسجيل، تسجيل الدخول، الخروج، إنشاء طالب بواسطة الموظف، وربط الشهادات المطابقة بالحساب عند التسجيل.

- [app/Http/Controllers/DashboardController.php](./app/Http/Controllers/DashboardController.php):
  توجيه الطالب إلى بوابته، واحتساب إحصاءات لوحة الجامعة، وجلب آخر الشهادات.

- [app/Http/Controllers/StudentController.php](./app/Http/Controllers/StudentController.php):
  جلب شهادات المستخدم صاحب دور الطالب وعرضها.

- [app/Http/Controllers/CertificateController.php](./app/Http/Controllers/CertificateController.php):
  إدارة إنشاء الشهادة، اختيار الطالب، توليد PDF، حساب بصمة الملف، التوثيق، العرض، التنزيل وإعادة المحاولة.

- [app/Http/Controllers/VerificationController.php](./app/Http/Controllers/VerificationController.php):
  البحث العام، وفحص حالة الشهادة، ومقارنة بصمة PDF المسجلة بالبصمة الحالية.

## 5. الأدوار والصلاحيات

توجد ثلاث أدوار مستخدمة فعليًا:

| الدور | يقدر على |
|---|---|
| `student` | التسجيل والدخول، وعرض بوابة الطالب والشهادات المرتبطة به وتنزيلها |
| `registrar` | تسجيل الطلاب، إنشاء الشهادات، التوثيق وإدارة سجلات الشهادات |
| `admin` | نفس صلاحيات موظف التسجيل في إصدار الشهادات والوصول إلى لوحة الجامعة |

تعريف الصلاحيات موجود في:

- [app/Providers/AppServiceProvider.php](./app/Providers/AppServiceProvider.php):
  يعرّف بوابتين، `issue-certificates` و`student-portal`.

- [routes/web.php](./routes/web.php):
  يربط المسارات بأبواب الصلاحيات أو بتسجيل الدخول.

- [app/Http/Controllers/CertificateController.php](./app/Http/Controllers/CertificateController.php):
  يضيف فحصًا إضافيًا عند عرض الشهادة وتنزيلها، بحيث يمنع الطالب من الوصول إلى شهادة طالب آخر.

## 6. نموذج المستخدمين والجلسات

الجدول الأساسي للمستخدمين:

- [database/migrations/0001_01_01_000000_create_users_table.php](./database/migrations/0001_01_01_000000_create_users_table.php): إنشاء المستخدمين والجلسات وروابط استعادة كلمة المرور.
- [database/migrations/2026_11_05_000000_add_student_fields_to_users_table.php](./database/migrations/2026_11_05_000000_add_student_fields_to_users_table.php): إضافة الرقم الأكاديمي وسنة الالتحاق والدور.

حقول المستخدم المهمة:

- `id`: المعرّف الأساسي.
- `name`: اسم الطالب أو الموظف.
- `email`: البريد الفريد.
- `password`: كلمة المرور المشفرة.
- `student_number`: رقم أكاديمي فريد اختياري للطالب.
- `enrollment_year`: سنة الالتحاق الاختيارية.
- `role`: دور المستخدم، والقيمة الافتراضية `student`.
- `email_verified_at`: حقل Laravel قديم؛ النظام الحالي لا يجعله شرطًا للدخول أو الربط.

النموذج:

- [app/Models/User.php](./app/Models/User.php):
  يربط المستخدم بالشهادات عبر علاقة `certificates()`.

الجلسات الافتراضية تُحفظ في قاعدة البيانات وفق إعدادات Laravel. جدول `sessions` مفهرس برقم المستخدم لكنه لا يستخدم علاقة FK في migration الحالي.

## 7. تسجيل الطالب

يوجد مساران لتسجيل الطالب.

### التسجيل الذاتي

يتم من صفحة:

- [resources/views/auth/register.blade.php](./resources/views/auth/register.blade.php)
- [app/Http/Controllers/AuthController.php](./app/Http/Controllers/AuthController.php)، دالة `register`.

المسار:

1. يدخل الطالب الاسم والرقم الأكاديمي وسنة الالتحاق والبريد وكلمة المرور.
2. يتحقق Laravel من الحقول ومن عدم تكرار البريد والرقم الأكاديمي.
3. ينشأ حساب بدور `student`.
4. يبحث النظام عن الشهادات التي لها الرقم والبريد المطابقين والتي لم تُربط بحساب بعد.
5. يربط الشهادات المطابقة بالحساب الجديد.
6. يسجل الحدث `linked_to_student` في جدول الأحداث.
7. يسجل المستخدم دخوله وينتقل مباشرة إلى بوابة الطالب.

لا يوجد تأكيد بريد إلكتروني إلزامي في النظام الحالي.

### تسجيل الطالب بواسطة موظف الجامعة

يتم من ملف:

- [resources/views/students/create.blade.php](./resources/views/students/create.blade.php)

ويتابعه المتحكم:

- [app/Http/Controllers/AuthController.php](./app/Http/Controllers/AuthController.php)، دالة `registerStudentByStaff`.

العمليات:

1. الموظف يدخل اسم الطالب ورقمه وبريده وسنة الالتحاق وكلمة مرور مؤقتة.
2. يتحقق النظام من صلاحية الموظف والحقول وفردية البيانات.
3. ينشأ حساب طالب.
4. تربط الشهادات السابقة المطابقة للحساب.
5. يسجل الحدث برقم الموظف الذي نفّذ عملية الإنشاء والربط.

## 8. تسجيل الدخول والخروج

الواجهات:

- [resources/views/auth/login.blade.php](./resources/views/auth/login.blade.php)
- [resources/views/layouts/auth.blade.php](./resources/views/layouts/auth.blade.php)

الدوال:

- `showLogin`: يعرض الدخول أو يوجّه المستخدم الموجود بالفعل إلى صفحته.
- `login`: يتحقق من البريد وكلمة المرور ويعيد إنشاء الجلسة عند النجاح.
- `logout`: يسجل الخروج ويبطل الجلسة ورمز CSRF.

توجيه المستخدم بعد الدخول:

- دور `student`: `/student`.
- دور `registrar` أو `admin`: الصفحة الرئيسية للوحة الجامعة `/`.

## 9. جدول الشهادات

التعريف الأساسي:

- [database/migrations/2026_11_05_000001_create_certificates_table.php](./database/migrations/2026_11_05_000001_create_certificates_table.php)
- [database/migrations/2026_11_05_000003_add_source_file_to_certificates_table.php](./database/migrations/2026_11_05_000003_add_source_file_to_certificates_table.php)

النموذج:

- [app/Models/Certificate.php](./app/Models/Certificate.php)

حقول الشهادة المهمة:

- `certificate_number`: رقم فريد مثل `VX-2026-XXXXXXXXXX`.
- `user_id`: الطالب المرتبط بالشهادة؛ يقبل قيمة فارغة قبل الربط.
- `issued_by`: الموظف الذي أصدر الشهادة؛ إلزامي.
- `student_name`, `student_number`, `student_email`: نسخة بيانات الطالب وقت الإصدار.
- `degree`, `faculty`, `major`, `gpa`: بيانات المؤهل.
- `graduation_date`, `honors`: بيانات التخرج والتقدير.
- `file_path`: مسار نسخة PDF في التخزين الخاص.
- `source_file_path`: مسار ملف PDF المصدر الاختياري.
- `file_hash`: بصمة SHA-256 للملف الصادر.
- `status`: حالة الشهادة، مثل `pending_verification` أو `verified` أو `revoked`.
- `blockchain_transaction_id`: معرّف معاملة التوثيق، إن نجح التوثيق.
- `issued_at`, `created_at`, `updated_at`: تواريخ الإصدار والتعديل.

العلاقات:

- الشهادة تخص طالبًا واحدًا اختياريًا.
- الشهادة لها مسؤول إصدار واحد.
- الشهادة قد يكون لها عدة أحداث.

## 10. جدول أحداث الشهادات

التعريف:

- [database/migrations/2026_11_05_000002_create_certificate_events_table.php](./database/migrations/2026_11_05_000002_create_certificate_events_table.php)

النموذج:

- [app/Models/CertificateEvent.php](./app/Models/CertificateEvent.php)

الحقول:

- `certificate_id`: الشهادة المرتبط بها الحدث.
- `actor_id`: المستخدم الذي نفذ الإجراء؛ اختياري.
- `event`: اسم الحدث، مثل `issued` و`anchoring_pending` و`linked_to_student`.
- `details`: بيانات إضافية بصيغة JSON.
- `created_at`: وقت تسجيل الحدث.

حذف الشهادة يحذف أحداثها، بينما يصبح فاعل الحدث فارغًا عند حذف حسابه بسبب قواعد ON DELETE المختلفة.

## 11. لوحة الجامعة

الواجهة:

- [resources/views/welcome.blade.php](./resources/views/welcome.blade.php)

المتحكم:

- [app/Http/Controllers/DashboardController.php](./app/Http/Controllers/DashboardController.php)

طريقة العمل:

1. يوجّه الطالب مباشرة إلى بوابة الطالب.
2. يرفض الموظف غير المخوّل.
3. يجلب آخر 20 شهادة.
4. يحتسب إجمالي الشهادات والموثقة والمعلقة.
5. يمرر السجلات إلى Alpine.js للبحث والتصفية.

واجهة التنقل المهمة:

- نظرة عامة.
- الشهادات.
- إضافة طالب.
- التحقق العام.
- تسجيل الخروج.

منطق البحث والتصفية موجود في:

- [resources/js/app.js](./resources/js/app.js)، مكوّن `verixaDashboard`.

## 12. إنشاء حساب طالب واختياره عند الإصدار

المتغيران الرئيسيان هما:

- إنشاء الحساب من لوحة الموظف.
- اختيار الطالب المسجل عند إصدار الشهادة.

الملفات:

- [resources/views/students/create.blade.php](./resources/views/students/create.blade.php)
- [resources/views/certificates/create.blade.php](./resources/views/certificates/create.blade.php)
- [resources/js/app.js](./resources/js/app.js)
- [app/Http/Controllers/AuthController.php](./app/Http/Controllers/AuthController.php)
- [app/Http/Controllers/CertificateController.php](./app/Http/Controllers/CertificateController.php)

عند فتح نموذج الإصدار:

1. يستعلم المتحكم عن الطلاب أصحاب دور `student`.
2. يعرض الاسم والرقم الأكاديمي والبريد في قائمة اختيار.
3. عند اختيار طالب في Alpine.js، تُملأ حقوله تلقائيًا.
4. يرسل النموذج رقم الطالب بصيغة `student_id`.
5. يتحقق المتحكم أن المعرّف يخص طالبًا فعليًا.
6. يستبدل المتحكم بيانات الطالب بقيم الحساب المختار.
7. تربط الشهادة عبر `user_id` بالحساب المختار.

البيانات المخزنة في الشهادة ما زالت نسخة مستقلة من بيانات الطالب، حتى لا يتغير سجل الشهادة عند تعديل حساب الطالب لاحقًا.

## 13. إصدار الشهادة

الواجهة:

- [resources/views/certificates/create.blade.php](./resources/views/certificates/create.blade.php)

المتحكم:

- [app/Http/Controllers/CertificateController.php](./app/Http/Controllers/CertificateController.php)، دالة `store`.

خطوات الإصدار:

1. الموظف يختار طالبًا مسجلًا.
2. يدخل درجة المؤهل والكلية والتخصص والمعدل وتاريخ التخرج والتقدير.
3. يختار رفع ملف PDF مصدر اختياريًا.
4. يتحقق Laravel من صحة الحقول ونوع وامتداد الملف وحجمه الأقصى.
5. يحفظ الملف المصدر الاختياري في قرص التخزين المحلي الخاص.
6. ينشأ رقم شهادة فريدًا بصيغة `VX-السنة-عشوائي`.
7. ينشأ سجل الشهادة بالحالة `pending_verification`.
8. تُولّد خدمة الشهادة ملف PDF عربيًا مع بيانات الطالب ورمز QR.
9. تحفظ النسخة في `storage/app/private/certificates/issued`.
10. يحسب النظام بصمة SHA-256 لملف PDF المحفوظ.
11. يحدث سجل الشهادة بمسار الملف وبصمته.
12. يسجل حدث `issued`.
13. يحاول النظام توثيق الشهادة عبر بوابة Fabric.
14. عند النجاح تصبح الحالة `verified` ويُحفظ معرّف المعاملة.
15. عند عدم وجود بوابة أو فشل الاستجابة تبقى الحالة `pending_verification`.

## 14. توليد PDF ورمز QR

خدمة PDF وQR:

- [app/Services/CertificateDocumentService.php](./app/Services/CertificateDocumentService.php)

قالب PDF:

- [resources/views/certificates/pdf.blade.php](./resources/views/certificates/pdf.blade.php)

وظائف الخدمة:

- `verificationQr`: ينشئ رمز QR يعيد إلى صفحة `/verify?code=رقم الشهادة`.
- `generate`: يولد PDF A4 أفقيًا ويحفظه في القرص الخاص.

رمز QR والشهادة لا يُستخدمان لتخزين بيانات شخصية داخل شبكة Fabric؛ الشبكة تستقبل رقم الشهادة والبصمة والبيانات الأكاديمية المحددة في طلب التوثيق.

## 15. التوثيق التجريبي عبر EVM محلي

خدمة التكامل:

- [app/Services/LocalEvmCertificateAnchor.php](./app/Services/LocalEvmCertificateAnchor.php)
- [evm-demo](./evm-demo/README.md)

إعدادات الاتصال:

- [config/services.php](./config/services.php)

المتغيرات البيئية المتوقعة:

- `BLOCKCHAIN_GATEWAY_URL`: عنوان بوابة EVM المحلية.
- `BLOCKCHAIN_GATEWAY_TOKEN`: رمز مصادقة بوابة HTTP.
- `BLOCKCHAIN_GATEWAY_TIMEOUT`: مهلة الطلب بالثواني، والقيمة الافتراضية 8 ثوانٍ.

الطلب الذي يرسل للشبكة يحتوي على أقل قدر من البيانات:

- رقم الشهادة.
- بصمة SHA-256.

يتحقق Laravel من:

- نجاح الاستجابة HTTP.
- `status` يساوي `committed`.
- رقم الشهادة الراجع يطابق رقم الشهادة المرسلة.
- بصمة الملف الراجعة تطابق البصمة المسجلة.
- وجود `transaction_id` نصي غير فارغ.

عند التطابق:

- تتغير الحالة إلى `verified`.
- يُحفظ معرّف المعاملة في `blockchain_transaction_id`.
- يُسجل حدث `anchored_to_local_evm`.

عند عدم توفر البوابة أو فشل الاستجابة:

- تبقى الحالة `pending_verification`.
- لا يُعتبر التسجيل موثّقًا.
- يمكن إعادة المحاولة عبر دالة `anchor` في المتحكم.

يعمل نموذج EVM ضمن عملية Node.js محلية بلا Docker أو رسوم حقيقية. يحتفظ مجلد `evm-demo/data` بدفتر الشبكة وعنوان العقد والمحفظة التجريبية؛ حذفه يعيد ضبط السجل. النموذج محلي للاختبار فقط وليس شبكة عامة أو إعداد إنتاج.

## 16. بوابة الطالب

الواجهة:

- [resources/views/student/index.blade.php](./resources/views/student/index.blade.php)

المتحكم:

- [app/Http/Controllers/StudentController.php](./app/Http/Controllers/StudentController.php)

طريقة العمل:

1. يجب أن يكون المستخدم مسجلًا ودوره `student`.
2. يستعمل Laravel علاقة `User::certificates()`.
3. يجلب الشهادات المرتبطة بحقل `user_id`.
4. يرتبها حسب أحدث تاريخ إصدار.
5. تعرض الصفحة عدد الشهادات وآخر مؤهل وحالة كل شهادة.
6. يسمح للطالب بفتح تفاصيل الشهادة وتنزيلها إذا كان المالك هو نفسه.

ربط الشهادة بالحساب يحدث من أحد المسارين:

- مطابقة الرقم الأكاديمي والبريد عند إنشاء حساب الطالب.
- اختيار الطالب المسجل مباشرة عند إصدار الشهادة.

## 17. عرض وتنزيل الشهادة

ملفات الواجهة:

- [resources/views/certificates/show.blade.php](./resources/views/certificates/show.blade.php)
- [resources/views/certificates/pdf.blade.php](./resources/views/certificates/pdf.blade.php)

في متحكم [app/Http/Controllers/CertificateController.php](./app/Http/Controllers/CertificateController.php):

- دالة `show` تسمح لموظف التسجيل أو المدير أو صاحب الشهادة.
- دالة `download` تطبق نفس فحص الملكية، ثم ينزّل الملف من قرص التخزين المحلي.

يخزن القرص المحلي الخاص الملفات في:

```text
storage/app/private/certificates/issued
storage/app/private/certificates/source
```

هذه الملفات ليست في مجلد public ولا تستخدم قرص التخزين العام افتراضيًا.

## 18. التحقق العام

الواجهة:

- [resources/views/verify/show.blade.php](./resources/views/verify/show.blade.php)

المتحكم:

- [app/Http/Controllers/VerificationController.php](./app/Http/Controllers/VerificationController.php)

لا يحتاج الزائر إلى تسجيل دخول.

المسار:

1. يدخل الزائر رقم الشهادة أو يفتح QR يحتوي رقمها.
2. يبحث المتحكم عن `certificate_number`.
3. إذا لم توجد النتيجة، يعرض «غير موجودة».
4. إذا كانت الحالة `revoked`، يعرض «ملغاة».
5. إذا كانت الحالة `pending_verification`، يعرض «بانتظار التوثيق».
6. إذا كانت الحالة `verified`، يقرأ ملف PDF المحفوظ.
7. يحسب SHA-256 للملف.
8. يقارن البصمة الحالية بالبصمة المسجلة.
9. إذا تطابقتا يعرض «صالحة».
10. إذا غاب الملف أو اختلفت البصمة يعرض «خطأ سلامة ملف».

لا ينشأ جدول مستقل لسجلات التحقق العام؛ هذه العملية لا تسجل استعلامات الزوار حاليًا.

## 19. الواجهات الأمامية والتفاعلات

ملفات الواجهة:

- [resources/views/layouts/portal.blade.php](./resources/views/layouts/portal.blade.php): الهيكل العام للصفحات الداخلية والشريط العلوي والتذييل.
- [resources/views/layouts/auth.blade.php](./resources/views/layouts/auth.blade.php): هيكل صفحات الدخول والتسجيل.
- [resources/js/app.js](./resources/js/app.js): إنشاء مكونات Alpine للوحة والشهادات.
- [resources/js/bootstrap.js](./resources/js/bootstrap.js): إعداد Axios وبيئة JavaScript.
- ملفات القوالب داخل [resources/views](./resources/views): صفحات النظام.

المكوّنات الرئيسية في Alpine:

- `verixaDashboard`: البحث والتصفية والتنبيهات والتاريخ المحلي.
- `certificateWizard`: خطوة اختيار الطالب، خطوة بيانات المؤهل، خطوة المراجعة والإصدار.

## 20. قاعدة البيانات والجداول

الجداول الرئيسية:

| الجدول | الغرض |
|---|---|
| `users` | حسابات الطلاب والموظفين والمديرين |
| `certificates` | سجلات الشهادات وبياناتها وملفاتها وحالاتها |
| `certificate_events` | سجل أحداث الإصدار والربط والتوثيق والمحاولات |

الجداول المساندة لإطار Laravel:

| الجدول | الغرض |
|---|---|
| `password_reset_tokens` | رموز استعادة كلمات المرور |
| `sessions` | تخزين الجلسات عند استخدام محرك database |
| `cache` و`cache_locks` | التخزين المؤقت والأقفال |
| `jobs` و`job_batches` و`failed_jobs` | مهام Laravel وفشلها |
| `migrations` | تتبع عمليات Migration المنفذة |

الملف المكتمل لمخطط الجداول:

- [مخطط-قاعدة-البيانات-ERD.drawio](./مخطط-قاعدة-البيانات-ERD.drawio)
- [مخطط-ERD-المفاهيمي.drawio](./مخطط-ERD-المفاهيمي.drawio)
- [مخطط-ERD-المنطقي.drawio](./مخطط-ERD-المنطقي.drawio)

## 21. الأمان والتحكم في الوصول

- كلمات المرور تمر عبر الحقل المشفّر في `User` ويخزن Laravel قيمة مشفرة.
- جلسات تسجيل الدخول تُجدد عند نجاح الدخول.
- عمليات POST المحمية تستخدم توكن CSRF.
- إنشاء الطالب وإصدار الشهادة مقصور على أدوار موظف التسجيل والمدير.
- بوابة الطالب مقصورة على دور الطالب.
- صاحب الشهادة والموظفون المخولون فقط يمكنهم عرض أو تنزيل ملف الشهادة الخاص.
- صفحة التحقق العامة لا تكشف هوية الطالب في القالب العام.
- ملفات PDF محفوظة في قرص خاص وليس في مجلد public.
- بوابة Fabric لا تتصل مباشرةً من Laravel بالشبكة؛ التواصل يحدث عبر HTTP مع بوابة داخلية.
- لا يُستخدم رمز Fabric إلا عند نجاح تحقق الرد ومعرف المعاملة والبصمة.

ملفات الأمان والصلاحيات:

- [app/Providers/AppServiceProvider.php](./app/Providers/AppServiceProvider.php)
- [routes/web.php](./routes/web.php)
- [app/Http/Controllers/CertificateController.php](./app/Http/Controllers/CertificateController.php)
- [config/filesystems.php](./config/filesystems.php)

## 22. حالة الشهادات

الحالات المستخدمة حاليًا:

- `pending_verification`: الشهادة أُصدر ملفها ولم تثبت عبر Fabric بنجاح.
- `verified`: البوابة أعادت توثيقًا مطابقًا وحُفظ معرّف المعاملة.
- `revoked`: حالة تظهر في منطق التحقق العام إذا وجد سجل بهذه الحالة.

لا توجد واجهة كاملة لإلغاء الشهادات في المشروع الحالي، لذلك يعد إدراج `revoked` كحالة يمكن التعرف عليها في التحقق العام دون افتراض وجود آلية إلغاء كاملة.

## 23. كيف يعمل إصدار شهادة خطوة بخطوة

```text
موظف التسجيل يسجل الدخول
        ↓
يفتح /certificates/create
        ↓
يتحكم CertificateController.create بقائمة المستخدمين دورهم student
        ↓
يختار الموظف الطالب
        ↓
يلف Alpine.js حقول الطالب تلقائيًا
        ↓
الموظف يدخل بيانات المؤهل والملف الاختياري
        ↓
CertificateController.store يتحقق من المدخلات
        ↓
إنشاء Certificate بحالة pending_verification
        ↓
CertificateDocumentService.generate ينشئ PDF وQR
        ↓
Laravel يحسب SHA-256 ويحدث السجل
        ↓
يسجل حدث issued
        ↓
LocalEvmCertificateAnchor.anchor يحاول التوثيق عبر البوابة
        ↓
نجاح مطابق: verified + transaction_id
أو فشل: pending_verification + anchoring_pending
        ↓
إعادة توجيه المستخدم إلى صفحة تفاصيل الشهادة
```

## 24. كيف يعمل التحقق العام

```text
زائر يفتح /verify أو مسار QR
        ↓
يدخل رقم الشهادة
        ↓
VerificationController.show يبحث في certificates
        ↓
لا يوجد السجل؟ = not-found
الحالة revoked؟ = revoked
الحالة verified؟ = مقارنة SHA-256 للملف
حالة أخرى؟ = pending
        ↓
البصمة تطابق؟ = valid
الملف غائب أو البصمة تختلف؟ = integrity-error
```

## 25. الاختبارات

ملفات الاختبار:

- [tests/Feature/AuthenticationTest.php](./tests/Feature/AuthenticationTest.php)
- [tests/Feature/CertificateIssuanceTest.php](./tests/Feature/CertificateIssuanceTest.php)
- [tests/Feature/VerificationTest.php](./tests/Feature/VerificationTest.php)
- [tests/Feature/ExampleTest.php](./tests/Feature/ExampleTest.php)
- [tests/Unit/ExampleTest.php](./tests/Unit/ExampleTest.php)
- [tests/TestCase.php](./tests/TestCase.php)

تغطي الاختبارات أهم السلوكيات:

- تسجيل الطالب والدخول والخروج.
- منع الطالب من الوصول إلى وظائف الموظف.
- تسجيل طالب بواسطة موظف وربط شهادة موجودة.
- اختيار طالب عند إصدار شهادة.
- إنشاء PDF وربطه بحساب الطالب.
- منع الطالب من رؤية شهادة طالب آخر.
- عدم التحقق عند رد Fabric غير المطابق.
- التحقق الناجح عند تطابق المعاملة والبصمة.
- البحث العام عن الشهادات المعروفة وغير المعروفة.

تشغيل الاختبارات:

```powershell
php artisan test
```

تشغيل الواجهة:

```powershell
npm install
npm run dev
```

بناء الواجهة للإنتاج:

```powershell
npm run build
```

## 26. تشغيل المشروع

المتطلبات الأساسية:

- PHP 8.2 أو أحدث.
- Composer.
- Node.js وnpm.
- SQLite.

التشغيل المحلي:

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm run build
php artisan serve
```

يفتح التطبيق افتراضيًا على عنوان مثل `http://127.0.0.1:8000`.

## 27. البيانات التجريبية

ملفات البذر:

- [database/seeders/DatabaseSeeder.php](./database/seeders/DatabaseSeeder.php)
- [database/seeders/DemoAccountsSeeder.php](./database/seeders/DemoAccountsSeeder.php)
- [database/seeders/RegistrarUserSeeder.php](./database/seeders/RegistrarUserSeeder.php)

تنشئ البذور حسابات تجريبية للطالب والموظف والمدير وثلاث شهادات نموذجية. الشهادات التجريبية تبقى بانتظار التوثيق ولا تُعلن موثقة بمجرد البذر.

بيانات التشغيل موثقة في [README.md](./README.md)، ويجب عدم استخدامها في بيئة إنتاجية منشورة.

## 28. ملخص بسيط للعملية الكاملة

المستخدم يدخل النظام ويُعرَّف دوره.

- الطالب ينشئ حسابًا أو يسجل الدخول ويشاهد شهاداته.
- موظف التسجيل ينشئ الطلاب ويصدر الشهادات ويعيد محاولة التوثيق.
- المدير يمكنه الوصول إلى وظائف موظف الإصدار.
- زائر التحقق يبحث برقم الشهادة ولا يحتاج حسابًا.

الملف يمسك المراحل الأساسية من قاعدة البيانات إلى ملف PDF إلى بوابة التوثيق إلى صفحة التحقق العام.
