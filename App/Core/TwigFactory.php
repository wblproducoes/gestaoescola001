<?php

    declare(strict_types=1);

    namespace App\Core;

    use InvalidArgumentException;
    use Twig\Environment;
    use Twig\Loader\FilesystemLoader;

    /**
     * Fábrica do Twig — Secure by Default com auto-escape HTML.
     */
    final class TwigFactory
    {
        public static function create(
            string       $templatesPath,
            string|false $cachePath  = false,
            bool         $isDev      = false,
            array        $extensions = [],
        ): Environment {
            if (!is_dir($templatesPath)) {
                throw new InvalidArgumentException(
                    "Diretório de templates não encontrado: {$templatesPath}"
                );
            }

            $twig = new Environment(new FilesystemLoader($templatesPath), [
                'autoescape'       => 'html',
                'cache'            => $cachePath,
                'auto_reload'      => $isDev,
                'debug'            => $isDev,
                'strict_variables' => true,
            ]);

            foreach ($extensions as $extension) {
                $twig->addExtension($extension);
            }

            return $twig;
        }
    }