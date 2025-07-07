-- Database: real_estate_db
-- CREATE DATABASE IF NOT EXISTS real_estate_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE real_estate_db;

-- Table structure for table `users` (Admin users)
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `property_types`
DROP TABLE IF EXISTS `property_types`;
CREATE TABLE `property_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `locations`
DROP TABLE IF EXISTS `locations`;
CREATE TABLE `locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `locations_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `amenities`
DROP TABLE IF EXISTS `amenities`;
CREATE TABLE `amenities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `properties`
DROP TABLE IF EXISTS `properties`;
CREATE TABLE `properties` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(270) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `property_type_id` int(11) DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `bedrooms` int(11) DEFAULT NULL,
  `bathrooms` int(11) DEFAULT NULL,
  `area_sqft` int(11) DEFAULT NULL,
  `status` enum('for_sale','for_rent','sold','rented') DEFAULT 'for_sale',
  `is_featured` tinyint(1) DEFAULT 0,
  `agent_id` int(11) DEFAULT NULL, -- Can be linked to a user or a simple contact name/email
  `contact_name` varchar(100) DEFAULT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `property_type_id` (`property_type_id`),
  KEY `location_id` (`location_id`),
  CONSTRAINT `properties_ibfk_1` FOREIGN KEY (`property_type_id`) REFERENCES `property_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `properties_ibfk_2` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL
  -- CONSTRAINT `properties_ibfk_3` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL -- If using users table for agents
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `property_images`
DROP TABLE IF EXISTS `property_images`;
CREATE TABLE `property_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `property_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `caption` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `property_id` (`property_id`),
  CONSTRAINT `property_images_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `property_amenities` (Junction table)
DROP TABLE IF EXISTS `property_amenities`;
CREATE TABLE `property_amenities` (
  `property_id` int(11) NOT NULL,
  `amenity_id` int(11) NOT NULL,
  PRIMARY KEY (`property_id`,`amenity_id`),
  KEY `amenity_id` (`amenity_id`),
  CONSTRAINT `property_amenities_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `property_amenities_ibfk_2` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `site_settings`
DROP TABLE IF EXISTS `site_settings`;
CREATE TABLE `site_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Data (Optional - for quick testing)

INSERT INTO `property_types` (`name`, `slug`) VALUES
('Apartment', 'apartment'),
('House', 'house'),
('Villa', 'villa'),
('Commercial', 'commercial');

INSERT INTO `locations` (`name`, `slug`) VALUES
('Downtown Cityville', 'downtown-cityville'),
('Suburbia Greens', 'suburbia-greens'),
('Coastal Point', 'coastal-point');

INSERT INTO `amenities` (`name`, `slug`) VALUES
('Swimming Pool', 'swimming-pool'),
('Gymnasium', 'gymnasium'),
('Covered Parking', 'covered-parking'),
('Air Conditioning', 'air-conditioning'),
('Ocean View', 'ocean-view');

INSERT INTO `users` (`username`, `password`, `email`) VALUES
('admin', '$2y$10$examplehashedpassword', 'admin@example.com'); -- Replace with a real hash later

-- Note: You'd typically hash passwords using password_hash() in PHP.
-- For example: password_hash("adminpassword", PASSWORD_DEFAULT)

INSERT INTO `site_settings` (`setting_key`, `setting_value`, `description`) VALUES
('site_title', 'My Real Estate Portal', 'The main title of the website'),
('admin_email', 'admin@example.com', 'Default email for admin notifications'),
('properties_per_page', '10', 'Number of properties to display per page in listings');

-- You would add sample properties, images, and property_amenities links after creating the initial structure.
-- For example:
-- INSERT INTO `properties` (`title`, `slug`, `description`, `price`, `property_type_id`, `location_id`, `bedrooms`, `bathrooms`, `area_sqft`, `status`, `is_featured`, `contact_name`, `contact_email`, `contact_phone`) VALUES
-- ('Luxury Downtown Apartment', 'luxury-downtown-apartment', 'A beautiful apartment in the heart of the city.', 500000.00, 1, 1, 2, 2, 1200, 'for_sale', 1, 'John Doe', 'john.doe@example.com', '555-1234'),
-- ('Spacious Suburban House', 'spacious-suburban-house', 'Perfect family home with a large garden.', 750000.00, 2, 2, 4, 3, 2500, 'for_sale', 0, 'Jane Smith', 'jane.smith@example.com', '555-5678');

-- INSERT INTO `property_images` (`property_id`, `image_path`, `is_primary`) VALUES
-- (1, 'images/properties/apt1_main.jpg', 1),
-- (1, 'images/properties/apt1_living.jpg', 0),
-- (2, 'images/properties/house1_main.jpg', 1);

-- INSERT INTO `property_amenities` (`property_id`, `amenity_id`) VALUES
-- (1, 1), -- Apartment has Swimming Pool
-- (1, 3), -- Apartment has Covered Parking
-- (2, 2), -- House has Gymnasium
-- (2, 4); -- House has Air Conditioning
