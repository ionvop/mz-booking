<?php

require_once __DIR__ . "/../../common.php";

try {
    switch ($_SERVER["REQUEST_METHOD"]) {
        case "GET":
            if ($GOOGLE_CLIENT_ID == "") {
                jsonResponse([
                    "status" => "error",
                    "message" => "Google sign-in is not configured."
                ], 500);
            }

            $query = http_build_query([
                "client_id" => $GOOGLE_CLIENT_ID,
                "redirect_uri" => getAppBaseUrl() . "api/auth/google/callback/",
                "response_type" => "code",
                "scope" => "openid email profile",
                "access_type" => "online",
                "prompt" => "select_account"
            ]);

            header("Location: https://accounts.google.com/o/oauth2/v2/auth?" . $query);
            exit;
        default:
            jsonResponse([
                "status" => "error",
                "message" => "Method not allowed."
            ], 405);
    }
} catch (Exception $e) {
    jsonResponse([
        "status" => "error",
        "message" => $e->getMessage()
    ], 500);
}
