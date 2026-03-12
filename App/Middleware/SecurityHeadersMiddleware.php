<?php

    declare(strict_types=1);

    namespace App\Middleware;

    use App\Core\Request;
    use App\Core\Response;

    /**
     * Injeta headers HTTP de segurança em toda resposta.
     */
    final class SecurityHeadersMiddleware implements MiddlewareInterface
    {
        public function handle(Request $request, callable $next): Response
        {
            /** @var Response $response */
            $response = $next($request);

            // Impede MIME-sniffing
            $response->header('X-Content-Type-Options', 'nosniff');

            // Impede clickjacking
            $response->header('X-Frame-Options', 'DENY');

            // XSS Protection (legacy browsers)
            $response->header('X-XSS-Protection', '1; mode=block');

            // Referrer mínimo
            $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');

            // Impede cache de dados sensíveis
            $response->header('Cache-Control', 'no-store, no-cache, must-revalidate');
            $response->header('Pragma', 'no-cache');

            // Permissions Policy
            $response->header('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

            return $response;
        }
    }
