<?php
require_once dirname(__DIR__, 2) . '/config/config.php';

class Mailer
{
    private const API_URL = 'https://api.brevo.com/v3/smtp/email';

    public static function send($toEmail, $toName, $subject, $htmlContent)
    {
        $apiKey = BREVO_API_KEY;
        if ($apiKey === '' || !filter_var(MAIL_FROM_EMAIL, FILTER_VALIDATE_EMAIL)
            || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            self::log('Brevo email is not configured with valid sender, recipient, and API key settings.');
            return false;
        }

        if (!function_exists('curl_init')) {
            self::log('The cURL extension is unavailable; Brevo email was not sent.');
            return false;
        }

        $payload = json_encode([
            'sender' => [
                'email' => MAIL_FROM_EMAIL,
                'name' => MAIL_FROM_NAME,
            ],
            'to' => [[
                'email' => $toEmail,
                'name' => $toName,
            ]],
            'subject' => $subject,
            'htmlContent' => $htmlContent,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            self::log('Unable to encode the Brevo email request: ' . json_last_error_msg());
            return false;
        }

        $handle = curl_init(self::API_URL);
        if ($handle === false) {
            self::log('Unable to initialize the Brevo cURL request.');
            return false;
        }

        $configured = curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'api-key: ' . $apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 10,
        ]);
        if (!$configured) {
            curl_close($handle);
            self::log('Unable to configure the Brevo cURL request.');
            return false;
        }

        $response = curl_exec($handle);
        $httpCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);

        if ($response === false) {
            self::log('Brevo cURL request failed: ' . self::redact($curlError, $apiKey, $toEmail));
            return false;
        }

        if (!in_array($httpCode, [200, 201], true)) {
            $details = substr((string) $response, 0, 1500);
            self::log(sprintf(
                'Brevo rejected the email request with HTTP %d: %s',
                $httpCode,
                self::redact($details, $apiKey, $toEmail)
            ));
            return false;
        }

        return true;
    }

    private static function redact($message, $apiKey, $email)
    {
        $message = str_replace($apiKey, '[redacted]', (string) $message);
        $message = str_replace($email, '[recipient]', $message);
        $message = preg_replace('/(?<!\d)\d{6}(?!\d)/', '[code]', $message);
        return preg_replace('/\s+/', ' ', trim($message));
    }

    private static function log($message)
    {
        if (function_exists('app_log')) {
            app_log('[Mailer] ' . $message);
            return;
        }
        error_log('[Mailer] ' . $message);
    }
}
