<?php

namespace Tests\Unit;

use App\Http\Controllers\PDFController;
use Illuminate\Support\Collection;
use PDF;
use ReflectionMethod;
use Tests\TestCase;

class PDFGenerationTest extends TestCase
{
    public function test_actuacion_lista_pdf_renders_without_remote_image_errors_when_user_has_car(): void
    {
        $controller = new PDFController;

        $carMethod = new ReflectionMethod($controller, 'resolveCarIconDataUri');
        $imageMethod = new ReflectionMethod($controller, 'imageToDataUri');

        $logoDataUri = $imageMethod->invoke($controller, public_path('imagenes/logo.png'));
        $carIconDataUri = $carMethod->invoke($controller);

        $this->assertNotNull($logoDataUri);
        $this->assertStringStartsWith('data:image/png;base64,', $logoDataUri);
        $this->assertNotNull($carIconDataUri);
        $this->assertStringStartsWith('data:image/png;base64,', $carIconDataUri);

        $actuacion = (object) [
            'descripcion' => 'Concierto de Prueba',
            'fechaActuacion' => '2026-12-22',
            'contrato' => (object) ['poblacion' => 'Valencia'],
            'musicos' => 2,
            'coches' => 1,
            'observaciones' => 'Observaciones de prueba',
        ];

        $usuarios = new Collection([
            (object) [
                'name' => 'Musico Con Coche',
                'instrument' => (object) ['name' => 'Trompeta'],
                'pivot' => (object) ['coche' => true],
            ],
            (object) [
                'name' => 'Musico Sin Coche',
                'instrument' => (object) ['name' => 'Clarinete'],
                'pivot' => (object) ['coche' => false],
            ],
        ]);

        $pdf = PDF::loadView('pdf.document', [
            'actuacion' => $actuacion,
            'lista' => null,
            'usuarios' => $usuarios,
            'logoDataUri' => $logoDataUri,
            'carIconDataUri' => $carIconDataUri,
        ]);

        $output = $pdf->output();

        $this->assertStringStartsWith('%PDF-', $output);
        $this->assertGreaterThan(500, strlen($output));
    }

    public function test_payment_resume_pdf_renders_with_local_logo_data_uri(): void
    {
        $controller = new PDFController;
        $imageMethod = new ReflectionMethod($controller, 'imageToDataUri');
        $logoDataUri = $imageMethod->invoke($controller, public_path('imagenes/logo.png'));

        $paymentresume = (object) [
            'descripcion' => 'Resumen de Pagos',
            'created_at' => '2026-12-22 10:00:00',
            'payments' => new Collection([
                (object) [
                    'descripcion' => 'Actuacion 1',
                    'user' => (object) ['name' => 'Musico 1'],
                    'totalPago' => 50,
                ],
            ]),
        ];

        $pdf = PDF::loadView('pdf.paymentresume', [
            'paymentresume' => $paymentresume,
            'logoDataUri' => $logoDataUri,
        ]);

        $output = $pdf->output();

        $this->assertStringStartsWith('%PDF-', $output);
        $this->assertGreaterThan(500, strlen($output));
    }
}
