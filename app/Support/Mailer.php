<?php
declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class Mailer
{
    /**
     * Send an HTML email using the configured driver (log or smtp).
     * The log driver writes a complete .eml file under storage/mail for local development.
     */
    public static function send(string $toEmail, string $toName, string $subject, string $html): void
    {
        $driver = strtolower((string) config('mail.driver', 'log'));
        $fromEmail = trim((string) config('mail.from_address', 'no-reply@powerdocs.local'));
        $fromName = trim((string) config('mail.from_name', 'PowerDocs'));

        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('The recipient email address is not valid.');
        }
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('MAIL_FROM_ADDRESS is not a valid email address.');
        }

        $raw = self::buildMessage($fromEmail, $fromName, $toEmail, $toName, $subject, $html);

        if ($driver === 'log') {
            self::writeLog($toEmail, $subject, $raw);
            return;
        }
        if ($driver === 'smtp') {
            self::sendSmtp($fromEmail, $toEmail, $raw);
            return;
        }

        throw new RuntimeException('Unsupported MAIL_DRIVER "' . $driver . '". Use "log" or "smtp".');
    }

    private static function writeLog(string $toEmail, string $subject, string $raw): void
    {
        $dir = BASE_PATH . '/storage/mail';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create the mail log directory: storage/mail');
        }
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $toEmail) ?? 'recipient';
        $file = $dir . '/' . date('Ymd-His') . '-' . substr($slug, 0, 40) . '-' . bin2hex(random_bytes(3)) . '.eml';
        $header = 'X-PowerDocs-Development-Mail: true' . "\r\n"
            . 'X-PowerDocs-Subject: ' . self::cleanHeader($subject) . "\r\n";
        if (@file_put_contents($file, $header . $raw, LOCK_EX) === false) {
            throw new RuntimeException('Could not write the verification email to storage/mail. Check folder permissions.');
        }
    }

    public static function lastLogFile(): ?string
    {
        $files = glob(BASE_PATH . '/storage/mail/*.eml') ?: [];
        if ($files === []) {
            return null;
        }
        usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
        return $files[0];
    }

    private static function buildMessage(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $html
    ): string {
        $boundary = '=_PowerDocs_' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($fromEmail, '@') ?: '@powerdocs.local', 1);
        $text = self::htmlToText($html);

        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::formatAddress($fromEmail, $fromName),
            'To: ' . self::formatAddress($toEmail, $toName),
            'Subject: ' . mb_encode_mimeheader(self::cleanHeader($subject), 'UTF-8', 'B', "\r\n"),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: PowerDocs',
        ];

        $body = '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text), 76, "\r\n") . "\r\n";

        $body .= '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n") . "\r\n";

        $body .= '--' . $boundary . "--\r\n";

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private static function sendSmtp(string $fromEmail, string $toEmail, string $rawMessage): void
    {
        $host = trim((string) config('mail.host', ''));
        $port = (int) config('mail.port', 587);
        $encryption = strtolower((string) config('mail.encryption', 'tls'));
        $timeout = max(3, (int) config('mail.timeout', 15));
        $username = (string) config('mail.username', '');
        $password = (string) config('mail.password', '');

        if ($host === '') {
            throw new RuntimeException('SMTP_HOST is not configured. Set your SMTP server details in .env.');
        }
        if (!in_array($encryption, ['none', 'tls', 'ssl'], true)) {
            throw new RuntimeException('SMTP_ENCRYPTION must be one of: none, tls, ssl.');
        }

        $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => (bool) config('mail.verify_peer', true),
                'verify_peer_name' => (bool) config('mail.verify_peer', true),
                'peer_name' => $host,
                'SNI_enabled' => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($socket)) {
            throw new RuntimeException(sprintf('Could not connect to SMTP server %s:%d (%s).', $host, $port, $errstr !== '' ? $errstr : 'connection failed'));
        }
        stream_set_timeout($socket, $timeout);

        try {
            self::expect($socket, [220], 'server greeting');
            $helo = 'EHLO ' . self::ehloDomain($fromEmail);
            self::command($socket, $helo, [250], 'EHLO');

            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', [220], 'STARTTLS');
                $method = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $method |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                if (!@stream_socket_enable_crypto($socket, true, $method)) {
                    throw new RuntimeException('Could not negotiate TLS encryption with the SMTP server.');
                }
                self::command($socket, $helo, [250], 'EHLO after STARTTLS');
            }

            if ($username !== '') {
                self::command($socket, 'AUTH LOGIN', [334], 'AUTH LOGIN');
                self::command($socket, base64_encode($username), [334], 'SMTP username');
                self::command($socket, base64_encode($password), [235], 'SMTP authentication');
            }

            self::command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250], 'MAIL FROM');
            self::command($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251], 'RCPT TO');
            self::command($socket, 'DATA', [354], 'DATA');

            $stuffed = preg_replace('/^\./m', '..', $rawMessage) ?? $rawMessage;
            if (@fwrite($socket, $stuffed . "\r\n.\r\n") === false) {
                throw new RuntimeException('Could not write the message to the SMTP server.');
            }
            self::expect($socket, [250], 'message delivery');
            @fwrite($socket, "QUIT\r\n");
            @fgets($socket, 515);
        } finally {
            if (is_resource($socket)) {
                fclose($socket);
            }
        }
    }

    /** @param resource $socket */
    private static function command($socket, string $command, array $expectedCodes, string $context): void
    {
        if (@fwrite($socket, $command . "\r\n") === false) {
            throw new RuntimeException('SMTP connection closed while sending ' . $context . '.');
        }
        self::expect($socket, $expectedCodes, $context);
    }

    /**
     * @param resource $socket
     * @param array<int,int> $expectedCodes
     */
    private static function expect($socket, array $expectedCodes, string $context): void
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        if ($response === '') {
            throw new RuntimeException('No response from the SMTP server during ' . $context . '.');
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException('SMTP server rejected ' . $context . ' (response ' . trim($response) . ').');
        }
    }

    private static function ehloDomain(string $fromEmail): string
    {
        $domain = substr(strrchr($fromEmail, '@') ?: 'localhost', 1);
        return preg_match('/^[A-Za-z0-9.-]+$/', $domain) ? $domain : 'localhost';
    }

    private static function formatAddress(string $email, string $name): string
    {
        $name = trim(self::cleanHeader($name));
        if ($name === '') {
            return '<' . $email . '>';
        }
        $encoded = preg_match('/[^\x20-\x7E]/', $name)
            ? mb_encode_mimeheader($name, 'UTF-8', 'B', '')
            : '"' . addcslashes($name, '"\\') . '"';
        return $encoded . ' <' . $email . '>';
    }

    private static function cleanHeader(string $value): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $value));
    }

    private static function htmlToText(string $html): string
    {
        $text = preg_replace('#<(style|script)[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $text = preg_replace('#<br\s*/?>#i', "\n", $text) ?? $text;
        $text = preg_replace('#</(p|div|h1|h2|h3|li|tr|table)>#i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n\s*\n\s*\n+/", "\n\n", $text) ?? $text;
        return trim($text);
    }
}
