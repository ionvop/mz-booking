<?php

require_once __DIR__ . "/../../../common.php";

try {
    switch ($_SERVER["REQUEST_METHOD"]) {
        case "GET":
            if (isset($_GET["error"])) {
                header("Location: " . getAppBaseUrl());
                exit;
            }

            if (isset($_GET["code"]) == false) {
                jsonResponse([
                    "status" => "fail",
                    "data" => [
                        "code" => "Authorization code is required."
                    ]
                ], 400);
            }

            $tokenResponse = fetch("https://oauth2.googleapis.com/token", [
                "method" => "POST",
                "headers" => [
                    "Content-Type" => "application/x-www-form-urlencoded"
                ],
                "body" => http_build_query([
                    "code" => $_GET["code"],
                    "client_id" => $GOOGLE_CLIENT_ID,
                    "client_secret" => $GOOGLE_CLIENT_SECRET,
                    "redirect_uri" => getAppBaseUrl() . "api/auth/google/callback/",
                    "grant_type" => "authorization_code"
                ])
            ]);

            if ($tokenResponse["ok"] == false || isset($tokenResponse["json"]["access_token"]) == false) {
                jsonResponse([
                    "status" => "error",
                    "message" => "Failed to exchange the Google authorization code."
                ], 500);
            }

            $profileResponse = fetch("https://www.googleapis.com/oauth2/v3/userinfo", [
                "headers" => [
                    "Authorization" => "Bearer " . $tokenResponse["json"]["access_token"]
                ]
            ]);

            $profile = $profileResponse["json"];

            if ($profileResponse["ok"] == false || is_array($profile) == false || isset($profile["email"]) == false || isset($profile["name"]) == false || $profile["email"] == "" || $profile["name"] == "") {
                jsonResponse([
                    "status" => "error",
                    "message" => "Failed to load the Google profile."
                ], 500);
            }

            $user = executePreparedQuery($db, <<<SQL
                SELECT * FROM `users` WHERE `email` = :email
            SQL, [
                ":email" => $profile["email"]
            ])->fetchArray(SQLITE3_ASSOC);

            if ($user == false) {
                $baseUsername = strtolower(trim($profile["given_name"]));
                $username = $baseUsername;
                $suffix = 1;
                while (true) {
                    $taken = executePreparedQuery($db, <<<SQL
                        SELECT `id` FROM `users` WHERE `username` = :username
                    SQL, [
                        ":username" => $username
                    ])->fetchArray(SQLITE3_ASSOC);
                    if ($taken == false) break;
                    $username = $baseUsername . $suffix;
                    $suffix++;
                }

                $avatarPath = importRemoteAvatar($profile["picture"] ?? null);

                executePreparedQuery($db, <<<SQL
                    INSERT INTO `users` (`username`, `full_name`, `email`, `avatar_path`, `hash`)
                    VALUES (:username, :full_name, :email, :avatar_path, NULL)
                SQL, [
                    ":username" => $username,
                    ":full_name" => $profile["name"],
                    ":email" => $profile["email"],
                    ":avatar_path" => $avatarPath
                ], function() use ($avatarPath) {
                    if ($avatarPath !== null) {
                        @unlink(__DIR__ . "/../../../uploads/avatars/" . $avatarPath);
                    }
                    jsonResponse([
                        "status" => "error",
                        "message" => "Failed to create user."
                    ], 500);
                });

                $user = executePreparedQuery($db, <<<SQL
                    SELECT * FROM `users` WHERE `id` = :id
                SQL, [
                    ":id" => $db->lastInsertRowID()
                ])->fetchArray(SQLITE3_ASSOC);
            }

            $session = uniqid("session-");

            executePreparedQuery($db, <<<SQL
                UPDATE `users`
                SET `session` = :session
                WHERE `id` = :id
            SQL, [
                ":session" => $session,
                ":id" => $user["id"]
            ], function() {
                jsonResponse([
                    "status" => "error",
                    "message" => "Failed to create session."
                ], 500);
            });

            setcookie("session", $session, time() + 86400, "/");

            header("Location: " . getAppBaseUrl());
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
