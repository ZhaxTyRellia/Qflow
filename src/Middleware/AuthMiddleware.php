<?php
declare(strict_types=1);

namespace Qflow\Middleware;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Qflow\Support\Auth;
use Slim\Psr7\Response as SlimResponse;

final class AuthMiddleware implements MiddlewareInterface
{
    private PDO $pdo;
    private string $basePath;
    private bool $adminOnly;

    public function __construct(PDO $pdo, string $basePath = '', bool $adminOnly = false)
    {
        $this->pdo = $pdo;
        $this->basePath = rtrim($basePath, '/');
        $this->adminOnly = $adminOnly;
    }

    public function process(Request $request, Handler $handler): Response
    {
        $user = Auth::user($this->pdo, $request);
        $path = $request->getUri()->getPath();
        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath)) ?: '/';
        }
        $isApi = str_starts_with($path, '/api/');

        if ($user === null) {
            $hadToken = Auth::extractToken($request) !== null;
            $res = new SlimResponse();
            if ($isApi) {
                $msg = $hadToken
                    ? 'Sesi Anda telah berakhir atau akun sedang digunakan di perangkat lain. Silakan masuk kembali.'
                    : 'Silakan masuk terlebih dahulu.';
                $res->getBody()->write(json_encode(['ok' => false, 'session_revoked' => $hadToken, 'message' => $msg], JSON_UNESCAPED_UNICODE));
                return $res->withStatus(401)->withHeader('Content-Type', 'application/json');
            }
            $loc = $this->basePath . '/login' . ($hadToken ? '?reason=switched' : '');
            return $res->withStatus(302)->withHeader('Location', $loc);
        }

        if ($this->adminOnly && $user['role'] !== 'admin') {
            $res = new SlimResponse();
            if ($isApi) {
                $res->getBody()->write(json_encode(['ok' => false, 'message' => 'Akses ditolak. Hanya Administrator yang diizinkan.'], JSON_UNESCAPED_UNICODE));
                return $res->withStatus(403)->withHeader('Content-Type', 'application/json');
            }
            return $res->withStatus(302)->withHeader('Location', $this->basePath . '/dashboard');
        }

        return $handler->handle($request->withAttribute('auth_user', $user));
    }
}
