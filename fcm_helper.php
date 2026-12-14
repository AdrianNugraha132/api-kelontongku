<?php
require_once __DIR__ . '/config/firebase_config.php';
require_once __DIR__ . '/vendor/autoload.php';

use Google\Auth\Credentials\ServiceAccountCredentials;

function getFcmAccessToken(&$debugError = null)
{
    try {
        $scopes = ['https://www.googleapis.com/auth/firebase.messaging'];
        $credentials = new ServiceAccountCredentials($scopes, SERVICE_ACCOUNT_PATH);
        $token = $credentials->fetchAuthToken();
        return $token['access_token'] ?? null;
    } catch (\Throwable $e) {
        $debugError = $e->getMessage();
        return null;
    }
}

function sendFcmNotification($fcmToken, $title, $body, $data = [])
{
    $debugError = null;
    $accessToken = getFcmAccessToken($debugError);
    if (!$accessToken) {
        return ["error" => "Gagal mendapatkan access token", "detail" => $debugError];
    }

    $url = "https://fcm.googleapis.com/v1/projects/" . FIREBASE_PROJECT_ID . "/messages:send";
    $payload = [
        "message" => [
            "token" => $fcmToken,
            "notification" => ["title" => $title, "body" => $body],
            "android" => [
                "notification" => [
                    "channel_id" => "kelontongku_channel",
                    "default_sound" => true
                ]
            ],
            "data" => array_map("strval", $data)
        ]
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $accessToken",
            "Content-Type: application/json"
        ],
        CURLOPT_RETURNTRANSFER => true
    ]);

    $rawResponse = curl_exec($ch);
    return json_decode($rawResponse, true);
}