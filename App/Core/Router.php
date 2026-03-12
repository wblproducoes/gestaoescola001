<?php

    declare(strict_types=1);

    namespace App\Core;

    use RuntimeException;

    /**
     * Router com suporte a:
     *  - Parâmetros dinâmicos: /users/{id}
     *  - Grupos de middleware
     *  - Métodos GET e POST
     *
     * SEGURANÇA: Parâmetros dinâmicos são sanitizados.
     */
    final class Router
    {
        /** @var array<string, list<array{pattern: string, handler: array, middlewares: list<string>}>> */
        private array $routes = [];

        /** @var list<string> */
        private array $currentMiddlewares = [];

        public function __construct(private readonly Container $container) {}

        /**
         * Registra rota GET.
         */
        public function get(string $path, array $handler): self
        {
            return $this->addRoute('GET', $path, $handler);
        }

        /**
         * Registra rota POST.
         */
        public function post(string $path, array $handler): self
        {
            return $this->addRoute('POST', $path, $handler);
        }

        /**
         * Agrupa rotas com middlewares compartilhados.
         *
         * @param list<string> $middlewares Classes dos middlewares
         * @param callable      $callback   Closure que registra as rotas do grupo
         */
        public function group(array $middlewares, callable $callback): void
        {
            $previous = $this->currentMiddlewares;
            $this->currentMiddlewares = array_merge($previous, $middlewares);

            $callback($this);

            $this->currentMiddlewares = $previous;
        }

        /**
         * Despacha a requisição para o controller correto.
         */
        public function dispatch(Request $request): Response
        {
            $method = $request->method;
            $path   = $request->path;

            foreach ($this->routes[$method] ?? [] as $route) {
                if (preg_match($route['pattern'], $path, $matches)) {
                    // Extrai apenas parâmetros nomeados
                    $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                    // Sanitiza parâmetros da URL
                    $params = array_map(
                        fn(string $v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8'),
                        $params,
                    );

                    return $this->runMiddlewarePipeline(
                        $request,
                        $route['middlewares'],
                        fn(Request $req) => $this->callHandler($route['handler'], $req, $params),
                    );
                }
            }

            throw new RuntimeException('Rota não encontrada', 404);
        }

        /**
         * Adiciona uma rota ao registro.
         */
        private function addRoute(string $method, string $path, array $handler): self
        {
            // Converte /users/{id} → /users/(?P<id>[^/]+)
            $pattern = preg_replace(
                '/\{([a-zA-Z_]+)\}/',
                '(?P<$1>[^/]+)',
                $path,
            );
            $pattern = '#^' . $pattern . '$#';

            $this->routes[$method][] = [
                'pattern'     => $pattern,
                'handler'     => $handler,
                'middlewares'  => $this->currentMiddlewares,
            ];

            return $this;
        }

        /**
         * Executa o pipeline de middlewares → handler.
         */
        private function runMiddlewarePipeline(
            Request  $request,
            array    $middlewares,
            callable $finalHandler,
        ): Response {
            // Constrói o pipeline de dentro pra fora
            $pipeline = $finalHandler;

            foreach (array_reverse($middlewares) as $middlewareClass) {
                $pipeline = function (Request $req) use ($middlewareClass, $pipeline) {
                    /** @var \App\Middleware\MiddlewareInterface $middleware */
                    $middleware = new $middlewareClass();
                    return $middleware->handle($req, $pipeline);
                };
            }

            return $pipeline($request);
        }

        /**
         * Instancia o controller e chama o método.
         */
        private function callHandler(array $handler, Request $request, array $params): Response
        {
            [$controllerClass, $method] = $handler;

            $controller = new $controllerClass($this->container);

            return $controller->{$method}($request, ...$params);
        }
    }
