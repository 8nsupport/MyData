-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 19, 2025 at 07:36 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ali_data_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `attachments`
--

CREATE TABLE `attachments` (
  `id` int(11) NOT NULL,
  `record_id` int(10) UNSIGNED NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `unique_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL,
  `file_extension` varchar(10) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_private` tinyint(1) NOT NULL DEFAULT 0,
  `file_password` varchar(255) DEFAULT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attachments`
--

INSERT INTO `attachments` (`id`, `record_id`, `file_name`, `unique_name`, `file_path`, `file_size`, `file_extension`, `description`, `is_private`, `file_password`, `uploaded_at`, `created_at`) VALUES
(21, 34, 'AliData.rar', '', 'secure_uploads/68f45198bee4e_1760842136.rar', 209342, NULL, NULL, 1, '$2y$10$9oxlQ2Z9TL6VzNo3HU/E.OJYCFcg9KJOGrUWd0eMsPGTnS9su/COW', '2025-10-19 06:48:56', '2025-10-19 06:48:56'),
(22, 34, 'Google Gemini.html', '', 'secure_uploads/68f451b9244b4_1760842169.html', 3107074, NULL, NULL, 1, '$2y$10$VY4eTDXO0JIYPSM.IAiLL.z0wWXSZnh8YM5EbZwnXER2G4ZfLPbhu', '2025-10-19 06:49:29', '2025-10-19 06:49:29'),
(23, 34, 'ali_data_db(Spare).sql', '', 'secure_uploads/68f452b75bcf6_1760842423.sql', 1298, NULL, NULL, 1, '$2y$10$.cc2jK/0Iw9AQ9Pm8h06QeTMdvxKG0v2e7UgRrFKBDgpHWGUxencK', '2025-10-19 06:53:43', '2025-10-19 06:53:43');

-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `id` int(11) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT -1,
  `username` varchar(50) DEFAULT 'System/Guest',
  `action_type` varchar(50) NOT NULL,
  `details` text NOT NULL,
  `script_name` varchar(100) NOT NULL,
  `associated_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`associated_data`)),
  `current_hash` varchar(64) DEFAULT NULL,
  `previous_hash` varchar(64) DEFAULT NULL,
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `logs`
--

INSERT INTO `logs` (`id`, `user_id`, `username`, `action_type`, `details`, `script_name`, `associated_data`, `current_hash`, `previous_hash`, `timestamp`) VALUES
(1, 1, 'admin', 'FILE_UPLOAD', 'تم رفع ملف جديد: Ali Data.html للسجل ID:27', 'FILES.PHP', '{\"record_id\":27}', NULL, NULL, '2025-10-11 04:00:42'),
(2, 1, 'admin', 'FILE_UPLOAD', 'تم رفع ملف جديد: Google Gemini.html للسجل ID:27', 'FILES.PHP', '{\"record_id\":27}', NULL, NULL, '2025-10-11 04:01:02'),
(3, 1, 'admin', 'FILE_DELETE', 'تم حذف الملف: Google Gemini.html المرتبط بالسجل ID:27', 'FILES.PHP', '{\"record_id\":27}', NULL, NULL, '2025-10-11 04:01:53'),
(4, 1, 'admin', 'FILE_DOWNLOAD', 'تم تحميل الملف: Ali Data.html', 'DOWNLOAD.PHP', '[]', NULL, NULL, '2025-10-11 04:03:58'),
(5, 1, 'admin', 'FILE_DOWNLOAD', 'تم تحميل الملف: Ali Data.html', 'DOWNLOAD.PHP', '[]', NULL, NULL, '2025-10-11 04:04:00'),
(6, 1, 'admin', 'FILE_DOWNLOAD', 'تم تحميل الملف: AnyDesk.exe', 'DOWNLOAD.PHP', '[]', NULL, NULL, '2025-10-11 04:04:04'),
(7, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', NULL, NULL, '2025-10-11 04:04:18'),
(8, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', NULL, NULL, '2025-10-11 04:04:31'),
(9, 1, 'admin', 'COMPLETE', 'تم إنجاز المهمة ID:24 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-11 04:05:20'),
(10, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', NULL, NULL, '2025-10-11 04:05:24'),
(11, 1, 'admin', 'UNCOMPLETE', 'تم استعادة المهمة ID:24 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-11 04:05:35'),
(12, 1, 'admin', 'COMPLETE', 'تم إنجاز المهمة ID:24 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-11 04:05:53'),
(13, 1, 'admin', 'COMPLETE', 'تم إنجاز المهمة ID:25 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-11 04:05:56'),
(14, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', NULL, NULL, '2025-10-11 04:06:01'),
(15, 1, 'admin', 'COMPLETE', 'تم إنجاز المهمة ID:27 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-11 04:06:03'),
(16, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', NULL, NULL, '2025-10-11 04:06:05'),
(17, -1, 'System/Guest', 'LOGOUT', 'تم تسجيل الخروج للمستخدم: admin', 'LOGOUT.PHP', '[]', NULL, NULL, '2025-10-11 04:06:55'),
(18, -1, 'System/Guest', 'FAILED_LOGIN', 'محاولة تسجيل دخول فاشلة بالاسم/البريد: admin2', 'LOGIN.PHP', '[]', NULL, NULL, '2025-10-11 04:06:59'),
(19, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', NULL, NULL, '2025-10-11 04:07:02'),
(20, -1, 'System/Guest', 'LOGOUT', 'تم تسجيل الخروج للمستخدم: admin', 'LOGOUT.PHP', '[]', NULL, NULL, '2025-10-11 04:07:03'),
(21, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', NULL, NULL, '2025-10-11 04:07:11'),
(22, 1, 'admin', 'CREATE', 'تم إنشاء سجل جديد بالعنوان: sefsef', 'INDEX.PHP', '[]', NULL, NULL, '2025-10-11 04:09:02'),
(23, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', NULL, NULL, '2025-10-11 04:09:03'),
(24, 1, 'admin', 'COMPLETE', 'تم إنجاز المهمة ID:28 - العنوان: sefsef', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-11 04:09:10'),
(25, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', NULL, NULL, '2025-10-11 04:09:13'),
(26, 1, 'admin', 'DELETE', 'تم حذف السجل ID:26 - العنوان المحذوف: إنشاء مواقع', 'DELETE.PHP', '[]', NULL, NULL, '2025-10-11 04:09:22'),
(27, 1, 'admin', 'DELETE', 'تم حذف السجل ID:24 - العنوان المحذوف: إنشاء مواقع', 'DELETE.PHP', '[]', NULL, NULL, '2025-10-11 04:09:27'),
(28, 1, 'admin', 'UNCOMPLETE', 'تم استعادة المهمة ID:23 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-11 04:09:35'),
(29, 1, 'admin', 'UNCOMPLETE', 'تم استعادة المهمة ID:27 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-11 04:09:39'),
(30, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', NULL, NULL, '2025-10-11 04:09:43'),
(31, 1, 'admin', 'UNCOMPLETE', 'تم استعادة المهمة ID:28 - العنوان: sefsef', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-11 04:09:56'),
(32, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', NULL, NULL, '2025-10-11 04:09:58'),
(33, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', NULL, NULL, '2025-10-12 04:04:10'),
(34, 1, 'admin', 'COMPLETE', 'تم إنجاز المهمة ID:23 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', 'e82a4efc9f60f260bcba21790d89d3d24aa08ce3363677347d86392109cb2e3e', NULL, '2025-10-12 04:08:47'),
(35, 1, 'admin', 'CREATE', 'تم إنشاء سجل جديد بالعنوان: قيسلي', 'INDEX.PHP', '[]', '9d3e1cabe3979a2df4f436e95c812adc019bf155089558efcaf77ccfd270cc32', 'e82a4efc9f60f260bcba21790d89d3d24aa08ce3363677347d86392109cb2e3e', '2025-10-12 04:09:04'),
(36, 1, 'admin', 'CREATE', 'تم إنشاء سجل جديد بالعنوان: اتي', 'INDEX.PHP', '[]', 'aa842a35a9fefa643aa94e7292626f8d2ef72959ec4a324c908f5fd468ff27ad', '9d3e1cabe3979a2df4f436e95c812adc019bf155089558efcaf77ccfd270cc32', '2025-10-12 04:12:46'),
(37, 1, 'admin', 'FILE_UPLOAD', 'تم رفع ملف جديد: localhost _ 127.0.0.1 _ gaming_store_db _ phpMyAdmin 5.2.1.html للسجل ID:30', 'FILES.PHP', '{\"record_id\":30}', 'a67e66b22a17ce3cead4f0fc2be1ff46df61d250039f94cb46f7fac56577f78d', 'aa842a35a9fefa643aa94e7292626f8d2ef72959ec4a324c908f5fd468ff27ad', '2025-10-12 04:12:59'),
(38, 1, 'admin', 'DELETE', 'تم حذف السجل ID:30 - العنوان المحذوف: اتي', 'DELETE.PHP', '[]', '9de698451d1509bb7d9830b46ac5e41046911fcdc21551244129743d93a0db82', 'a67e66b22a17ce3cead4f0fc2be1ff46df61d250039f94cb46f7fac56577f78d', '2025-10-12 04:17:19'),
(39, 1, 'admin', 'COMPLETE', 'تم إنجاز المهمة ID:29 - العنوان: قيسلي', 'COMPLETE.PHP', '[]', '325d0a32cec855bf647140f5045e6745678bfec048b291debcd3387a8cf1afeb', '9de698451d1509bb7d9830b46ac5e41046911fcdc21551244129743d93a0db82', '2025-10-12 04:17:22'),
(40, 1, 'admin', 'COMPLETE', 'تم إنجاز المهمة ID:27 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', 'ffac55919de695b2c14a98349e61bbc69f4ba5cc0b229236a918e664630ef2ef', '325d0a32cec855bf647140f5045e6745678bfec048b291debcd3387a8cf1afeb', '2025-10-12 04:19:51'),
(41, 1, 'admin', 'CREATE', 'تم إنشاء سجل جديد بالعنوان: يباليات', 'INDEX.PHP', '[]', 'a209061664466e195cfbbc633695a76a3fba92c76137d88c929e16894b501dc2', 'ffac55919de695b2c14a98349e61bbc69f4ba5cc0b229236a918e664630ef2ef', '2025-10-12 04:20:05'),
(42, 1, 'admin', 'SHARE_CREATE', 'تم إنشاء رابط مشاركة جديد للسجل ID:29 بصلاحية: read_only', 'SHARE.PHP', '[]', '02a053ce112174890a626b7a867af8acb65eb636d7cf74919b55b9be408c8eb7', 'a209061664466e195cfbbc633695a76a3fba92c76137d88c929e16894b501dc2', '2025-10-12 04:20:17'),
(43, 1, 'admin', 'ACCESS', 'تم الوصول إلى السجل ID:29 عبر رابط مؤقت. الصلاحية: read_only', 'VIEW_SHARED.PHP', '[]', 'dd710b48f67a81040200f97dd565cb5e798cfda21bafa67f9d8b55978dd9fa90', '02a053ce112174890a626b7a867af8acb65eb636d7cf74919b55b9be408c8eb7', '2025-10-12 04:20:20'),
(44, 1, 'admin', 'FILE_UPLOAD', 'تم رفع ملف جديد: Ali Data Team.html للسجل ID:31', 'FILES.PHP', '{\"record_id\":31}', '5e1056058ca7cbd485e150c9b4994a86d70d43e2e28dee98a98dbae2dca168dd', 'dd710b48f67a81040200f97dd565cb5e798cfda21bafa67f9d8b55978dd9fa90', '2025-10-12 04:21:07'),
(45, 1, 'admin', 'COMPLETE', 'تم إنجاز المهمة ID:28 - العنوان: sefsef', 'COMPLETE.PHP', '[]', '8d962926878dd0796b8b2790c87b1cfb703a206f732e4f749f83dee3a8c7edbf', '5e1056058ca7cbd485e150c9b4994a86d70d43e2e28dee98a98dbae2dca168dd', '2025-10-12 04:22:22'),
(46, -1, 'System/Guest', 'LOGOUT', 'تم تسجيل الخروج للمستخدم: admin', 'LOGOUT.PHP', '[]', 'a38b12b9451d85dc0cb9b94d1cb20f3595c7cae1ec3f0757c9a2fcc739fa6b80', '8d962926878dd0796b8b2790c87b1cfb703a206f732e4f749f83dee3a8c7edbf', '2025-10-12 04:22:30'),
(47, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', '6cd98d62cc4e4c34380aa04f78b7b930facd124fab0f9f9cb5171a0616879ff4', 'a38b12b9451d85dc0cb9b94d1cb20f3595c7cae1ec3f0757c9a2fcc739fa6b80', '2025-10-12 04:22:31'),
(48, -1, 'System/Guest', 'LOGOUT', 'تم تسجيل الخروج للمستخدم: admin', 'LOGOUT.PHP', '[]', '0c367d2c6d95f3bc6b27c2fbb2645f50f855aec4bdccf7b3139bdcd6f695a145', '6cd98d62cc4e4c34380aa04f78b7b930facd124fab0f9f9cb5171a0616879ff4', '2025-10-12 04:22:34'),
(49, -1, 'System/Guest', 'REGISTER', 'تم تسجيل مستخدم جديد: 62236236', 'REGISTER.PHP', '[]', 'f2e2cf82d3327da8eeacc06a50c72b3dbed869b3b893f266e2b58aeb9aeaa124', '0c367d2c6d95f3bc6b27c2fbb2645f50f855aec4bdccf7b3139bdcd6f695a145', '2025-10-12 04:22:45'),
(50, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', 'a01ca9c5727463c3399a682a6a6273b959b9c0d884ad40f2d675b70190840840', 'f2e2cf82d3327da8eeacc06a50c72b3dbed869b3b893f266e2b58aeb9aeaa124', '2025-10-12 04:22:47'),
(51, -1, 'System/Guest', 'LOGOUT', 'تم تسجيل الخروج للمستخدم: admin', 'LOGOUT.PHP', '[]', '46d1b3354f80b2b2bbc972e6b625eec6566473eaeeb944f2067f7ea241533d5c', 'a01ca9c5727463c3399a682a6a6273b959b9c0d884ad40f2d675b70190840840', '2025-10-12 04:38:52'),
(52, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', 'eec9ff0c4604839ff1b1a5b3717e5b336650a429aadfdf0e4b6571433b1185b7', '46d1b3354f80b2b2bbc972e6b625eec6566473eaeeb944f2067f7ea241533d5c', '2025-10-12 04:38:54'),
(53, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', 'f3c64b6124abdaad089c47d56597218d8564b4237dbddb0454efaf40a2c01e4d', 'eec9ff0c4604839ff1b1a5b3717e5b336650a429aadfdf0e4b6571433b1185b7', '2025-10-12 04:46:33'),
(54, 1, 'admin', 'EDIT', 'تم تعديل السجل ID:31 - العنوان: يباليات', 'EDIT.PHP', '{\"القيمة الرقمية\":{\"old\":\"734687.00\",\"new\":\"1000\"}}', '4f9c7d572bf97671b6d9e354424f0e83b7bf8fa8c3c93b3fc27d40355018ad8f', 'f3c64b6124abdaad089c47d56597218d8564b4237dbddb0454efaf40a2c01e4d', '2025-10-12 04:47:05'),
(55, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', '6540447a21f0ee2c469c145956a850cffc2b6ccfcc6e6aeb6efb7cbc6f1a15f8', '4f9c7d572bf97671b6d9e354424f0e83b7bf8fa8c3c93b3fc27d40355018ad8f', '2025-10-12 05:01:56'),
(56, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', '37e5cd032c5fa7e2e794a26825867947bce4c0f8429361704fac34071498c10d', '6540447a21f0ee2c469c145956a850cffc2b6ccfcc6e6aeb6efb7cbc6f1a15f8', '2025-10-15 03:27:34'),
(57, 1, 'admin', 'DELETE', 'تم حذف السجل ID:31 - العنوان المحذوف: يباليات', 'DELETE.PHP', '[]', '608f0931a348e2014d80d4844e49c641c447b4583b4a2591dd282a4add38eaa8', '37e5cd032c5fa7e2e794a26825867947bce4c0f8429361704fac34071498c10d', '2025-10-15 03:27:54'),
(58, 1, 'admin', 'DELETE', 'تم حذف السجل ID:29 - العنوان المحذوف: قيسلي', 'DELETE.PHP', '[]', NULL, NULL, '2025-10-15 03:28:50'),
(59, 1, 'admin', 'UNCOMPLETE', 'تم استعادة المهمة ID:23 - العنوان: إنشاء مواقع', 'COMPLETE.PHP', '[]', NULL, NULL, '2025-10-15 03:28:57'),
(60, 1, 'admin', 'CREATE', 'تم إنشاء سجل جديد بالعنوان: awd', 'INDEX.PHP', '[]', NULL, NULL, '2025-10-15 03:29:08'),
(61, 1, 'admin', 'EDIT', 'تم تعديل السجل ID:32 - العنوان: awd', 'EDIT.PHP', '{\"Is_important\":{\"old\":\"عادي\",\"new\":\"مهم\"},\"القيمة الرقمية\":{\"old\":\"0.00\",\"new\":\"0\"}}', NULL, NULL, '2025-10-15 03:29:14'),
(62, -1, 'System/Guest', 'LOGOUT', 'تم تسجيل الخروج للمستخدم: admin', 'LOGOUT.PHP', '[]', NULL, NULL, '2025-10-15 03:29:21'),
(63, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', NULL, NULL, '2025-10-15 03:29:21'),
(64, 1, 'admin', 'VIEW', 'تم فتح صفحة لوحة الإحصائيات.', 'DASHBOARD.PHP', '[]', 'fa97444e945a6faf37765fb9b0c445d57fcc6cc0068615254ea221a1a3b14cf2', NULL, '2025-10-15 03:30:06'),
(65, -1, 'System/Guest', 'LOGIN', 'تم تسجيل دخول ناجح للمستخدم: admin', 'LOGIN.PHP', '[]', '56a35869a4e53b8bfb32bcc154faa928ce3ff665117930bc61618479269ec81c', 'fa97444e945a6faf37765fb9b0c445d57fcc6cc0068615254ea221a1a3b14cf2', '2025-10-19 06:06:50');

-- --------------------------------------------------------

--
-- Table structure for table `records`
--

CREATE TABLE `records` (
  `id` int(11) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'قيد المراجعة',
  `description` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `is_important` tinyint(1) NOT NULL DEFAULT 0,
  `frequency` varchar(50) NOT NULL DEFAULT 'Daily',
  `is_completed` tinyint(1) NOT NULL DEFAULT 0,
  `data_value` decimal(10,2) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `records`
--

INSERT INTO `records` (`id`, `title`, `status`, `description`, `category`, `is_important`, `frequency`, `is_completed`, `data_value`, `due_date`, `created_at`) VALUES
(23, 'إنشاء مواقع', 'قيد المراجعة', 'إنشاء مواقع احترافية يومية الاستخدام ذو تصميم عالي الجوده', 'البرمجه والتطوير', 1, 'Weekly', 1, 0.00, '2025-10-31', '2025-10-10 23:50:53'),
(25, 'إنشاء مواقع', 'قيد المراجعة', 'إنشاء مواقع احترافية يومية الاستخدام ذو تصميم عالي الجوده', 'البرمجه والتطوير', 1, 'Monthly', 1, 0.00, '2025-10-31', '2025-10-10 23:51:46'),
(27, 'إنشاء مواقع', 'قيد المراجعة', 'إنشاء مواقع احترافية يومية الاستخدام ذو تصميم عالي الجوده', 'البرمجه والتطوير', 0, 'Other', 1, 0.00, '2025-10-31', '2025-10-10 23:52:16'),
(28, 'sefsef', 'قيد المراجعة', 'sefsefsefsefsefsef', 'eefs', 1, 'Other', 1, 99999999.99, '2025-03-06', '2025-10-11 00:09:02'),
(32, 'awd', 'قيد المراجعة', 'Hello Ali Alhameli', 'awd', 1, 'Daily', 1, 0.00, NULL, '2025-10-14 23:29:08'),
(34, 'Ali Data&Information', 'قيد المراجعة', 'اخر تحديث للموقع :\r\nالتاريخ : 19/10/2025 يوم الاحد الساعة 06:35 الصبح\r\nالتحديث :\r\nتعديل الـ Ui/UX لكامل الموقع\r\nمع ملف الـ Google Gemini\r\nوملف الموقع : AliData.rar يشمل ملف الـ ali_data_db ملف sql\r\nFile Password : AliAlhameliV1.0', 'Version V1.0', 1, 'Other', 0, 0.00, '2030-01-01', '2025-10-19 02:48:21'),
(35, 'تحديث', 'قيد المراجعة', 'اضافة ميزة المذكرات (Notes) في هذي الصفحة index.php شكله يكون مثل البطاقات', 'Version V1.1', 1, 'Weekly', 0, 0.00, '2025-10-25', '2025-10-19 02:56:58');

-- --------------------------------------------------------

--
-- Table structure for table `share_links`
--

CREATE TABLE `share_links` (
  `id` int(11) NOT NULL,
  `record_id` int(11) NOT NULL,
  `share_token` varchar(64) NOT NULL,
  `access_level` enum('read_only','edit') NOT NULL DEFAULT 'read_only',
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `share_links`
--

INSERT INTO `share_links` (`id`, `record_id`, `share_token`, `access_level`, `expires_at`, `created_at`) VALUES
(3, 29, 'fef765419f332bd70ce3c9e5deabc6bced6b9cb8802d0db2b57f6b44ece969b7', 'read_only', '2025-10-19 02:20:17', '2025-10-12 00:20:17'),
(6, 33, 'd69fce61182d935db3a0d4f4797bfa473ab44a6944e9329557ca2f69dc266eb2', 'read_only', '2025-10-26 04:44:18', '2025-10-19 02:44:18'),
(7, 34, '440bb74bc090896f9452a253448a22c978d46b0195da0ac845e4469adcd829c0', 'read_only', '2025-11-02 04:50:21', '2025-10-19 02:50:21');

-- --------------------------------------------------------

--
-- Table structure for table `share_tokens`
--

CREATE TABLE `share_tokens` (
  `token` varchar(64) NOT NULL,
  `record_id` int(10) UNSIGNED NOT NULL,
  `share_password` varchar(255) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `email`, `created_at`) VALUES
(1, 'admin', '$2y$10$O4JEzuZUcesBLKIzNIbr1uM8Pw7AM7Lro39zDdPUxDQ.05UfAo4GO', 'admin@data.com', '2025-10-11 03:44:21'),
(2, '62236236', '$2y$10$iceDr5928RaXLUD6OjHVc.Oa6issNsC93Vd8uXC3kdNOLt9K60TKa', 'admin@data1.com', '2025-10-12 04:22:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attachments`
--
ALTER TABLE `attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `record_id` (`record_id`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `records`
--
ALTER TABLE `records`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `share_links`
--
ALTER TABLE `share_links`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `share_token` (`share_token`);

--
-- Indexes for table `share_tokens`
--
ALTER TABLE `share_tokens`
  ADD PRIMARY KEY (`token`),
  ADD KEY `record_id` (`record_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attachments`
--
ALTER TABLE `attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `records`
--
ALTER TABLE `records`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `share_links`
--
ALTER TABLE `share_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attachments`
--
ALTER TABLE `attachments`
  ADD CONSTRAINT `attachments_ibfk_1` FOREIGN KEY (`record_id`) REFERENCES `records` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `share_tokens`
--
ALTER TABLE `share_tokens`
  ADD CONSTRAINT `share_tokens_ibfk_1` FOREIGN KEY (`record_id`) REFERENCES `records` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
