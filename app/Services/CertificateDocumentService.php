<?php

namespace App\Services;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Storage;

class CertificateDocumentService
{
    /**
     * ينشئ رمز QR يشير إلى صفحة التحقق العامة للشهادة.
     */
    public function verificationQr(Certificate $certificate): string
    {
        $qrCode = new QrCode(
            route('verify.show', ['code' => $certificate->certificate_number]),
            new Encoding('UTF-8'),
            ErrorCorrectionLevel::Medium,
            240,
            8,
        );

        return (new SvgWriter())->write($qrCode, options: [
            SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
        ])->getString();
    }

    /**
     * يولّد ملف PDF ويحفظه على القرص المحلي.
     */
    public function generate(Certificate $certificate): string
    {
        $pdf = Pdf::loadView('certificates.pdf', [
            'certificate' => $certificate,
            'qrSvg' => $this->verificationQr($certificate),
        ])->setPaper('a4', 'landscape');

        $contents = $pdf->output();
        /** مسار الملف الناتج المحفوظ داخل التخزين المحلي. */
        $path = 'certificates/issued/'.$certificate->certificate_number.'.pdf';
        Storage::disk('local')->put($path, $contents);

        return $path;
    }
}