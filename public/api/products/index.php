<?php

require_once __DIR__ . "/../common.php";
$data = json_decode(file_get_contents("php://input"), true);

function productFailure(string $message, int $status = 500): never {
    jsonResponse([
        "status" => "error",
        "message" => $message
    ], $status);
}

/**
 * Builds a URL-safe product id from a display name.
 */
function productSlug(string $name): string {
    $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($name)));
    $slug = trim($slug, '-');

    return $slug === "" ? "item" : $slug;
}

/**
 * Appends a numeric suffix until the slug is not already taken.
 */
function productUniqueSlug(SQLite3 $db, string $slug): string {
    $candidate = $slug;
    $suffix = 2;

    while (true) {
        $result = executePreparedQuery($db, <<<SQL
            SELECT `id` FROM `products` WHERE `id` = :id
        SQL, [":id" => $candidate], function (): never {
            productFailure("Could not save the product.");
        });

        if ($result->fetchArray(SQLITE3_ASSOC) == false) {
            return $candidate;
        }

        $candidate = $slug . "-" . $suffix;
        $suffix++;
    }
}

/**
 * Validates a product payload and returns field-keyed errors. On create every
 * field is required; on update only the fields present in the payload are checked.
 */
function productValidate(array $payload, bool $isCreate): array {
    $errors = [];

    if ($isCreate || array_key_exists("name", $payload)) {
        $name = $payload["name"] ?? null;

        if (!is_string($name) || trim($name) === "") {
            $errors["name"] = "Enter an item name.";
        }
    }

    if ($isCreate || array_key_exists("category", $payload)) {
        $category = $payload["category"] ?? null;

        if (!is_string($category) || trim($category) === "") {
            $errors["category"] = "Enter a category.";
        }
    }

    if ($isCreate || array_key_exists("price", $payload)) {
        $price = $payload["price"] ?? null;

        if (!is_numeric($price) || (float) $price < 0) {
            $errors["price"] = "Enter a valid price.";
        }
    }

    if (array_key_exists("active", $payload)) {
        $active = $payload["active"];

        if (!is_bool($active) && !in_array($active, [0, 1, "0", "1"], true)) {
            $errors["active"] = "Choose whether the item is available.";
        }
    }

    return $errors;
}

/**
 * Maps a database row to the API shape.
 */
function productRow(array $row): array {
    return [
        "id" => $row["id"],
        "name" => $row["name"],
        "category" => $row["category"],
        "price" => (float) $row["price"],
        "active" => (bool) $row["active"]
    ];
}

try {
    $user = getUser($db, $ADMIN_USERNAMES ?? [], $STAFF_USERNAMES ?? []);

    if ($user == false) {
        jsonResponse([
            "status" => "fail",
            "data" => ["session" => "A valid account session is required to manage items."]
        ], 401);
    }

    switch ($_SERVER["REQUEST_METHOD"]) {
        case "GET":
            if (!in_array($user["role"], ["admin", "staff"], true)) {
                jsonResponse([
                    "status" => "error",
                    "message" => "Staff access is required to view items."
                ], 403);
            }

            $result = executePreparedQuery($db, <<<SQL
                SELECT * FROM `products`
                ORDER BY `category` ASC, `name` ASC
            SQL, [], function (): never {
                productFailure("Could not load items.");
            });

            $products = [];

            while ($product = $result->fetchArray(SQLITE3_ASSOC)) {
                $products[] = productRow($product);
            }

            jsonResponse([
                "status" => "success",
                "data" => $products
            ]);
        case "POST":
            if ($user["role"] !== "admin") {
                jsonResponse([
                    "status" => "error",
                    "message" => "Admin access is required to manage items."
                ], 403);
            }

            switch (is_array($data) ? ($data["_method"] ?? null) : null) {
                case "PUT":
                    $id = $_GET["id"] ?? null;

                    if (!is_string($id) || $id === "") {
                        jsonResponse([
                            "status" => "fail",
                            "data" => ["id" => "ID is required for update."]
                        ], 400);
                    }

                    $payload = is_array($data) ? $data : [];
                    $errors = productValidate($payload, false);

                    if (count($errors) > 0) {
                        jsonResponse([
                            "status" => "fail",
                            "data" => $errors
                        ], 400);
                    }

                    $existingResult = executePreparedQuery($db, <<<SQL
                        SELECT * FROM `products` WHERE `id` = :id
                    SQL, [":id" => $id], function (): never {
                        productFailure("Could not save the item.");
                    });

                    $current = $existingResult->fetchArray(SQLITE3_ASSOC);

                    if ($current == false) {
                        jsonResponse([
                            "status" => "fail",
                            "data" => ["id" => "Item not found."]
                        ], 404);
                    }

                    $name = array_key_exists("name", $payload) ? trim((string) $payload["name"]) : $current["name"];
                    $category = array_key_exists("category", $payload) ? trim((string) $payload["category"]) : $current["category"];
                    $price = array_key_exists("price", $payload) ? (float) $payload["price"] : (float) $current["price"];
                    $active = array_key_exists("active", $payload) ? (bool) $payload["active"] : (bool) $current["active"];

                    $updateResult = executePreparedQuery($db, <<<SQL
                        UPDATE `products`
                        SET `name` = :name, `category` = :category, `price` = :price, `active` = :active
                        WHERE `id` = :id
                    SQL, [
                        ":name" => $name,
                        ":category" => $category,
                        ":price" => $price,
                        ":active" => $active ? 1 : 0,
                        ":id" => $id
                    ], function (): never {
                        productFailure("Could not save the item.");
                    });

                    if ($updateResult === false) {
                        productFailure("Could not save the item.");
                    }

                    $savedResult = executePreparedQuery($db, <<<SQL
                        SELECT * FROM `products` WHERE `id` = :id
                    SQL, [":id" => $id], function (): never {
                        productFailure("Could not save the item.");
                    });

                    jsonResponse([
                        "status" => "success",
                        "data" => productRow($savedResult->fetchArray(SQLITE3_ASSOC))
                    ]);
                case "DELETE":
                    $id = $_GET["id"] ?? null;

                    if (!is_string($id) || $id === "") {
                        jsonResponse([
                            "status" => "fail",
                            "data" => ["id" => "ID is required for deletion."]
                        ], 400);
                    }

                    $deleteResult = executePreparedQuery($db, <<<SQL
                        DELETE FROM `products` WHERE `id` = :id
                    SQL, [":id" => $id], function (): never {
                        productFailure("Could not delete the item.");
                    });

                    if ($deleteResult === false) {
                        productFailure("Could not delete the item.");
                    }

                    if ($db->changes() === 0) {
                        jsonResponse([
                            "status" => "fail",
                            "data" => ["id" => "Item not found."]
                        ], 404);
                    }

                    jsonResponse([
                        "status" => "success",
                        "data" => [
                            "id" => $id,
                            "message" => "Item deleted."
                        ]
                    ]);
            }

            $payload = is_array($data) ? $data : [];
            $errors = productValidate($payload, true);

            if (count($errors) > 0) {
                jsonResponse([
                    "status" => "fail",
                    "data" => $errors
                ], 400);
            }

            $name = trim((string) $payload["name"]);
            $category = trim((string) $payload["category"]);
            $price = (float) $payload["price"];
            $id = productUniqueSlug($db, productSlug($name));

            $insertResult = executePreparedQuery($db, <<<SQL
                INSERT INTO `products` (`id`, `name`, `category`, `price`)
                VALUES (:id, :name, :category, :price)
            SQL, [
                ":id" => $id,
                ":name" => $name,
                ":category" => $category,
                ":price" => $price
            ], function (): never {
                productFailure("Could not save the item.");
            });

            if ($insertResult === false) {
                productFailure("Could not save the item.");
            }

            jsonResponse([
                "status" => "success",
                "data" => [
                    "id" => $id,
                    "name" => $name,
                    "category" => $category,
                    "price" => $price,
                    "active" => true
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
