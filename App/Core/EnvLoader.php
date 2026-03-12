<?php
    declare(strict_types= 1);

    namespace App\Core;

    use Dotenv\Dotenv;
    use RuntimeException;

    final class EnvLoader{

        private static bool $loaded = false;

        public static function load(string $basePath): void{

            if (self::$loaded){
                return;
            }

            if (!is_file("{$basePath}/.env")){
                throw new RuntimeException("Arquivo .env não encontrado.");
            }

            $dotenv = Dotenv::createImmutable($basePath);
            $dotenv->load();

            // Seta variáveis obrigatórias - falha cedo se faltar alguma
            $dotenv->required([
                'APP_ENV', 
                'APP_KEY',
                'DB_HOST', 
                'DB_DATABASE', 
                'DB_USERNAME'
            ])->notEmpty();

            // Verifica se o APP_ENV está em :
            // development = Desenvolvimento
            // staging = Encenação
            // production = Produção
            $dotenv->required('APP_ENV')->allowedValues([
                'development',
                'staging',
                'production'
            ]);

            self::$loaded = true;
        }

        /**
         * Lê uma variável de ambiente com fallback
         *
         * @param string $key
         * @param string $default
         * @return string
         */
        public static function get(string $key, string $default = ''): string{
            return $_ENV[$key] ?? $default;
        }

        /**
         * Retorna true se o ambiente é desenvolvimento
         *
         * @return boolean
         */
        public static function isDev(): bool{
            return self::get('APP_ENV') === 'development';
        }

    }
    