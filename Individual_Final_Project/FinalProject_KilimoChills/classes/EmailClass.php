<?php
require_once __DIR__ . "/../core/db_class.php";

class EmailClass extends Database
{
    // Saves a copy of a sent email
    public function addLog($recipient, $subject, $body, $status, $error)
    {
        return $this->execute(
            "INSERT INTO kc_email_log (recipient, subject, body, send_status, error_text) VALUES (?, ?, ?, ?, ?)",
            [$recipient, mb_substr($subject, 0, 200), $body, $status, $error]
        );
    }

    // Latest emails sent
    public function getLog($limit = 200)
    {
        return $this->fetchAll("SELECT * FROM kc_email_log ORDER BY email_id DESC LIMIT " . (int)$limit);
    }
}
