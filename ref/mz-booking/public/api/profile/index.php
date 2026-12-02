<?php

require_once __DIR__ . "/../common.php";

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
        case "GET":
            jsonResponse([
                "status" => "success",
                "data" => [
                    "user" => [
                        "id" => (int) $user["id"],
                        "username" => $user["username"],
                        "full_name" => $user["full_name"],
                        "email" => $user["email"],
                        "avatar_path" => $user["avatar_path"],
                        "created_at" => formatUtcTimestamp($user["created_at"]),
                        "role" => $user["role"]
                    ]
                ]
            ]);
            break;
        case "POST":
            if (($_POST["_method"] ?? null) !== "PUT") {
                jsonResponse([
                    "status" => "error",
                    "message" => "Method not allowed."
                ], 405);
            }

            $errors = [];

            $fullName = trim($_POST["full_name"] ?? "");
            if (strlen($fullName) > 100) {
                $errors["full_name"] = "Enter a full name of 100 characters or fewer.";
            }

            $email = trim($_POST["email"] ?? "");
            if ($email !== "" && (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 255)) {
                $errors["email"] = "Enter a valid email address.";
            }

            if ($email !== "" && count($errors) === 0) {
                $emailOwner = executePreparedQuery($db, <<<SQL
                    SELECT `id` FROM `users` WHERE `email` = :email AND `id` != :id
                SQL, [
                    ":email" => $email,
                    ":id" => $user["id"]
                ]);

                if ($emailOwner === false) {
                    jsonResponse([
                        "status" => "error",
                        "message" => "Could not check email availability."
                    ], 500);
                }

                if ($emailOwner->fetchArray(SQLITE3_ASSOC) !== false) {
                    $errors["email"] = "That email address is already in use.";
                }
            }

            $avatar = $_FILES["avatar"] ?? null;
            $avatarExtension = null;

            if ($avatar !== null && $avatar["error"] !== UPLOAD_ERR_NO_FILE) {
                if ($avatar["error"] !== UPLOAD_ERR_OK) {
                    $errors["avatar"] = "Could not upload the image. Please try again.";
                } elseif ($avatar["size"] > 2 * 1024 * 1024) {
                    $errors["avatar"] = "Choose an image smaller than 2 MB.";
                } else {
                    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                    $avatarMime = $fileInfo->file($avatar["tmp_name"]);
                    $allowedAvatars = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png"
                    ];

                    if (!isset($allowedAvatars[$avatarMime])) {
                        $errors["avatar"] = "Upload a JPG or PNG image.";
                    } else {
                        $avatarExtension = $allowedAvatars[$avatarMime];
                    }
                }
            }

            if (count($errors) > 0) {
                jsonResponse([
                    "status" => "fail",
                    "data" => $errors
                ], 400);
            }

            $avatarPath = $user["avatar_path"];
            $newAvatarPath = null;

            if ($avatarExtension !== null) {
                $avatarDirectory = __DIR__ . "/../uploads/avatars";

                if (!is_dir($avatarDirectory) && !mkdir($avatarDirectory, 0775, true) && !is_dir($avatarDirectory)) {
                    jsonResponse([
                        "status" => "error",
                        "message" => "Could not store the avatar."
                    ], 500);
                }

                $newAvatarPath = uniqid("avatar-") . "." . $avatarExtension;

                if (!move_uploaded_file($avatar["tmp_name"], $avatarDirectory . "/" . $newAvatarPath)) {
                    jsonResponse([
                        "status" => "error",
                        "message" => "Could not store the avatar."
                    ], 500);
                }

                $avatarPath = $newAvatarPath;
            }

            $updateFailed = false;
            executePreparedQuery($db, <<<SQL
                UPDATE `users` SET `full_name` = :full_name, `email` = :email, `avatar_path` = :avatar_path WHERE `id` = :id
            SQL, [
                ":full_name" => $fullName !== "" ? $fullName : null,
                ":email" => $email !== "" ? $email : null,
                ":avatar_path" => $avatarPath,
                ":id" => $user["id"]
            ], function () use (&$updateFailed) {
                $updateFailed = true;
            });

            if ($updateFailed) {
                if ($newAvatarPath !== null) {
                    @unlink(__DIR__ . "/../uploads/avatars/" . $newAvatarPath);
                }
                jsonResponse([
                    "status" => "error",
                    "message" => "Could not save your profile."
                ], 500);
            }

            if ($newAvatarPath !== null && $user["avatar_path"] && $user["avatar_path"] !== $newAvatarPath) {
                $oldAvatarPath = __DIR__ . "/../uploads/avatars/" . basename($user["avatar_path"]);
                if (is_file($oldAvatarPath)) {
                    unlink($oldAvatarPath);
                }
            }

            $updated = executePreparedQuery($db, <<<SQL
                SELECT * FROM `users` WHERE `id` = :id
            SQL, [
                ":id" => $user["id"]
            ])->fetchArray(SQLITE3_ASSOC);

            jsonResponse([
                "status" => "success",
                "data" => [
                    "user" => [
                        "id" => (int) $updated["id"],
                        "username" => $updated["username"],
                        "full_name" => $updated["full_name"],
                        "email" => $updated["email"],
                        "avatar_path" => $updated["avatar_path"],
                        "created_at" => formatUtcTimestamp($updated["created_at"]),
                        "role" => $user["role"]
                    ]
                ]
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