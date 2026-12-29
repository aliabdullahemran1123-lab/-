<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\User;
use App\Services\CertificateDocumentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoAccountsSeeder extends Seeder
{
    public function run(CertificateDocumentService $documents): void
    {
        // حصر حسابات البيانات المعروضة ببيئة التطوير المحلية.
        if (! app()->environment('local')
            && (! app()->environment('production') || ! config('app.seed_demo_data'))) {
            throw new RuntimeException('Demo accounts require local environment or explicit production opt-in.');
        }

        // عادل الحاج هو حساب إدارة النظام والتسجيل الافتراضي.
        $admin = User::updateOrCreate(
            ['email' => 'registrar@verixa.test'],
            [
                'name' => 'عادل الحاج',
                'password' => 'University2026!',
                'role' => 'admin',
            ]
        );
        User::updateOrCreate(
            ['email' => 'admin@verixa.test'],
            [
                'name' => 'مدير النظام السابق',
                'password' => 'Admin2026!',
                'role' => 'registrar',
                'staff_permissions' => [],
                'is_active' => false,
            ]
        );

        // عينات طلاب وبيانات أكاديمية مطابقة لواجهات VERIXA المعروضة.
        $students = [
            [
                'name' => 'نورة عبدالسلام',
                'student_number' => '2021-10428',
                'enrollment_year' => 2021,
                'email' => 'noura@msu.edu.ye',
                'password' => '2021-10428',
                'degree' => 'بكالوريوس',
                'faculty' => 'كلية الحاسوب وتقنية المعلومات',
                'major' => 'علوم الحاسوب',
                'gpa' => '3.82',
                'graduation_date' => '2026-10-28',
                'honors' => 'ممتاز',
            ],
            [
                'name' => 'عمر يحيى',
                'student_number' => '2020-08731',
                'enrollment_year' => 2020,
                'email' => 'omar@msu.edu.ye',
                'password' => '2020-08731',
                'degree' => 'بكالوريوس',
                'faculty' => 'كلية العلوم الإدارية',
                'major' => 'إدارة الأعمال',
                'gpa' => '3.40',
                'graduation_date' => '2026-10-16',
                'honors' => 'جيد جدًا',
            ],
            [
                'name' => 'سارة محمد',
                'student_number' => '2022-11506',
                'enrollment_year' => 2022,
                'email' => 'sara@msu.edu.ye',
                'password' => '2022-11506',
                'degree' => 'ماجستير',
                'faculty' => 'كلية الحاسوب وتقنية المعلومات',
                'major' => 'الأمن السيبراني',
                'gpa' => '3.95',
                'graduation_date' => '2026-11-12',
                'honors' => 'ممتاز',
            ],
            [
                'name' => 'أبرار محمد يحيى البرطي',
                'student_number' => '2026-10429',
                'enrollment_year' => 2026,
                'email' => 'abrar@msu.edu.ye',
                'password' => '2026-10429',
                'degree' => null,
            ],
            [
                'name' => 'أمة العزيز رشاد اليوسفي',
                'student_number' => '2026-10430',
                'enrollment_year' => 2026,
                'email' => 'umati@msu.edu.ye',
                'password' => '2026-10430',
                'degree' => null,
            ],
            [
                'name' => 'زولاء محمد منصور الصراري',
                'student_number' => '2026-10431',
                'enrollment_year' => 2026,
                'email' => 'zulah@msu.edu.ye',
                'password' => '2026-10431',
                'degree' => null,
            ],
            [
                'name' => 'مرام عبدالله مكرد القباطي',
                'student_number' => '2026-10432',
                'enrollment_year' => 2026,
                'email' => 'maram@msu.edu.ye',
                'password' => '2026-10432',
                'degree' => null,
            ],
        ];

        foreach ($students as $index => $data) {
            // مزامنة حساب الطالب، ثم إنشاء الشهادة وربطها بالطالب والمسؤول.
            $student = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'student_number' => $data['student_number'],
                    'enrollment_year' => $data['enrollment_year'],
                    'password' => $data['student_number'],
                    'role' => 'student',
                ]
            );

            if (! $data['degree']) {
                continue;
            }

            $certificateNumber = 'VX-2026-DEMO'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
            $certificate = Certificate::updateOrCreate(
                ['certificate_number' => $certificateNumber],
                [
                    'user_id' => $student->id,
                    'issued_by' => $admin->id,
                    'student_name' => $student->name,
                    'student_number' => $student->student_number,
                    'student_email' => $student->email,
                    'degree' => $data['degree'],
                    'faculty' => $data['faculty'],
                    'major' => $data['major'],
                    'gpa' => $data['gpa'],
                    'graduation_date' => $data['graduation_date'],
                    'honors' => $data['honors'],
                    'file_path' => 'certificates/issued/'.$certificateNumber.'.pdf',
                    'source_file_path' => null,
                    'file_hash' => str_repeat('0', 64),
                    'status' => 'pending_verification',
                    'blockchain_transaction_id' => null,
                    'issued_at' => $data['graduation_date'],
                ]
            );

            // توليد ملف الشهادة محليًا وحفظ بصمته للتحقق من سلامته.
            $path = $documents->generate($certificate);
            if (! Storage::disk('local')->exists($path)) {
                throw new RuntimeException("Failed to generate demo certificate PDF: {$certificateNumber}");
            }

            $hash = hash_file('sha256', Storage::disk('local')->path($path));
            if (! is_string($hash)) {
                throw new RuntimeException("Failed to calculate demo certificate hash: {$certificateNumber}");
            }

            $certificate->update([
                'file_path' => $path,
                'file_hash' => $hash,
            ]);

            $certificate->events()->firstOrCreate(
                // تسجيل الإصدار مرة واحدة لتفادي تكرار الحدث عند إعادة البذر.
                ['event' => 'issued'],
                [
                    'actor_id' => $admin->id,
                    'details' => ['status' => 'pending_verification', 'source' => 'ui_seed'],
                ]
            );
        }
    }
}
