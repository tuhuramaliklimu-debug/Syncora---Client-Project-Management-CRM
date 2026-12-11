<?php
// app/helpers/Mailer.php — Minimal email sender (no dependencies).
//
// Option A, Brevo HTTPS API (use this on Railway: its Free/Hobby plans block SMTP ports):
//   BREVO_API_KEY=<key from Brevo → SMTP & API → API Keys>
//   MAIL_FROM=you@gmail.com (a sender verified in Brevo)  MAIL_FROM_NAME=Syncora
// Option B, SMTP (works locally / on hosts that allow ports 465/587):
//   MAIL_HOST=smtp.gmail.com  MAIL_PORT=587  MAIL_ENCRYPTION=tls   (tls = STARTTLS, ssl = port 465, none = local test server)
//   MAIL_USERNAME=you@gmail.com  MAIL_PASSWORD=<16-char Gmail App Password>
//   MAIL_FROM=you@gmail.com  MAIL_FROM_NAME=Syncora
// BREVO_API_KEY wins when both are set.
// shortcut: one request per email, sent inline; move to a queue if volume grows.

class Mailer {
    private const TIMEOUT = 10; // seconds; a dead mail server must not hang the request for long

    public static function isConfigured(): bool {
        $hasTransport = (getenv('BREVO_API_KEY') ?: '') !== '' || (getenv('MAIL_HOST') ?: '') !== '';
        return $hasTransport && (getenv('MAIL_FROM') ?: getenv('MAIL_USERNAME') ?: '') !== '';
    }

    /**
     * Send one email. Returns true on success; logs and returns false on any failure (never throws).
     */
    public static function send(string $toEmail, string $toName, string $subject, string $text, string $html): bool {
        if (!self::isConfigured() || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if ((getenv('BREVO_API_KEY') ?: '') !== '') {
            return self::sendBrevo($toEmail, $toName, $subject, $text, $html);
        }
        $host = getenv('MAIL_HOST');
        $enc  = strtolower(getenv('MAIL_ENCRYPTION') ?: 'tls');
        $port = (int)(getenv('MAIL_PORT') ?: ($enc === 'ssl' ? 465 : 587));
        $user = getenv('MAIL_USERNAME') ?: '';
        $pass = getenv('MAIL_PASSWORD') ?: '';
        $from = getenv('MAIL_FROM') ?: $user;
        $fromName = getenv('MAIL_FROM_NAME') ?: 'Syncora';

        $sock = null;
        try {
            $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
            $sock = @stream_socket_client($remote, $errno, $errstr, self::TIMEOUT);
            if (!$sock) {
                throw new RuntimeException("connect $remote failed: $errstr");
            }
            stream_set_timeout($sock, self::TIMEOUT);

            self::expect($sock, 220);
            $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
            self::cmd($sock, $ehlo, 250);
            if ($enc === 'tls') {
                self::cmd($sock, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new RuntimeException('STARTTLS handshake failed');
                }
                self::cmd($sock, $ehlo, 250);
            }
            if ($user !== '') {
                self::cmd($sock, 'AUTH LOGIN', 334);
                self::cmd($sock, base64_encode($user), 334);
                self::cmd($sock, base64_encode($pass), 235);
            }
            self::cmd($sock, 'MAIL FROM:<' . self::addr($from) . '>', 250);
            self::cmd($sock, 'RCPT TO:<' . self::addr($toEmail) . '>', [250, 251]);
            self::cmd($sock, 'DATA', 354);

            $message = self::build($from, $fromName, $toEmail, $toName, $subject, $text, $html);
            // Dot-stuffing: a line starting with "." would otherwise end the message early.
            $message = preg_replace('/^\./m', '..', $message);
            fwrite($sock, $message . "\r\n.\r\n");
            self::expect($sock, 250);
            self::cmd($sock, 'QUIT', 221);
            return true;
        } catch (Throwable $e) {
            error_log('[Mailer] ' . $e->getMessage()); // never log the password
            return false;
        } finally {
            if ($sock) {
                fclose($sock);
            }
        }
    }

    /** Absolute URL for links inside emails (APP_URL in .env wins, e.g. http://localhost/Syncora/public). */
    public static function url(string $path): string {
        $base = getenv('APP_URL') ?: (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://'
            . ($_SERVER['HTTP_HOST'] ?? 'localhost')
            . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/')
        );
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }

    // ── Internals ─────────────────────────────────────────────────────────────

    /** Brevo transactional email API over HTTPS (port 443, which Railway allows). */
    private static function sendBrevo(string $toEmail, string $toName, string $subject, string $text, string $html): bool {
        $from = getenv('MAIL_FROM') ?: getenv('MAIL_USERNAME');
        $to   = ['email' => self::addr($toEmail)];
        if (self::clean($toName) !== '') {
            $to['name'] = self::clean($toName);
        }
        $payload = json_encode([
            'sender'      => ['name' => self::clean(getenv('MAIL_FROM_NAME') ?: 'Syncora'), 'email' => self::addr($from)],
            'to'          => [$to],
            'subject'     => self::clean($subject),
            'htmlContent' => $html,
            'textContent' => $text,
        ]);
        $url = getenv('BREVO_API_URL') ?: 'https://api.brevo.com/v3/smtp/email'; // override only for tests
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_HTTPHEADER     => ['api-key: ' . getenv('BREVO_API_KEY'), 'Content-Type: application/json', 'Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($code >= 200 && $code < 300) {
            return true;
        }
        error_log('[Mailer] Brevo send failed: HTTP ' . $code . ' ' . ($err ?: substr((string)$body, 0, 300))); // never log the key
        return false;
    }

    private static function build(string $from, string $fromName, string $to, string $toName,
                                  string $subject, string $text, string $html): string {
        $boundary = 'b' . bin2hex(random_bytes(12));
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::mailbox($fromName, $from),
            'To: ' . self::mailbox($toName, $to),
            'Subject: ' . self::header($subject),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . (explode('@', $from)[1] ?? 'syncora.local') . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        $part = fn(string $type, string $body) =>
            "--$boundary\r\nContent-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . rtrim(chunk_split(base64_encode($body), 76, "\r\n")) . "\r\n";

        return implode("\r\n", $headers) . "\r\n\r\n"
            . $part('text/plain', $text)
            . $part('text/html', $html)
            . "--$boundary--";
    }

    /** Strip CR/LF so data from the DB can never inject extra headers or SMTP commands. */
    private static function clean(string $s): string {
        return trim(str_replace(["\r", "\n"], ' ', $s));
    }

    private static function addr(string $email): string {
        return str_replace(['<', '>'], '', self::clean($email));
    }

    private static function header(string $value): string {
        $value = self::clean($value);
        return preg_match('/[^\x20-\x7E]/', $value) ? '=?UTF-8?B?' . base64_encode($value) . '?=' : $value;
    }

    private static function mailbox(string $name, string $email): string {
        $name = self::clean($name);
        return ($name === '' ? '' : self::header('"' . str_replace('"', '', $name) . '"') . ' ') . '<' . self::addr($email) . '>';
    }

    private static function cmd($sock, string $line, int|array $expect): void {
        fwrite($sock, $line . "\r\n");
        self::expect($sock, $expect);
    }

    private static function expect($sock, int|array $codes): void {
        $reply = '';
        while (($line = fgets($sock, 515)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') { // last line of a (multi-line) reply
                break;
            }
        }
        $code = (int)substr($reply, 0, 3);
        if (!in_array($code, (array)$codes, true)) {
            throw new RuntimeException('SMTP expected ' . implode('/', (array)$codes) . ', got: ' . trim($reply ?: 'no reply (timeout)'));
        }
    }
}
