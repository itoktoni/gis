<?php

namespace App\Http\Controllers;

use App\Concerns\BbmStrukUploadTrait;
use App\Concerns\ControllerTrait;
use App\Enums\Bbm\BbmVerifikasiStatusEnum;
use App\Http\Requests\GeneralRequest;
use App\Models\BbmKendaraan;
use App\Models\BbmPengambilan;
use App\Models\Signature;
use App\Models\SignatureString;
use App\Models\User;
use App\Services\CryptoService;
use App\Services\FileSigningService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/** Verifikasi struk BBM oleh SDM + bukti PDF bertanda tangan digital. */
class BbmVerifikasiController extends Controller
{
    use BbmStrukUploadTrait, ControllerTrait;

    public function __construct(BbmPengambilan $model)
    {
        $this->model = $model::getModel();
        $this->relationFilters = [
            'bbm_pengambilan_kendaraan_id' => ['hasKendaraan', ['bbm_kendaraan_plat', 'bbm_kendaraan_nama']],
            'bbm_pengambilan_user_id' => ['hasUser', ['name']],
        ];
    }

    public function getVerify(GeneralRequest $request, $id)
    {
        $record = $this->baseQuery()->findOrFail($id);

        return $this->views($this->template(), array_merge($this->share(), [
            'record' => $record,
        ]));
    }

    public function postVerify(GeneralRequest $request, $id)
    {
        $record = $this->model->findOrFail($id);
        $data = $request->validate([
            'bbm_pengambilan_tanggal' => 'required|date',
            'bbm_pengambilan_liter' => 'required|numeric|min:0.01',
            'bbm_pengambilan_status' => 'required|string|in:'.implode(',', BbmVerifikasiStatusEnum::getValues()),
            'bbm_pengambilan_struk_diterima' => 'nullable|boolean',
            'bbm_pengambilan_catatan' => 'nullable|string|max:2000',
        ]);

        $struk = $this->handleStruk($request, $record->bbm_pengambilan_struk);
        if ($struk !== $record->bbm_pengambilan_struk) {
            $data['bbm_pengambilan_struk'] = $struk;
        }
        $data['bbm_pengambilan_verified_by'] = auth()->id();
        $data['bbm_pengambilan_verified_at'] = now();

        $data['bbm_pengambilan_struk_diterima'] = $request->boolean('bbm_pengambilan_struk_diterima');
        $record->update($data);
        $record->refresh();

        if ($record->bbm_pengambilan_status === BbmVerifikasiStatusEnum::DIVERIFIKASI) {
            $this->generateSignedBukti($record);
        } else {
            $this->clearBukti($record);
        }

        return $this->response($this->payload(TOAST_SUCCESS, $record->fresh()));
    }

    public function getExportPdf(GeneralRequest $request, $id)
    {
        $record = $this->model->findOrFail($id);
        abort_unless($record->bbm_pengambilan_status === BbmVerifikasiStatusEnum::DIVERIFIKASI
            && $record->bbm_pengambilan_bukti_pdf, 404, 'Bukti PDF belum tersedia. Verifikasi struk terlebih dahulu.');

        $path = storage_path('app/public/'.$record->bbm_pengambilan_bukti_pdf);
        abort_unless(file_exists($path), 404, 'File bukti tidak ditemukan.');

        return response()->download($path, 'bukti-bbm-'.$record->bbm_pengambilan_id.'.pdf');
    }

    protected function share($data = [])
    {
        Carbon::setLocale('id');
        $bulanOptions = [];
        for ($i = 0; $i < 12; $i++) {
            $d = now()->startOfMonth()->subMonths($i);
            $bulanOptions[$d->format('Y-m')] = $d->translatedFormat('F Y');
        }

        return array_merge([
            'model' => $this->model,
            'statusOptions' => BbmVerifikasiStatusEnum::getOptions(),
            'userOptions' => User::orderBy('name')->pluck('name', 'id')->all(),
            'kendaraanOptions' => BbmKendaraan::orderBy('bbm_kendaraan_plat')->pluck('bbm_kendaraan_plat', 'bbm_kendaraan_id')->all(),
            'bulanOptions' => $bulanOptions,
        ], $data);
    }

    protected function baseQuery()
    {
        return $this->model->query()->with(['hasKendaraan', 'hasUser', 'hasVerifier']);
    }

    protected function getData()
    {
        $query = $this->applyFilters($this->baseQuery());

        if ($bulan = request('bulan')) {
            $query->bulan($bulan);
        }
        if ($status = request('status')) {
            $query->where('bbm_pengambilan_status', $status);
        }

        $query->orderBy('bbm_pengambilan_status')
            ->orderByDesc('bbm_pengambilan_tanggal')
            ->orderByDesc('bbm_pengambilan_id');

        return $query;
    }

    /** Buat bukti PDF: QR dari tanda tangan digital + tanda tangan digital PDF + kolom tanda tangan basah. */
    private function generateSignedBukti(BbmPengambilan $record): void
    {
        $user = auth()->user();
        $this->clearBukti($record, false);

        $signing = app(FileSigningService::class);
        if (! $user->activeCryptoKey) {
            app(CryptoService::class)->generateKeyPairForUser($user);
            $user->refresh();
        }

        $ringkasan = 'BUKTI-BBM|'.$record->bbm_pengambilan_id.'|'
            .$record->bbm_pengambilan_tanggal->toDateString().'|'
            .$record->bbm_pengambilan_liter.'|'.$user->id;
        $label = 'Bukti BBM #'.$record->bbm_pengambilan_id;

        // 1) Tanda tangan digital ringkasan → QR untuk pengecekan keaslian.
        $stringResult = $signing->signString($user, $ringkasan, $label, null);
        $qrSignature = Signature::create([
            'user_id' => $user->id,
            'crypto_key_id' => $user->activeCryptoKey->id,
            'type' => 'string',
            'label' => $label,
            'content_hash' => $stringResult['content_hash'],
            'embedded_signature' => $stringResult['embedded_signature'],
        ]);
        SignatureString::create(['signature_id' => $qrSignature->id, 'original_string' => $ringkasan]);

        $qrService = app(QrCodeService::class);
        $qrBase64 = base64_encode($qrService->generatePng($qrService->validateUrl($qrSignature->id)));

        // 2) Render PDF (memuat QR + kolom tanda tangan basah).
        $pdf = Pdf::setOptions([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => false,
            'dpi' => 96,
            'chroot' => [public_path(), storage_path('app/public')],
            'tempDir' => storage_path('app/dompdf-tmp'),
        ])->loadView('pages.bbmverifikasi.pdf', [
            'record' => $record,
            'verifier' => $user,
            'qrBase64' => $qrBase64,
            'validateUrl' => $qrService->validateUrl($qrSignature->id),
        ])->setPaper('A4', 'portrait');

        // 3) Tanda tangani PDF-nya, lalu simpan hasil final.
        $tmp = tempnam(sys_get_temp_dir(), 'bbm').'.pdf';
        file_put_contents($tmp, $pdf->output());
        $uploaded = new UploadedFile($tmp, 'bukti-bbm-'.$record->bbm_pengambilan_id.'.pdf', 'application/pdf', null, true);
        $pdfResult = $signing->signFile($uploaded, $user, $label, null);
        @unlink($tmp);

        $pdfSignature = Signature::create([
            'user_id' => $user->id,
            'crypto_key_id' => $user->activeCryptoKey->id,
            'type' => 'pdf',
            'label' => $label,
            'original_filename' => 'bukti-bbm-'.$record->bbm_pengambilan_id.'.pdf',
            'content_hash' => $pdfResult['content_hash'],
            'embedded_signature' => $pdfResult['embedded_signature'],
        ]);

        $path = 'bbm-bukti/bukti-bbm-'.$record->bbm_pengambilan_id.'.pdf';
        Storage::disk('public')->put($path, $pdfResult['bytes']);

        $record->update([
            'bbm_pengambilan_bukti_pdf' => $path,
            'bbm_pengambilan_signature_id' => $pdfSignature->id,
            'bbm_pengambilan_qr_signature_id' => $qrSignature->id,
        ]);
    }

    /** Cabut tanda tangan lama & hapus PDF lama saat data diverifikasi ulang/ditolak. */
    private function clearBukti(BbmPengambilan $record, bool $update = true): void
    {
        $ids = array_filter([$record->bbm_pengambilan_signature_id, $record->bbm_pengambilan_qr_signature_id]);
        if ($ids !== []) {
            Signature::whereIn('id', $ids)->update(['status' => 'revoked']);
        }
        if ($record->bbm_pengambilan_bukti_pdf) {
            Storage::disk('public')->delete($record->bbm_pengambilan_bukti_pdf);
        }
        if ($update) {
            $record->update([
                'bbm_pengambilan_bukti_pdf' => null,
                'bbm_pengambilan_signature_id' => null,
                'bbm_pengambilan_qr_signature_id' => null,
            ]);
        }
    }
}
