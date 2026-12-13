<?php
/*
 * AI Contribution: 3%
 * Independent Contribution: 97%
 *
 * AI-assisted sections:
 * debbugging code and connection to the classes contentclass.php
 *
 *
 * Independently developed:
 * Contact form checks, content updates
 */
// Controller for editable website text and Contact Us messages
require_once __DIR__ . "/../classes/ContentClass.php";
require_once __DIR__ . "/NotificationController.php";

class ContentController
{
    private $contentModel;

    public function __construct()
    {
        $this->contentModel = new ContentClass();
    }

    // All website text as key => value
    public function getAllContent()
    {
        return $this->contentModel->getAllContent();
    }

    // Every block of website text
    public function getContentRows()
    {
        return $this->contentModel->getContentRows();
    }

    // Saves the website text, unknown keys are ignored
    public function updateContent($values)
    {
        foreach ((array)$values as $key => $value) {
            if (!preg_match('/^[a-z_]{1,50}$/', (string)$key)) {
                continue;
            }
            $this->contentModel->updateContent($key, clean_multiline($value));
        }
        return true;
    }

    // general contact + investor / partner enquiries
    public static function enquiryTypes()
    {
        return [
            'general'             => 'General question',
            'investor'            => 'Investor',
            'ngo'                 => 'NGO',
            'county'              => 'County government',
            'development_partner' => 'Development partner',
            'other'               => 'Other partner',
        ];
    }

    // Validate and save a Contact Us or partner enquiry
    public function sendEnquiry($data)
    {
        $types   = self::enquiryTypes();
        $type    = isset($types[$data['enquiry_type'] ?? '']) ? $data['enquiry_type'] : 'general';
        $org     = clean_text($data['organisation'] ?? '');
        $name    = format_name($data['sender_name'] ?? '');
        $email   = normalize_email($data['sender_email'] ?? '');
        $phoneIn = clean_text($data['sender_phone'] ?? '');
        $subject = clean_text($data['subject'] ?? '');
        $body    = clean_multiline($data['message_body'] ?? '');

        // Phone is optional, but if given it must be a real Kenyan number
        $phone = '';
        if ($phoneIn !== '') {
            $phone = normalize_ke_phone($phoneIn);
            if ($phone === false) {
                return ['success' => false, 'error' => "Please enter a valid Kenyan phone number, e.g. 0712 345 678, or leave it empty."];
            }
        }
        if ($e = name_error($name)) {
            return ['success' => false, 'error' => $e];
        }
        if ($e = email_error($email)) {
            return ['success' => false, 'error' => $e];
        }
        if (text_length($body) < 10) {
            return ['success' => false, 'error' => "Please write a short message (at least 10 characters)."];
        }

        if ($subject === '' && $type !== 'general') {
            $subject = $types[$type] . " enquiry" . ($org !== '' ? " from " . $org : "");
        }
        if ($name === '' || $email === '' || $subject === '' || $body === '') {
            return ['success' => false, 'error' => "Please fill in your name, email and message."];
        }
        if (text_length($subject) > 150 || text_length($org) > 150 || text_length($body) > 5000) {
            return ['success' => false, 'error' => "One of the fields is too long."];
        }
        if ($type !== 'general' && $org === '') {
            return ['success' => false, 'error' => "Please tell us which organisation you represent."];
        }

        $ok = $this->contentModel->addEnquiry($type, $org !== '' ? $org : null, $name, $email, $phone !== '' ? $phone : null, $subject, $body);
        if (!$ok) {
            return ['success' => false, 'error' => "Your message could not be sent."];
        }
        (new NotificationController())->enquiryReceived([
            'enquiry_type' => $type, 'organisation' => $org, 'sender_name' => $name, 'sender_email' => $email,
            'sender_phone' => $phone, 'subject' => $subject, 'message_body' => $body,
        ]);
        return ['success' => true];
    }

    // All messages
    public function getAllEnquiries($type = null)
    {
        $type = isset(self::enquiryTypes()[$type ?? '']) ? $type : null;
        return $this->contentModel->getAllEnquiries($type);
    }

    // Marks a message as read
    public function markEnquiryRead($id)
    {
        $cleanId = filter_var($id, FILTER_VALIDATE_INT);
        return $cleanId ? $this->contentModel->markEnquiryRead($cleanId) : false;
    }

    // Unread messages
    public function countUnreadEnquiries()
    {
        return $this->contentModel->countUnreadEnquiries();
    }
}
