<?php
//This file was created independently by me.
// From a foundation in the labs, I built this class myself, using cURL to connect to Paystack and run requests.
class Paystack
{
    // Can be changed for testing, normally Paystack's real address
    private function baseUrl()
    {
        return defined('PAYSTACK_API') ? PAYSTACK_API : "https://api.paystack.co";
    }

    // True when the Paystack keys have been added
    public static function isConfigured()
    {
        return PAYSTACK_SECRET_KEY !== '' && PAYSTACK_PUBLIC_KEY !== '';
    }

    // True when the site is using test keys
    public static function isTestMode()
    {
        return strpos(PAYSTACK_SECRET_KEY, 'sk_test_') === 0;
    }

    // Sends a request to Paystack and returns the "data" part of the reply
    private function request($method, $path, $body = null)
    {
        $ch = curl_init($this->baseUrl() . $path);
        $headers = ["Authorization: Bearer " . PAYSTACK_SECRET_KEY, "Content-Type: application/json"];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CUSTOMREQUEST  => $method,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new Exception("Could not reach Paystack: " . $err);
        }
        $reply = json_decode($raw, true);
        if (!is_array($reply) || empty($reply['status'])) {
            throw new Exception("Paystack: " . ($reply['message'] ?? "unexpected reply"));
        }
        return $reply['data'] ?? [];
    }

    // Starts a payment, returns the link to Paystack's payment page
    // Paystack counts money in cents, so KES 600 is sent as 60000
    public function initialize($email, $amount, $reference, $callbackUrl, $metadata = [])
    {
        $data = $this->request("POST", "/transaction/initialize", [
            "email"        => $email,
            "amount"       => (int)round($amount * 100),
            "currency"     => CURRENCY,
            "reference"    => $reference,
            "callback_url" => $callbackUrl,
            "channels"     => ["mobile_money", "card"],
            "metadata"     => $metadata,
        ]);
        if (empty($data['authorization_url'])) {
            throw new Exception("Paystack did not return a payment link.");
        }
        return $data['authorization_url'];
    }

    // Asks Paystack what really happened to a payment
    public function verify($reference)
    {
        return $this->request("GET", "/transaction/verify/" . rawurlencode($reference));
    }

    // A webhook is only trusted if Paystack signed it with the secret key
    public static function validSignature($rawBody, $signature)
    {
        if (!self::isConfigured() || $signature === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha512', $rawBody, PAYSTACK_SECRET_KEY), $signature);
    }
}
