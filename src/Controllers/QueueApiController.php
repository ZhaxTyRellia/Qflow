<?php
declare(strict_types=1);

namespace Qflow\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Qflow\Services\QueueService;

final class QueueApiController
{
    private QueueService $queueService;

    public function __construct(QueueService $queueService)
    {
        $this->queueService = $queueService;
    }

    public function kioskServices(Request $request, Response $response): Response
    {
        return $this->json($response, [
            'ok'       => true,
            'services' => $this->queueService->getActiveServicesWithCounts(),
            'settings' => $this->queueService->getSettings(),
        ]);
    }

    public function takeTicket(Request $request, Response $response): Response
    {
        $body = (array) ($request->getParsedBody() ?? []);
        $serviceId = (int) ($body['service_id'] ?? 0);

        if ($serviceId <= 0) {
            return $this->json($response, ['ok' => false, 'message' => 'Layanan tidak valid.'], 422);
        }

        try {
            $ticket = $this->queueService->takeTicket($serviceId);
            return $this->json($response, ['ok' => true, 'ticket' => $ticket], 201);
        } catch (\Throwable $e) {
            return $this->json($response, ['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function displayState(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $hasAfter = array_key_exists('after_event_id', $params) && $params['after_event_id'] !== '';
        $afterEventId = $hasAfter ? max(0, (int) $params['after_event_id']) : null;
        $clientQueueDate = trim((string) ($params['queue_date'] ?? ''));

        return $this->json($response, [
            'ok'   => true,
            'data' => $this->queueService->getDisplayState($afterEventId, $clientQueueDate),
        ]);
    }

    public function staffState(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('auth_user');
        return $this->json($response, [
            'ok'   => true,
            'user' => $user,
            'data' => $this->queueService->getStaffState($user),
        ]);
    }

    public function callNext(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('auth_user');
        try {
            $result = $this->queueService->callNext($user);
            return $this->json($response, array_merge(['ok' => true], $result));
        } catch (\Throwable $e) {
            return $this->json($response, ['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function recall(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('auth_user');
        try {
            $result = $this->queueService->recallCurrent($user);
            return $this->json($response, array_merge(['ok' => true], $result));
        } catch (\Throwable $e) {
            return $this->json($response, ['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function transfer(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $targetServiceId = (int) ($body['target_service_id'] ?? 0);
        $note = (string) ($body['note'] ?? '');

        try {
            $result = $this->queueService->transferCurrent($user, $targetServiceId, $note);
            return $this->json($response, array_merge(['ok' => true], $result));
        } catch (\Throwable $e) {
            return $this->json($response, ['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    private function json(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }
}
