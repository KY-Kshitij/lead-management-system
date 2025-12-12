-- Database Schema for Leads Management

CREATE TABLE `leads` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `leadId` varchar(50) NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `mobile_number` varchar(20) NOT NULL,
  `enquiry_for` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` text,
  `agent_id` int(11) DEFAULT NULL,
  `agent_name` varchar(255) DEFAULT NULL,
  `created_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_date` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mobile_number` (`mobile_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample Data

INSERT INTO `leads` (`leadId`, `customer_name`, `mobile_number`, `enquiry_for`, `status`, `rejection_reason`, `agent_name`, `created_date`, `updated_date`) VALUES
('LD20251210-001', 'Ramesh Kumar', '9876543210', 'Samsung', 'pending', NULL, 'Ajay Singh', NOW(), NOW()),
('LD20251210-002', 'Priya Mehta', '9988776655', 'Apple', 'approved', NULL, 'Rohan', NOW(), NOW()),
('LD20251210-003', 'John Mathew', '9123456780', 'Pixel', 'rejected', 'Wrong details', 'Sneha', NOW(), NOW()),
('LD20251210-004', 'Arjun Verma', '9090909090', 'Samsung', 'pending', NULL, 'Ajay Singh', NOW(), NOW()),
('LD20251210-005', 'Kriti Sharma', '9091234567', 'Apple', 'pending', NULL, 'Rohan', NOW(), NOW());
