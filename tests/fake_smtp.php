<?php
/** Minimal SMTP server for the tests:  php tests/fake_smtp.php <port> <output-file>   (handles ONE connection, AUTH PLAIN/LOGIN). */
[$self, $port, $out] = $argv + [null, 2525, '/tmp/fake_smtp.txt'];
$srv = stream_socket_server("tcp://127.0.0.1:$port", $errno, $errstr);
if (!$srv) { fwrite(STDERR, "listen failed: $errstr\n"); exit(1); }
$conn = stream_socket_accept($srv, 15);
if (!$conn) { exit(2); }
$say = fn(string $s) => fwrite($conn, $s . "\r\n");
$say('220 fake.smtp ESMTP ready');
$log = '';
$inData = false;
$data = '';
while (($line = fgets($conn)) !== false) {
    $line = rtrim($line, "\r\n");
    if ($inData) {
        if ($line === '.') { $inData = false; $say('250 queued'); continue; }
        $data .= $line . "\n";
        continue;
    }
    $log .= "$line\n";
    $cmd = strtoupper(substr($line, 0, 4));
    if ($cmd === 'EHLO') { fwrite($conn, "250-fake.smtp\r\n250-AUTH PLAIN LOGIN\r\n250 8BITMIME\r\n"); }
    elseif ($cmd === 'AUTH') {
        if (stripos($line, 'AUTH PLAIN') === 0) { $say(strpos(base64_decode(substr($line, 11)), "\0user\0secret") !== false ? '235 ok' : '535 bad credentials'); }
        else { $say('334 VXNlcm5hbWU6'); }
    }
    elseif ($cmd === 'MAIL' || $cmd === 'RCPT') { $say('250 ok'); }
    elseif ($cmd === 'DATA') { $say('354 go'); $inData = true; }
    elseif ($cmd === 'QUIT') { $say('221 bye'); break; }
    else { $say('250 ok'); }
}
file_put_contents($out, $log . "---DATA---\n" . $data);
