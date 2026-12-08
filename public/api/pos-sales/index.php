<?php

require_once __DIR__ . "/../common.php";
$data = json_decode(file_get_contents("php://input"), true);

function posSaleFailure(string $message, int $status = 500): never {
    jsonResponse([
        "status" => "error",
        "message" => $message
    ], $status);
}

/**
 * Locates a product in the server-side catalog by id. Prices are owned by the
 * backend, so client-submitted prices and totals are never used.
 */
function posSaleFindProduct(array $catalog, mixed $productId): ?array {
    foreach ($catalog as $product) {
        if ($product["id"] === $productId) {
            return $product;
        }
    }

    return null;
}

try {
    $user = getUser($db, $ADMIN_USERNAMES ?? [], $STAFF_USERNAMES ?? []);

    if ($user == false) {
        jsonResponse([
            "status" => "fail",
            "data" => ["session" => "A valid account session is required to view or record sales."]
        ], 401);
    }

    if (!in_array($user["role"], ["admin", "staff"], true)) {
        jsonResponse([
            "status" => "error",
            "message" => "Staff access is required to view or record sales."
        ], 403);
    }

    switch ($_SERVER["REQUEST_METHOD"]) {
        case "GET":
            $date = $_GET["date"] ?? null;
            $saleDate = null;
            $timezoneOffset = $_GET["timezoneOffset"] ?? 0;

            if (!is_numeric($timezoneOffset) || (int) $timezoneOffset != $timezoneOffset || (int) $timezoneOffset < -840 || (int) $timezoneOffset > 840) {
                jsonResponse([
                    "status" => "fail",
                    "data" => ["timezoneOffset" => "Enter a valid timezone offset."]
                ], 400);
            }
            $timezoneOffset = (int) $timezoneOffset;

            if ($date !== null) {
                $parsedDate = is_string($date) ? DateTime::createFromFormat("!Y-m-d", $date) : false;

                if ($parsedDate === false || $parsedDate->format("Y-m-d") !== $date) {
                    jsonResponse([
                        "status" => "fail",
                        "data" => ["date" => "Enter a valid date."]
                    ], 400);
                }

                $saleDate = $date;
            }

            $utcRange = $saleDate === null ? null : localDateToUtcRange($saleDate, $timezoneOffset);
            $salesResult = $utcRange === null
                ? executePreparedQuery($db, <<<SQL
                    SELECT * FROM `pos_sales`
                    ORDER BY `created_at` DESC, `id` DESC
                SQL, [], function (): never {
                    posSaleFailure("Could not load sales.");
                })
                : executePreparedQuery($db, <<<SQL
                    SELECT * FROM `pos_sales`
                    WHERE `created_at` >= :start AND `created_at` < :end
                    ORDER BY `created_at` DESC, `id` DESC
                SQL, [":start" => $utcRange[0], ":end" => $utcRange[1]], function (): never {
                    posSaleFailure("Could not load sales.");
                });

            $itemsResult = executePreparedQuery($db, <<<SQL
                SELECT * FROM `pos_sale_items`
                ORDER BY `id` ASC
            SQL, [], function (): never {
                posSaleFailure("Could not load sale items.");
            });

            $itemsBySale = [];
            while ($item = $itemsResult->fetchArray(SQLITE3_ASSOC)) {
                $itemsBySale[$item["sale_id"]][] = [
                    "productId" => $item["product_id"],
                    "name" => $item["name"],
                    "unitPrice" => (float) $item["unit_price"],
                    "quantity" => (int) $item["quantity"]
                ];
            }

            $sales = [];

            while ($sale = $salesResult->fetchArray(SQLITE3_ASSOC)) {
                $sales[] = [
                    "id" => (string) $sale["id"],
                    "customer" => $sale["customer"],
                    "paymentMethod" => $sale["payment_method"],
                    "amount" => (float) $sale["total"],
                    "createdAt" => formatUtcTimestamp($sale["created_at"]),
                    "items" => $itemsBySale[$sale["id"]] ?? []
                ];
            }

            jsonResponse([
                "status" => "success",
                "data" => $sales
            ]);
        case "POST":
            if ((is_array($data) ? ($data["_method"] ?? null) : null) === "DELETE") {
                if ($user["role"] !== "admin") {
                    jsonResponse([
                        "status" => "error",
                        "message" => "Admin access is required to reverse sales."
                    ], 403);
                }

                $id = $_GET["id"] ?? null;

                if (!is_string($id) || preg_match('/^\d+$/', $id) !== 1 || (int) $id < 1) {
                    jsonResponse([
                        "status" => "fail",
                        "data" => ["id" => "Enter a valid sale id."]
                    ], 400);
                }

                $saleId = (int) $id;

                $existingResult = executePreparedQuery($db, <<<SQL
                    SELECT `id` FROM `pos_sales` WHERE `id` = :id
                SQL, [":id" => $saleId], function (): never {
                    posSaleFailure("Could not reverse the sale.");
                });

                if ($existingResult->fetchArray(SQLITE3_ASSOC) == false) {
                    jsonResponse([
                        "status" => "fail",
                        "data" => ["id" => "Sale not found."]
                    ], 404);
                }

                if ($db->exec("BEGIN IMMEDIATE") === false) {
                    posSaleFailure("Could not reverse the sale.");
                }

                $itemsResult = executePreparedQuery($db, <<<SQL
                    DELETE FROM `pos_sale_items` WHERE `sale_id` = :sale_id
                SQL, [":sale_id" => $saleId]);

                if ($itemsResult === false) {
                    $db->exec("ROLLBACK");
                    posSaleFailure("Could not reverse the sale.");
                }

                $saleResult = executePreparedQuery($db, <<<SQL
                    DELETE FROM `pos_sales` WHERE `id` = :id
                SQL, [":id" => $saleId]);

                if ($saleResult === false) {
                    $db->exec("ROLLBACK");
                    posSaleFailure("Could not reverse the sale.");
                }

                if ($db->exec("COMMIT") === false) {
                    $db->exec("ROLLBACK");
                    posSaleFailure("Could not reverse the sale.");
                }

                jsonResponse([
                    "status" => "success",
                    "data" => [
                        "id" => (string) $saleId,
                        "message" => "Sale reversed."
                    ]
                ]);
            }

            $paymentMethod = is_array($data) ? ($data["paymentMethod"] ?? "Cash") : "Cash";
            $rawItems = is_array($data) ? ($data["items"] ?? null) : null;
            $customer = is_array($data) ? trim((string) ($data["customer"] ?? "")) : "";

            $errors = [];
            if (!in_array($paymentMethod, ["Cash", "GCash", "Card"], true)) {
                $errors["paymentMethod"] = "Choose a valid payment method.";
            }
            if (!is_array($rawItems) || count($rawItems) === 0) {
                $errors["items"] = "Add at least one item to the sale.";
            }

            if (count($errors) > 0) {
                jsonResponse([
                    "status" => "fail",
                    "data" => $errors
                ], 400);
            }

            $catalogResult = executePreparedQuery($db, <<<SQL
                SELECT `id`, `name`, `price` FROM `products`
                WHERE `active` = 1
                ORDER BY `category` ASC, `name` ASC
            SQL, [], function (): never {
                posSaleFailure("Could not load the item catalog.");
            });

            $catalog = [];

            while ($product = $catalogResult->fetchArray(SQLITE3_ASSOC)) {
                $catalog[] = [
                    "id" => $product["id"],
                    "name" => $product["name"],
                    "unitPrice" => (float) $product["price"]
                ];
            }

            $lineItems = [];

            foreach ($rawItems as $rawItem) {
                if (!is_array($rawItem)) {
                    $errors["items"] = "Each sale item must include a product and quantity.";
                    break;
                }

                $product = posSaleFindProduct($catalog, $rawItem["id"] ?? null);

                if ($product == null) {
                    $errors["items"] = "Unknown product id.";
                    break;
                }

                $quantity = $rawItem["quantity"] ?? null;

                if (!is_int($quantity) && !(is_string($quantity) && preg_match('/^\d+$/', $quantity))) {
                    $errors["items"] = "Enter a valid quantity for each item.";
                    break;
                }

                $quantity = (int) $quantity;

                if ($quantity < 1) {
                    $errors["items"] = "Enter a valid quantity for each item.";
                    break;
                }

                $lineItems[] = [
                    "product_id" => $product["id"],
                    "name" => $product["name"],
                    "unit_price" => $product["unitPrice"],
                    "quantity" => $quantity
                ];
            }

            if (count($errors) > 0) {
                jsonResponse([
                    "status" => "fail",
                    "data" => $errors
                ], 400);
            }

            $total = 0.0;

            foreach ($lineItems as $lineItem) {
                $total += $lineItem["unit_price"] * $lineItem["quantity"];
            }

            if ($db->exec("BEGIN IMMEDIATE") === false) {
                posSaleFailure("Could not save the sale.");
            }

            $saleResult = executePreparedQuery($db, <<<SQL
                INSERT INTO `pos_sales` (`user_id`, `customer`, `payment_method`, `total`)
                VALUES (:user_id, :customer, :payment_method, :total)
            SQL, [
                ":user_id" => $user["id"],
                ":customer" => $customer === "" ? null : $customer,
                ":payment_method" => $paymentMethod,
                ":total" => $total
            ]);

            if ($saleResult === false) {
                $db->exec("ROLLBACK");
                posSaleFailure("Could not save the sale.");
            }

            $saleId = (int) $db->lastInsertRowID();

            foreach ($lineItems as $lineItem) {
                $itemResult = executePreparedQuery($db, <<<SQL
                    INSERT INTO `pos_sale_items` (`sale_id`, `product_id`, `name`, `unit_price`, `quantity`)
                    VALUES (:sale_id, :product_id, :name, :unit_price, :quantity)
                SQL, [
                    ":sale_id" => $saleId,
                    ":product_id" => $lineItem["product_id"],
                    ":name" => $lineItem["name"],
                    ":unit_price" => $lineItem["unit_price"],
                    ":quantity" => $lineItem["quantity"]
                ]);

                if ($itemResult === false) {
                    $db->exec("ROLLBACK");
                    posSaleFailure("Could not save the sale.");
                }
            }

            if ($db->exec("COMMIT") === false) {
                $db->exec("ROLLBACK");
                posSaleFailure("Could not save the sale.");
            }

            jsonResponse([
                "status" => "success",
                "data" => [
                    "id" => (string) $saleId,
                    "total" => $total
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
