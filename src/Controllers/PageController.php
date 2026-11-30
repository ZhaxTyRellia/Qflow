<?php
declare(strict_types=1);

namespace Qflow\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Qflow\Security\LicenseService;
use Qflow\Services\QueueService;
use Qflow\Services\ReportService;
use Qflow\Support\AudioMapper;
use Qflow\Support\View;

final class PageController
{
    private QueueService $queueService;
    private LicenseService $licenseService;
    private AudioMapper $audioMapper;
    private View $view;
    private array $config;
    private ?ReportService $reportService;

    public function __construct(
        QueueService $queueService,
        LicenseService $licenseService,
        AudioMapper $audioMapper,
        View $view,
        array $config = [],
        ?ReportService $reportService = null
    ) {
        $this->config = $config;
        $this->queueService = $queueService;
        $this->licenseService = $licenseService;
        $this->audioMapper = $audioMapper;
        $this->view = $view;
        $this->reportService = $reportService;
    }

    public function kiosk(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'kiosk', [
            'settings' => $this->queueService->getSettings(),
            'services' => $this->queueService->getActiveServicesWithCounts(),
        ]);
    }

    public function display(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'display', [
            'settings' => $this->queueService->getSettings(),
        ]);
    }

    public function dashboard(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('auth_user');
        $settings = $this->queueService->getSettings();

        if ($user['role'] === 'admin') {
            return $this->view->render($response, 'dashboard_admin', [
                'user'          => $user,
                'settings'      => $settings,
                'counterVoices' => $this->audioMapper->listCounterVoices(),
                'license'       => [
                    'device_id'    => $this->licenseService->getDeviceId(),
                    'activated_at' => $this->licenseService->getStoredLicense()['activated_at'] ?? null,
                    'developer'    => $this->config['developer_name'] ?? '',
                    'company'      => $this->config['developer_company'] ?? '',
                    'website'      => $this->config['developer_website'] ?? '',
                    'version'      => $this->config['app_version'] ?? '',
                ],
            ]);
        }

        return $this->view->render($response, 'dashboard_staff', [
            'user'     => $user,
            'settings' => $settings,
        ]);
    }

    public function printReport(Request $request, Response $response): Response
    {
        if ($this->reportService === null) {
            $response->getBody()->write('Layanan laporan belum tersedia.');
            return $response->withStatus(500);
        }

        $user = $request->getAttribute('auth_user');
        $settings = $this->queueService->getSettings();

        try {
            $report = $this->reportService->buildReport($request->getQueryParams());
        } catch (\Throwable $e) {
            $response->getBody()->write(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
            return $response->withStatus(422)->withHeader('Content-Type', 'text/plain; charset=UTF-8');
        }

        return $this->view->render($response, 'report_print', [
            'report'   => $report,
            'settings' => $settings,
            'user'     => $user,
        ]);
    }
}
