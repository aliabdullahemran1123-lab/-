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
        // حصر الحسابات والبيانات التجريبية ببيئة التطوير المحلية.
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo accounts can only be seeded in the local environment.');
        }

        // تجهيز حسابي الإدارة والتسجيل اللذين يرتبط بهما إصدار الشهادات.
        $admin = User::updateOrCreate(
            ['email' => 'admin@verixa.test'],
            [
                'name' => 'مدير النظام التجريبي',
                'password' => 'AdminDemo2026!',
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'registrar@verixa.test'],
            [
                'name' => 'موظف التسجيل التجريبي',
                'password' => 'UniversityDemo2026!',
                'role' => 'registrar',
            ]
        );

        // عينات طلاب وبيانات أكاديمية لتجربة دورة إصدار الشهادة.
        $students = [
            [
                'name' => 'أحمد محمد علي',
                'student_number' => '2022-10001',
                'enrollment_year' => 2022,
                'email' => 'student@verixa.test',
                'password' => 'StudentDemo2026!',
                'degree' => 'بكالوريوس',
                'faculty' => 'كلية العلوم الإدارية والإنسانية',
                'major' => 'نظم معلومات إدارية',
                'gpa' => '3.75',
                'graduation_date' => '2026-06-15',
                'honors' => 'ممتاز',
            ],
            [
                'name' => 'سارة خالد عبدالله',
                'student_number' => '2021-10002',
                'enrollment_year' => 2021,
                'email' => 'student2@verixa.test',
                'password' => 'StudentDemo2026!',
                'degree' => 'بكالوريوس',
                'faculty' => 'كلية الحاسوب وتقنية المعلومات',
                'major' => 'تقنية المعلومات',
                'gpa' => '3.42',
                'graduation_date' => '2026-07-01',
                'honors' => 'جيد جدًا',
            ],
            [
                'name' => 'مريم صالح أحمد',
                'student_number' => '2020-10003',
                'enrollment_year' => 2020,
                'email' => 'student3@verixa.test',
                'password' => 'StudentDemo2026!',
                'degree' => 'بكالوريوس',
                'faculty' => 'كلية العلوم الإدارية والإنسانية',
                'major' => 'إدارة أعمال',
                'gpa' => '3.10',
                'graduation_date' => '2026-08-10',
                'honors' => 'جيد',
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
                    'password' => $data['password'],
                    'role' => 'student',
                ]
            );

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
                    'fabric_transaction_id' => null,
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
                    'details' => ['status' => 'pending_verification', 'source' => 'demo_seed'],
                ]
            );
        }
    }
}
