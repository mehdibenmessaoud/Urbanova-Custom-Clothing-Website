-- Update designs table to include new fields for enhanced design information
ALTER TABLE `designs` 
ADD COLUMN `description` TEXT NULL AFTER `name`,
ADD COLUMN `tags` VARCHAR(500) NULL AFTER `description`,
ADD COLUMN `price_per_design` DECIMAL(10,2) DEFAULT 10.00 AFTER `tags`,
ADD COLUMN `price_per_element` DECIMAL(10,2) DEFAULT 2.00 AFTER `price_per_design`;

-- Add index for tags to improve search performance
ALTER TABLE `designs` ADD INDEX `idx_tags` (`tags`);
ALTER TABLE `designs` ADD INDEX `idx_price_per_design` (`price_per_design`);
ALTER TABLE `designs` ADD INDEX `idx_is_public` (`is_public`); 

-- Add status column for admin approval workflow
ALTER TABLE `designs` 
ADD COLUMN `status` ENUM('pending','approved','rejected') DEFAULT 'pending' AFTER `is_public`; 



-- Table for discounts/coupons
CREATE TABLE IF NOT EXISTS `discounts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `description` VARCHAR(255),
    `discount_type` ENUM('percent','amount') NOT NULL DEFAULT 'percent',
    `value` DECIMAL(10,2) NOT NULL,
    `min_spend` DECIMAL(10,2) DEFAULT 0.00,
    `product_id` INT NULL,
    `active` TINYINT(1) DEFAULT 1,
    `start_date` DATETIME NULL,
    `end_date` DATETIME NULL,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
); 
