<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\CertificateAccessEvent;
use App\Models\CertificatePaymentAttempt;
use App\Models\CertificatePaymentRecord;
use App\Models\UniversityPaymentSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CertificatePaymentController extends Controller
{
    public function ensureRecord(Certificate $certificate): CertificatePaymentRecord
    {
        if ($certificate->paymentRecord) {
            return $certificate->paymentRecord;
        }

        $settings = $this->settings();

        return CertificatePaymentRecord::create([
            'certificate_id' => $certificate->id,
            'fee_amount' => $settings->default_certificate_fee,
            'paid_amount' => 0,
            'required_percentage' => $settings->required_percentage,
            'status' => 'pending',
        ]);
    }

    public function settings(): UniversityPaymentSetting
    {
        return UniversityPaymentSetting::query()->firstOrCreate([], [
            'default_certificate_fee' => 1000,
            'required_percentage' => 70,
            'manual_unlock_enabled' => true,
        ]);
    }

    public function settingsPage(): View
    {
        return view('payments.settings', [
            'settings' => $this->settings(),
            'paymentRecords' => CertificatePaymentRecord::query()
                ->with(['certificate', 'manualUnlockedBy'])
                ->latest()
                ->limit(100)
                ->get(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'default_certificate_fee' => ['required', 'numeric', 'min:1'],
            'required_percentage' => ['required', 'integer', 'between:1,100'],
            'manual_unlock_enabled' => ['nullable', 'boolean'],
        ]);

        $settings = $this->settings();
        $settings->update([
            'default_certificate_fee' => $data['default_certificate_fee'],
            'required_percentage' => $data['required_percentage'],
            'manual_unlock_enabled' => $request->boolean('manual_unlock_enabled'),
        ]);

        CertificatePaymentRecord::query()
            ->whereNotIn('status', ['manual_unlocked', 'paid', 'waived'])
            ->update(['required_percentage' => $data['required_percentage']]);

        return back()->with('status', 'تم تحديث إعدادات رسوم الشهادات.');
    }

    public function pay(Request $request, string $certificate): RedirectResponse
    {
        $certificate = Certificate::where('certificate_number', $certificate)->firstOrFail();
        abort_unless(
            $request->user()->role === 'student'
                && (int) $certificate->user_id === (int) $request->user()->getKey(),
            403
        );

        $data = $request->validate([
            'provider' => ['required', Rule::in(['jeeb', 'haseeb', 'card', 'bank'])],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $record = $this->ensureRecord($certificate);
        $remaining = max(0, (float) $record->fee_amount - (float) $record->paid_amount);
        abort_if($record->isUnlocked(), 422);
        $amount = min((float) $data['amount'], $remaining);

        DB::transaction(function () use ($record, $request, $certificate, $data, $amount) {
            $attempt = CertificatePaymentAttempt::create([
                'certificate_payment_record_id' => $record->id,
                'user_id' => $request->user()->id,
                'amount' => $amount,
                'provider' => $data['provider'],
                'status' => 'succeeded',
                'reference' => 'SIM-' . Str::upper(Str::random(12)),
                'details' => [
                    'mode' => 'wallet-entry',
                    'provider_label' => match ($data['provider']) {
                        'jeeb' => 'محفظة جيب',
                        'haseeb' => 'محفظة حاسبي كريمي',
                        'card' => 'بطاقة دفع',
                        'bank' => 'تحويل مصرفي',
                    },
                    'certificate_number' => $certificate->certificate_number,
                ],
            ]);

            $paidAmount = (float) $record->paid_amount + $amount;
            $requiredAmount = ((float) $record->fee_amount * $record->required_percentage) / 100;
            $record->update([
                'paid_amount' => $paidAmount,
                'status' => $paidAmount + 0.001 >= (float) $record->fee_amount
                    ? 'paid'
                    : ($paidAmount + 0.001 >= $requiredAmount ? 'threshold_met' : 'partially_paid'),
            ]);

            $certificate->accessEvents()->create([
                'user_id' => $request->user()->id,
                'event' => 'payment_succeeded',
                'details' => [
                    'amount' => $amount,
                    'provider' => $attempt->provider,
                    'reference' => $attempt->reference,
                ],
            ]);
        });

        $record->refresh();

        return back()->with(
            'status',
            $record->isUnlocked()
                ? 'تم تسجيل الدفع، وأصبح عرض الشهادة وتنزيلها متاحين.'
                : 'تم تسجيل دفعة جزئية، لم يتم بلوغ نسبة التحرير بعد.'
        );
    }

    public function manualUnlock(Request $request, string $certificate): RedirectResponse
    {
        $certificate = Certificate::where('certificate_number', $certificate)->firstOrFail();
        abort_unless($request->user()->can('issue-certificates'), 403);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $settings = $this->settings();
        abort_unless($settings->manual_unlock_enabled, 422);

        $record = $this->ensureRecord($certificate);
        $record->update([
            'status' => 'manual_unlocked',
            'manual_unlocked_by' => $request->user()->id,
            'manual_unlocked_at' => now(),
            'manual_unlock_reason' => $data['reason'],
        ]);

        $certificate->accessEvents()->create([
            'user_id' => $request->user()->id,
            'event' => 'manual_unlock',
            'details' => [
                'reason' => $data['reason'],
                'unlocked_by' => $request->user()->name,
            ],
        ]);

        return back()->with('status', 'تم فتح الشهادة يدويًا من لوحة الجامعة.');
    }

    public function revokeManualUnlock(Request $request, string $certificate): RedirectResponse
    {
        $certificate = Certificate::where('certificate_number', $certificate)->firstOrFail();
        abort_unless($request->user()->can('issue-certificates'), 403);

        $record = $this->ensureRecord($certificate);
        $record->update([
            'status' => (float) $record->paid_amount >=
                ((float) $record->fee_amount * $record->required_percentage) / 100
                    ? 'threshold_met'
                    : 'pending',
            'manual_unlocked_by' => null,
            'manual_unlocked_at' => null,
            'manual_unlock_reason' => null,
        ]);

        $certificate->accessEvents()->create([
            'user_id' => $request->user()->id,
            'event' => 'manual_unlock_revoked',
            'details' => ['revoked_by' => $request->user()->name],
        ]);

        return back()->with('status', 'تم إلغاء الفتح اليدوي؛ ستعاد قاعدة النسبة والدفع.');
    }

    public function recordViewAttempt(Certificate $certificate, ?int $userId, string $event): void
    {
        CertificateAccessEvent::create([
            'certificate_id' => $certificate->id,
            'user_id' => $userId,
            'event' => $event,
            'details' => [
                'attempted_at' => now()->toIso8601String(),
                'recorded_as_new_certificate_charge' => true,
            ],
        ]);
    }
}
