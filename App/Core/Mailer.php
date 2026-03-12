<?php

    declare(strict_types=1);

    namespace App\Core;

    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\SMTP;
    use PHPMailer\PHPMailer\Exception as MailException;
    use RuntimeException;

    /**
     * Wrapper seguro do PHPMailer.
     */
    final class Mailer
    {
        public function __construct(
            private readonly string $host,
            private readonly int    $port,
            private readonly string $username,
            private readonly string $password,
            private readonly string $encryption,
            private readonly string $fromAddress,
            private readonly string $fromName,
        ) {}

        /**
         * Envia um e-mail.
         *
         * @param string          $to       Destinatário
         * @param string          $subject  Assunto
         * @param string          $htmlBody Corpo HTML
         * @param list<string>    $attachments Caminhos de arquivos a anexar
         */
        public function send(
            string $to,
            string $subject,
            string $htmlBody,
            array  $attachments = [],
        ): void {
            $mail = $this->createInstance();

            try {
                $mail->addAddress($to);
                $mail->Subject = $subject;
                $mail->Body    = $htmlBody;
                $mail->AltBody = strip_tags($htmlBody);

                foreach ($attachments as $path) {
                    if (is_file($path)) {
                        $mail->addAttachment($path);
                    }
                }

                $mail->send();
            } catch (MailException $e) {
                throw new RuntimeException(
                    "Falha ao enviar e-mail: {$mail->ErrorInfo}",
                    500,
                    $e,
                );
            }
        }

        /**
         * Envia e-mail usando template Twig renderizado.
         */
        public function sendWithTemplate(
            \Twig\Environment $twig,
            string            $to,
            string            $subject,
            string            $template,
            array             $context = [],
            array             $attachments = [],
        ): void {
            $html = $twig->render($template, $context);
            $this->send($to, $subject, $html, $attachments);
        }

        /**
         * Configura instância do PHPMailer.
         */
        private function createInstance(): PHPMailer
        {
            $mail = new PHPMailer(true);

            $mail->isSMTP();
            $mail->Host       = $this->host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->username;
            $mail->Password   = $this->password;
            $mail->SMTPSecure = $this->encryption === 'tls'
                ? PHPMailer::ENCRYPTION_STARTTLS
                : PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = $this->port;

            $mail->setFrom($this->fromAddress, $this->fromName);
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->isHTML(true);

            // Timeout de 10s para não travar o request
            $mail->Timeout     = 10;
            $mail->SMTPKeepAlive = false;

            return $mail;
        }
    }