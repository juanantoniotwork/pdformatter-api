<?php

namespace App\Traits;

use App\Models\Fichero;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

trait HasFicheros
{
    public function storePdf(UploadedFile $file): Fichero
    {
        $year  = now()->format('Y');
        $month = now()->format('m');

        $sanitized = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName());
        $filename  = time() . '_' . $sanitized;
        $directory = "private/pedidos/{$year}/{$month}";

        $path = $file->storeAs($directory, $filename, 'local');

        return Fichero::create([
            'nombre_original' => $file->getClientOriginalName(),
            'ruta'            => $path,
            'mime_type'       => $file->getMimeType(),
            'tamanyo'         => $file->getSize(),
        ]);
    }
}
