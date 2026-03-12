<?php
    declare(strict_types=1);

    /**
     * Front Controller - Único ponto de entrada da aplicação
     * 
     *  SEGURANÇA:
     *   - Nenhum outro arquivo PHP deve ser acessível via web.
     *   - O document root do servidor aponta APENAS para /public.
     */
    if (php_sapi_name() === 'cli'){
        exit('Este arquivo não deve ser executado via CLI.'. PHP_EOL);
    }

    require_once dirname(__DIR__)."/vendor/autoload.php";

    use App\Core\Application;

    // --- Bootstrap ---
    $basePath = dirname(__DIR__);

    $app = new Application($basePath);
    $app->run();
