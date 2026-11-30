<?php
declare(strict_types=1);

namespace Qflow\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Qflow\Security\LicenseService;
use Qflow\Support\View;

final class ActivationController
{
    private LicenseService $licenseService;
    private View $view;

    public function __construct(LicenseService $licenseService, View $view)
    {
        $this->licenseService = $licenseService;
        $this->view = $view;
    }

    public function showPage(Request $request, Response $response): Response
    {
        if ($this->licenseService->isActivated()) {
            return $response
                ->withStatus(302)
                ->withHeader('Location', $this->view->url('/dashboard'));
        }

        return $this->view->render($response, 'activate', [
            'deviceId' => $this->licenseService->getDeviceId(),
        ]);
    }

    public function activate(Request $request, Response $response): Response
    {
        $body = (array) ($request->getParsedBody() ?? []);
        $key = (string) ($body['activate_key'] ?? '');

        $result = $this->licenseService->activate($key);
        $status = $result['ok'] ? 200 : 422;

        $response->getBody()->write(json_encode($result, JSON_UNESCAPED_UNICODE));
        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }

    public function status(Request $request, Response $response): Response
    {
        $activated = $this->licenseService->isActivated();
        $stored = $this->licenseService->getStoredLicense();

        $response->getBody()->write(json_encode([
            'ok'           => true,
            'activated'    => $activated,
            'device_id'    => $this->licenseService->getDeviceId(),
            'activated_at' => $activated ? ($stored['activated_at'] ?? null) : null,
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
