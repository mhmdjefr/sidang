<?php

// Deployment tracking: SMTP settings can come from .env or process environment variables.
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

    public static function baseUrl()
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base   = defined('BASE_URL') ? BASE_URL : '';

        if (strpos($base, 'http') === 0) {
            return rtrim($base, '/');
        }

        return rtrim($scheme . '://' . $host . $base, '/');
    }

    /**
     * Render HTML template notifikasi email.
     */
    public static function renderTemplateHtml(
        $title,
        $recipientName,
        $introText,
        array $details = [],
        $noteText = '',
        $ctaLabel = '',
        $ctaPath = '',
        $useBaseUrlImages = false
    ) {
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        $filteredDetails = [];
        foreach ($details as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $filteredDetails[$label] = $value;
        }

        $detailRowsHtml = '';
        $totalRows = count($filteredDetails);
        $idx = 0;
        foreach ($filteredDetails as $label => $value) {
            $idx++;
            $borderStyle = ($idx < $totalRows) ? 'border-bottom:1px solid #e2e8f0;' : '';
            $detailRowsHtml .= '
                <tr>
                    <td style="padding:11px 0;color:#475569;font-size:13px;font-weight:500;text-align:left;vertical-align:top;' . $borderStyle . '">' . $e($label) . '</td>
                    <td style="padding:11px 0 11px 16px;color:#0f172a;font-size:13px;font-weight:700;text-align:right;vertical-align:top;' . $borderStyle . '">' . $e($value) . '</td>
                </tr>';
        }

        $detailsBoxHtml = $detailRowsHtml !== ''
            ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f5f7fa;border-radius:12px;margin:20px 0;">
                    <tr>
                        <td style="padding:8px 24px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">' . $detailRowsHtml . '</table>
                        </td>
                    </tr>
               </table>'
            : '';

        $noteHtml = $noteText !== ''
            ? '<p style="font-size:12.5px;line-height:1.5;color:#64748b;font-style:italic;margin:18px 0 20px;">' . $e($noteText) . '</p>'
            : '';

        $ctaUrl = '';
        $ctaHtml = '';
        if ($ctaLabel !== '' && $ctaPath !== '') {
            $ctaUrl = (strpos($ctaPath, 'http') === 0)
                ? $ctaPath
                : self::baseUrl() . '/' . ltrim($ctaPath, '/');
            $ctaHtml = '
                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 4px;">
                    <tr>
                        <td style="background-color:#0c3c6e;border-radius:6px;">
                            <a href="' . $e($ctaUrl) . '" style="display:inline-block;padding:11px 22px;color:#ffffff;font-size:13.5px;font-weight:600;text-decoration:none;">' . $e($ctaLabel) . '</a>
                        </td>
                    </tr>
                </table>';
        }

        $logoSrc = $useBaseUrlImages
            ? self::baseUrl() . '/assets/img/logoTIK.png'
            : 'cid:logo_tik';
        $waveSrc = $useBaseUrlImages
            ? self::baseUrl() . '/assets/img/email-wave.png'
            : 'cid:header_wave';

        return '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:\'Segoe UI\',Roboto,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 4px 16px rgba(15,23,42,0.08);">
                    <!-- Header Biru Muda dengan Logo & Wave -->
                    <tr>
                        <td align="center" style="background-color:#e6f2fb;background-image:linear-gradient(180deg,#dff0fc 0%,#eaf4fc 100%);padding:32px 24px 18px;">
                            <img src="' . $e($logoSrc) . '" alt="Logo TIK PNJ" width="56" height="56" style="display:block;width:56px;height:56px;margin:0 auto 14px;object-fit:contain;border:0;">
                            <h1 style="margin:0;color:#0d2d53;font-size:19px;font-weight:700;line-height:1.35;letter-spacing:-0.2px;">' . $e($title) . '</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#eaf4fc;line-height:0;font-size:0;padding:0;">
                            <img src="' . $e($waveSrc) . '" alt="" width="560" style="display:block;width:100%;height:auto;border:0;">
                        </td>
                    </tr>

                    <!-- Konten Utama -->
                    <tr>
                        <td style="padding:22px 32px 26px;background-color:#ffffff;">
                            <p style="margin:0 0 14px;font-size:15px;color:#334155;line-height:1.5;">Halo <strong style="color:#0f172a;">' . $e($recipientName) . '</strong>,</p>
                            <p style="margin:0 0 16px;font-size:13.5px;line-height:1.65;color:#64748b;">' . nl2br($e($introText)) . '</p>
                            ' . $detailsBoxHtml . '
                            ' . $noteHtml . '
                            ' . $ctaHtml . '
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:28px;">
                                <tr>
                                    <td style="border-top:1px solid #e2e8f0;padding-top:16px;text-align:center;font-size:11.5px;color:#94a3b8;">
                                        Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
    }

    /**
     * Kirim email notifikasi dengan template HTML konsisten + log ke storage/logs/email_notifikasi.log.
     * Mengembalikan ['ok' => bool, 'error' => string|null].
     */
    public static function sendTemplate(
        $to,
        $subject,
        $title,
        $recipientName,
        $introText,
        array $details = [],
        $noteText = '',
        $ctaLabel = '',
        $ctaPath = ''
    ) {
        $detailLinesTxt = '';
        foreach ($details as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $detailLinesTxt .= "{$label}: {$value}\r\n";
        }

        $ctaUrl = '';
        if ($ctaLabel !== '' && $ctaPath !== '') {
            $ctaUrl = (strpos($ctaPath, 'http') === 0)
                ? $ctaPath
                : self::baseUrl() . '/' . ltrim($ctaPath, '/');
        }

        $htmlBody = self::renderTemplateHtml(
            $title,
            $recipientName,
            $introText,
            $details,
            $noteText,
            $ctaLabel,
            $ctaPath,
            false
        );

        $textBody = "Halo {$recipientName},\r\n\r\n"
            . "{$introText}\r\n\r\n"
            . ($detailLinesTxt !== '' ? $detailLinesTxt . "\r\n" : '')
            . ($noteText !== '' ? "{$noteText}\r\n\r\n" : '')
            . ($ctaUrl !== '' ? "{$ctaLabel}: {$ctaUrl}\r\n" : '');

        $inlineImages = [];
        $logoPath = __DIR__ . '/../assets/img/logoTIK.png';
        if (is_file($logoPath)) {
            $inlineImages['logo_tik'] = [
                'path' => $logoPath,
                'mime' => 'image/png',
                'name' => 'logoTIK.png',
            ];
        }
        $wavePath = __DIR__ . '/../assets/img/email-wave.png';
        if (is_file($wavePath)) {
            $inlineImages['header_wave'] = [
                'path' => $wavePath,
                'mime' => 'image/png',
                'name' => 'email-wave.png',
            ];
        }

        $res = self::sendHtml($to, $subject, $htmlBody, $textBody, $inlineImages);

        $logDir = __DIR__ . '/../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        @file_put_contents(
            $logDir . '/email_notifikasi.log',
            '[' . date('Y-m-d H:i:s') . '] TO: ' . $to . ' | SUBJECT: ' . $subject . ' | STATUS: ' . ($res['ok'] ? 'SENT' : 'FAILED (' . ($res['error'] ?? 'Unknown') . ')') . "\n",
            FILE_APPEND
        );

        return $res;
    }

    private static function envValue(array $env, $key, $default = '')
    {
        $value = getenv($key);
        if ($value !== false && $value !== '') {
            return $value;
        }

        return array_key_exists($key, $env) ? $env[$key] : $default;
    }

    /**
     * Kirim email HTML + plain-text via SMTP STARTTLS (default: Gmail smtp.gmail.com:587).
     * Mendukung inline CID images lewat $inlineImages = ['cid' => ['path' => ..., 'mime' => ..., 'name' => ...]].
     * Mengembalikan ['ok' => bool, 'error' => string|null].
     */
    public static function sendHtml($to, $subject, $htmlBody, $textBody = '', array $inlineImages = [])
    {
        $env         = self::loadEnv();
        $mailer      = strtolower(trim((string) self::envValue($env, 'MAIL_MAILER', 'smtp')));
        $username    = trim((string) self::envValue($env, 'MAIL_USERNAME', self::envValue($env, 'MAIL_ACCOUNT')));
        $password    = str_replace(' ', '', trim((string) self::envValue($env, 'MAIL_PASSWORD')));
        $host        = trim((string) self::envValue($env, 'MAIL_HOST', 'smtp.gmail.com'));
        $port        = (int) self::envValue($env, 'MAIL_PORT', 587);
        $encryption  = strtolower(trim((string) self::envValue($env, 'MAIL_ENCRYPTION', 'tls')));
        $fromAddress = trim((string) self::envValue($env, 'MAIL_FROM_ADDRESS', $username));
        $fromName    = trim((string) self::envValue($env, 'MAIL_FROM_NAME', 'Portal Sidang Akademik'));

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

            $altBoundary = 'alt_' . bin2hex(random_bytes(12));
            $plain       = $textBody !== '' ? $textBody : strip_tags($htmlBody);

            $headers  = 'Date: ' . date('r') . "\r\n";
            $headers .= 'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromAddress . ">\r\n";
            $headers .= 'To: <' . $to . ">\r\n";
            $headers .= 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n";
            $headers .= "MIME-Version: 1.0\r\n";

            $validImages = [];
            foreach ($inlineImages as $cid => $img) {
                if (!empty($img['path']) && is_file($img['path'])) {
                    $validImages[$cid] = $img;
                }
            }

            $altPart  = '--' . $altBoundary . "\r\n";
            $altPart .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $altPart .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $altPart .= chunk_split(base64_encode($plain)) . "\r\n";

            $altPart .= '--' . $altBoundary . "\r\n";
            $altPart .= "Content-Type: text/html; charset=UTF-8\r\n";
            $altPart .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $altPart .= chunk_split(base64_encode($htmlBody)) . "\r\n";
            $altPart .= '--' . $altBoundary . "--\r\n";

            if (!empty($validImages)) {
                $relBoundary = 'rel_' . bin2hex(random_bytes(12));
                $headers .= 'Content-Type: multipart/related; boundary="' . $relBoundary . "\"\r\n";

                $message  = $headers . "\r\n";
                $message .= '--' . $relBoundary . "\r\n";
                $message .= 'Content-Type: multipart/alternative; boundary="' . $altBoundary . "\"\r\n\r\n";
                $message .= $altPart;

                foreach ($validImages as $cid => $img) {
                    $mime = $img['mime'] ?? 'application/octet-stream';
                    $name = $img['name'] ?? basename($img['path']);
                    $raw  = @file_get_contents($img['path']);
                    if ($raw === false) {
                        continue;
                    }
                    $message .= '--' . $relBoundary . "\r\n";
                    $message .= 'Content-Type: ' . $mime . '; name="' . $name . "\"\r\n";
                    $message .= "Content-Transfer-Encoding: base64\r\n";
                    $message .= 'Content-ID: <' . $cid . ">\r\n";
                    $message .= 'Content-Disposition: inline; filename="' . $name . "\"\r\n\r\n";
                    $message .= chunk_split(base64_encode($raw)) . "\r\n";
                }
                $message .= '--' . $relBoundary . "--\r\n";
            } else {
                $headers .= 'Content-Type: multipart/alternative; boundary="' . $altBoundary . "\"\r\n";
                $message  = $headers . "\r\n" . $altPart;
            }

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
