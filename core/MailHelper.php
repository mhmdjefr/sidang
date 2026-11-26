<?php

class MailHelper
{
    /**
     * Baca konfigurasi dari file .env pada root proyek.
     */
    public static function loadEnv($envPath = null)
    {
        $path = $envPath ?: (__DIR__ . '/../.env');
        if (!is_file($path)) {
            return [];
        }

        $vars = [];
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#') {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));

            // Hilangkan tanda kutip pembungkus jika ada
            if ((strlen($val) >= 2) && (
                ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
                ($val[0] === "'" && $val[strlen($val) - 1] === "'")
            )) {
                $val = substr($val, 1, -1);
            }

            if ($key !== '') {
                $vars[$key] = $val;
            }
        }

        return $vars;
    }

    /**
     * Kirim email HTML + plain-text via SMTP STARTTLS (default: Gmail smtp.gmail.com:587).
     * Mengembalikan ['ok' => bool, 'error' => string|null].
     */
    public static function sendHtml($to, $subject, $htmlBody, $textBody = '')
    {
        $env         = self::loadEnv();
        $mailer      = strtolower(trim((string) ($env['MAIL_MAILER'] ?? 'smtp')));
        $username    = trim((string) ($env['MAIL_USERNAME'] ?? $env['MAIL_ACCOUNT'] ?? ''));
        $password    = str_replace(' ', '', trim((string) ($env['MAIL_PASSWORD'] ?? '')));
        $host        = trim((string) ($env['MAIL_HOST'] ?? 'smtp.gmail.com'));
        $port        = (int) ($env['MAIL_PORT'] ?? 587);
        $encryption  = strtolower(trim((string) ($env['MAIL_ENCRYPTION'] ?? 'tls')));
        $fromAddress = trim((string) ($env['MAIL_FROM_ADDRESS'] ?? $username));
        $fromName    = trim((string) ($env['MAIL_FROM_NAME'] ?? 'Portal Sidang Akademik'));

        if ($mailer !== 'smtp') {
            return ['ok' => false, 'error' => 'MAIL_MAILER tidak didukung: ' . $mailer];
        }

        if ($username === '' || $password === '') {
            return ['ok' => false, 'error' => 'MAIL_USERNAME atau MAIL_PASSWORD belum diisi di .env'];
        }

        $to = trim((string) $to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Alamat email tujuan tidak valid: ' . $to];
        }

        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'allow_self_signed' => false,
            ],
        ]);

        $transport = ($encryption === 'ssl') ? 'ssl://' : 'tcp://';
        $fp = @stream_socket_client(
            $transport . $host . ':' . $port,
            $errno,
            $errstr,
            15,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$fp) {
            return ['ok' => false, 'error' => "Gagal terhubung ke SMTP {$host}:{$port} ({$errstr})"];
        }

        stream_set_timeout($fp, 15);

        try {
            self::expectCode($fp, 220);
            self::sendCommand($fp, 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'), 250);

            if ($encryption === 'tls') {
                self::sendCommand($fp, 'STARTTLS', 220);
                $cryptoOk = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($cryptoOk !== true) {
                    throw new RuntimeException('Gagal mengaktifkan enkripsi TLS pada koneksi SMTP.');
                }
                self::sendCommand($fp, 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'), 250);
            }

            self::sendCommand($fp, 'AUTH LOGIN', 334);
            self::sendCommand($fp, base64_encode($username), 334);
            self::sendCommand($fp, base64_encode($password), 235);

            self::sendCommand($fp, 'MAIL FROM:<' . $fromAddress . '>', 250);
            self::sendCommand($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::sendCommand($fp, 'DATA', 354);

            $boundary = 'bnd_' . bin2hex(random_bytes(12));
            $plain    = $textBody !== '' ? $textBody : strip_tags($htmlBody);

            $headers  = 'Date: ' . date('r') . "\r\n";
            $headers .= 'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromAddress . ">\r\n";
            $headers .= 'To: <' . $to . ">\r\n";
            $headers .= 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= 'Content-Type: multipart/alternative; boundary="' . $boundary . "\"\r\n";

            $message  = $headers . "\r\n";
            $message .= '--' . $boundary . "\r\n";
            $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $message .= chunk_split(base64_encode($plain)) . "\r\n";

            $message .= '--' . $boundary . "\r\n";
            $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $message .= chunk_split(base64_encode($htmlBody)) . "\r\n";
            $message .= '--' . $boundary . "--\r\n";

            // Dot-stuffing sesuai RFC 5321
            $message = preg_replace('/^\./m', '..', $message);

            fwrite($fp, $message . "\r\n.\r\n");
            self::expectCode($fp, 250);

            @fwrite($fp, "QUIT\r\n");
            @fclose($fp);

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            @fclose($fp);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private static function sendCommand($fp, $cmd, $expectedCodes)
    {
        fwrite($fp, $cmd . "\r\n");
        return self::expectCode($fp, $expectedCodes);
    }

    private static function expectCode($fp, $expectedCodes)
    {
        $expected = (array) $expectedCodes;
        $response = '';
        $code     = 0;

        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (preg_match('/^(\d{3})([ -])/', $line, $m)) {
                $code = (int) $m[1];
                if ($m[2] === ' ') {
                    break;
                }
            } else {
                break;
            }
        }

        if (!in_array($code, $expected, true)) {
            throw new RuntimeException('SMTP Error (' . $code . '): ' . trim($response));
        }

        return $response;
    }
}
