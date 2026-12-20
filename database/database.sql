-- =============================================================================
-- SPICE GARDEN - RESTAURANT MANAGEMENT SYSTEM
-- Complete Normalized MySQL / MariaDB Database Schema & Sample Data
-- =============================================================================
-- Database Name: restaurant_db
-- Engine:        InnoDB (Foreign Keys + ACID Transactions)
-- Charset:       utf8mb4 / utf8mb4_unicode_ci (XAMPP MariaDB & MySQL 8+ safe)
-- Currency:      Sri Lankan Rupees (LKR)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `restaurant_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `restaurant_db`;

-- Drop tables in reverse dependency order for clean re-import
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `menu_items`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `admins`;

-- =============================================================================
-- 1. ADMINS
-- Stores administrator and restaurant manager accounts.
-- Passwords MUST be hashed via PHP password_hash() (created via setup-admin.php).
-- =============================================================================
CREATE TABLE `admins` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`     VARCHAR(100) NOT NULL,
    `username`      VARCHAR(50)  NOT NULL,
    `email`         VARCHAR(120) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role`          ENUM('super_admin', 'manager', 'staff') NOT NULL DEFAULT 'super_admin',
    `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
    `last_login_at` DATETIME     NULL DEFAULT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`),
    UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 2. CUSTOMERS
-- Stores registered customer profiles and login credentials.
-- =============================================================================
CREATE TABLE `customers` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`     VARCHAR(100) NOT NULL,
    `email`         VARCHAR(120) NOT NULL,
    `phone`         VARCHAR(20)  NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `address`       TEXT         NULL,
    `city`          VARCHAR(80)  NULL,
    `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_customers_email` (`email`),
    KEY `idx_customers_phone` (`phone`),
    KEY `idx_customers_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 3. CATEGORIES
-- Organizes menu dishes cleanly; ON DELETE RESTRICT in menu_items prevents
-- accidentally deleting a category that still has food items assigned.
-- =============================================================================
CREATE TABLE `categories` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(80)  NOT NULL,
    `slug`          VARCHAR(100) NOT NULL,
    `description`   VARCHAR(255) NULL,
    `display_order` INT          NOT NULL DEFAULT 0,
    `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_name` (`name`),
    UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 4. MENU ITEMS
-- Stores every dish with LKR pricing (DECIMAL avoids float rounding bugs),
-- image path, dietary info, featured flag, and availability status.
-- =============================================================================
CREATE TABLE `menu_items` (
    `id`             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `category_id`    INT UNSIGNED      NOT NULL,
    `name`           VARCHAR(120)      NOT NULL,
    `slug`           VARCHAR(140)      NOT NULL,
    `description`    TEXT              NULL,
    `price`          DECIMAL(10, 2)    NOT NULL,
    `image`          VARCHAR(255)      NULL DEFAULT NULL,
    `prep_time_mins` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    `is_vegetarian`  TINYINT(1)        NOT NULL DEFAULT 0,
    `is_featured`    TINYINT(1)        NOT NULL DEFAULT 0,
    `is_available`   TINYINT(1)        NOT NULL DEFAULT 1,
    `created_at`     TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_menu_items_slug` (`slug`),
    KEY `idx_menu_items_category` (`category_id`),
    KEY `idx_menu_items_available_featured` (`is_available`, `is_featured`),
    KEY `idx_menu_items_price` (`price`),
    CONSTRAINT `fk_menu_items_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 5. ORDERS
-- One header record per order with unique order_number, delivery details,
-- server-calculated totals, and 7-stage fulfillment status.
-- =============================================================================
CREATE TABLE `orders` (
    `id`                   INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `order_number`         VARCHAR(32)    NOT NULL,
    `customer_id`          INT UNSIGNED   NOT NULL,
    `customer_name`        VARCHAR(100)   NOT NULL,
    `contact_phone`        VARCHAR(20)    NOT NULL,
    `delivery_address`     TEXT           NOT NULL,
    `special_instructions` TEXT           NULL,
    `subtotal`             DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `delivery_fee`         DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `total_amount`         DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `status`               ENUM(
                               'pending',
                               'confirmed',
                               'preparing',
                               'ready',
                               'out_for_delivery',
                               'delivered',
                               'cancelled'
                           ) NOT NULL DEFAULT 'pending',
    `created_at`           TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_order_number` (`order_number`),
    KEY `idx_orders_customer` (`customer_id`),
    KEY `idx_orders_status` (`status`),
    KEY `idx_orders_created_at` (`created_at`),
    CONSTRAINT `fk_orders_customer`
        FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 6. ORDER ITEMS
-- Line items linking orders and menu_items (Many-to-Many).
-- Snapshots item_name & unit_price at checkout so historical receipts remain
-- accurate even if prices change or items are later removed.
-- =============================================================================
CREATE TABLE `order_items` (
    `id`           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `order_id`     INT UNSIGNED   NOT NULL,
    `menu_item_id` INT UNSIGNED   NULL,
    `item_name`    VARCHAR(120)   NOT NULL,
    `unit_price`   DECIMAL(10, 2) NOT NULL,
    `quantity`     INT UNSIGNED   NOT NULL DEFAULT 1,
    `line_total`   DECIMAL(10, 2) NOT NULL,
    `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order` (`order_id`),
    KEY `idx_order_items_menu_item` (`menu_item_id`),
    CONSTRAINT `fk_order_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_order_items_menu_item`
        FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 7. PAYMENTS
-- Tracks payment method & status per order. Defaults to Cash on Delivery
-- marked as 'unpaid' until collected upon delivery.
-- =============================================================================
CREATE TABLE `payments` (
    `id`             INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `order_id`       INT UNSIGNED   NOT NULL,
    `payment_method` ENUM('cash_on_delivery', 'card_on_delivery', 'pay_at_counter') NOT NULL DEFAULT 'cash_on_delivery',
    `payment_status` ENUM('unpaid', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
    `amount`         DECIMAL(10, 2) NOT NULL,
    `paid_at`        DATETIME       NULL DEFAULT NULL,
    `notes`          VARCHAR(255)   NULL,
    `created_at`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payments_order` (`order_id`),
    KEY `idx_payments_status` (`payment_status`),
    CONSTRAINT `fk_payments_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 8. CONTACT MESSAGES
-- Stores inquiries submitted via the customer Contact Us form.
-- =============================================================================
CREATE TABLE `contact_messages` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `email`      VARCHAR(120) NOT NULL,
    `phone`      VARCHAR(20)  NULL,
    `subject`    VARCHAR(150) NOT NULL,
    `message`    TEXT         NOT NULL,
    `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_contact_messages_read` (`is_read`),
    KEY `idx_contact_messages_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SAMPLE SEED DATA: CATEGORIES & MENU ITEMS (Prices in Sri Lankan Rupees - LKR)
-- Note: No plain-text passwords are stored here. Create your first admin account
-- securely using /admin/setup-admin.php after importing this file.
-- =============================================================================

INSERT INTO `categories` (`name`, `slug`, `description`, `display_order`, `is_active`) VALUES
('Fried Rice',          'fried-rice',          'Aromatic wok-tossed Sri Lankan fried rice dishes cooked with roasted spices and fresh garnishes.', 1, 1),
('Kottu Specials',      'kottu-specials',      'Sizzling chopped godamba roti stir-fried with savoury curries, crisp vegetables, and spices.', 2, 1),
('Burgers & Sides',     'burgers-sides',       'Handcrafted gourmet burgers and golden crispy sides made fresh to order.', 3, 1),
('Fresh Juices',        'fresh-juices',        'Chilled, naturally refreshing tropical Sri Lankan fruit juices pressed to order.', 4, 1),
('Milkshakes & Sweets', 'milkshakes-sweets',   'Rich, creamy milkshakes and indulgent desserts to complete your meal.', 5, 1);

INSERT INTO `menu_items`
    (`category_id`, `name`, `slug`, `description`, `price`, `image`, `prep_time_mins`, `is_vegetarian`, `is_featured`, `is_available`)
VALUES
-- Fried Rice (category_id = 1)
(1, 'Chicken Fried Rice', 'chicken-fried-rice',
 'Fragrant long-grain basmati rice wok-tossed with tender spiced roast chicken, farm egg, spring onions, and served with signature chili paste and tangy tomato chutney.',
 1450.00, 'assets/images/food/chicken-fried-rice.jpg', 15, 0, 1, 1),

(1, 'Seafood Fried Rice', 'seafood-fried-rice',
 'Aromatic basmati rice stir-fried with juicy lagoon prawns, tender calamari rings, white fish chunks, garlic butter, and crisp garden vegetables.',
 1850.00, 'assets/images/food/seafood-fried-rice.jpg', 18, 0, 1, 1),

-- Kottu Specials (category_id = 2)
(2, 'Chicken Kottu', 'chicken-kottu',
 'Sri Lanka''s beloved street classic: freshly chopped godamba roti griddled with rich black-pepper chicken curry, leeks, carrots, egg, and warm gravy.',
 1550.00, 'assets/images/food/chicken-kottu.jpg', 15, 0, 1, 1),

(2, 'Vegetable Kottu', 'vegetable-kottu',
 'Wholesome chopped godamba roti tossed on a hot iron griddle with crunchy seasonal vegetables, fragrant curry leaves, roasted spices, and vegetable gravy.',
 1150.00, 'assets/images/food/vegetable-kottu.jpg', 12, 1, 0, 1),

-- Burgers & Sides (category_id = 3)
(3, 'Chicken Burger', 'chicken-burger',
 'Crispy herb-marinated chicken breast fillet layered with fresh iceberg lettuce, vine-ripened tomato, house garlic mayo, and toasted brioche bun.',
 1250.00, 'assets/images/food/chicken-burger.jpg', 14, 0, 1, 1),

(3, 'Cheese Burger', 'cheese-burger',
 'Juicy flame-grilled savoury patty topped with double melted aged cheddar, caramelized onions, tangy pickles, and Spice Garden signature sauce.',
 1350.00, 'assets/images/food/cheese-burger.jpg', 14, 0, 1, 1),

(3, 'French Fries', 'french-fries',
 'Golden, extra-crispy hand-cut potato fries dusted with sea salt and mild paprika, served piping hot with garlic aioli and tomato ketchup.',
 750.00, 'assets/images/food/french-fries.jpg', 10, 1, 0, 1),

-- Fresh Juices (category_id = 4)
(4, 'Fresh Lime Juice', 'fresh-lime-juice',
 'Zesty freshly squeezed Sri Lankan green lime chilled over crystal ice with cane sugar syrup and a sprig of crushed garden mint.',
 450.00, 'assets/images/food/fresh-lime-juice.jpg', 5, 1, 0, 1),

(4, 'Mango Juice', 'mango-juice',
 'Velvety, sun-ripened Karthakolomban mango nectar blended smooth with chilled filtered water and a refreshing touch of lime.',
 550.00, 'assets/images/food/mango-juice.jpg', 5, 1, 1, 1),

-- Milkshakes & Sweets (category_id = 5)
(5, 'Chocolate Milkshake', 'chocolate-milkshake',
 'Thick, velvety Belgian dark chocolate ice cream spun with chilled fresh milk, topped with whipped cream and cocoa curls.',
 850.00, 'assets/images/food/chocolate-milkshake.jpg', 6, 1, 1, 1);

