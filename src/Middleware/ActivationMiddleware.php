<?php
declare(strict_types=1);

namespace Qflow\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Qflow\Security\LicenseService;
use Qflow\Support\View;
use Slim\Psr7\Response as SlimResponse;

final class ActivationMiddleware implements MiddlewareInterface
{
    private LicenseService $licenseService;
    private View $view;
    private string $basePath;

    public function __construct(LicenseService $licenseService, View $view, string $basePath = '')
    {
        $this->licenseService = $licenseService;
        $this->view = $view;
        $this->basePath = rtrim($basePath, '/');
    }

    public function process(Request $request, Handler $handler): Response
    {
        $path = $request->getUri()->getPath();
        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath)) ?: '/';
        }

        if (!$this->licenseService->isPublicKeyIntact()) {
            $response = new SlimResponse();
            if (str_starts_with($path, '/api/')) {
                $response->getBody()->write(json_encode([
                    'ok'      => false,
                    'blocked' => true,
                    'message' => 'Akses aplikasi diblokir karena keaslian lisensi tidak terpenuhi.',
                ], JSON_UNESCAPED_UNICODE));
                return $response->withStatus(403)->withHeader('Content-Type', 'application/json');
            }

            return $this->view->render($response, 'blocked', [
                'company' => 'Mesin Antrian Surabaya',
                'website' => 'https://www.mesinantrian.co.id',
            ], 403);
        }

        if ($path === '/activate' || $path === '/api/activate' || $path === '/api/activate/status') {
            return $handler->handle($request);
        }

        if (!$this->licenseService->isActivated()) {
            $response = new SlimResponse();
            if (str_starts_with($path, '/api/')) {
                $response->getBody()->write(json_encode([
                    'ok'        => false,
                    'activated' => false,
                    'message'   => 'Aplikasi belum diaktivasi. Silakan masukkan kode aktivasi terlebih dahulu.',
                ], JSON_UNESCAPED_UNICODE));
                return $response->withStatus(403)->withHeader('Content-Type', 'application/json');
            }

            return $response
                ->withStatus(302)
                ->withHeader('Location', $this->basePath . '/activate');
        }

        return $handler->handle($request);
    }
}
