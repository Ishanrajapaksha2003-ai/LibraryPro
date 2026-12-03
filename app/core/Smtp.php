<?php
/** Minimal SMTP client: implicit TLS (ssl), STARTTLS (tls) or plain, AUTH PLAIN / LOGIN. No external library needed. */
class Smtp
{
    /** @var resource|null */
    private $fp = null;
    private string $log = '';

    public function __construct(private string $host, private int $port, private string $secure = 'tls',
                                private string $user = '', private string $pass = '', private int $timeout = 10) {}

    public function transcript(): string
    {
        return $this->log;
    }

    private function read(): array
    {
        $text = '';
        while (($line = fgets($this->fp, 1024)) !== false) {
            $text .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $this->log .= 'S: ' . $text;
        return [(int) substr($text, 0, 3), $text];
    }

    private function cmd(string $line, array $expect): string
    {
        $this->log .= 'C: ' . (stripos($line, 'AUTH') === 0 || preg_match('/^[A-Za-z0-9+\/=]{8,}$/', $line) ? '[hidden]' : $line) . "\n";
        fwrite($this->fp, $line . "\r\n");
        [$code, $text] = $this->read();
        if (!in_array($code, $expect, true)) {
            throw new RuntimeException('SMTP error: ' . trim($text));
        }
        return $text;
    }

    /** @param string[] $recipients @return array [ok, error] */
    public function send(string $from, array $recipients, string $rawMessage): array
    {
        try {
            $remote = ($this->secure === 'ssl' ? 'ssl://' : 'tcp://') . $this->host . ':' . $this->port;
            $this->fp = @stream_socket_client($remote, $errno, $errstr, $this->timeout);
            if (!$this->fp) {
                throw new RuntimeException("Cannot connect to {$this->host}:{$this->port} ($errstr)");
            }
            stream_set_timeout($this->fp, $this->timeout);
            [$code, $text] = $this->read();
            if ($code !== 220) {
                throw new RuntimeException('SMTP greeting failed: ' . trim($text));
            }
            $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
            $caps = $this->cmd($ehlo, [250]);
            if ($this->secure === 'tls') {
                $this->cmd('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($this->fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Could not start TLS');
                }
                $caps = $this->cmd($ehlo, [250]);
            }
            if ($this->user !== '') {
                if (preg_match('/AUTH[^\n]*\bPLAIN\b/i', $caps)) {
                    $this->cmd('AUTH PLAIN ' . base64_encode("\0{$this->user}\0{$this->pass}"), [235]);
                } else {
                    $this->cmd('AUTH LOGIN', [334]);
                    $this->cmd(base64_encode($this->user), [334]);
                    $this->cmd(base64_encode($this->pass), [235]);
                }
            }
            $this->cmd('MAIL FROM:<' . self::clean($from) . '>', [250]);
            foreach ($recipients as $to) {
                $this->cmd('RCPT TO:<' . self::clean($to) . '>', [250, 251]);
            }
            $this->cmd('DATA', [354]);
            $data = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $rawMessage));
            fwrite($this->fp, str_replace("\n", "\r\n", $data) . "\r\n.\r\n");
            [$code, $text] = $this->read();
            if ($code !== 250) {
                throw new RuntimeException('Message rejected: ' . trim($text));
            }
            @$this->cmd('QUIT', [221]);
            return [true, ''];
        } catch (Throwable $ex) {
            return [false, $ex->getMessage()];
        } finally {
            if (is_resource($this->fp)) {
                fclose($this->fp);
            }
        }
    }

    /** Remove anything that could inject extra SMTP commands or headers. */
    public static function clean(string $value): string
    {
        return trim(str_replace(["\r", "\n", '<', '>', "\0"], '', $value));
    }
}
