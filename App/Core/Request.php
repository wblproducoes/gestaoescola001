<?php
    declare(strict_types=1);

    namespace App\Core;

    /**
     * Abstração imutável da requisição HTTP
     * 
     * SEGURANÇA:
     *  - Não confia em nenhum do header do cliente sem validação.
     *  - Método real obtido do $_SERVER['REQUEST_METHOD'].
     */
    final class Request{
        
        private function __construct(
            public readonly string $method, 
            public readonly string $uri,
            public readonly string $path,
            private readonly array $query,
            private readonly array $body,
            private readonly array $server,
            private readonly array $cookies,
            private readonly array $files
        ){}

        /**
         * Cria request a partir das super globais.
         *
         * @return self
         */
        public static function capture(): self{

            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            $path = strtok($uri, '?') ?: '/';

            return new self(
                method:  $method,
                uri:     $uri,
                path:    $path,
                query:   $_GET,
                body:    $_POST,
                server:  $_SERVER,
                cookies: $_COOKIE,
                files:   $_FILES,
            );

        }

        /**
         * Obtém parâmetro GET sanitizado.
         *
         * @param string $key
         * @param string $default
         * @return string
         */
        public function query(string $key, string $default = ''): string{
            $value = $this->query[$key] ?? $default;
            return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        }

        /**
         * Obtém parâmetro POST sanitizado.
         *
         * @param string $key
         * @param string $default
         * @return string
         */
        public function input(string $key, string $default = ''): string{
            $value = $this->body[$key] ?? $default;
            if (!is_string($value)) {
                return $default;
            }
            return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        }

        /**
         * Obtém parâmetro POST sem sanitização (para senhas, por exemplo).
         *
         * @param string $key
         * @param string $default
         * @return string
         */
        public function raw(string $key, string $default = ''): string{
            $value = $this->body[$key] ?? $default;
            return is_string($value) ? $value : $default;
        }

        /**
         * Verifica se a request é POST.
         *
         * @return boolean
         */
        public function isPost(): bool{
            return $this->method === 'POST';
        }

        /**
         * Verifica se a request é AJAX/fetch.
         *
         * @return boolean
         */
        public function isAjax(): bool {
            return ($this->server['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
                || str_contains($this->server['HTTP_ACCEPT'] ?? '', 'application/json');
        }

        /**
         * Retorna o IP do cliente (cuidado: pode ser spoofado sem proxy confiável).
         *
         * @return string
         */
        public function ip(): string{
            return $this->server['REMOTE_ADDR'] ?? '0.0.0.0';
        }

        /**
         * Retorna todos os arquivos uploaded para um campo.
         *
         * @param string $key
         * @return array|null
         */
        public function file(string $key): ?array{
            return $this->files[$key] ?? null;
        }

        /**
         * Retorna todos os dados POST (raw).
         *
         * @return array
         */
        public function all(): array {
            return $this->body;
        }
    }