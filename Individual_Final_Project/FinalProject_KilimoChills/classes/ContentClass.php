<?php
/*
 * AI Contribution: 3%
 * Independent Contribution: 97%
 *
 * AI-assisted sections:
 * Ideas on the formation of the content class so as to enable the owners to edit the site directly from the admin panel
 * Independently developed:
 * Editable site content, enquiries, settings
 * Wrote the site content stored here (from Tracy)
 */
// Website text, enquiries and settings
require_once __DIR__ . "/../core/db_class.php";

class ContentClass extends Database
{
    // Website content

    public function getAllContent()
    {
        $rows = $this->fetchAll("SELECT content_key, content_value FROM kc_site_content");
        $content = [];
        foreach ($rows as $row) {
            $content[$row['content_key']] = $row['content_value'];
        }
        return $content;
    }

    // Every block of website text
    public function getContentRows()
    {
        return $this->fetchAll("SELECT * FROM kc_site_content ORDER BY sort_order ASC, content_label ASC");
    }

    // Saves one block of website text
    public function updateContent($key, $value)
    {
        return $this->execute("UPDATE kc_site_content SET content_value = ? WHERE content_key = ?", [$value, $key]);
    }

    // Enquiries

    public function addEnquiry($type, $organisation, $name, $email, $phone, $subject, $body)
    {
        $sql = "INSERT INTO kc_enquiries (enquiry_type, organisation, sender_name, sender_email, sender_phone, subject, message_body)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        return $this->execute($sql, [$type, $organisation, $name, $email, $phone, $subject, $body]);
    }

    // Messages, newest first, optionally by type
    public function getAllEnquiries($type = null)
    {
        if ($type) {
            return $this->fetchAll("SELECT * FROM kc_enquiries WHERE enquiry_type = ? ORDER BY is_read ASC, sent_at DESC", [$type]);
        }
        return $this->fetchAll("SELECT * FROM kc_enquiries ORDER BY is_read ASC, sent_at DESC");
    }

    // Marks a message as read
    public function markEnquiryRead($id)
    {
        return $this->execute("UPDATE kc_enquiries SET is_read = 1 WHERE enquiry_id = ?", [$id]);
    }

    // Unread messages for the sidebar badge
    public function countUnreadEnquiries()
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM kc_enquiries WHERE is_read = 0");
        return (int)($row['total'] ?? 0);
    }

    // Settings

    public function getSetting($key)
    {
        $row = $this->fetchOne("SELECT setting_value FROM kc_settings WHERE setting_key = ?", [$key]);
        return $row['setting_value'] ?? null;
    }

    // Saves one setting
    public function setSetting($key, $value)
    {
        return $this->execute(
            "INSERT INTO kc_settings (setting_key, setting_value) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            [$key, $value]
        );
    }
}
