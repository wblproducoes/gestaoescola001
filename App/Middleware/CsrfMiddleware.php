<?php

    declare(strict_types=1);

    namespace App\Middleware;

    use App\Core\CsrfManager;
    use App\Core\Request;
    use App\Core\Response;

    /**
     * Valida CSRF em todo POST.
     */
    final class CsrfMiddleware implements MiddlewareInterface
    {
        public function handle(Request $request, callable $next): Response
        {
            if ($request->isPost()) {
                $token = $request->raw('_csrf_token');
                CsrfManager::validateOrFail($token);
            }

            return $next($request);
        }
    }