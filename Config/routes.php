<?php

    declare(strict_types=1);

    use App\Controllers\AuthController;
    use App\Controllers\DashboardController;
    use App\Controllers\PdfController;
    use App\Middleware\AuthMiddleware;
    use App\Middleware\CsrfMiddleware;
    use App\Middleware\RateLimitMiddleware;

    /**
     * @var \App\Core\Router $router
     */

    // ── Rota Raiz ────────────────────────────────────────
    $router->get('/', [AuthController::class, 'loginForm']);

    // ── Rotas Públicas (com CSRF) ────────────────────────
    $router->group([CsrfMiddleware::class], function ($router) {

        $router->get('/login', [AuthController::class, 'loginForm']);
        $router->post('/login', [AuthController::class, 'login']);

        $router->get('/register', [AuthController::class, 'registerForm']);

        // Rate limit apenas no POST de registro
        $router->group([RateLimitMiddleware::class], function ($router) {
            $router->post('/register', [AuthController::class, 'register']);
        });
    });

    // ── Rotas Protegidas (Auth + CSRF) ──────────────────
    $router->group([CsrfMiddleware::class, AuthMiddleware::class], function ($router) {

        $router->get('/dashboard', [DashboardController::class, 'index']);

        $router->post('/logout', [AuthController::class, 'logout']);

        // PDF
        $router->get('/pdf/generate', [PdfController::class, 'generate']);
        $router->post('/pdf/parse', [PdfController::class, 'parse']);
    });
