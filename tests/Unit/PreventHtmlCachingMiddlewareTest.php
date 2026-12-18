<?php

namespace Tests\Unit;

use App\Http\Middleware\PreventHtmlCaching;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PreventHtmlCachingMiddlewareTest extends TestCase
{
    public function test_sets_no_store_headers_on_html_responses(): void
    {
        $middleware = new PreventHtmlCaching;
        $request = Request::create('/listas/actuacion/1', 'GET');

        $response = $middleware->handle($request, function (): Response {
            return new Response('<html><body>Actuación</body></html>', 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        });

        $cacheControl = (string) $response->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame('0', $response->headers->get('Expires'));
    }

    public function test_sets_no_store_headers_on_json_responses(): void
    {
        $middleware = new PreventHtmlCaching;
        $request = Request::create('/api/ubicaciones-contratos', 'GET');

        $response = $middleware->handle($request, function (): Response {
            return new Response('{"ok":true}', 200, [
                'Content-Type' => 'application/json',
            ]);
        });

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_preserves_cache_headers_on_binary_and_streamed_responses(): void
    {
        $middleware = new PreventHtmlCaching;
        $request = Request::create('/storage/icono.png', 'GET');

        $binaryResponse = $middleware->handle($request, function (): Response {
            return new BinaryFileResponse(__FILE__, 200, [
                'Cache-Control' => 'public, max-age=86400',
            ]);
        });

        $this->assertStringContainsString('max-age=86400', (string) $binaryResponse->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('no-store', (string) $binaryResponse->headers->get('Cache-Control'));

        $streamedResponse = $middleware->handle($request, function (): Response {
            return new StreamedResponse(function (): void {}, 200, [
                'Content-Type' => 'text/calendar',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        });

        $this->assertStringNotContainsString('no-store', (string) $streamedResponse->headers->get('Cache-Control'));
    }
}
