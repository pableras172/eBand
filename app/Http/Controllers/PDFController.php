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

    private function resolveCarIconDataUri(): string
    {
        $localCarIcon = $this->imageToDataUri(public_path('imagenes/car.png'));
        if ($localCarIcon !== null) {
            return $localCarIcon;
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 1024 1024">'
            .'<path d="M200.8 353.9c-8 0-14.5-6.5-14.5-14.5v-60.9c0-8 6.5-14.5 14.5-14.5s14.5 6.5 14.5 14.5v60.9c0 8-6.5 14.5-14.5 14.5z" fill="#A4A9AD"/>'
            .'<path d="M597.5 353.9c-8 0-14.5-6.5-14.5-14.5v-60.9c0-8 6.5-14.5 14.5-14.5s14.5 6.5 14.5 14.5v60.9c0 8-6.4 14.5-14.5 14.5z" fill="#A4A9AD"/>'
            .'<path d="M635.3 287.2H163c-8 0-14.5-6.5-14.5-14.5s6.5-14.5 14.5-14.5h472.3c8 0 14.5 6.5 14.5 14.5s-6.5 14.5-14.5 14.5z" fill="#A4A9AD"/>'
            .'<path d="M839.9 390h29v91.6h-29z" fill="#333E48"/>'
            .'<circle cx="854.5" cy="377.1" r="29.7" fill="#A4A9AD"/>'
            .'<path d="M901.7 478H693.1l-20.3-119.7C669.7 340 652 325 633.4 325H179c-18.6 0-36.3 15-39.4 33.3L92.8 634.2c-3.1 18.3 9.5 33.3 28.1 33.3h780.8c18.6 0 33.8-15.2 33.8-33.8v-122c0-18.5-15.2-33.7-33.8-33.7z" fill="#cc0000"/>'
            .'<path d="M866.2 565.3h69.3v47h-69.3z" fill="#FFB819"/>'
            .'<path d="M877.2 612.3h-15.9c-3.7 0-6.8-3-6.8-6.7V572c0-3.7 3-6.7 6.8-6.7h15.9v47z" fill="#FFFFFF"/>'
            .'<path d="M104.5 565.3l-8 47h60.3v-47z" fill="#FFB819"/>'
            .'<path d="M145.9 612.3h15.9c3.7 0 6.7-3 6.7-6.7V572c0-3.7-3-6.7-6.7-6.7h-15.9v47z" fill="#FFFFFF"/>'
            .'<circle cx="284.8" cy="667.5" r="97.5" fill="#333E48"/>'
            .'<circle cx="284.8" cy="667.5" r="49.4" fill="#A4A9AD"/>'
            .'<circle cx="713.8" cy="667.5" r="97.5" fill="#333E48"/>'
            .'<circle cx="713.8" cy="667.5" r="49.4" fill="#A4A9AD"/>'
            .'<path d="M961.3 659.6c0 9.9-8.1 18-18 18h-40.5c-9.9 0-18-8.1-18-18v-29.2c0-9.9 8.1-18 18-18h40.5c9.9 0 18 8.1 18 18v29.2zM139.3 659.6c0 9.9-8.1 18-18 18H80.8c-9.9 0-18-8.1-18-18v-29.2c0-9.9 8.1-18 18-18h40.5c9.9 0 18 8.1 18 18v29.2z" fill="#A4A9AD"/>'
            .'<path d="M458.5 379.2c0-8.5 7-15.5 15.5-15.5h126.9c8.5 0 15.5 7 15.5 15.5v69.9c0 8.5-7 15.5-15.5 15.5h-127c-8.5 0-15.5-7-15.5-15.5v-69.9zM199.7 378.9c1.4-8.4 9.6-15.3 18.1-15.3h138.5c8.5 0 15.5 7 15.5 15.5V449c0 8.5-7 15.5-15.5 15.5H200.7c-8.5 0-14.3-6.9-12.9-15.3l11.9-70.3z" fill="#333E48"/>'
            .'<path d="M524.5 518.7H472c-8 0-14.5-6.5-14.5-14.5s6.5-14.5 14.5-14.5h52.5c8 0 14.5 6.5 14.5 14.5s-6.5 14.5-14.5 14.5zM242.1 518.7h-52.5c-8 0-14.5-6.5-14.5-14.5s6.5-14.5 14.5-14.5h52.5c8 0 14.5 6.5 14.5 14.5s-6.5 14.5-14.5 14.5z" fill="#00B3E3"/>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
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
