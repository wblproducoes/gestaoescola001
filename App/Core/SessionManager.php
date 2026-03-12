<?php

    declare(strict_types=1);

    namespace App\Core;

    /**
     * Gerenciamento de sessão com hardening completo.
     *
     * SEGURANÇA:
     *  - Cookie HttpOnly + SameSite=Lax (mitiga XSS e CSRF parcial)
     *  - Regeneração de ID após login (impede Session Fixation)
     *  - Fingerprint de sessão (IP + User-Agent)
     */
    final class SessionManager
    {
        private static bool $started = false;

        /**
         * Inicia a sessão com configurações seguras.
         *
         * @param array{lifetime?: int, secure?: bool, session_name?: string} $config
         */
        public static function start(array $config = []): void
        {
            if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
                self::$started = true;
                return;
            }

            $lifetime = $config['lifetime'] ?? 7200;
            $secure   = $config['secure'] ?? false;
            $name     = $config['session_name'] ?? '__mvc_sess';

            // Hardening
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Lax');
            ini_set('session.gc_maxlifetime', (string) $lifetime);
            ini_set('session.cookie_secure', $secure ? '1' : '0');

            session_name($name);
            session_start();

            self::$started = true;

            // Fingerprint validation
            self::validateFingerprint();

            // Regeneração periódica do ID (a cada 15 min)
            self::periodicRegenerate();
        }

        /**
         * Faz login: armazena dados do usuário e regenera sessão.
         *
         * @param array<string, mixed> $userData
         */
        public static function login(array $userData): void
        {
            // Regenera para prevenir Session Fixation
            session_regenerate_id(true);

            $_SESSION['auth'] = [
                'logged_in'  => true,
                'user'       => $userData,
                'ip'         => $_SERVER['REMOTE_ADDR'] ?? '',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'login_time' => time(),
            ];
        }

        /**
         * Faz logout e destrói a sessão completamente.
         */
        public static function logout(): void
        {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly'],
                );
            }

            session_destroy();
        }

        /**
         * Verifica se o usuário está logado.
         */
        public static function isLoggedIn(): bool
        {
            return ($_SESSION['auth']['logged_in'] ?? false) === true;
        }

        /**
         * Obtém dado do auth.
         */
        public static function getAuth(string $key, mixed $default = null): mixed
        {
            return $_SESSION['auth']['user'][$key] ?? $default;
        }

        /**
         * Obtém todos os dados do usuário autenticado.
         */
        public static function user(): ?array
        {
            return $_SESSION['auth']['user'] ?? null;
        }

        /**
         * Define um valor flash (disponível apenas no próximo request).
         */
        public static function flash(string $key, mixed $value): void
        {
            $_SESSION['_flash'][$key] = $value;
        }

        /**
         * Lê e remove um valor flash.
         */
        public static function getFlash(string $key, mixed $default = null): mixed
        {
            $value = $_SESSION['_flash'][$key] ?? $default;
            unset($_SESSION['_flash'][$key]);
            return $value;
        }

        /**
         * Valida fingerprint para detectar hijacking.
         */
        private static function validateFingerprint(): void
        {
            $currentFingerprint = self::generateFingerprint();

            if (!isset($_SESSION['_fingerprint'])) {
                $_SESSION['_fingerprint'] = $currentFingerprint;
                return;
            }

            if (!hash_equals($_SESSION['_fingerprint'], $currentFingerprint)) {
                // Possível session hijacking — destrói tudo
                self::logout();
                self::start();
            }
        }

        private static function generateFingerprint(): string
        {
            $data = ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '');
            return hash('sha256', $data);
        }

        /**
         * Regenera o ID da sessão periodicamente (a cada 15 minutos).
         */
        private static function periodicRegenerate(): void
        {
            $now = time();
            $lastRegenerate = $_SESSION['_last_regenerate'] ?? 0;

            if ($now - $lastRegenerate > 900) {
                session_regenerate_id(true);
                $_SESSION['_last_regenerate'] = $now;
            }
        }
    }
