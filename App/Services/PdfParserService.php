<?php

    declare(strict_types=1);

    namespace App\Services;

    use Smalot\PdfParser\Parser;
    use RuntimeException;

    /**
     * Extrai texto e metadados de PDFs existentes.
     */
    final class PdfParserService
    {
        private Parser $parser;

        public function __construct()
        {
            $this->parser = new Parser();
        }

        /**
         * Extrai texto de um arquivo PDF.
         */
        public function extractText(string $filePath): string
        {
            if (!is_file($filePath)) {
                throw new RuntimeException("Arquivo não encontrado: {$filePath}");
            }

            $document = $this->parser->parseFile($filePath);
            return $document->getText();
        }

        /**
         * Extrai metadados do PDF.
         *
         * @return array<string, mixed>
         */
        public function extractMetadata(string $filePath): array
        {
            if (!is_file($filePath)) {
                throw new RuntimeException("Arquivo não encontrado: {$filePath}");
            }

            $document = $this->parser->parseFile($filePath);
            return $document->getDetails();
        }

        /**
         * Extrai texto de conteúdo binário (upload direto).
         */
        public function extractTextFromContent(string $binaryContent): string
        {
            $document = $this->parser->parseContent($binaryContent);
            return $document->getText();
        }
    }