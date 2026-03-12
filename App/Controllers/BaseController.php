<?php

    declare(strict_types=1);

    namespace App\Controllers;

    use App\Core\Container;
    use App\Core\Response;
    use Twig\Environment;

    /**
     * Controller base — todos os controllers herdam daqui.
     */
    abstract class BaseController
    {
        protected Environment $twig;

        public function __construct(protected readonly Container $container)
        {
            $this->twig = $container->get(Environment::class);
        }

        /**
         * Renderiza template Twig e retorna Response.
         *
         * @param array<string, mixed> $context
         */
        protected function render(string $template, array $context = [], int $status = 200): Response
        {
            $html = $this->twig->render($template, $context);
            return (new Response($html, $status));
        }

        /**
         * Retorna response JSON.
         */
        protected function json(mixed $data, int $status = 200): Response
        {
            return Response::json($data, $status);
        }

        /**
         * Redireciona.
         */
        protected function redirect(string $url, int $code = 302): Response
        {
            return Response::redirect($url, $code);
        }
    }