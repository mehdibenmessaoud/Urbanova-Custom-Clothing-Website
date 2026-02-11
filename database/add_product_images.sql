-- Add front and back image fields to products table
ALTER TABLE `products` 
ADD COLUMN `front_image` VARCHAR(255) DEFAULT NULL AFTER `image`,
ADD COLUMN `back_image` VARCHAR(255) DEFAULT NULL AFTER `front_image`;
 
-- Add index for better performance
ALTER TABLE `products` ADD INDEX `idx_front_image` (`front_image`);
ALTER TABLE `products` ADD INDEX `idx_back_image` (`back_image`); 