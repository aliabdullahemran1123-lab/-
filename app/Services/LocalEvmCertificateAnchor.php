<?php

namespace App\Services;

use App\Models\Certificate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class LocalEvmCertificateAnchor
{
    /**
     * يرسل رقم الشهادة وبصمتها إلى بوابة EVM المحلية ويعتمدها بعد تأكيد المعاملة.
     */
    public function anchor(Certificate $certificate, int $actorId): bool
    {
        $endpoint = config('services.evm.endpoint');
        $token = config('services.evm.token');

        if (! is_string($endpoint) || $endpoint === '' || ! is_string($token) || $token === '') {
            return false;
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->timeout(config('services.evm.timeout', 8))
                ->post(rtrim($endpoint, '/').'/certificates', [
                    'certificate_number' => $certificate->certificate_number,
                    'file_hash' => $certificate->file_hash,
                ]);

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

            $details = ['transaction_id' => $transactionId];
            foreach (['network', 'chain_id', 'block_number', 'contract_address', 'anchored_at'] as $key) {
                $value = $response->json($key);
                if (is_string($value) || is_int($value)) {
                    $details[$key] = $value;
                }
            }

            $certificate->update([
                'status' => 'verified',
                'blockchain_transaction_id' => $transactionId,
            ]);
            $certificate->events()->create([
                'actor_id' => $actorId,
                'event' => 'anchored_to_local_evm',
                'details' => $details,
            ]);

            return true;
        } catch (Throwable $exception) {
            Log::warning('Local EVM certificate anchoring failed.', [
                'certificate_id' => $certificate->id,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }
}
