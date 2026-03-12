<?php

    declare(strict_types=1);

    namespace App\Middleware;

    use App\Core\Request;
    use App\Core\Response;
    use App\Core\SessionManager;

    /**
     * Bloqueia acesso a rotas protegidas para usuários não autenticados.
     */
    final class AuthMiddleware implements MiddlewareInterface
    {
        public function handle(Request $request, callable $next): Response
        {
            if (!SessionManager::isLoggedIn()) {
                SessionManager::flash('error', 'Faça login para continuar.');
                return Response::redirect('/login');
            }

            return $next($request);
        }
    }
