<?php
/**
 * E-mail sender. Every message is stored in the email_outbox table (so it can be inspected on a machine
 * without a mail server). 'mail_driver' decides how it is delivered:
 *   log   - outbox only (default, perfect for XAMPP / demos)
 *   mail  - also PHP mail()
 *   smtp  - real delivery through an SMTP server (Gmail, Brevo, Mailgun, Mailtrap ...), multipart HTML + plain text
 */
class Mailer
{
    /** Absolute URL for a relative link such as "index.php?route=loans/index". */
    public static function absoluteUrl(?string $link): ?string
    {
        return $link ? config('base_url') . '/' . ltrim($link, '/') : null;
    }

    public static function renderHtml(string $subject, string $text, ?string $link = null, string $label = 'Open the library'): string
    {
        $bodyHtml = '<p>' . nl2br(e($text), false) . '</p>';
        $actionUrl = self::absoluteUrl($link);
        $actionLabel = $label;
        ob_start();
        require BASE_PATH . '/app/views/mail/layout.php';
        return (string) ob_get_clean();
    }

    /** Build the raw RFC 5322 message (multipart/alternative: plain text + HTML). */
    public static function buildMessage(string $to, string $subject, string $text, ?string $html): string
    {
        $from = Smtp::clean(config('mail_from'));
        $fromName = trim(str_replace(["\r", "\n", '"'], '', (string) config('mail_from_name')));
        $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $headers = [
            'Date: ' . date('r'),
            'From: ' . ($fromName !== '' ? $enc($fromName) . " <$from>" : $from),
            'To: ' . Smtp::clean($to),
            'Subject: ' . $enc(str_replace(["\r", "\n"], ' ', $subject)),
            'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . (parse_url((string) config('base_url'), PHP_URL_HOST) ?: 'localhost') . '>',
            'MIME-Version: 1.0',
        ];
        if ($html === null) {
            $headers[] = 'Content-Type: text/plain; charset=utf-8';
            $headers[] = 'Content-Transfer-Encoding: quoted-printable';
            return implode("\r\n", $headers) . "\r\n\r\n" . quoted_printable_encode($text);
        }
        $boundary = 'b_' . bin2hex(random_bytes(8));
        $headers[] = "Content-Type: multipart/alternative; boundary=\"$boundary\"";
        $body = "--$boundary\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n" . quoted_printable_encode($text)
              . "\r\n--$boundary\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n" . quoted_printable_encode($html)
              . "\r\n--$boundary--";
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    public static function send(?int $userId, string $to, string $subject, string $body, ?string $link = null): bool
    {
        $driver = (string) config('mail_driver');
        $status = 'logged';
        $subject = str_replace(["\r", "\n"], ' ', $subject);
        if ($driver === 'smtp' || $driver === 'mail') {
            $html = self::renderHtml($subject, $body, $link);
            $raw = self::buildMessage($to, $subject, $body, $html);
            if ($driver === 'smtp') {
                $smtp = new Smtp((string) config('smtp_host'), (int) config('smtp_port'), (string) config('smtp_secure'),
                    (string) config('smtp_user'), (string) config('smtp_pass'), (int) config('smtp_timeout'));
                [$ok, $error] = $smtp->send((string) config('mail_from'), [$to], $raw);
                $status = $ok ? 'sent' : 'failed';
                if (!$ok) {
                    error_log('Library mail error: ' . $error);
                }
            } else {
                [$hdr, $msgBody] = explode("\r\n\r\n", $raw, 2);
                $hdr = preg_replace('/^(To|Subject): .*\r\n/m', '', $hdr . "\r\n");
                $status = @mail(Smtp::clean($to), '=?UTF-8?B?' . base64_encode($subject) . '?=', $msgBody, trim($hdr)) ? 'sent' : 'failed';
            }
        }
        Database::run('INSERT INTO email_outbox (user_id, to_email, subject, body, status, created_at) VALUES (?,?,?,?,?,?)',
            [$userId, $to, mb_substr($subject, 0, 200), $body, $status, date('Y-m-d H:i:s')]);
        return $status !== 'failed';
    }

    public static function recent(int $limit = 50): array
    {
        return Database::all('SELECT * FROM email_outbox ORDER BY id DESC LIMIT ' . (int) $limit);
    }

    /** Notify a member in-app AND by e-mail in one call. */
    public static function notifyUser(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        Notification::push($userId, $type, $title, $message, $link);
        $user = User::find($userId);
        if ($user) {
            self::send($userId, $user['email'], '[Library] ' . $title, "Dear {$user['full_name']},\n\n$message\n\nLibrary Management System", $link);
        }
    }
}
