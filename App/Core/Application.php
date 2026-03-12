<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Classe principal da aplicação.
 * Orquestra o ciclo: Boot → Middleware → Route → Controller → Response.
 */
final class Application
{
    private Router $router;
    private Request $request;
    private Container $container;

    public function __construct(private readonly string $basePath)
    {
        $this->boot();
    }

    /**
     * Inicializa todos os componentes na ordem correta.
     */
    private function boot(): void
    {
        // 1. Variáveis de ambiente
        EnvLoader::load($this->basePath);

        // 2. Sessão segura
        SessionManager::start([
            'lifetime'    => (int) EnvLoader::get('SESSION_LIFETIME', '7200'),
            'secure'      => EnvLoader::get('SESSION_SECURE', 'false') === 'true',
            'session_name'=> EnvLoader::get('SESSION_NAME', '__mvc_sess'),
        ]);

        // 3. Container de dependências
        $this->container = $this->buildContainer();

        // 4. Request
        $this->request = Request::capture();

        // 5. Router
        $this->router = new Router($this->container);
        $this->loadRoutes();
    }

    /**
     * Constrói o container de dependências.
     */
    private function buildContainer(): Container
    {
        $container = new Container();
        $isDev = EnvLoader::isDev();

        // Database
        $container->singleton(Database::class, function () {
            return new Database(
                host:     EnvLoader::get('DB_HOST', '127.0.0.1'),
                port:     (int) EnvLoader::get('DB_PORT', '3306'),
                database: EnvLoader::get('DB_DATABASE'),
                username: EnvLoader::get('DB_USERNAME'),
                password: EnvLoader::get('DB_PASSWORD'),
                charset:  EnvLoader::get('DB_CHARSET', 'utf8mb4'),
            );
        });

        // Twig
        $container->singleton(\Twig\Environment::class, function () use ($isDev) {
            return TwigFactory::create(
                templatesPath: $this->basePath . '/templates',
                cachePath:     $isDev ? false : $this->basePath . '/var/cache/twig',
                isDev:         $isDev,
                extensions:    [
                    new AppTwigExtension(EnvLoader::get('APP_ENV', 'production')),
                ],
            );
        });

        // Mailer
        $container->singleton(Mailer::class, function () {
            return new Mailer(
                host:       EnvLoader::get('MAIL_HOST'),
                port:       (int) EnvLoader::get('MAIL_PORT', '587'),
                username:   EnvLoader::get('MAIL_USERNAME'),
                password:   EnvLoader::get('MAIL_PASSWORD'),
                encryption: EnvLoader::get('MAIL_ENCRYPTION', 'tls'),
                fromAddress:EnvLoader::get('MAIL_FROM_ADDRESS'),
                fromName:   EnvLoader::get('MAIL_FROM_NAME', 'MVC App'),
            );
        });

        return $container;
    }

    /**
     * Carrega as definições de rotas.
     */
    private function loadRoutes(): void
    {
        $router = $this->router;
        require $this->basePath . '/Config/routes.php';
    }

    /**
     * Executa o ciclo de vida completo da requisição.
     */
    public function run(): void
    {
        try {
            // Middleware global de segurança (headers)
            $response = (new \App\Middleware\SecurityHeadersMiddleware())->handle(
                $this->request,
                fn(Request $req) => $this->router->dispatch($req)
            );

            $response->send();
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }

    /**
     * Tratamento centralizado de exceções.
     */
    private function handleException(Throwable $e): void
    {
        $code = $e->getCode();
        $statusCode = ($code >= 400 && $code < 600) ? $code : 500;

        http_response_code($statusCode);

        if (EnvLoader::isDev()) {
            // Em dev: mostra o erro completo
            echo '<h1>' . $statusCode . ' — ' . htmlspecialchars($e->getMessage()) . '</h1>';
            echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        } else {
            // Em produção: página genérica + log
            error_log("[EXCEPTION] {$e->getMessage()} in {$e->getFile()}:{$e->getLine()}");

            try {
                $twig = $this->container->get(\Twig\Environment::class);
                echo $twig->render("errors/{$statusCode}.html.twig");
            } catch (Throwable) {
                echo '<h1>Erro interno do servidor</h1>';
            }
        }
    }
}
