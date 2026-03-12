<?php

    declare(strict_types=1);

    namespace App\Core;

    use RuntimeException;

    /**
     * Proteção CSRF com token Synchronizer Token Pattern.
     *
     * SEGURANÇA:
     *  - Token gerado com random_bytes (CSPRNG)
     *  - Validação com hash_equals (timing-safe)
     *  - Token por sessão (renovado no login)
     */
    final class CsrfManager
    {
        private const string TOKEN_KEY  = '_csrf_token';
        private const int    TOKEN_SIZE = 32;

        /**
         * Obtém o token atual ou gera um novo.
         */
        public static function getToken(): string
        {
            if (empty($_SESSION[self::TOKEN_KEY])) {
                $_SESSION[self::TOKEN_KEY] = bin2hex(
                    random_bytes(self::TOKEN_SIZE)
                );
            }

            return $_SESSION[self::TOKEN_KEY];
        }

        /**
         * Retorna HTML do campo hidden.
         */
        public static function hiddenField(): string
        {
            $token = self::getToken();
            return '<input type="hidden" name="' . self::TOKEN_KEY . '" value="' . $token . '">';
        }

        /**
         * Valida o token enviado.
         */
        public static function validate(string $submittedToken): bool
        {
            $storedToken = $_SESSION[self::TOKEN_KEY] ?? '';

            if ($storedToken === '') {
                return false;
            }

            return hash_equals($storedToken, $submittedToken);
        }

        /**
         * Valida e lança exceção se inválido.
         */
        public static function validateOrFail(string $submittedToken): void
        {
            if (!self::validate($submittedToken)) {
                throw new RuntimeException('Token CSRF inválido ou ausente.', 403);
            }
        }

        /**
         * Regenera o token (usar após login).
         */
        public static function regenerate(): void
        {
            unset($_SESSION[self::TOKEN_KEY]);
            self::getToken();
        }
    }
