<?php
    declare(strict_types=1);

    namespace App\Core;

    /**
     * Abstração da resposta HTTP
     */
    final class Response{

        /**
         * @var array<string, string>
         */
        private array $headers = [];

        public function __construct(
            private string $body = '',
            private int $statusCode = 200
        ){}

        /**
         * Cria response de redirecionamento.
         *
         * @param string $url
         * @param integer $code
         * @return self
         */
        public static function redirect(string $url, int $code = 302): self{
            $response = new self('', $code);
            $response->header('Location', $url);
            return $response;
        }

        /**
         * Cria response JSON.
         *
         * @param mixed $data
         * @param integer $code
         * @return self
         */
        public static function json(mixed $data, int $code = 200): self
        {
            $response = new self(
                json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                $code
            );
            $response->header('Content-Type', 'application/json; charset=UTF-8');
            return $response;
        }

        /**
         * Cria response para download de arquivo.
         *
         * @param string $content
         * @param string $filename
         * @param string $contentType
         * @return self
         */
        public static function download(
            string $content,
            string $filename,
            string $contentType = 'application/octet-stream',
        ): self {
            $response = new self($content);
            $response->header('Content-Type', $contentType);
            $response->header(
                'Content-Disposition',
                'attachment; filename="' . addcslashes($filename, '"\\') . '"'
            );
            $response->header('Content-Length', (string) strlen($content));
            return $response;
        }

        public function header(string $name, string $value): self{
            $this->headers[$name] = $value;
            return $this;
        }

        public function status(int $code): self{
            $this->statusCode = $code;
            return $this;
        }

        /**
         * Envia a resposta ao cliente.
         *
         * @return void
         */
        public function send(): void {
            if (headers_sent()) {
                return;
            }

            http_response_code($this->statusCode);

            foreach ($this->headers as $name => $value) {
                header("{$name}: {$value}");
            }

            echo $this->body;
        }

    }