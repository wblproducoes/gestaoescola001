<?php

    declare(strict_types=1);

    namespace App\Services;

    use Dompdf\Dompdf;
    use Dompdf\Options;

    /**
     * Gera PDFs a partir de HTML/Twig.
     */
    final class PdfGeneratorService
    {
        private Dompdf $dompdf;

        public function __construct()
        {
            $options = new Options();
            $options->set('isRemoteEnabled', false);      // Bloqueia URLs externas
            $options->set('isPhpEnabled', false);          // Bloqueia PHP no template
            $options->set('isHtml5ParserEnabled', true);   // Parser moderno
            $options->set('defaultFont', 'DejaVu Sans');

            $this->dompdf = new Dompdf($options);
        }

        /**
         * Gera PDF a partir de string HTML.
         *
         * @return string Conteúdo binário do PDF
         */
        public function generateFromHtml(
            string $html,
            string $paperSize = 'A4',
            string $orientation = 'portrait',
        ): string {
            $this->dompdf->loadHtml($html);
            $this->dompdf->setPaper($paperSize, $orientation);
            $this->dompdf->render();

            return $this->dompdf->output() ?: '';
        }

        /**
         * Gera PDF a partir de um template Twig.
         */
        public function generateFromTemplate(
            \Twig\Environment $twig,
            string            $template,
            array             $context = [],
            string            $paperSize = 'A4',
            string            $orientation = 'portrait',
        ): string {
            $html = $twig->render($template, $context);
            return $this->generateFromHtml($html, $paperSize, $orientation);
        }
    }