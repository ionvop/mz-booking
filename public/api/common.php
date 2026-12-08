<?php

require_once __DIR__ . "/config.php";
date_default_timezone_set("UTC");
$db = new SQLite3(__DIR__ . "/database.db");

/**
 * Prepares and executes a parameterized SQL query against an SQLite3 database.
 *
 * Uses SQLite3::prepare() with named placeholders and binds each value from
 * $values before executing. This helps prevent SQL injection by avoiding
 * direct string interpolation of user-supplied data into the query.
 *
 * @param SQLite3 $db     The SQLite3 database connection.
 * @param string  $query  SQL query string containing named placeholders
 *                        (e.g. `:email`, `:id`).
 * @param array   $values Associative array mapping each placeholder name
 *                        (including the leading colon) to its bound value,
 *                        e.g. [':email' => $email].
 * @param callable|null $onFailure Optional callback invoked when execution
 *                                 fails, with the statement and database error
 *                                 message as arguments.
 *
 * @return SQLite3Result|false The result set, or false if execution fails.
 */
function executePreparedQuery(SQLite3 $db, string $query, array $values = [], ?callable $onFailure = null): SQLite3Result | false {
    $stmt = $db->prepare($query);
    
    foreach ($values as $param => $value) {
        $stmt->bindValue($param, $value);
    }
    
    $result = $stmt->execute();

    if ($result == false && $onFailure != null) {
        $onFailure($stmt, $db->lastErrorMsg());
    }

    return $result;
}

/**
 * Performs an HTTP request using cURL and returns the response details.
 *
 * This function supports GET, POST, PUT, DELETE, and other HTTP methods.
 * It allows setting custom headers, a request body (JSON or raw), and a timeout.
 * The response includes status code, success flag, parsed headers, raw body, and JSON-decoded data.
 *
 * @param string $url The URL to which the request is sent.
 * @param array $options Optional request configuration:
 *   - 'method'  (string): HTTP method to use (default: 'GET').
 *   - 'headers' (array): Associative array of request headers (e.g., ['Content-Type' => 'application/json']).
 *   - 'body'    (mixed): Request body, either a string or an array (JSON-encoded if Content-Type is application/json).
 *   - 'timeout' (int): Request timeout in seconds (default: 30).
 *
 * @return array An associative array containing:
 *   - 'status'  (int): The HTTP status code of the response.
 *   - 'ok'      (bool): True if the status code is in the 200–299 range, false otherwise.
 *   - 'headers' (array): Parsed response headers as an associative array.
 *   - 'body'    (string): Raw response body as a string.
 *   - 'json'    (mixed): JSON-decoded response body (associative array or null if not JSON or decoding fails).
 *
 * @throws RuntimeException If the cURL request fails or the URL is invalid.
 */
function fetch(string $url, array $options = []): array {
    $ch = curl_init();

    // Default options
    $method = strtoupper($options['method'] ?? 'GET');
    $headers = $options['headers'] ?? [];
    $body = $options['body'] ?? null;
    $timeout = $options['timeout'] ?? 30;

    // Configure cURL
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

    // Bypass SSL verification
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    // Handle body (JSON or raw)
    if ($body !== null) {
        if (is_array($body) && (isset($headers['Content-Type']) && stripos($headers['Content-Type'], 'application/json') !== false)) {
            $body = json_encode($body);
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    // Convert headers to correct format
    $formattedHeaders = [];
    foreach ($headers as $key => $value) {
        $formattedHeaders[] = "$key: $value";
    }
    if (!empty($formattedHeaders)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $formattedHeaders);
    }

    // Capture headers and body
    curl_setopt($ch, CURLOPT_HEADER, true);

    $response = curl_exec($ch);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    $headerString = substr($response, 0, $headerSize);
    $bodyString = substr($response, $headerSize);

    // Parse headers into associative array
    $headersArray = [];
    foreach (explode("\r\n", trim($headerString)) as $i => $line) {
        if ($i === 0) continue; // Skip HTTP/1.1 200 OK line
        if (strpos($line, ': ') !== false) {
            list($key, $value) = explode(': ', $line, 2);
            $headersArray[$key] = $value;
        }
    }

    return [
        'status' => $status,
        'ok' => ($status >= 200 && $status < 300),
        'headers' => $headersArray,
        'body' => $bodyString,
        'json' => json_decode($bodyString, true)
    ];
}

/**
 * Downloads a remote image and stores it as a local avatar.
 *
 * This is a best-effort helper: any failure (invalid URL, failed request,
 * unsupported format, oversized image, or write error) returns null so the
 * caller can continue without an avatar. Only http/https URLs are accepted,
 * and the host is restricted to Google's profile-picture CDN.
 *
 * @param string|null $url The remote image URL (e.g. Google's `picture` claim).
 *
 * @return string|null The stored filename (e.g. `avatar-65f3a1b2c4d5e.jpg`), or null on failure.
 */
function importRemoteAvatar(?string $url): ?string {
    if ($url == null || $url == "") {
        return null;
    }

    $parts = parse_url($url);
    if ($parts == false || isset($parts["scheme"]) == false || isset($parts["host"]) == false) {
        return null;
    }

    $scheme = strtolower($parts["scheme"]);
    if ($scheme !== "http" && $scheme !== "https") {
        return null;
    }

    $host = strtolower($parts["host"]);
    if ($host !== "lh3.googleusercontent.com" && substr($host, -strlen(".googleusercontent.com")) !== ".googleusercontent.com") {
        return null;
    }

    $response = fetch($url, ["timeout" => 15]);
    $body = $response["body"] ?? "";
    if ($response["ok"] == false || $body == "" || strlen($body) > 2 * 1024 * 1024) {
        return null;
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->buffer($body);
    $allowedAvatars = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];
    if (isset($allowedAvatars[$mime]) == false) {
        return null;
    }

    $avatarDirectory = __DIR__ . "/uploads/avatars";
    if (!is_dir($avatarDirectory) && !mkdir($avatarDirectory, 0775, true) && !is_dir($avatarDirectory)) {
        return null;
    }

    $filename = uniqid("avatar-") . "." . $allowedAvatars[$mime];
    $path = $avatarDirectory . "/" . $filename;

    if (file_put_contents($path, $body) === false) {
        @unlink($path);
        return null;
    }

    return $filename;
}

/**
 * Sends a JSON response with the given HTTP status code and terminates execution.
 *
 * @param mixed $data   The value to encode as JSON.
 * @param int   $status The HTTP status code to send (default: 200).
 *
 * @return never
 */
function jsonResponse(mixed $data, int $status = 200): never {
    header("Content-Type: application/json");
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function getUser(SQLite3 $db, array $adminUsernames = [], array $staffUsernames = []): array | false {
    if (isset($_COOKIE["session"]) == false) {
        return false;
    }

    $user = executePreparedQuery($db, <<<SQL
        SELECT * FROM `users` WHERE `session` = :session
    SQL, [
        ":session" => $_COOKIE["session"]
    ])->fetchArray(SQLITE3_ASSOC);

    if ($user == false) {
        return false;
    }

    if ($user["session"] == null) {
        return false;
    }

    $user["role"] = "member";

    if (in_array(strtolower(trim($user["username"])), array_map('strtolower', $staffUsernames), true)) {
        $user["role"] = "staff";
    }

    if (in_array(strtolower(trim($user["username"])), array_map('strtolower', $adminUsernames), true)) {
        $user["role"] = "admin";
    }

    return $user;
}

/**
 * Reads a JSON-encoded setting from the `settings` table.
 *
 * @param SQLite3 $db      The SQLite3 database connection.
 * @param string  $key     The setting key.
 * @param mixed   $default Value returned when the key is missing or unreadable.
 *
 * @return mixed The decoded setting value, or $default.
 */
function readSetting(SQLite3 $db, string $key, mixed $default = null): mixed {
    $result = executePreparedQuery($db, <<<SQL
        SELECT `value` FROM `settings` WHERE `key` = :key
    SQL, [
        ":key" => $key
    ]);

    if ($result === false) {
        return $default;
    }

    $row = $result->fetchArray(SQLITE3_ASSOC);

    if ($row == false) {
        return $default;
    }

    $value = json_decode($row["value"], true);

    return $value === null ? $default : $value;
}

/**
 * Writes a JSON-encoded setting to the `settings` table, replacing any existing value.
 *
 * @param SQLite3 $db    The SQLite3 database connection.
 * @param string  $key   The setting key.
 * @param mixed   $value The setting to store.
 *
 * @return bool True when the setting was saved.
 */
function writeSetting(SQLite3 $db, string $key, mixed $value): bool {
    $result = executePreparedQuery($db, <<<SQL
        INSERT INTO `settings` (`key`, `value`)
        VALUES (:key, :value)
        ON CONFLICT(`key`) DO UPDATE SET `value` = excluded.`value`, `updated_at` = datetime()
    SQL, [
        ":key" => $key,
        ":value" => json_encode($value)
    ]);

    return $result !== false;
}

/**
 * Checks whether a proposed booking overlaps an existing active booking for
 * the same date, sport, court, and time.
 *
 * @param int $excludeBookingId Booking ID to ignore (0 to check all bookings).
 *
 * @return bool|null True on conflict, false when free, null on query failure.
 */
function bookingHasConflict(SQLite3 $db, string $date, string $sport, array $courts, array $times, int $excludeBookingId = 0): ?bool {
    $result = executePreparedQuery($db, <<<SQL
        SELECT `courts`, `times` FROM `bookings`
        WHERE `booking_date` = :booking_date
            AND `sport` = :sport
            AND `status` IN ('Pending', 'Confirmed')
            AND `id` != :exclude_id
    SQL, [
        ":booking_date" => $date,
        ":sport" => $sport,
        ":exclude_id" => $excludeBookingId
    ]);

    if ($result === false) {
        return null;
    }

    while ($booking = $result->fetchArray(SQLITE3_ASSOC)) {
        $bookedCourts = json_decode($booking["courts"], true);
        $bookedTimes = json_decode($booking["times"], true);

        if (!is_array($bookedCourts) || !is_array($bookedTimes)) {
            continue;
        }

        $bookedSlots = [];
        foreach ($bookedCourts as $index => $court) {
            if (is_string($court) && is_string($bookedTimes[$index] ?? null)) {
                $bookedSlots[$court . "|" . $bookedTimes[$index]] = true;
            }
        }

        foreach ($courts as $index => $court) {
            if (!is_string($court) || !is_string($times[$index] ?? null)) {
                continue;
            }

            if (isset($bookedSlots[$court . "|" . $times[$index]])) {
                return true;
            }
        }
    }

    return false;
}

// All helper functions shared across files go here

/**
 * Returns the absolute base URL of the app, including a trailing slash.
 * Trims SCRIPT_NAME at /api/ so subdirectory deployments resolve correctly.
 */
function getAppBaseUrl(): string {
    $scheme = (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
    $host = $_SERVER["HTTP_HOST"];
    $scriptName = $_SERVER["SCRIPT_NAME"] ?? "";
    $apiPosition = strpos($scriptName, "/api/");
    $basePath = $apiPosition === false ? "" : substr($scriptName, 0, $apiPosition);
    return $scheme . "://" . $host . $basePath . "/";
}

/**
 * Converts a UTC timestamp stored by SQLite's datetime() into an ISO-8601
 * UTC string so clients parse it as UTC instead of local time.
 *
 * Values that are already ISO-8601 (or empty) are returned unchanged.
 *
 * @param string|null $value A `Y-m-d H:i:s` UTC value, or null.
 *
 * @return string|null The equivalent `Y-m-d\TH:i:sZ` value.
 */
function formatUtcTimestamp(?string $value): ?string {
    if ($value === null || $value === "") {
        return $value;
    }

    $parsed = DateTime::createFromFormat("!Y-m-d H:i:s", $value, new DateTimeZone("UTC"));
    if ($parsed === false || $parsed->format("Y-m-d H:i:s") !== $value) {
        return $value;
    }

    return $parsed->format("Y-m-d\TH:i:s\Z");
}

/**
 * Converts a client's local calendar date and timezone offset into a
 * half-open UTC range suitable for filtering UTC-stored timestamps.
 *
 * The offset uses JavaScript's getTimezoneOffset() convention: minutes to
 * add to local time to reach UTC (UTC+8 is -480). The caller must validate
 * that $date is a valid `Y-m-d` string.
 *
 * @param string $date          Local calendar date in `Y-m-d` format.
 * @param int    $offsetMinutes JS-style timezone offset in minutes.
 *
 * @return array{0: string, 1: string} UTC start (inclusive) and end (exclusive),
 *                                    both formatted `Y-m-d H:i:s`.
 */
function localDateToUtcRange(string $date, int $offsetMinutes): array {
    $localMidnight = DateTimeImmutable::createFromFormat("!Y-m-d", $date, new DateTimeZone("UTC"));
    $interval = new DateInterval("PT" . abs($offsetMinutes) . "M");
    $utcStart = $offsetMinutes >= 0
        ? $localMidnight->add($interval)
        : $localMidnight->sub($interval);
    $utcEnd = $utcStart->add(new DateInterval("P1D"));

    return [
        $utcStart->format("Y-m-d H:i:s"),
        $utcEnd->format("Y-m-d H:i:s")
    ];
}

/**
 * Returns whether a user has opted in to booking notification emails.
 */
function getBookingNotificationsSetting(SQLite3 $db, int $userId): bool {
    $settings = readSetting($db, "bookingNotifications", []);
    return is_array($settings) && ($settings[$userId] ?? false) === true;
}

/**
 * Persists a user's booking notification preference in the shared settings table.
 */
function setBookingNotificationsSetting(SQLite3 $db, int $userId, bool $enabled): bool {
    $settings = readSetting($db, "bookingNotifications", []);
    if (!is_array($settings)) {
        $settings = [];
    }
    $settings[$userId] = $enabled;
    return writeSetting($db, "bookingNotifications", $settings);
}

/**
 * Sends a best-effort Brevo email to an opted-in admin/staff member for a new booking request.
 * Returns false when the user has not opted in, has no valid profile email, or delivery fails.
 */
function sendBookingNotificationEmail(SQLite3 $db, array $user, array $booking): bool {
    global $BREVO_API_KEY, $EMAIL_SENDER;

    if (getBookingNotificationsSetting($db, (int) $user["id"]) === false) {
        return false;
    }

    $recipient = trim((string) ($user["email"] ?? ""));
    if ($recipient === "" || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }

    $apiKey = trim((string) ($BREVO_API_KEY ?? ""));
    $senderEmail = trim((string) ($EMAIL_SENDER["email"] ?? ""));
    $senderName = trim((string) ($EMAIL_SENDER["name"] ?? ""));
    if ($apiKey === "" || $senderEmail === "" || filter_var($senderEmail, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }

    $courts = $booking["courts"] ?? [];
    $times = $booking["times"] ?? [];
    if (!is_array($courts)) {
        $courts = json_decode((string) $courts, true);
    }
    if (!is_array($times)) {
        $times = json_decode((string) $times, true);
    }
    $courts = is_array($courts) ? implode(", ", array_filter($courts, "is_string")) : "";
    $times = is_array($times) ? implode(", ", array_filter($times, "is_string")) : "";

    $escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
    $htmlContent = "<html><head></head><body>"
        . "<h2>New booking request</h2>"
        . "<p>Hello,</p>"
        . "<p>A new court booking request has been submitted and is awaiting confirmation.</p>"
        . "<ul>"
        . "<li><strong>Customer:</strong> " . $escape($booking["customer"] ?? "") . "</li>"
        . "<li><strong>Sport:</strong> " . $escape($booking["sport"] ?? "") . "</li>"
        . "<li><strong>Court:</strong> " . $escape($courts) . "</li>"
        . "<li><strong>Date:</strong> " . $escape($booking["booking_date"] ?? "") . "</li>"
        . "<li><strong>Time:</strong> " . $escape($times) . "</li>"
        . "<li><strong>Amount:</strong> ₱" . $escape(number_format((float) ($booking["amount"] ?? 0), 2)) . "</li>"
        . "</ul>"
        . "</body></html>";

    $response = fetch("https://api.brevo.com/v3/smtp/email", [
        "method" => "POST",
        "headers" => [
            "api-key" => $apiKey,
            "Content-Type" => "application/json"
        ],
        "body" => [
            "htmlContent" => $htmlContent,
            "sender" => [
                "email" => $senderEmail,
                "name" => $senderName
            ],
            "subject" => "New booking request - " . (string) ($booking["customer"] ?? ""),
            "to" => [[
                "email" => $recipient,
                "name" => (string) ($user["full_name"] ?? $user["username"] ?? "")
            ]]
        ],
        "timeout" => 15
    ]);

    return $response["ok"] === true;
}