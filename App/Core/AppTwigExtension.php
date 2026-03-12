<?php

    declare(strict_types=1);

    namespace App\Core;

    use Twig\Extension\AbstractExtension;
    use Twig\TwigFunction;

    /**
     * Funções globais disponíveis em todos os templates.
     */
    final class AppTwigExtension extends AbstractExtension
    {
        public function __construct(
            private readonly string $appEnv = 'production',
        ) {}

        public function getFunctions(): array
        {
            return [
                new TwigFunction(
                    'csrf_field',
                    [CsrfManager::class, 'hiddenField'],
                    ['is_safe' => ['html']],
                ),
                new TwigFunction(
                    'csrf_token',
                    [CsrfManager::class, 'getToken'],
                ),
                new TwigFunction(
                    'app_env',
                    fn(): string => $this->appEnv,
                ),
                new TwigFunction(
                    'auth_theme',
                    [self::class, 'resolveTheme'],
                ),
                new TwigFunction(
                    'flash',
                    [SessionManager::class, 'getFlash'],
                ),
                new TwigFunction(
                    'is_logged_in',
                    [SessionManager::class, 'isLoggedIn'],
                ),
                new TwigFunction(
                    'auth_user',
                    [SessionManager::class, 'user'],
                ),
            ];
        }

        public static function resolveTheme(): string
        {
            return SessionManager::isLoggedIn()
                ? SessionManager::getAuth('theme', 'dark')
                : 'dark';
        }
    }