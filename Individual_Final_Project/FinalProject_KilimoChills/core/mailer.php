<?php
/*
 * AI Contribution: 13%
 * Independent Contribution: 87%
 *
 * AI-assisted sections:
 *Used AI to help with the SMTP email sending logic,
including the handling of TLS and SSL connections, as well as the encoding of email headers for UTF-8 support.
 *
 * Independently developed:
 * Sending emails with PHP over SMTP
 * Secure connection to the email server (TLS and SSL)
 *Keeping accents readable in the email subject
 */
require_once __DIR__ . "/mail_cred.php";

class Mailer
{
    // Send one email to a list of valid addresses.
    public function send($recipients, $subject, $textBody)
    {

        $status = 'failed';
        $error = null;
        try {
            if (SMTP_HOST !== '') {
                $this->sendSmtp($recipients, $subject, $textBody);
                $status = 'sent';
            } elseif (function_exists('mail')) {
                $headers = "From: " . $this->fromHeader() . "\r\n"
                    . "Reply-To: " . MAIL_FROM . "\r\n"
                    . "MIME-Version: 1.0\r\n"
                    . "Content-Type: text/plain; charset=UTF-8\r\n";
                $ok = @mail(implode(', ', $recipients), $this->encodeHeader($subject), $textBody, $headers);
                $status = $ok ? 'sent' : 'failed';
                if (!$ok) {
                    $error = "The server could not send this email.";
                }
            } else {
                $error = "No mail method available.";
            }
        } catch (Exception $e) {
            $error = substr($e->getMessage(), 0, 250);
        }

        return ['status' => $status, 'error' => $error];
    }

    // The From line for the email, with accents encoded for UTF-8
    private function fromHeader()
    {
        return $this->encodeHeader(MAIL_FROM_NAME) . " <" . MAIL_FROM . ">";
    }

    // Keeps accents readable in the subject
    private function encodeHeader($text)
    {
        return preg_match('/[^\x20-\x7E]/', $text) ? "=?UTF-8?B?" . base64_encode($text) . "?=" : $text;
    }

    // Small SMTP sender, works with Gmail, Outlook or a hosting mail server
    private function sendSmtp($recipients, $subject, $body)
    {
        $host = (SMTP_SECURE === 'ssl' ? 'ssl://' : '') . SMTP_HOST;
        $socket = @fsockopen($host, (int)SMTP_PORT, $errno, $errstr, 15);
        if (!$socket) {
            throw new Exception("SMTP connection failed: $errstr ($errno)");
        }
        stream_set_timeout($socket, 15);

        $read = function () use ($socket) {
            $data = '';
            while (($line = fgets($socket, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $cmd = function ($command, $expect) use ($socket, $read) {
            if ($command !== null) {
                fwrite($socket, $command . "\r\n");
            }
            $reply = $read();
            if ((int)substr($reply, 0, 3) !== $expect) {
                throw new Exception("SMTP error: " . trim($reply));
            }
            return $reply;
        };

        $hostname = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $cmd(null, 220);
        $cmd("EHLO " . $hostname, 250);
        if (SMTP_SECURE === 'tls') {
            $cmd("STARTTLS", 220);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception("Could not start TLS encryption.");
            }
            $cmd("EHLO " . $hostname, 250);
        }
        if (SMTP_USER !== '') {
            $cmd("AUTH LOGIN", 334);
            $cmd(base64_encode(SMTP_USER), 334);
            $cmd(base64_encode(SMTP_PASS), 235);
        }
        $cmd("MAIL FROM:<" . MAIL_FROM . ">", 250);
        foreach ($recipients as $r) {
            $cmd("RCPT TO:<" . $r . ">", 250);
        }
        $cmd("DATA", 354);

        $headers = "From: " . $this->fromHeader() . "\r\n"
            . "To: " . implode(', ', $recipients) . "\r\n"
            . "Subject: " . $this->encodeHeader($subject) . "\r\n"
            . "Date: " . date('r') . "\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n";
        // Lines starting with "." must be doubled in SMTP
        $safeBody = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $body));
        $safeBody = str_replace("\n", "\r\n", $safeBody);
        $cmd($headers . "\r\n" . $safeBody . "\r\n.", 250);
        $cmd("QUIT", 221);
        fclose($socket);
    }
}
