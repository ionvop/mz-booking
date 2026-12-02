<?php

require_once __DIR__ . "/../../common.php";

function allBookingsFailure(string $message, int $status = 500): never {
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
            "data" => ["session" => "A valid account session is required to view all bookings."]
        ], 401);
    }

    if (!in_array($user["role"], ["admin", "staff"], true)) {
        jsonResponse([
            "status" => "error",
            "message" => "Staff access is required to view all bookings."
        ], 403);
    }

    switch ($_SERVER["REQUEST_METHOD"]) {
        case "GET":
            $result = executePreparedQuery($db, <<<SQL
                SELECT * FROM `bookings`
                ORDER BY `created_at` DESC, `id` DESC
            SQL, [], function (): never {
                allBookingsFailure("Could not load bookings.");
            });

            $bookings = [];

            while ($booking = $result->fetchArray(SQLITE3_ASSOC)) {
                $courts = json_decode($booking["courts"], true);
                $times = json_decode($booking["times"], true);
                if (!is_array($courts) || !is_array($times)) {
                    continue;
                }

                $bookings[] = [
                    "id" => (string) $booking["id"],
                    "customer" => $booking["customer"],
                    "customerEmail" => $booking["customer_email"],
                    "sport" => $booking["sport"],
                    "court" => implode(", ", $courts),
                    "date" => $booking["booking_date"],
                    "time" => implode(", ", $times),
                    "amount" => (float) $booking["amount"],
                    "status" => $booking["status"],
                    "receiptName" => $booking["receipt_name"],
                    "receiptUrl" => $booking["receipt_path"] === null ? null : "api/uploads/receipts/" . $booking["receipt_path"]
                ];
            }

            jsonResponse([
                "status" => "success",
                "data" => $bookings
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
