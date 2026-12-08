<?php

require_once __DIR__ . "/../common.php";
$data = json_decode(file_get_contents("php://input"), true);

try {
    $user = getUser($db, $ADMIN_USERNAMES ?? [], $STAFF_USERNAMES ?? []);
    if ($user == false) {
        jsonResponse([
            "status" => "fail",
            "data" => [
                "session" => "Invalid session."
            ]
        ], 401);
    }

    switch ($_SERVER["REQUEST_METHOD"]) {
        case "POST":
            $password = $data["password"] ?? "";

            if (strlen($password) < 8) {
                jsonResponse([
                    "status" => "fail",
                    "data" => [
                        "password" => "Password must be at least 8 characters long."
                    ]
                ], 400);
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);

            executePreparedQuery($db, <<<SQL
                UPDATE `users`
                SET `hash` = :hash
                WHERE `id` = :id
            SQL, [
                ":hash" => $hash,
                ":id" => $user["id"]
            ], function() {
                jsonResponse([
                    "status" => "error",
                    "message" => "Failed to update password."
                ], 500);
            });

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
