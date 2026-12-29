<?php

namespace App\Services;

use App\Models\Certificate;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Mpdf\WatermarkText;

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

        return (new SvgWriter)->write($qrCode, options: [
            SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
        ])->getString();
    }

    /**
     * يولّد ملف PDF ويحفظه على القرص المحلي.
     */
    public function generate(Certificate $certificate): string
    {
        $tempDirectory = storage_path('app/private/mpdf');
        if (! is_dir($tempDirectory)) {
            mkdir($tempDirectory, 0755, true);
        }

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'orientation' => 'L',
            'default_font' => 'dejavusans',
            'tempDir' => $tempDirectory,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'useAdobeCJK' => false,
            'autoArabic' => true,
            'watermarkImgBehind' => true,
        ]);
        $pdf->SetWatermarkImage(public_path('images/ums-university-crest-watermark.png'), 0.07, [100, 140], 'F');
        $pdf->showWatermarkImage = true;
        $pdf->SetWatermarkText(new WatermarkText('جامعة العلوم الحديثة', 28, 0, '#b68a2f', 0.08, 'dejavusans'));
        $pdf->showWatermarkText = true;

        $html = view('certificates.pdf', [
            'certificate' => $certificate,
            'qrSvg' => $this->verificationQr($certificate),
        ])->render();

        $pdf->SetDirectionality('rtl');
        $pdf->WriteHTML($html);
        $contents = $pdf->Output('', 'S');
        /** مسار الملف الناتج المحفوظ داخل التخزين المحلي. */
        $path = 'certificates/issued/'.$certificate->certificate_number.'.pdf';
        Storage::disk('local')->put($path, $contents);

        return $path;
    }
}
