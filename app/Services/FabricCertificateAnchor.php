<?php

namespace App\Services;

use App\Models\Certificate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FabricCertificateAnchor
{
    /**
     * يرسل بيانات الشهادة إلى Fabric ويحدّث حالتها عند تأكيد التسجيل.
     *
     * @param  Certificate  $certificate  الشهادة المراد توثيقها
     * @param  int  $actorId  معرّف المستخدم الذي بدأ التوثيق
     * @return bool نجاح التوثيق على الشبكة
     */
    public function anchor(Certificate $certificate, int $actorId): bool
    {
        /** إعدادات الاتصال بخدمة Fabric. */
        $endpoint = config('services.fabric.endpoint');
        $token = config('services.fabric.token');

        if (! is_string($endpoint) || $endpoint === '' || ! is_string($token) || $token === '') {
            return false;
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->timeout(config('services.fabric.timeout', 8))
                ->post(rtrim($endpoint, '/').'/certificates', [
                    'certificate_number' => $certificate->certificate_number,
                    'file_hash' => $certificate->file_hash,
                    'degree' => $certificate->degree,
                    'faculty' => $certificate->faculty,
                    'major' => $certificate->major,
                    'graduation_date' => $certificate->graduation_date->toDateString(),
                ]);

            /** لا يُعتمد الرد إلا إذا أكد حالة الالتزام وطابق بيانات الشهادة. */
            $transactionId = $response->json('transaction_id');
            $committed = $response->successful()
                && $response->json('status') === 'committed'
                && $response->json('certificate_number') === $certificate->certificate_number
                && hash_equals($certificate->file_hash, (string) $response->json('file_hash'))
                && is_string($transactionId)
                && $transactionId !== '';

            if (! $committed) {
                return false;
            }

            $certificate->update([
                'status' => 'verified',
                'fabric_transaction_id' => $transactionId,
            ]);
            $certificate->events()->create([
                'actor_id' => $actorId,
                'event' => 'anchored_to_fabric',
                'details' => ['transaction_id' => $transactionId],
            ]);

            return true;
        } catch (Throwable $exception) {
            Log::warning('Fabric certificate anchoring failed.', [
                'certificate_id' => $certificate->id,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }
}