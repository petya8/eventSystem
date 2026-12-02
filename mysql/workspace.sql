-- Workspace management: meeting rooms, desks, meetings, invitations and desk bookings.
-- Run AFTER create.sql (and optionally data.sql). Safe to run more than once.

SET NAMES utf8mb4;
USE `eventsys`;

-- --------------------------------------------------------
-- Meeting rooms
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rooms` (
  `room_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 1,
  `description` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `rooms_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Desks (work places)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `desks` (
  `desk_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`desk_id`),
  UNIQUE KEY `desks_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Meetings: a room can hold only one meeting at a time.
-- Overlap is prevented in includes/db_workspace.php (row lock + overlap check).
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `meetings` (
  `meeting_id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `organizer_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  PRIMARY KEY (`meeting_id`),
  KEY `meetings_room_time` (`room_id`, `start_time`, `end_time`),
  KEY `meetings_organizer` (`organizer_id`),
  CONSTRAINT `meetings_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `meetings_ibfk_2` FOREIGN KEY (`organizer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `meetings_time_chk` CHECK (`end_time` > `start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Meeting invitations
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `meeting_invites` (
  `meeting_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('pending','accepted','declined') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`meeting_id`, `user_id`),
  KEY `meeting_invites_user` (`user_id`),
  CONSTRAINT `meeting_invites_ibfk_1` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`meeting_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `meeting_invites_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Desk bookings: a desk is booked for a day within a chosen time interval.
-- A desk cannot be double booked and a person cannot hold two desks at once.
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `desk_bookings` (
  `booking_id` int(11) NOT NULL AUTO_INCREMENT,
  `desk_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  PRIMARY KEY (`booking_id`),
  KEY `desk_bookings_desk_date` (`desk_id`, `date`),
  KEY `desk_bookings_user_date` (`user_id`, `date`),
  CONSTRAINT `desk_bookings_ibfk_1` FOREIGN KEY (`desk_id`) REFERENCES `desks` (`desk_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `desk_bookings_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `desk_bookings_time_chk` CHECK (`end_time` > `start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Sample rooms and desks
-- --------------------------------------------------------
INSERT IGNORE INTO `rooms` (`name`, `capacity`, `description`) VALUES
('Everest', 12, 'Large conference room with projector'),
('Vitosha', 6, 'Medium room with whiteboard'),
('Rila', 4, 'Small huddle room'),
('Pirin', 2, 'Phone / 1:1 booth');

INSERT IGNORE INTO `desks` (`name`, `location`) VALUES
('Desk A1', 'Floor 1, window'),
('Desk A2', 'Floor 1, window'),
('Desk A3', 'Floor 1'),
('Desk A4', 'Floor 1'),
('Desk B1', 'Floor 2, quiet zone'),
('Desk B2', 'Floor 2, quiet zone'),
('Desk B3', 'Floor 2'),
('Desk B4', 'Floor 2');

