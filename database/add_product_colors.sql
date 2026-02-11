-- Add product_colors table for better color management
CREATE TABLE IF NOT EXISTS `product_colors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `color_name` varchar(50) NOT NULL,
  `color_code` varchar(7) DEFAULT NULL,
  `front_image` varchar(255) DEFAULT NULL,
  `back_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `color_name` (`color_name`),
  KEY `is_active` (`is_active`),
  CONSTRAINT `fk_product_colors_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add some default colors
INSERT INTO `product_colors` (`product_id`, `color_name`, `color_code`, `sort_order`) VALUES
(1, 'Black', '#000000', 1),
(1, 'White', '#FFFFFF', 2),
(1, 'Gray', '#808080', 3),
(1, 'Navy', '#000080', 4),
(1, 'Red', '#FF0000', 5),
(1, 'Green', '#008000', 6),
(1, 'Blue', '#0000FF', 7); 