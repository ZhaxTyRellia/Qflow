<?php
declare(strict_types=1);

namespace Qflow\Controllers;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Qflow\Services\QueueService;
use Qflow\Support\Auth;
use Qflow\Support\View;

final class AuthController
{
    private PDO $pdo;
    private QueueService $queueService;
    private View $view;

    public function __construct(PDO $pdo, QueueService $queueService, View $view)
    {
        $this->pdo = $pdo;
        $this->queueService = $queueService;
        $this->view = $view;
    }

    public function showLogin(Request $request, Response $response): Response
    {
        if (Auth::user($this->pdo, $request) !== null) {
            return $response->withStatus(302)->withHeader('Location', $this->view->url('/dashboard'));
        }

        $params = $request->getQueryParams();
        return $this->view->render($response, 'login', [
            'settings' => $this->queueService->getSettings(),
            'reason'   => (string) ($params['reason'] ?? ''),
        ]);
    }

    public function login(Request $request, Response $response): Response
    {
        $body = (array) ($request->getParsedBody() ?? []);
        $username = (string) ($body['username'] ?? '');
        $password = (string) ($body['password'] ?? '');
        $forceTakeover = !empty($body['force_takeover']);

        if ($username === '' || $password === '') {
            return $this->json($response, ['ok' => false, 'message' => 'Nama pengguna dan kata sandi wajib diisi.'], 422);
        }

        $ua = $request->getHeaderLine('User-Agent');
        $serverParams = $request->getServerParams();
        $ip = (string) ($serverParams['REMOTE_ADDR'] ?? '');

        $result = Auth::loginWithToken($this->pdo, $username, $password, $forceTakeover, $ua, $ip);

        if ($result['status'] === 'invalid') {
            return $this->json($response, ['ok' => false, 'message' => 'Nama pengguna atau kata sandi tidak sesuai.'], 401);
        }

        if ($result['status'] === 'conflict') {
            return $this->json($response, [
                'ok'               => false,
                'require_takeover' => true,
                'active_session'   => $result['active_session'],
                'message'          => 'Akun petugas ini sedang aktif pada perangkat lain.',
            ], 409);
        }

        return $this->json($response, [
            'ok'       => true,
            'message'  => 'Berhasil masuk.',
            'token'    => $result['token'],
            'redirect' => $this->view->url('/dashboard'),
            'user'     => $result['user'],
        ]);
    }

    public function logout(Request $request, Response $response): Response
    {
        Auth::logout($this->pdo, $request);
        return $response->withStatus(302)->withHeader('Location', $this->view->url('/login'));
    }

    private function json(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }
}
