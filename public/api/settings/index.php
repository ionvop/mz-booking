<?php

require_once __DIR__ . "/../common.php";
$data = json_decode(file_get_contents("php://input"), true);

$courtNamesBySport = [
    "Badminton" => ["Court 01", "Court 02", "Court 03", "Court 04"],
    "Pickleball" => ["Court 01", "Court 02"]
];
$defaultRates = [
    "Badminton" => 170,
    "Pickleball" => 180
];

function settingsFailure(string $message, int $status = 500): never {
    jsonResponse([
        "status" => "error",
        "message" => $message
    ], $status);
}

/**
 * Fills in any missing or invalid rate with its default and drops unknown sports.
 */
function settingsNormalizeRates(mixed $rates, array $defaultRates): array {
    $rates = is_array($rates) ? $rates : [];
    $normalized = [];

    foreach ($defaultRates as $sport => $default) {
        $value = $rates[$sport] ?? null;
        $normalized[$sport] = is_numeric($value) && (float) $value >= 0 ? $value + 0 : $default;
    }

    return $normalized;
}

/**
 * Keeps only known court names for each sport, in court order.
 */
function settingsNormalizeBlocks(mixed $blocks, array $courtNamesBySport): array {
    $blocks = is_array($blocks) ? $blocks : [];
    $normalized = [];

    foreach ($courtNamesBySport as $sport => $names) {
        $blocked = is_array($blocks[$sport] ?? null) ? $blocks[$sport] : [];
        $normalized[$sport] = array_values(array_intersect($names, array_filter($blocked, "is_string")));
    }

    return $normalized;
}

try {
    $user = getUser($db, $ADMIN_USERNAMES ?? [], $STAFF_USERNAMES ?? []);

    if ($user == false) {
        jsonResponse([
            "status" => "fail",
            "data" => ["session" => "A valid account session is required to view settings."]
        ], 401);
    }

    switch ($_SERVER["REQUEST_METHOD"]) {
        case "GET":
            $rates = settingsNormalizeRates(readSetting($db, "rates", $defaultRates), $defaultRates);
            $blockedCourts = settingsNormalizeBlocks(readSetting($db, "blockedCourts", []), $courtNamesBySport);

            jsonResponse([
                "status" => "success",
                "data" => [
                    "rates" => $rates,
                    "blockedCourts" => $blockedCourts,
                    "bookingNotifications" => getBookingNotificationsSetting($db, (int) $user["id"])
                ]
            ]);
        case "POST":
            switch (is_array($data) ? ($data["_method"] ?? null) : null) {
                case "PUT":
                    $errors = [];
                    $ratesPatch = null;
                    $blocksPatch = null;
                    $notificationsPatch = null;
                    $payload = is_array($data) ? $data : [];

                    if (array_key_exists("rates", $payload)) {
                        $ratesPatch = $payload["rates"];

                        if (!is_array($ratesPatch) || count($ratesPatch) === 0) {
                            $errors["rates"] = "Enter a rate for each sport.";
                        } else {
                            foreach ($ratesPatch as $sport => $value) {
                                if (!array_key_exists($sport, $defaultRates)) {
                                    $errors["rates"] = "Choose a valid sport.";
                                    break;
                                }

                                if (!is_numeric($value) || (float) $value < 0) {
                                    $errors["rates"] = "Enter a valid rate.";
                                    break;
                                }
                            }
                        }
                    }

                    if (array_key_exists("blockedCourts", $payload)) {
                        $blocksPatch = $payload["blockedCourts"];

                        if (!is_array($blocksPatch)) {
                            $errors["blockedCourts"] = "Choose valid courts to block.";
                        } else {
                            foreach ($blocksPatch as $sport => $courts) {
                                if (!array_key_exists($sport, $courtNamesBySport)) {
                                    $errors["blockedCourts"] = "Choose a valid sport.";
                                    break;
                                }

                                if (!is_array($courts) || count(array_filter($courts, "is_string")) !== count($courts)) {
                                    $errors["blockedCourts"] = "Choose valid courts to block.";
                                    break;
                                }

                                foreach ($courts as $court) {
                                    if (!in_array($court, $courtNamesBySport[$sport], true)) {
                                        $errors["blockedCourts"] = "Choose valid courts to block.";
                                        break 2;
                                    }
                                }
                            }
                        }
                    }

                    if (array_key_exists("bookingNotifications", $payload)) {
                        $notificationsPatch = $payload["bookingNotifications"];

                        if (!is_bool($notificationsPatch)) {
                            $errors["bookingNotifications"] = "Choose whether to receive booking notifications.";
                        } elseif ($notificationsPatch && filter_var(trim((string) ($user["email"] ?? "")), FILTER_VALIDATE_EMAIL) === false) {
                            $errors["bookingNotifications"] = "Set a valid email in your profile to receive booking notifications.";
                        }
                    }

                    if ($ratesPatch === null && $blocksPatch === null && $notificationsPatch === null) {
                        $errors["settings"] = "Nothing to update.";
                    }

                    if (($ratesPatch !== null || $blocksPatch !== null) && $user["role"] !== "admin") {
                        $errors["settings"] = "Admin access is required to change rates or court availability.";
                    }

                    if (count($errors) > 0) {
                        jsonResponse([
                            "status" => "fail",
                            "data" => $errors
                        ], 400);
                    }

                    if ($db->exec("BEGIN IMMEDIATE") === false) {
                        settingsFailure("Could not save settings.");
                    }

                    $rates = settingsNormalizeRates(readSetting($db, "rates", $defaultRates), $defaultRates);
                    $blockedCourts = settingsNormalizeBlocks(readSetting($db, "blockedCourts", []), $courtNamesBySport);

                    if ($ratesPatch !== null) {
                        $rates = settingsNormalizeRates(array_merge($rates, $ratesPatch), $defaultRates);
                    }

                    if ($blocksPatch !== null) {
                        $blockedCourts = settingsNormalizeBlocks(array_merge($blockedCourts, $blocksPatch), $courtNamesBySport);
                    }

                    if (!writeSetting($db, "rates", $rates) || !writeSetting($db, "blockedCourts", $blockedCourts)) {
                        $db->exec("ROLLBACK");
                        settingsFailure("Could not save settings.");
                    }

                    if ($notificationsPatch !== null && !setBookingNotificationsSetting($db, (int) $user["id"], $notificationsPatch)) {
                        $db->exec("ROLLBACK");
                        settingsFailure("Could not save settings.");
                    }

                    if ($db->exec("COMMIT") === false) {
                        $db->exec("ROLLBACK");
                        settingsFailure("Could not save settings.");
                    }

                    jsonResponse([
                        "status" => "success",
                        "data" => [
                            "rates" => $rates,
                            "blockedCourts" => $blockedCourts,
                            "bookingNotifications" => getBookingNotificationsSetting($db, (int) $user["id"])
                        ]
                    ]);
            }

            jsonResponse([
                "status" => "error",
                "message" => "Method not allowed."
            ], 405);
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
