<?php

require_once __DIR__ . "/../common.php";
$data = json_decode(file_get_contents("php://input"), true);

try {
    switch ($_SERVER["REQUEST_METHOD"]) {
        case "POST":
            $user = executePreparedQuery($db, <<<SQL
                SELECT * FROM `users` WHERE `username` = :username
            SQL, [
                ":username" => $data["username"]
            ])->fetchArray(SQLITE3_ASSOC);

            if ($user == false) {
                jsonResponse([
                    "status" => "fail",
                    "data" => [
                        "username" => "Invalid username or password."
                    ]
                ], 401);
            }

            if ($user["hash"] == null) {
                jsonResponse([
                    "status" => "fail",
                    "data" => [
                        "username" => "Invalid username or password."
                    ]
                ], 401);
            }

            if (password_verify($data["password"], $user["hash"]) == false) {
                jsonResponse([
                    "status" => "fail",
                    "data" => [
                        "username" => "Invalid username or password."
                    ]
                ], 401);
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

            jsonResponse([
                "status" => "success",
                "data" => null
            ]);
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