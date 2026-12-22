<?php

namespace App\Http\Controllers;

use App\Models\Actuacion;
use App\Models\BandSetting;
use App\Models\Paymentresume;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PDF;

class PDFController extends Controller
{
    public function generatePDF(int|string $actuacionId): Response
    {
        // Obtener la actuación y la lista relacionada
        $actuacion = Actuacion::findOrFail($actuacionId);
        $lista = $actuacion->lista;

        // Obtener todos los usuarios de la lista donde disponible = 1
        $usuarios = $lista->users()
            ->wherePivot('disponible', true)
            ->join('instruments', 'users.instrument_id', '=', 'instruments.id')
            ->orderBy('instruments.orden')
            ->orderBy('name')
            ->get();

        $data = [
            'actuacion' => $actuacion,
            'lista' => $lista,
            'usuarios' => $usuarios,
            'logoDataUri' => $this->resolveLogoDataUri(),
            'carIconDataUri' => $this->resolveCarIconDataUri(),
        ];

        $pdf = PDF::loadView('pdf.document', $data);

        $nombreDocumento = Str::slug($actuacion->descripcion).'.pdf';

        return $pdf->download($nombreDocumento);
    }

    public function generatePaymentResumePDF(Paymentresume $paymentresume): Response
    {
        $data = [
            'paymentresume' => $paymentresume,
            'logoDataUri' => $this->resolveLogoDataUri(),
        ];

        $pdf = PDF::loadView('pdf.paymentresume', $data);

        $nombreDocumento = Str::slug($paymentresume->descripcion).'.pdf';

        return $pdf->download($nombreDocumento);
    }

    private function resolveLogoDataUri(): ?string
    {
        if (Schema::hasTable('band_settings')) {
            $bandLogo = BandSetting::query()->value('logo');
            if (is_string($bandLogo) && $bandLogo !== '') {
                $customLogoPath = storage_path('app/public/'.$bandLogo);
                $dataUri = $this->imageToDataUri($customLogoPath);
                if ($dataUri !== null) {
                    return $dataUri;
                }
            }
        }

        return $this->imageToDataUri(public_path('imagenes/logo.png'));
    }

    private function resolveCarIconDataUri(): ?string
    {
        return $this->imageToDataUri(public_path('imagenes/car.png'));
    }

    private function imageToDataUri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mimeType = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        return 'data:'.$mimeType.';base64,'.base64_encode($contents);
    }
}
