<?php

require_once __DIR__ . "/../../common.php";
$data = json_decode(file_get_contents("php://input"), true);

function manualBookingFailure(string $message, int $status = 500): never {
    jsonResponse([
        "status" => "error",
        "message" => $message
    ], $status);
}

try {
    $user = getUser($db, $ADMIN_USERNAMES ?? [], $STAFF_USERNAMES ?? []);

    if ($user == false) {
        jsonResponse([
            "status" => "fail",
            "data" => ["session" => "A valid account session is required to create manual bookings."]
        ], 401);
    }

    switch ($_SERVER["REQUEST_METHOD"]) {
        case "POST":
            if (!in_array($user["role"], ["admin", "staff"], true)) {
                jsonResponse([
                    "status" => "error",
                    "message" => "Staff access is required to create manual bookings."
                ], 403);
            }

            $customer = trim(is_array($data) ? ($data["customer"] ?? "") : "");
            $sport = trim(is_array($data) ? ($data["sport"] ?? "") : "");
            $date = trim(is_array($data) ? ($data["date"] ?? "") : "");
            $court = trim(is_array($data) ? ($data["court"] ?? "") : "");
            $time = trim(is_array($data) ? ($data["time"] ?? "") : "");
            $amount = is_array($data) ? ($data["amount"] ?? null) : null;
            $errors = [];
            if ($customer === "") $errors["customer"] = "Customer name is required.";
            if (!in_array($sport, ["Badminton", "Pickleball"], true)) $errors["sport"] = "Choose a valid sport.";
            $parsedDate = DateTime::createFromFormat("!Y-m-d", $date);
            if ($parsedDate === false || $parsedDate->format("Y-m-d") !== $date) $errors["date"] = "Enter a valid booking date.";
            if ($court === "") $errors["court"] = "Select a court.";
            if ($time === "") $errors["time"] = "Select a time.";
            if (!is_numeric($amount) || (float) $amount < 0) $errors["amount"] = "Enter a valid booking amount.";

            if (count($errors) > 0) {
                jsonResponse([
                    "status" => "fail",
                    "data" => $errors
                ], 400);
            }

            $courts = [$court];
            $times = [$time];

            if ($db->exec("BEGIN IMMEDIATE") === false) {
                manualBookingFailure("Could not save the booking.");
            }

            $hasConflict = bookingHasConflict($db, $date, $sport, $courts, $times);

            if ($hasConflict === null) {
                $db->exec("ROLLBACK");
                manualBookingFailure("Could not check booking availability.");
            }

            if ($hasConflict) {
                $db->exec("ROLLBACK");
                jsonResponse([
                    "status" => "fail",
                    "data" => ["availability" => "The selected court and time slot are no longer available."]
                ], 409);
            }

            $insertResult = executePreparedQuery($db, <<<SQL
                INSERT INTO `bookings` (`user_id`, `customer`, `customer_email`, `sport`, `booking_date`, `courts`, `times`, `amount`, `status`, `receipt_name`, `receipt_path`)
                VALUES (NULL, :customer, :customer_email, :sport, :booking_date, :courts, :times, :amount, 'Confirmed', NULL, NULL)
            SQL, [
                ":customer" => $customer,
                ":customer_email" => null,
                ":sport" => $sport,
                ":booking_date" => $date,
                ":courts" => json_encode($courts),
                ":times" => json_encode($times),
                ":amount" => (float) $amount
            ]);

            if ($insertResult === false) {
                $db->exec("ROLLBACK");
                manualBookingFailure("Could not save the booking.");
            }

            if ($db->exec("COMMIT") === false) {
                $db->exec("ROLLBACK");
                manualBookingFailure("Could not save the booking.");
            }

            jsonResponse([
                "status" => "success",
                "data" => [
                    "id" => (string) $db->lastInsertRowID(),
                    "message" => "Manual booking added and confirmed."
                ]
            ], 201);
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
