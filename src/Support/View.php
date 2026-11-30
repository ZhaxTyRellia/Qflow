<?php
declare(strict_types=1);

namespace Qflow\Support;

use Psr\Http\Message\ResponseInterface as Response;

final class View
{
    private string $templatesDir;
    private string $basePath;

    public function __construct(string $templatesDir, string $basePath = '')
    {
        $this->templatesDir = rtrim($templatesDir, '/\\');
        $this->basePath = rtrim($basePath, '/');
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    public function url(string $path = ''): string
    {
        $path = '/' . ltrim($path, '/');
        return $this->basePath . $path;
    }

    public function render(Response $response, string $template, array $data = [], int $status = 200): Response
    {
        $file = $this->templatesDir . DIRECTORY_SEPARATOR . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Template not found: {$template}");
        }

        $basePath = $this->basePath;
        $url = fn(string $p = ''): string => $this->url($p);
        $e = static fn(?string $s): string => htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');

        extract($data, EXTR_SKIP);

        ob_start();
        include $file;
        $html = (string) ob_get_clean();

        $response->getBody()->write($html);
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'text/html; charset=UTF-8');
    }
}
