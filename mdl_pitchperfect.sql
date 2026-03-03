-- phpMyAdmin SQL Dump
-- version 4.9.11
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Jan 23, 2025 at 10:53 AM
-- Server version: 10.6.18-MariaDB-0ubuntu0.22.04.1
-- PHP Version: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `multi_rubi4`
--

-- --------------------------------------------------------

--
-- Table structure for table `mdl_pitchperfect`
--

CREATE TABLE `mdl_pitchperfect` (
  `id` bigint(18) NOT NULL,
  `course` bigint(18) NOT NULL,
  `name` varchar(255) NOT NULL DEFAULT '',
  `intro` longtext DEFAULT NULL,
  `introformat` smallint(4) NOT NULL DEFAULT 0,
  `scenariotype` smallint(4) DEFAULT NULL,
  `scenario` smallint(4) DEFAULT NULL,
  `newscenario` longtext DEFAULT NULL,
  `newscenarioformat` smallint(4) DEFAULT NULL,
  `revisesubmission` tinyint(2) NOT NULL,
  `gradetype` int(9) DEFAULT NULL,
  `passinggrade` decimal(10,2) NOT NULL DEFAULT 0.00,
  `completionsubmit` int(9) NOT NULL DEFAULT 0,
  `completiongrade` int(9) NOT NULL DEFAULT 0,
  `completionpassing` int(9) NOT NULL DEFAULT 0,
  `timecreated` bigint(18) NOT NULL DEFAULT 0,
  `timemodified` bigint(18) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='pitchperfect table retrofitted from MySQL' ROW_FORMAT=COMPRESSED;

--
-- Dumping data for table `mdl_pitchperfect`
--

INSERT INTO `mdl_pitchperfect` (`id`, `course`, `name`, `intro`, `introformat`, `scenariotype`, `scenario`, `newscenario`, `newscenarioformat`, `revisesubmission`, `gradetype`, `passinggrade`, `completionsubmit`, `completiongrade`, `completionpassing`, `timecreated`, `timemodified`) VALUES
(5, 358, 'testkjkj', '<p dir=\"ltr\" style=\"text-align: left;\">jkhjkhkj</p>', 1, 1, NULL, '<p dir=\"ltr\" style=\"text-align: left;\"><strong>Customer Profile And Role</strong><br>The prospect is a decision-maker in the IT department of a mid-sized company in the healthcare industry. They are responsible for managing and maintaining the company\'s network infrastructure and ensuring data security.<br><br><strong>Previous Communication</strong><br>There has been no previous direct communication with the prospect. However, they have engaged with the company\'s website and downloaded a whitepaper on network security best practices.<br><br><strong>Marketing Lead Data</strong><br>The prospect has visited the company\'s website multiple times in the past month, specifically pages related to network security solutions and case studies. They have downloaded a whitepaper on network security best practices. The prospect has requested information about the company\'s upcoming webinar on Protecting Patient Data in the Cloud Era.<br><br><strong>Current Situation And History</strong><br>The prospect\'s company has been using a mix of on-premise and cloud-based solutions for their network infrastructure. They have recently experienced a minor data breach, which has prompted them to re-evaluate their current security measures.<br></p>', 1, 0, 1, '0.10', 1, 0, 0, 1737454046, 1737609061),
(6, 657, 'Pitch Perfect Settings Test', '', 1, 1, NULL, '<p dir=\"ltr\" style=\"text-align: left;\">Pitch perfect settings test</p>', 1, 0, 1, '80.00', 1, 0, 0, 1737454660, 1737454688),
(7, 752, 'Perfect Pitch Perfect', '<p dir=\"ltr\" style=\"text-align: left;\">bla bla bla for internal use</p>', 1, 1, NULL, '<p dir=\"ltr\" style=\"text-align: left;\"><br></p>', 1, 0, 1, '0.00', 1, 1, 1, 1737454829, 1737533526),
(8, 752, 'Another Pitch Perfect', '<p dir=\"ltr\" style=\"text-align: left;\">I want this to be displayed on the course page</p>', 1, 1, NULL, '<p dir=\"ltr\" style=\"text-align: left;\"><strong>Customer Profile And Role</strong><br>The prospect is a decision-maker in the IT department of a mid-sized company in the healthcare industry. They are responsible for managing and maintaining the company\'s network infrastructure and ensuring data security.<br><br><strong>Previous Communication</strong><br>There has been no previous direct communication with the prospect. However, they have engaged with the company\'s website and downloaded a whitepaper on network security best practices.<br><br><strong>Marketing Lead Data</strong><br>The prospect has visited the company\'s website multiple times in the past month, specifically pages related to network security solutions and case studies. They have downloaded a whitepaper on network security best practices. The prospect has requested information about the company\'s upcoming webinar on Protecting Patient Data in the Cloud Era.<br><br><strong>Current Situation And History</strong><br>The prospect\'s company has been using a mix of on-premise and cloud-based solutions for their network infrastructure. They have recently experienced a minor data breach, which has prompted them to re-evaluate their current security measures.<br></p>', 1, 0, 2, '0.00', 1, 0, 0, 1737456092, 0),
(9, 358, 'testing grade', '<p dir=\"ltr\" style=\"text-align: left;\">hjh</p>', 1, 0, 25, '', 1, 0, 2, '0.00', 0, 0, 0, 1737525074, 1737525098),
(10, 752, 'wteyrhjetkry', '', 1, 0, 25, '', 1, 0, 1, '0.00', 1, 1, 1, 1737538471, 0),
(11, 90, 'testing', '', 1, 0, 25, '', 1, 0, 1, '0.00', 1, 0, 0, 1737567376, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `mdl_pitchperfect`
--
ALTER TABLE `mdl_pitchperfect`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `mdl_pitchperfect`
--
ALTER TABLE `mdl_pitchperfect`
  MODIFY `id` bigint(18) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
