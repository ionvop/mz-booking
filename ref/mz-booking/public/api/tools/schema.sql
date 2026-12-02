CREATE TABLE `users` (
	`id` INTEGER PRIMARY KEY AUTOINCREMENT,
	`username` TEXT UNIQUE,
	`full_name` TEXT,
	`email` TEXT UNIQUE,
	`avatar_path` TEXT,
	`hash` TEXT,
	`session` TEXT,
	`created_at` TEXT DEFAULT (datetime())
);

CREATE TABLE `bookings` (
	`id` INTEGER PRIMARY KEY AUTOINCREMENT,
	`user_id` INTEGER REFERENCES `users` (`id`) ON DELETE SET NULL,
	`customer` TEXT NOT NULL,
	`customer_email` TEXT,
	`sport` TEXT NOT NULL,
	`booking_date` TEXT NOT NULL,
	`courts` TEXT NOT NULL,
	`times` TEXT NOT NULL,
	`amount` REAL NOT NULL,
	`status` TEXT NOT NULL DEFAULT 'Pending',
	`receipt_name` TEXT,
	`receipt_path` TEXT,
	`created_at` TEXT NOT NULL DEFAULT (datetime())
);

CREATE INDEX `bookings_user_id` ON `bookings` (`user_id`);

CREATE TABLE `products` (
	`id` TEXT PRIMARY KEY,
	`name` TEXT NOT NULL,
	`category` TEXT NOT NULL,
	`price` REAL NOT NULL,
	`active` INTEGER NOT NULL DEFAULT 1,
	`created_at` TEXT NOT NULL DEFAULT (datetime())
);

INSERT INTO `products` (`id`, `name`, `category`, `price`) VALUES
	('water', 'Bottled water', 'Drinks', 35),
	('grip', 'Replacement grip', 'Accessories', 120),
	('paddle-rent', 'Pickleball paddle rent', 'Rentals', 150),
	('racket-rent', 'Badminton racket rent', 'Rentals', 150),
	('shuttlecock', 'Shuttlecock tube', 'Equipment', 280),
	('sports-towel', 'Sports towel', 'Accessories', 180);

CREATE TABLE `pos_sales` (
	`id` INTEGER PRIMARY KEY AUTOINCREMENT,
	`user_id` INTEGER REFERENCES `users` (`id`) ON DELETE SET NULL,
	`customer` TEXT,
	`payment_method` TEXT NOT NULL,
	`total` REAL NOT NULL,
	`created_at` TEXT NOT NULL DEFAULT (datetime())
);

CREATE TABLE `pos_sale_items` (
	`id` INTEGER PRIMARY KEY AUTOINCREMENT,
	`sale_id` INTEGER REFERENCES `pos_sales` (`id`) ON DELETE CASCADE,
	`product_id` TEXT NOT NULL,
	`name` TEXT NOT NULL,
	`unit_price` REAL NOT NULL,
	`quantity` INTEGER NOT NULL
);

CREATE INDEX `pos_sale_items_sale_id` ON `pos_sale_items` (`sale_id`);

CREATE TABLE `settings` (
	`key` TEXT PRIMARY KEY,
	`value` TEXT NOT NULL,
	`updated_at` TEXT NOT NULL DEFAULT (datetime())
);
