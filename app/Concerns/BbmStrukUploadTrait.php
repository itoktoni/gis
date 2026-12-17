<?php

namespace App\Concerns;

use App\Http\Requests\GeneralRequest;
use Illuminate\Validation\ValidationException;

/** Upload/replace/hapus struk BBM (bisa di-capture dari kamera via web). */
trait BbmStrukUploadTrait
{
    private function handleStruk(GeneralRequest $request, ?string $existing): ?string
    {
        if ($request->hasFile('struk')) {
            try {
                $file = $request->file('struk');
                $isPdf = strtolower($file->getClientOriginalExtension()) === 'pdf'
                    || $file->getMimeType() === 'application/pdf';
                $path = $isPdf
                    ? uploadDocument($file, 'bbm-struk', ['max_size' => 2048])
                    : uploadFile($file, 'bbm-struk', ['max_size' => 2048]);
                $this->deleteStrukFile($existing);

                return $path;
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['struk' => $e->getMessage()]);
            }
        }

        if ($request->boolean('remove_struk')) {
            $this->deleteStrukFile($existing);

            return null;
        }

        return $existing;
    }

    private function deleteStrukFile(?string $path): void
    {
        if (empty($path)) {
            return;
        }
        $file = storage_path('app/public/'.$path);
        if (file_exists($file)) {
            unlink($file);
        }
    }
}
