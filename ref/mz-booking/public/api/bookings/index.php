<?php

require_once __DIR__ . "/../common.php";
$data = json_decode(file_get_contents("php://input"), true);

function bookingFailure(string $message, int $status = 500): never {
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
            "data" => ["session" => "A valid account session is required to view or create bookings."]
        ], 401);
    }

    switch ($_SERVER["REQUEST_METHOD"]) {
        case "GET":
            $result = executePreparedQuery($db, <<<SQL
                SELECT * FROM `bookings`
                WHERE `user_id` = :user_id
                ORDER BY `created_at` DESC, `id` DESC
            SQL, [
                ":user_id" => $user["id"]
            ], function (): never {
                bookingFailure("Could not load bookings.");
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
        case "POST":
            $method = is_array($data) ? ($data["_method"] ?? null) : null;

            switch ($method) {
                case "PUT":
                    if (!in_array($user["role"], ["admin", "staff"], true)) {
                        jsonResponse([
                            "status" => "error",
                            "message" => "Staff access is required to update booking status."
                        ], 403);
                    }

                    if (!isset($_GET["id"]) || !is_string($_GET["id"]) || !ctype_digit($_GET["id"]) || (int) $_GET["id"] < 1) {
                        jsonResponse([
                            "status" => "fail",
                            "data" => ["id" => "A valid booking ID is required."]
                        ], 400);
                    }

                    $status = is_array($data) ? ($data["status"] ?? null) : null;

                    if (!is_string($status) || !in_array($status, ["Pending", "Confirmed", "Blocked"], true)) {
                        jsonResponse([
                            "status" => "fail",
                            "data" => ["status" => "Choose Pending, Confirmed, or Blocked."]
                        ], 400);
                    }

                    $id = (int) $_GET["id"];

                    if ($db->exec("BEGIN IMMEDIATE") === false) {
                        bookingFailure("Could not update booking status.");
                    }

                    $existingResult = executePreparedQuery($db, <<<SQL
                        SELECT `booking_date`, `sport`, `courts`, `times` FROM `bookings`
                        WHERE `id` = :id
                    SQL, [
                        ":id" => $id
                    ]);

                    if ($existingResult === false) {
                        $db->exec("ROLLBACK");
                        bookingFailure("Could not load booking.");
                    }

                    $existingBooking = $existingResult->fetchArray(SQLITE3_ASSOC);

                    if ($existingBooking === false) {
                        $db->exec("ROLLBACK");
                        jsonResponse([
                            "status" => "fail",
                            "data" => ["id" => "Booking not found."]
                        ], 404);
                    }

                    if (in_array($status, ["Pending", "Confirmed"], true)) {
                        $courts = json_decode($existingBooking["courts"], true);
                        $times = json_decode($existingBooking["times"], true);
                        $hasConflict = is_array($courts) && is_array($times)
                            ? bookingHasConflict($db, $existingBooking["booking_date"], $existingBooking["sport"], $courts, $times, $id)
                            : false;

                        if ($hasConflict === null) {
                            $db->exec("ROLLBACK");
                            bookingFailure("Could not check booking availability.");
                        }

                        if ($hasConflict) {
                            $db->exec("ROLLBACK");
                            jsonResponse([
                                "status" => "fail",
                                "data" => ["status" => "The booking overlaps an existing reservation."]
                            ], 409);
                        }
                    }

                    $updateResult = executePreparedQuery($db, <<<SQL
                        UPDATE `bookings`
                        SET `status` = :status
                        WHERE `id` = :id
                    SQL, [
                        ":status" => $status,
                        ":id" => $id
                    ]);

                    if ($updateResult === false) {
                        $db->exec("ROLLBACK");
                        bookingFailure("Could not update booking status.");
                    }

                    if ($db->changes() === 0) {
                        $db->exec("ROLLBACK");
                        jsonResponse([
                            "status" => "fail",
                            "data" => ["id" => "Booking not found."]
                        ], 404);
                    }

                    if ($db->exec("COMMIT") === false) {
                        $db->exec("ROLLBACK");
                        bookingFailure("Could not update booking status.");
                    }

                    jsonResponse([
                        "status" => "success",
                        "data" => [
                            "id" => (string) $id,
                            "status" => $status,
                            "message" => "Booking status updated."
                        ]
                    ]);
            }

            $customer = trim($_POST["customer"] ?? "");
            $customerEmail = trim($_POST["customerEmail"] ?? "");
            $sport = trim($_POST["sport"] ?? "");
            $date = trim($_POST["date"] ?? "");
            $courts = json_decode($_POST["courts"] ?? "", true);
            $times = json_decode($_POST["times"] ?? "", true);
            $amount = $_POST["amount"] ?? null;
            $errors = [];
            if ($customer === "") $errors["customer"] = "Customer name is required.";
            if (!in_array($sport, ["Badminton", "Pickleball"], true)) $errors["sport"] = "Choose a valid sport.";
            $parsedDate = DateTime::createFromFormat("!Y-m-d", $date);
            if ($parsedDate === false || $parsedDate->format("Y-m-d") !== $date) $errors["date"] = "Enter a valid booking date.";
            if (!is_array($courts) || count($courts) === 0 || count(array_filter($courts, "is_string")) !== count($courts)) $errors["courts"] = "Select at least one court.";
            if (!is_array($times) || count($times) === 0 || count(array_filter($times, "is_string")) !== count($times)) $errors["times"] = "Select at least one time.";
            if (is_array($courts) && is_array($times) && count($courts) !== count($times)) $errors["times"] = "Each selected court must have a matching time slot.";
            if (!is_numeric($amount) || (float) $amount < 0) $errors["amount"] = "Enter a valid booking amount.";
            if ($customerEmail !== "" && filter_var($customerEmail, FILTER_VALIDATE_EMAIL) === false) $errors["customerEmail"] = "Enter a valid email address.";
            $receipt = $_FILES["receipt"] ?? null;

            if ($receipt === null || $receipt["error"] !== UPLOAD_ERR_OK) {
                $errors["receipt"] = "A receipt upload is required.";
            }

            if (count($errors) > 0) {
                jsonResponse([
                    "status" => "fail",
                    "data" => $errors
                ], 400);
            }

            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $receiptMime = $fileInfo->file($receipt["tmp_name"]);

            $allowedReceipts = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "application/pdf" => "pdf"
            ];

            if (!isset($allowedReceipts[$receiptMime])) {
                jsonResponse([
                    "status" => "fail",
                    "data" => ["receipt" => "Upload a JPG, PNG, or PDF receipt."]
                ], 400);
            }

            $receiptDirectory = __DIR__ . "/../uploads/receipts";

            if (!is_dir($receiptDirectory) && !mkdir($receiptDirectory, 0775, true) && !is_dir($receiptDirectory)) {
                bookingFailure("Could not store the receipt.");
            }

            $receiptFilename = uniqid("receipt-") . "." . $allowedReceipts[$receiptMime];
            $receiptPath = $receiptDirectory . "/" . $receiptFilename;

            if (!move_uploaded_file($receipt["tmp_name"], $receiptPath)) {
                bookingFailure("Could not store the receipt.");
            }

            if ($db->exec("BEGIN IMMEDIATE") === false) {
                unlink($receiptPath);
                bookingFailure("Could not save the booking.");
            }

            $hasConflict = bookingHasConflict($db, $date, $sport, $courts, $times, 0);

            if ($hasConflict === null) {
                $db->exec("ROLLBACK");
                unlink($receiptPath);
                bookingFailure("Could not check booking availability.");
            }

            if ($hasConflict) {
                $db->exec("ROLLBACK");
                unlink($receiptPath);
                jsonResponse([
                    "status" => "fail",
                    "data" => ["availability" => "One or more selected court and time slots are no longer available."]
                ], 409);
            }

            $insertResult = executePreparedQuery($db, <<<SQL
                INSERT INTO `bookings` (`user_id`, `customer`, `customer_email`, `sport`, `booking_date`, `courts`, `times`, `amount`, `receipt_name`, `receipt_path`)
                VALUES (:user_id, :customer, :customer_email, :sport, :booking_date, :courts, :times, :amount, :receipt_name, :receipt_path)
            SQL, [
                ":user_id" => $user == false ? null : $user["id"],
                ":customer" => $customer,
                ":customer_email" => $customerEmail === "" ? null : $customerEmail,
                ":sport" => $sport,
                ":booking_date" => $date,
                ":courts" => json_encode(array_values($courts)),
                ":times" => json_encode(array_values($times)),
                ":amount" => (float) $amount,
                ":receipt_name" => basename($receipt["name"]),
                ":receipt_path" => $receiptFilename
            ]);

            if ($insertResult === false) {
                $db->exec("ROLLBACK");
                unlink($receiptPath);
                bookingFailure("Could not save the booking.");
            }

            if ($db->exec("COMMIT") === false) {
                $db->exec("ROLLBACK");
                unlink($receiptPath);
                bookingFailure("Could not save the booking.");
            }

            $bookingId = (string) $db->lastInsertRowID();

            // Best-effort notification: a delivery failure must not fail the booking.
            sendBookingNotificationEmail($db, $user, [
                "id" => $bookingId,
                "customer" => $customer,
                "sport" => $sport,
                "booking_date" => $date,
                "courts" => $courts,
                "times" => $times,
                "amount" => (float) $amount
            ]);

            jsonResponse([
                "status" => "success",
                "data" => [
                    "id" => $bookingId,
                    "message" => "Booking submitted."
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