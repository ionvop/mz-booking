<?php

require_once __DIR__ . "/../common.php";

try {
    $user = getUser($db, $ADMIN_USERNAMES ?? [], $STAFF_USERNAMES ?? []);

    if ($user == false) {
        jsonResponse([
            "status" => "fail",
            "data" => ["session" => "A valid account session is required to view availability."]
        ], 401);
    }

    if ($_SERVER["REQUEST_METHOD"] !== "GET") {
        jsonResponse([
            "status" => "error",
            "message" => "Method not allowed."
        ], 405);
    }

    $date = $_GET["date"] ?? null;
    $sport = $_GET["sport"] ?? null;
    $parsedDate = is_string($date) ? DateTime::createFromFormat("!Y-m-d", $date) : false;

    if ($parsedDate === false || $parsedDate->format("Y-m-d") !== $date) {
        jsonResponse([
            "status" => "fail",
            "data" => ["date" => "Enter a valid booking date."]
        ], 400);
    }

    if (!is_string($sport) || !in_array($sport, ["Badminton", "Pickleball"], true)) {
        jsonResponse([
            "status" => "fail",
            "data" => ["sport" => "Choose a valid sport."]
        ], 400);
    }

    $result = executePreparedQuery($db, <<<SQL
        SELECT `courts`, `times` FROM `bookings`
        WHERE `booking_date` = :booking_date
            AND `sport` = :sport
            AND `status` IN ('Pending', 'Confirmed')
    SQL, [
        ":booking_date" => $date,
        ":sport" => $sport
    ]);

    if ($result === false) {
        jsonResponse([
            "status" => "error",
            "message" => "Could not load availability."
        ], 500);
    }

    $blockedSlots = [];

    while ($booking = $result->fetchArray(SQLITE3_ASSOC)) {
        $courts = json_decode($booking["courts"], true);
        $times = json_decode($booking["times"], true);

        if (!is_array($courts) || !is_array($times)) {
            continue;
        }

        foreach ($courts as $index => $court) {
            if (!is_string($court) || !is_string($times[$index] ?? null)) {
                continue;
            }

            $blockedSlots[$court . "|" . $times[$index]] = true;
        }
    }

    $courtBlocks = readSetting($db, "blockedCourts", []);
    $blockedCourts = is_array($courtBlocks) && is_array($courtBlocks[$sport] ?? null)
        ? array_values(array_filter($courtBlocks[$sport], "is_string"))
        : [];

    jsonResponse([
        "status" => "success",
        "data" => [
            "blocked" => array_keys($blockedSlots),
            "blockedCourts" => $blockedCourts
        ]
    ]);
} catch (Exception $e) {
    jsonResponse([
        "status" => "error",
        "message" => $e->getMessage()
    ], 500);
}