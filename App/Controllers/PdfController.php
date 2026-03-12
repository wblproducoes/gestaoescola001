<?php

    declare(strict_types=1);

    namespace App\Controllers;

    use App\Core\Request;
    use App\Core\Response;
    use App\Core\SessionManager;
    use App\Services\PdfGeneratorService;
    use App\Services\PdfParserService;

    final class PdfController extends BaseController
    {
        /**
         * GET /pdf/generate — Gera PDF de exemplo.
         */
        public function generate(Request $request): Response
        {
            $service = new PdfGeneratorService();
            $user    = SessionManager::user();

            $pdf = $service->generateFromTemplate(
                $this->twig,
                'pdf/report.html.twig',
                ['user' => $user, 'generated_at' => date('d/m/Y H:i')],
            );

            return Response::download($pdf, 'relatorio.pdf', 'application/pdf');
        }

        /**
         * POST /pdf/parse — Extrai texto de PDF enviado via upload.
         */
        public function parse(Request $request): Response
        {
            $file = $request->file('pdf_file');

            if ($file === null || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
                SessionManager::flash('error', 'Envie um arquivo PDF válido.');
                return $this->redirect('/dashboard');
            }

            // Validação de tipo MIME real
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);

            if ($mime !== 'application/pdf') {
                SessionManager::flash('error', 'Apenas arquivos PDF são aceitos.');
                return $this->redirect('/dashboard');
            }

            // Limite de tamanho: 10 MB
            if ($file['size'] > 10 * 1024 * 1024) {
                SessionManager::flash('error', 'Arquivo muito grande (máximo 10 MB).');
                return $this->redirect('/dashboard');
            }

            $parser = new PdfParserService();
            $text   = $parser->extractText($file['tmp_name']);

            return $this->render('dashboard/pdf-result.html.twig', [
                'text'     => $text,
                'filename' => htmlspecialchars($file['name']),
            ]);
        }
    }
