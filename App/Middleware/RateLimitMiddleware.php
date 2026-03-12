<?php

    declare(strict_types=1);

    namespace App\Middleware;

    use App\Core\Request;
    use App\Core\Response;
    use RuntimeException;

    /**
     * Rate limiting simples baseado em sessão.
     *
     * Para produção pesada, considere Redis ou banco.
     */
    final class RateLimitMiddleware implements MiddlewareInterface
    {
        private const int    MAX_ATTEMPTS = 5;
        private const int    WINDOW_SECONDS = 60;
        private const string SESSION_KEY = '_rate_limit';

        public function handle(Request $request, callable $next): Response
        {
            if (!$request->isPost()) {
                return $next($request);
            }

            $now    = time();
            $window = &$_SESSION[self::SESSION_KEY];

            if (!is_array($window)) {
                $window = [];
            }

            // Remove tentativas fora da janela
            $window = array_filter(
                $window,
                fn(int $ts) => ($now - $ts) < self::WINDOW_SECONDS,
            );

            if (count($window) >= self::MAX_ATTEMPTS) {
                throw new RuntimeException(
                    'Muitas tentativas. Aguarde um momento.',
                    429,
                );
            }

            $window[] = $now;

            return $next($request);
        }
    }
