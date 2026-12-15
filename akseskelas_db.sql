-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 08, 2026 at 01:13 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `akseskelas_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_years`
--

CREATE TABLE `academic_years` (
  `id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `name` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `current_school_guard` bigint UNSIGNED GENERATED ALWAYS AS ((case when (`is_current` = 1) then `school_id` else NULL end)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_years`
--

INSERT INTO `academic_years` (`id`, `school_id`, `name`, `start_date`, `end_date`, `is_current`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, '2026/2027', NULL, NULL, 1, 1, '2026-11-30 03:15:51', '2026-11-30 03:15:51');

-- --------------------------------------------------------

--
-- Table structure for table `accessibility_preferences`
--

CREATE TABLE `accessibility_preferences` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `font_size` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `font_family` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'poppins',
  `contrast_mode` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'standard',
  `line_spacing` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `paragraph_spacing` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `preferred_material_format` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'automatic',
  `audio_playback_speed` decimal(3,2) NOT NULL DEFAULT '1.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accessibility_preferences`
--

INSERT INTO `accessibility_preferences` (`id`, `user_id`, `font_size`, `font_family`, `contrast_mode`, `line_spacing`, `paragraph_spacing`, `preferred_material_format`, `audio_playback_speed`, `created_at`, `updated_at`) VALUES
(1, 3, 'default', 'poppins', 'standard', 'wide', 'relaxed', 'audio', 1.00, '2026-12-05 00:34:30', '2026-12-07 13:48:07');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('laravel-cache-auth-login:web:ip:12ca17b49af2289436f303e0166030a21e525d266e209267433801a8fd4071a0:timer', 'i:1796239979;', 1796239979);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `grade_level` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `academic_year` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `academic_year_id` bigint UNSIGNED NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `school_id`, `name`, `grade_level`, `academic_year`, `academic_year_id`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'VII A', 'VII', '2026/2027', 1, 'Kelas VII A - Program Pembelajaran Inklusif AksesKelas', 1, '2026-11-21 01:52:10', '2026-11-21 02:41:38'),
(2, 1, 'VII B', 'VII', '2026/2027', 1, 'Kelas VII B - Pengujian pemindahan siswa AksesKelas', 1, '2026-11-21 07:43:38', '2026-11-21 07:43:38'),
(3, 1, 'VIII A', 'VIII', '2026/2027', 1, 'Kelas VIII A - Program Pembelajaran Inklusif Fase D SMP', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(4, 1, 'IX A', 'IX', '2026/2027', 1, 'Kelas IX A - Program Pembelajaran Inklusif Fase D SMP', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `class_members`
--

CREATE TABLE `class_members` (
  `id` bigint UNSIGNED NOT NULL,
  `class_id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `member_role` enum('teacher','student') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `academic_year` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `academic_year_id` bigint UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `joined_at` timestamp NULL DEFAULT NULL,
  `left_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_student_user_guard` bigint UNSIGNED GENERATED ALWAYS AS ((case when ((`member_role` = _utf8mb4'student') and (`is_active` = 1)) then `user_id` else NULL end)) STORED,
  `active_student_year_guard` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS ((case when ((`member_role` = _utf8mb4'student') and (`is_active` = 1)) then `academic_year` else NULL end)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_members`
--

INSERT INTO `class_members` (`id`, `class_id`, `school_id`, `user_id`, `member_role`, `academic_year`, `academic_year_id`, `is_active`, `joined_at`, `left_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 2, 'teacher', '2026/2027', 1, 1, '2026-11-21 03:38:56', NULL, '2026-11-21 03:38:56', '2026-11-21 03:38:56'),
(2, 1, 1, 3, 'student', '2026/2027', 1, 0, '2026-11-21 07:29:18', '2026-11-21 07:46:08', '2026-11-21 07:29:18', '2026-11-21 07:46:08'),
(3, 2, 1, 3, 'student', '2026/2027', 1, 1, '2026-11-21 07:46:08', NULL, '2026-11-21 07:46:08', '2026-11-21 07:46:08'),
(4, 2, 1, 2, 'teacher', '2026/2027', 1, 1, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(5, 3, 1, 2, 'teacher', '2026/2027', 1, 1, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(6, 4, 1, 2, 'teacher', '2026/2027', 1, 1, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(7, 2, 1, 4, 'student', '2026/2027', 1, 1, '2026-12-08 05:02:06', NULL, '2026-12-08 05:02:06', '2026-12-08 05:02:06');

-- --------------------------------------------------------

--
-- Table structure for table `class_subjects`
--

CREATE TABLE `class_subjects` (
  `id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `class_id` bigint UNSIGNED NOT NULL,
  `subject_id` bigint UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `assigned_at` timestamp NULL DEFAULT NULL,
  `removed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_subjects`
--

INSERT INTO `class_subjects` (`id`, `school_id`, `class_id`, `subject_id`, `is_active`, `sort_order`, `assigned_at`, `removed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 4, 1, 1, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(2, 1, 2, 5, 1, 2, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(3, 1, 2, 3, 1, 3, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(4, 1, 2, 2, 1, 4, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(5, 1, 2, 6, 1, 5, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(6, 1, 2, 7, 1, 6, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(7, 1, 2, 9, 1, 7, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(8, 1, 2, 1, 1, 8, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(9, 1, 2, 8, 1, 9, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(10, 1, 2, 10, 1, 10, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(11, 1, 2, 11, 1, 11, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(12, 1, 3, 4, 1, 1, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(13, 1, 3, 5, 1, 2, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(14, 1, 3, 3, 1, 3, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(15, 1, 4, 4, 1, 1, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(16, 1, 4, 5, 1, 2, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(17, 1, 4, 3, 1, 3, '2026-12-07 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `evaluations`
--

CREATE TABLE `evaluations` (
  `id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `class_subject_id` bigint UNSIGNED NOT NULL,
  `created_by` bigint UNSIGNED NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instructions` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `opens_at` datetime DEFAULT NULL,
  `closes_at` datetime DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `evaluations`
--

INSERT INTO `evaluations` (`id`, `school_id`, `class_subject_id`, `created_by`, `title`, `instructions`, `status`, `opens_at`, `closes_at`, `published_at`, `archived_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 2, 'Latihan Evaluasi: Bilangan Bulat & Rasional (Kelas VII)', 'Terhubung dengan materi: Bilangan Bulat dan Bilangan Rasional dalam Kehidupan Sehari-hari.\nTujuan: Mengukur pemahaman perbandingan dan operasi bilangan bulat serta rasional.\nEstimasi durasi: 25 menit.\nPetunjuk: Kerjakan semua soal secara mandiri. Soal objektif dinilai otomatis; soal uraian singkat dinilai guru dengan rubrik (ketepatan langkah 50%, hasil akhir 30%, penjelasan satuan/konteks 20%).', 'published', '2026-12-05 21:05:53', '2026-12-21 21:05:53', '2026-12-05 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(2, 1, 2, 2, 'Evaluasi Pemahaman: Klasifikasi Makhluk Hidup (Kelas VII)', 'Terhubung dengan materi: Klasifikasi Makhluk Hidup dan Kunci Dikotomi Sederhana.\nTujuan: Menguji pemahaman ciri kehidupan, urutan takson, dan penerapan kunci dikotomi.\nEstimasi durasi: 20 menit.\nRubrik jawaban singkat: Ketepatan ciri pembeda (50%), contoh nyata sesuai konteks (30%), kejelasan bahasa (20%).', 'published', '2026-12-05 21:05:53', '2026-12-21 21:05:53', '2026-12-05 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(3, 1, 3, 2, 'Tugas Evaluasi: Struktur & Kebahasaan Teks Deskripsi (Kelas VII)', 'Terhubung dengan materi: Memahami dan Menulis Teks Deskripsi Lingkungan Sekitar.\nTujuan: Menguji pemahaman struktur teks deskripsi, kaidah ejaan, dan keterampilan menulis paragraf deskripsi.\nEstimasi durasi: 25 menit.\nRubrik paragraf deskripsi: Kelengkapan struktur (40%), penggunaan kata konkret/indra (30%), ketepatan ejaan & kata depan (30%).', 'published', '2026-12-05 21:05:53', '2026-12-21 21:05:53', '2026-12-05 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(4, 1, 4, 2, 'Evaluasi: Norma dan Nilai Pancasila di Lingkungan Sekolah (Kelas VII)', 'Terhubung dengan materi: Norma, Aturan, dan Penerapan Nilai Pancasila di Sekolah.\nEstimasi durasi: 20 menit.\nRubrik jawaban singkat: Kesesuaian dengan jenis norma/sila (50%), contoh nyata di sekolah (30%), alasan manfaatnya (20%).', 'published', '2026-12-05 21:05:53', '2026-12-21 21:05:53', '2026-12-05 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(5, 1, 7, 2, 'Evaluasi: Empat Pilar Berpikir Komputasional (Kelas VII)', 'Terhubung dengan materi: Berpikir Komputasional: Dekomposisi, Pola, Abstraksi, dan Algoritma.\nEstimasi durasi: 20 menit.\nRubrik jawaban singkat: Urutan langkah logis (50%), kejelasan/tidak ambigu (30%), kelengkapan awal hingga selesai (20%).', 'published', '2026-12-05 21:05:53', '2026-12-21 21:05:53', '2026-12-05 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(6, 1, 11, 2, 'Evaluasi Pilihan: Logika Percabangan & Literasi AI (Kelas VII)', 'Terhubung dengan materi: Pengenalan Logika Koding Blok dan Prinsip Dasar Kecerdasan Artifisial (Mata Pelajaran Pilihan).\nEstimasi durasi: 20 menit.\nRubrik jawaban singkat: Ketepatan struktur jika-maka (50%), relevansi konteks (30%), kejelasan penulisan (20%).', 'published', '2026-12-05 21:05:53', '2026-12-21 21:05:53', '2026-12-05 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(7, 1, 12, 2, 'Evaluasi Progresi: SPLDV (Kelas VIII)', 'Terhubung dengan materi: Sistem Persamaan Linear Dua Variabel (Kelas VIII).\nEstimasi durasi: 25 menit.\nRubrik jawaban singkat: Model persamaan tepat (40%), langkah eliminasi/substitusi benar (40%), kesimpulan dengan satuan (20%).', 'published', '2026-12-05 21:05:53', '2026-12-21 21:05:53', '2026-12-05 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(8, 1, 15, 2, 'Evaluasi Lanjutan: Bangun Ruang Sisi Lengkung (Kelas IX)', 'Terhubung dengan materi: Luas Permukaan dan Volume Bangun Ruang Sisi Lengkung (Kelas IX).\nEstimasi durasi: 25 menit.\nRubrik jawaban singkat: Ketepatan rumus (40%), ketelitian perhitungan (40%), konversi satuan (20%).', 'published', '2026-12-05 21:05:53', '2026-12-21 21:05:53', '2026-12-05 14:05:53', NULL, '2026-12-07 14:05:53', '2026-12-07 14:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `evaluation_answers`
--

CREATE TABLE `evaluation_answers` (
  `id` bigint UNSIGNED NOT NULL,
  `attempt_id` bigint UNSIGNED NOT NULL,
  `evaluation_id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `question_id` bigint UNSIGNED NOT NULL,
  `selected_option_id` bigint UNSIGNED DEFAULT NULL,
  `answer_text` longtext COLLATE utf8mb4_unicode_ci,
  `points_awarded` decimal(8,2) DEFAULT NULL,
  `teacher_feedback` text COLLATE utf8mb4_unicode_ci,
  `graded_by` bigint UNSIGNED DEFAULT NULL,
  `graded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `evaluation_attempts`
--

CREATE TABLE `evaluation_attempts` (
  `id` bigint UNSIGNED NOT NULL,
  `evaluation_id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `student_id` bigint UNSIGNED NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'in_progress',
  `started_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `results_published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `evaluation_attempts`
--

INSERT INTO `evaluation_attempts` (`id`, `evaluation_id`, `school_id`, `student_id`, `status`, `started_at`, `submitted_at`, `results_published_at`, `created_at`, `updated_at`) VALUES
(1, 6, 1, 3, 'in_progress', '2026-12-07 14:13:36', NULL, NULL, '2026-12-07 14:13:36', '2026-12-07 14:13:36');

-- --------------------------------------------------------

--
-- Table structure for table `evaluation_questions`
--

CREATE TABLE `evaluation_questions` (
  `id` bigint UNSIGNED NOT NULL,
  `evaluation_id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `position` int UNSIGNED DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prompt` longtext COLLATE utf8mb4_unicode_ci,
  `max_points` decimal(8,2) DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `evaluation_questions`
--

INSERT INTO `evaluation_questions` (`id`, `evaluation_id`, `school_id`, `position`, `type`, `prompt`, `max_points`, `is_required`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, 1, 'multiple_choice', 'Suhu di puncak gunung pada pagi hari adalah −3 °C. Pada siang hari suhu naik 9 °C. Berapakah suhu pada siang hari?', 30.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(2, 1, 1, 2, 'true_false', 'Pada garis bilangan horizontal, bilangan -7 terletak di sebelah kiri bilangan -2, sehingga -7 lebih kecil daripada -2.', 20.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(3, 1, 1, 3, 'short_answer', 'Seorang penyelam berada pada kedalaman 12 meter di bawah permukaan laut (-12 m), lalu naik 4,5 meter. Tuliskan operasi hitungnya dan tentukan posisi penyelam sekarang beserta satuannya.', 50.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(4, 2, 1, 1, 'multiple_choice', 'Urutan tingkatan takson hewan dari kelompok yang paling umum ke paling khusus adalah...', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(5, 2, 1, 2, 'true_false', 'Kunci dikotomi disusun dalam bentuk pasangan pernyataan ciri yang saling berlawanan.', 20.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(6, 2, 1, 3, 'short_answer', 'Pilih dua makhluk hidup di sekitar sekolah atau rumahmu, lalu sebutkan dua persamaan dan dua perbedaan ciri yang dapat digunakan untuk mengelompokkannya.', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(7, 3, 1, 1, 'multiple_choice', 'Penulisan kata depan dan imbuhan yang tepat terdapat pada kalimat...', 30.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(8, 3, 1, 2, 'true_false', 'Bagian identifikasi pada teks deskripsi berfungsi memperkenalkan nama dan gambaran umum objek yang akan dijelaskan.', 20.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(9, 3, 1, 3, 'short_answer', 'Tuliskan satu paragraf teks deskripsi (4 sampai 5 kalimat) tentang ruang belajar atau sudut favoritmu di sekolah dengan memperhatikan penulisan kata depan yang tepat.', 50.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(10, 4, 1, 1, 'multiple_choice', 'Norma yang bersumber dari aturan tertulis pemerintah dan memiliki sanksi tegas serta memaksa adalah...', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(11, 4, 1, 2, 'true_false', 'Menghargai perbedaan cara belajar teman sekelas merupakan perwujudan nilai kemanusiaan dan persatuan dalam Pancasila.', 20.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(12, 4, 1, 3, 'short_answer', 'Jelaskan satu contoh aturan kelas yang paling penting menurutmu dan uraikan mengapa aturan tersebut membantu semua siswa belajar dengan nyaman.', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(13, 5, 1, 1, 'multiple_choice', 'Memecah tugas membuat majalah dinding kelas menjadi bagian penulisan artikel, ilustrasi, dan tata letak merupakan penerapan pilar...', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(14, 5, 1, 2, 'true_false', 'Algoritma harus ditulis secara urut dan jelas agar setiap orang yang mengikutinya mendapatkan hasil yang konsisten.', 20.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(15, 5, 1, 3, 'short_answer', 'Tuliskan algoritma 5 langkah untuk mencari satu buku tertentu di rak perpustakaan sekolah.', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(16, 6, 1, 1, 'multiple_choice', 'Pernyataan berikut yang paling tepat tentang penggunaan Kecerdasan Artifisial (AI) dalam belajar adalah...', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(17, 6, 1, 2, 'true_false', 'Struktur percabangan (jika-maka) memungkinkan program memilih tindakan berbeda tergantung kondisi yang terjadi.', 20.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(18, 6, 1, 3, 'short_answer', 'Tuliskan satu contoh aturan percabangan (JIKA ... MAKA ... SELAIN ITU ...) untuk pengingat membawa payung sebelum berangkat sekolah.', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(19, 7, 1, 1, 'multiple_choice', 'Jika x + y = 12 dan x - y = 4, maka nilai x dan y berturut-turut adalah...', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(20, 7, 1, 2, 'short_answer', 'Harga 2 pulpen dan 1 penghapus Rp10.000, sedangkan 1 pulpen dan 1 penghapus Rp6.000. Tentukan harga 1 pulpen dan 1 penghapus beserta langkahnya.', 60.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(21, 8, 1, 1, 'multiple_choice', 'Sebuah tabung memiliki jari-jari 7 cm dan tinggi 10 cm (π = 22/7). Berapakah volumenya?', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:45:13', NULL),
(22, 8, 1, 2, 'true_false', 'Volume kerucut adalah sepertiga dari volume tabung yang memiliki jari-jari alas dan tinggi yang sama.', 20.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53', NULL),
(23, 8, 1, 3, 'short_answer', 'Sebuah kaleng silinder berjari-jari 10 cm dan tinggi 20 cm (π = 3,14). Hitung volumenya dalam cm³ dan ubah ke satuan liter.', 40.00, 1, 1, '2026-12-07 14:05:53', '2026-12-07 14:45:13', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `evaluation_question_attachments`
--

CREATE TABLE `evaluation_question_attachments` (
  `id` bigint UNSIGNED NOT NULL,
  `question_id` bigint UNSIGNED NOT NULL,
  `evaluation_id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `disk` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(512) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(127) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` bigint UNSIGNED NOT NULL,
  `alt_text` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `evaluation_question_options`
--

CREATE TABLE `evaluation_question_options` (
  `id` bigint UNSIGNED NOT NULL,
  `question_id` bigint UNSIGNED NOT NULL,
  `evaluation_id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `position` int UNSIGNED NOT NULL,
  `label` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `evaluation_question_options`
--

INSERT INTO `evaluation_question_options` (`id`, `question_id`, `evaluation_id`, `school_id`, `position`, `label`, `is_correct`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 1, '−12 °C', 0, '2026-12-07 14:05:53', '2026-12-07 14:45:12'),
(2, 1, 1, 1, 2, '6 °C', 1, '2026-12-07 14:05:53', '2026-12-07 14:45:12'),
(3, 1, 1, 1, 3, '12 °C', 0, '2026-12-07 14:05:53', '2026-12-07 14:45:12'),
(4, 1, 1, 1, 4, '−6 °C', 0, '2026-12-07 14:05:53', '2026-12-07 14:45:12'),
(5, 2, 1, 1, 1, 'Benar', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(6, 2, 1, 1, 2, 'Salah', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(7, 4, 2, 1, 1, 'Kingdom - Filum - Kelas - Ordo - Famili - Genus - Spesies', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(8, 4, 2, 1, 2, 'Spesies - Genus - Famili - Ordo - Kelas - Filum - Kingdom', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(9, 4, 2, 1, 3, 'Kingdom - Kelas - Filum - Famili - Ordo - Genus - Spesies', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(10, 4, 2, 1, 4, 'Kingdom - Ordo - Filum - Kelas - Genus - Famili - Spesies', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(11, 5, 2, 1, 1, 'Benar', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(12, 5, 2, 1, 2, 'Salah', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(13, 7, 3, 1, 1, 'Catatan pelajaran itu disimpan di dalam map biru.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(14, 7, 3, 1, 2, 'Catatan pelajaran itu di simpan didalam map biru.', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(15, 7, 3, 1, 3, 'Catatan pelajaran itu disimpan didalam map biru.', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(16, 7, 3, 1, 4, 'Catatan pelajaran itu di simpan di dalam map biru.', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(17, 8, 3, 1, 1, 'Benar', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(18, 8, 3, 1, 2, 'Salah', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(19, 10, 4, 1, 1, 'Norma kesopanan', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(20, 10, 4, 1, 2, 'Norma hukum', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(21, 10, 4, 1, 3, 'Norma kesusilaan', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(22, 10, 4, 1, 4, 'Norma kebiasaan', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(23, 11, 4, 1, 1, 'Benar', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(24, 11, 4, 1, 2, 'Salah', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(25, 13, 5, 1, 1, 'Dekomposisi', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(26, 13, 5, 1, 2, 'Abstraksi', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(27, 13, 5, 1, 3, 'Enkripsi', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(28, 13, 5, 1, 4, 'Kompilasi', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(29, 14, 5, 1, 1, 'Benar', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(30, 14, 5, 1, 2, 'Salah', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(31, 16, 6, 1, 1, 'AI membantu mengolah informasi, tetapi hasilnya tetap harus diperiksa ulang dengan sumber tepercaya.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(32, 16, 6, 1, 2, 'Semua jawaban AI selalu 100% benar dan tidak perlu dicek lagi.', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(33, 16, 6, 1, 3, 'AI dapat menggantikan seluruh proses berpikir siswa.', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(34, 16, 6, 1, 4, 'AI bekerja tanpa menggunakan data sama sekali.', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(35, 17, 6, 1, 1, 'Benar', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(36, 17, 6, 1, 2, 'Salah', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(37, 19, 7, 1, 1, 'x = 8 dan y = 4', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(38, 19, 7, 1, 2, 'x = 6 dan y = 6', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(39, 19, 7, 1, 3, 'x = 9 dan y = 3', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(40, 19, 7, 1, 4, 'x = 4 dan y = 8', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(41, 21, 8, 1, 1, '1.540 cm³', 1, '2026-12-07 14:05:53', '2026-12-07 14:45:13'),
(42, 21, 8, 1, 2, '440 cm³', 0, '2026-12-07 14:05:53', '2026-12-07 14:45:13'),
(43, 21, 8, 1, 3, '770 cm³', 0, '2026-12-07 14:05:53', '2026-12-07 14:45:13'),
(44, 21, 8, 1, 4, '3.080 cm³', 0, '2026-12-07 14:05:53', '2026-12-07 14:45:13'),
(45, 22, 8, 1, 1, 'Benar', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(46, 22, 8, 1, 2, 'Salah', 0, '2026-12-07 14:05:53', '2026-12-07 14:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `learning_materials`
--

CREATE TABLE `learning_materials` (
  `id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `class_subject_id` bigint UNSIGNED NOT NULL,
  `created_by` bigint UNSIGNED NOT NULL,
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `content_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `external_url` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `learning_materials`
--

INSERT INTO `learning_materials` (`id`, `school_id`, `class_subject_id`, `created_by`, `title`, `description`, `content_type`, `body`, `external_url`, `status`, `published_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, 2, 'Bilangan Bulat dan Bilangan Rasional dalam Kehidupan Sehari-hari', 'Memahami perbandingan, garis bilangan, serta operasi hitung bilangan bulat negatif dan pecahan/desimal pada konteks suhu, elevasi, dan keuangan.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Matematika\nTopik: Operasi Bilangan Bulat dan Bilangan Rasional\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Operasi dasar bilangan cacah dan pecahan sederhana di Fase C (SD).\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Membaca, menulis, dan membandingkan bilangan bulat positif, nol, negatif, serta bilangan rasional.\n2. Menyelesaikan operasi penjumlahan, pengurangan, perkalian, dan pembagian bilangan bulat dan rasional.\n3. Menerapkan operasi bilangan pada masalah kontekstual (suhu ruang dingin, ketinggian tempat, dan pembagian porsi).\n\n[PENJELASAN MATERI]\n1. Landasan Konsep Bilangan Bulat\nBilangan bulat mencakup seluruh bilangan negatif (..., −3, −2, −1), nol (0), dan bilangan positif (1, 2, 3, ...). Nol berperan sebagai titik acuan (titik asal) pada garis bilangan horizontal. Setiap langkah ke kanan menaikkan nilai sebesar 1 satuan, sedangkan setiap langkah ke kiri menurunkan nilai sebesar 1 satuan. Oleh karena itu, −2 > −7 meskipun angka 7 tampak lebih besar secara nilai mutlak.\n\n2. Aturan Operasi Hitung Bilangan Bulat\n- Penjumlahan dengan tanda sama: jumlahkan nilai mutlaknya, pertahankan tandanya. Contoh: (−6) + (−4) = −10.\n- Penjumlahan dengan tanda berbeda: kurangkan nilai mutlak lebih besar dengan yang lebih kecil, lalu ikuti tanda bilangan bernilai mutlak lebih besar. Contoh: (−4) + 7 = +3.\n- Pengurangan setara dengan penjumlahan lawan bilangan: a − b = a + (−b). Contoh: 5 − (−3) = 5 + 3 = 8.\n- Perkalian dan pembagian: dua bilangan bertanda sama menghasilkan positif; dua bilangan bertanda berbeda menghasilkan negatif.\n\n3. Bilangan Rasional (Pecahan & Desimal)\nBilangan rasional adalah bilangan yang dapat dinyatakan dalam bentuk a/b dengan a dan b bilangan bulat serta b ≠ 0. Contohnya 3/4 = 0,75, −1/2 = −0,5, dan 2 1/5 = 2,2. Untuk menjumlahkan pecahan berpenyebut berbeda, samakan penyebut menggunakan KPK terlebih dahulu.\n\n4. Contoh Penerapan Nyata Bertahap\nKasus A (Suhu Ruang Vaksin): Suhu awal lemari pendingin adalah −4 °C. Setelah pemadaman listrik selama 2 jam, suhu naik 7 °C. Langkah: posisi awal −4 bergerak 7 satuan ke kanan → −4 + 7 = 3 °C.\nKasus B (Pembagian Bahan Praktik): Pita sepanjang 2,5 meter dipotong menjadi bagian berukuran 0,5 meter. Langkah: ubah ke pecahan 2,5 = 5/2 dan 0,5 = 1/2, lalu hitung (5/2) ÷ (1/2) = (5/2) × (2/1) = 5 potong pita.\n\n[VIDEO PEMBELAJARAN]\nJudul: Jenis-Jenis Bilangan dan Pengenalan Bilangan Bulat - Part 1 Bilangan Bulat 2023 - Matematika SMP\nPenyedia: Le GuruLes (YouTube Edukasi Matematika SMP)\nURL: https://www.youtube.com/watch?v=W5BRnhGJoaw\nBahasa: Bahasa Indonesia\nCaption: Gunakan tombol CC (Subtitle otomatis YouTube) bila memerlukan teks berjalan.\nRelevansi: Menjelaskan pengenalan jenis bilangan, posisi bilangan bulat pada garis bilangan, dan perbandingan bilangan bulat untuk Kelas VII SMP.\nRingkasan: Video membahas perbedaan bilangan asli, cacah, dan bulat, cara membaca posisi bilangan negatif dan positif di garis bilangan, serta latihan membandingkan dan mengurutkan bilangan bulat.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Bilangan bulat: himpunan bilangan negatif, nol, dan positif tanpa bagian pecahan.\n- Nilai mutlak: jarak suatu bilangan dari titik nol pada garis bilangan (selalu tidak negatif).\n- Bilangan rasional: bilangan yang dapat ditulis sebagai a/b (b ≠ 0), termasuk pecahan dan desimal.\n- Garis bilangan: representasi visual urutan bilangan dari kiri (lebih kecil) ke kanan (lebih besar).\n\n[MODE SEDERHANA]\nLangkah 1: Mengenal Bilangan Bulat\nBayangkan termometer suhu. Angka di atas nol itu positif (+). Angka di bawah nol itu negatif (−).\n\nLangkah 2: Membandingkan Angka\nDi garis bilangan, angka di sebelah kanan selalu lebih besar. Jadi −2 lebih besar daripada −7.\n\nLangkah 3: Menghitung Tambah dan Kurang\n- Tambah (+) berarti bergerak ke kanan.\n- Kurang (−) berarti bergerak ke kiri.\n- Contoh: suhu −4 °C lalu naik 7 °C. Dari −4 maju 7 langkah ke kanan → hasilnya 3 °C.\n\nLangkah 4: Mengenal Bilangan Rasional\nBilangan rasional adalah angka yang bisa ditulis sebagai pecahan (seperti 1/2) atau desimal (seperti 0,5). Contoh: pita 2,5 meter dibagi potongan 0,5 meter (2,5 ÷ 0,5) menghasilkan 5 potong.\n\n[SARAN VISUAL & MEDIA]\nGunakan diagram garis bilangan horizontal dari -10 sampai +10 dengan penanda panah arah naik (+) ke kanan dan turun (-) ke kiri. Sertakan teks alternatif: \'Garis bilangan dari -10 ke 10 menunjukkan perpindahan 7 satuan ke kanan dari -4 menuju 3\'.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Bilangan bulat membantu menyatakan besaran berarah seperti suhu di bawah nol, sedangkan bilangan rasional menyatakan bagian dari keseluruhan.\n\nPertanyaan Ulasan:\n1. Mana yang lebih besar antara -8 dan -3? Jelaskan dengan garis bilangan.\n2. Hitung hasil dari (-12) + 18 - (-4).\n3. Ubah 3/8 menjadi bentuk desimal.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Bilangan (Fase D)\nBuku Teks Rujukan (SIBI): Dicky Susanto, dkk. (2022). Matematika untuk SMP/MTs Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-06 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(2, 1, 2, 2, 'Klasifikasi Makhluk Hidup dan Kunci Dikotomi Sederhana', 'Mengidentifikasi ciri makhluk hidup, mengelompokkan organisme berdasarkan persamaan ciri, serta menggunakan kunci dikotomi sederhana.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Ilmu Pengetahuan Alam\nTopik: Ciri Makhluk Hidup dan Sistem Klasifikasi Lima Kingdom\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Pengenalan hewan, tumbuhan, dan ekosistem dasar di Fase C.\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Membedakan makhluk hidup dan benda tak hidup berdasarkan ciri kehidupan.\n2. Menjelaskan tujuan klasifikasi makhluk hidup dan urutan takson.\n3. Menggunakan kunci dikotomi sederhana untuk mengidentifikasi tumbuhan atau hewan di lingkungan sekolah.\n\n[PENJELASAN MATERI]\n1. Membedakan Makhluk Hidup dan Benda Tak Hidup\nSuatu objek digolongkan sebagai makhluk hidup apabila memenuhi keseluruhan ciri kehidupan secara terpadu: (a) bernapas (respirasi untuk menghasilkan energi), (b) memerlukan nutrisi, (c) bergerak aktif atau pasif, (d) tumbuh (pertambahan ukuran yang tidak dapat kembali) dan berkembang (menuju kedewasaan), (e) berkembang biak untuk melestarikan jenis, (f) peka terhadap rangsang (iritabilitas), (g) mengeluarkan zat sisa (ekskresi), dan (h) beradaptasi dengan lingkungannya.\n\n2. Tujuan dan Hierarki Taksonomi\nIlmu pengelompokan makhluk hidup disebut taksonomi. Klasifikasi bertujuan mempermudah pengenalan spesies, mengetahui hubungan kekerabatan evolusioner, dan memberi nama ilmiah universal (tata nama binomial: Genus + spesies, contoh: Oryza sativa untuk padi). Urutan takson dari kelompok paling luas ke paling spesifik adalah: Kingdom -> Filum (hewan) / Divisi (tumbuhan) -> Kelas -> Ordo -> Famili -> Genus -> Spesies.\n\n3. Cara Kerja Kunci Dikotomi\nKunci dikotomi memuat pasangan pernyataan ciri berlawanan (a dan b) secara bertingkat. Siswa mengamati satu organisme lalu memilih pernyataan yang sesuai hingga menemukan kelompoknya.\nContoh:\n1a. Bertulang belakang (Vertebrata) -> lanjut ke nomor 2\n1b. Tidak bertulang belakang (Invertebrata) -> contoh: belalang\n2a. Bernapas dengan insang sepanjang hidup -> Pisces (ikan nila)\n2b. Bernapas dengan paru-paru dan menyusui -> Mamalia (kucing).\n\n[VIDEO PEMBELAJARAN]\nJudul: Klasifikasi Makhluk Hidup | IPA Kelas VII SMP Kurikulum Merdeka\nPenyedia: DN Channel (YouTube Pembelajaran IPA SMP)\nURL: https://www.youtube.com/watch?v=8N1vZI9Z8wo\nBahasa: Bahasa Indonesia\nCaption: Gunakan fitur CC di pemutar YouTube untuk mengaktifkan subtitle otomatis.\nRelevansi: Membahas ciri makhluk hidup, tujuan klasifikasi, urutan takson, dan pengenalan kunci dikotomi sesuai Bab Klasifikasi Makhluk Hidup IPA Kelas VII.\nRingkasan: Video menguraikan perbedaan benda hidup dan tak hidup, dasar pengelompokan makhluk hidup, serta langkah membaca kunci klasifikasi sederhana.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Taksonomi: cabang biologi yang mengelompokkan makhluk hidup berdasarkan persamaan ciri.\n- Binomial nomenklatur: sistem penamaan ilmiah dua kata (Genus dan spesies).\n- Kunci dikotomi: daftar ciri berpasangan berlawanan untuk mengidentifikasi organisme.\n- Iritabilitas: kepekaan makhluk hidup terhadap rangsangan cahaya, sentuhan, atau suhu.\n\n[MODE SEDERHANA]\nLangkah 1: Ciri Makhluk Hidup\nMakhluk hidup bisa bernapas, makan, tumbuh besar, punya keturunan, dan bereaksi saat disentuh atau terkena cahaya. Mobil bisa bergerak dan butuh bensin, tetapi tidak tumbuh dan tidak berkembang biak, jadi mobil bukan makhluk hidup.\n\nLangkah 2: Mengapa Perlu Dikelompokkan?\nDi bumi ada jutaan jenis hewan dan tumbuhan. Pengelompokan (klasifikasi) membuat kita lebih mudah mengenali hewan atau tumbuhan yang mirip.\n\nLangkah 3: Urutan Kelompok (Takson)\nDari kelompok paling besar ke paling kecil: Kingdom -> Filum/Divisi -> Kelas -> Ordo -> Famili -> Genus -> Spesies.\n\nLangkah 4: Memakai Kunci Dikotomi\nKunci dikotomi mirip permainan tebak-tebakan Ya/Tidak. Kamu cek satu ciri, lalu ikuti nomor petunjuk sampai ketemu nama kelompok hewannya.\n\n[SARAN VISUAL & MEDIA]\nSediakan bagan pohon kunci dikotomi 4 hewan (ikan, katak, burung, kucing) dengan kontras tinggi dan deskripsi teks penuh agar dapat dibaca screen reader.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Klasifikasi membantu mengenali hubungan kekerabatan antar makhluk hidup secara sistematis.\n\nPertanyaan Ulasan:\n1. Mengapa mobil yang bergerak dan membutuhkan bahan bakar tidak disebut makhluk hidup?\n2. Urutkan tingkat takson dari Kingdom sampai Spesies.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Pemahaman IPA & Keterampilan Proses (Fase D)\nBuku Teks Rujukan (SIBI): Victoriani Inabuy, Cece Sutia, Okky Fajar Tri Maryana, Budiyanti Dwi Hardanie, & Sri Handayani Lestari (2021). Ilmu Pengetahuan Alam untuk SMP Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-05 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(3, 1, 3, 2, 'Memahami dan Menulis Teks Deskripsi Lingkungan Sekitar', 'Menganalisis struktur identifikasi dan deskripsi bagian serta menyusun teks deskripsi yang kaya citraan indra dan ejaan baku.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Bahasa Indonesia\nTopik: Struktur dan Kebahasaan Teks Deskripsi\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Menulis paragraf sederhana dan penggunaan tanda baca dasar.\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Mengidentifikasi tujuan, struktur (identifikasi dan deskripsi bagian), serta kosakata pancaindra pada teks deskripsi.\n2. Memperbaiki penggunaan huruf kapital dan kata depan (di-, ke-, dari) secara tepat.\n3. Menulis teks deskripsi singkat tentang ruang belajar atau tempat berkesan di lingkungan sekitar.\n\n[PENJELASAN MATERI]\n1. Hakikat dan Tujuan Teks Deskripsi\nTeks deskripsi adalah teks yang melukiskan objek, tempat, suasana, atau peristiwa secara konkret dan terperinci sehingga pembaca memperoleh gambaran indrawi seolah-olah melihat, mendengar, atau merasakannya secara langsung.\n\n2. Struktur Teks Deskripsi\n- Identifikasi (Gambaran Umum): memperkenalkan nama objek, lokasi geografis, serta informasi pengantar.\n- Deskripsi Bagian: merinci bagian-bagian objek berdasarkan pengamatan pancaindra (warna, ukuran, tata letak, suara, aroma, atau suasana).\n- Simpulan / Kesan Umum (opsional): menyampaikan kesan menyeluruh penulis terhadap objek.\n\n3. Kaidah Kebahasaan dan Ejaan Baku (EYD V)\n- Kata konkret dan kalimat perincian: ganti kalimat umum \'Ruang kelas nyaman\' menjadi \'Ruang kelas VII B diterangi cahaya matahari pagi dari jendela besar di sisi timur\'.\n- Citraan indra: visual (rak kayu cokelat), auditori (suara halaman buku dibalik), dan taktil (udara pagi yang sejuk).\n- Pembedaan kata depan \'di\' dan awalan \'di-\': kata depan penunjuk tempat ditulis terpisah (\'di perpustakaan\', \'di atas meja\'), sedangkan imbuhan kata kerja pasif ditulis serangkai (\'disimpan\', \'dibaca\').\n\n[VIDEO PEMBELAJARAN]\nJudul: Materi Teks Deskripsi | Mapel Bahasa Indonesia Kelas 7 | Kurikulum Merdeka\nPenyedia: Feni Afriani (YouTube Pembelajaran Bahasa Indonesia SMP)\nURL: https://www.youtube.com/watch?v=IB18q5r-YLY\nBahasa: Bahasa Indonesia\nCaption: Aktifkan fitur CC di pemutar YouTube bila memerlukan teks berjalan.\nRelevansi: Menjelaskan tujuan, ciri, struktur identifikasi dan deskripsi bagian, serta kaidah kebahasaan teks deskripsi Kelas VII.\nRingkasan: Video mengulas pengertian teks deskripsi, contoh kalimat perincian pancaindra, struktur teks, dan cara membedakan penggunaan kata depan.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Identifikasi: bagian pembuka yang memperkenalkan identitas dan lokasi objek.\n- Kalimat perincian: kalimat yang memperjelas gambaran umum menjadi detail nyata.\n- Citraan indra: pilihan kata yang melibatkan penglihatan, pendengaran, atau perabaan.\n- Kata depan (preposisi): kata tugas penanda tempat/arah (di, ke, dari) yang ditulis terpisah.\n\n[MODE SEDERHANA]\nLangkah 1: Apa itu Teks Deskripsi?\nTeks deskripsi adalah tulisan yang menggambarkan suatu tempat atau benda dengan jelas, seperti sedang memotret pakai kata-kata.\n\nLangkah 2: Dua Bagian Utama\n- Identifikasi: kenalkan nama tempat/bendanya dan letaknya.\n- Deskripsi Bagian: ceritakan detailnya (warnanya, bentuknya, suasananya).\n\nLangkah 3: Memakai Kata yang Jelas\nDaripada hanya menulis \'Perpustakaan bagus\', tulis lebih jelas: \'Perpustakaan memiliki rak buku rapi dan kursi baca yang nyaman\'.\n\nLangkah 4: Aturan Penulisan \'di\'\n- Tempat -> tulis terpisah (contoh: di kelas, di meja).\n- Kata kerja -> tulis sambung (contoh: ditulis, dibaca).\n\n[SARAN VISUAL & MEDIA]\nSertakan kartu contoh foto ruang perpustakaan sekolah dengan teks alternatif rinci yang menggambarkan pencahayaan, rak buku, dan suasana tenang sebagai pemantik menulis.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Teks deskripsi yang baik memadukan struktur runtut, pilihan kata konkret, dan ejaan tepat.\n\nPertanyaan Ulasan:\n1. Apa perbedaan bagian identifikasi dan deskripsi bagian?\n2. Perbaiki kalimat: \'Buku cerita itu diletakan dimeja belajar\'.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Membaca dan Memirsa; Menulis (Fase D)\nBuku Teks Rujukan (SIBI): Rakhma Subarna, Sofie Dewayani, & Cicilia Erni Setyowati (2021). Bahasa Indonesia untuk SMP Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-04 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(4, 1, 4, 2, 'Norma, Aturan, dan Penerapan Nilai Pancasila di Sekolah', 'Memahami fungsi norma kesopanan, kesusilaan, agama, dan hukum serta penerapannya dalam kehidupan sehari-hari di lingkungan sekolah inklusif.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Pendidikan Pancasila\nTopik: Macam-macam Norma dan Perilaku Sesuai Nilai Pancasila\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Pengenalan aturan di rumah dan sekolah pada Fase C.\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Menjelaskan pengertian dan fungsi empat macam norma dalam masyarakat.\n2. Memberikan contoh perilaku menghargai keberagaman di sekolah inklusif sesuai sila-sila Pancasila.\n3. Menganalisis akibat pelanggaran norma terhadap ketertiban bersama.\n\n[PENJELASAN MATERI]\nNorma adalah pedoman perilaku yang disepakati bersama agar kehidupan berjalan tertib, adil, dan saling menghormati. Terdapat empat jenis norma: norma agama, norma kesusilaan, norma kesopanan, dan norma hukum.\n\nDi lingkungan sekolah inklusif, penerapan norma dan nilai Pancasila tampak saat siswa saling membantu teman yang membutuhkan dukungan belajar, antre secara tertib, berbicara santun, dan tidak mengejek perbedaan latar belakang maupun cara belajar.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Norma hukum: aturan tertulis yang dibuat lembaga berwenang dan memiliki sanksi tegas.\n- Norma kesopanan: aturan pergaulan tentang tata krama dan saling menghormati.\n- Inklusif: sikap terbuka dan adil yang memberi kesempatan setara bagi semua warga sekolah.\n\n[MODE SEDERHANA]\n1. Norma adalah aturan agar semua orang hidup rukun dan tertib.\n2. Ada 4 norma: agama, kesusilaan (hati nurani), kesopanan (tata krama), dan hukum (aturan tertulis negara).\n3. Contoh di sekolah: menyapa guru dengan sopan, menaati tata tertib, dan menghargai setiap teman.\n\n[SARAN VISUAL & MEDIA]\nGunakan tabel perbandingan 4 kolom (Jenis Norma, Sumber, Contoh di Sekolah, Sanksi) dengan header tabel jelas (`<th>`) agar mudah dinavigasi pembaca layar.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Ketaatan pada norma menjaga hak dan kenyamanan seluruh warga sekolah.\n\nPertanyaan Ulasan:\n1. Sebutkan perbedaan norma kesopanan dan norma hukum.\n2. Berikan dua contoh pengamalan sila kedua Pancasila di kelas.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Undang-Undang Dasar NRI Tahun 1945; Pancasila (Fase D)\nBuku Teks Rujukan (SIBI): Yayat Suryatna, Ai Tin Sumartini, Devita Puspa Sari, & Dwi Indah Mustiko Ningrum (2023). Pendidikan Pancasila untuk SMP/MTs Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-03 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(5, 1, 5, 2, 'Konektivitas Antarruang dan Interaksi Sosial di Masyarakat', 'Memahami hubungan antarwilayah Indonesia serta bentuk interaksi sosial asosiatif (kerja sama) dan disosiatif dalam kehidupan sehari-hari.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Ilmu Pengetahuan Sosial\nTopik: Kondisi Geografis Indonesia dan Bentuk Interaksi Sosial\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Pengetahuan peta dasar Indonesia dan keragaman wilayah Fase C.\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Menjelaskan mengapa perbedaan potensi sumber daya antarwilayah mendorong konektivitas antarruang.\n2. Membedakan interaksi sosial asosiatif dan disosiatif beserta contohnya.\n\n[PENJELASAN MATERI]\nSetiap wilayah di Indonesia memiliki karakteristik geografis dan sumber daya berbeda. Wilayah pesisir menghasilkan ikan, sedangkan wilayah pegunungan menghasilkan sayuran. Perbedaan ini mendorong saling melengkapi (complementarity) melalui distribusi barang dan transportasi.\n\nInteraksi sosial adalah hubungan timbal balik antarindividu atau kelompok. Bentuk asosiatif mempererat persatuan (kerja sama, gotong royong, akomodasi), sedangkan bentuk disosiatif mengarah pada persaingan atau pertentangan yang perlu dikelola secara sehat.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Konektivitas antarruang: keterhubungan antarwilayah melalui perpindahan manusia, barang, dan informasi.\n- Interaksi asosiatif: interaksi yang mengarah pada kerja sama dan persatuan.\n- Akomodasi: upaya meredakan perselisihan untuk mencapai kesepakatan.\n\n[MODE SEDERHANA]\n1. Tiap daerah menghasilkan barang berbeda (pantai: ikan, gunung: sayur), sehingga daerah saling terhubung lewat perdagangan.\n2. Interaksi asosiatif adalah hubungan yang menyatukan, seperti kerja kelompok dan gotong royong.\n3. Jika ada perbedaan pendapat, kita selesaikan lewat musyawarah (akomodasi).\n\n[SARAN VISUAL & MEDIA]\nPeta sederhana jalur distribusi komoditas pesisir ke pegunungan disertai deskripsi teks alur distribusi agar tetap aksesibel tanpa bergantung warna peta.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Konektivitas ruang dan kerja sama sosial menjadi penggerak utama kehidupan ekonomi dan sosial.\n\nPertanyaan Ulasan:\n1. Berikan contoh barang di rumahmu yang berasal dari daerah lain.\n2. Sebutkan dua contoh interaksi asosiatif di lingkungan tempat tinggalmu.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Pemahaman Konsep IPS; Keterampilan Proses (Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-02 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(6, 1, 6, 2, 'Introducing Yourself, Daily Routines, and School Schedules', 'Using polite English expressions to introduce oneself, state hobbies, and describe daily school routines using simple present tense.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Bahasa Inggris\nTopik: Self-Introduction & Simple Present Tense for Daily Activities\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Basic English vocabulary (greetings, numbers, days of the week).\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Introduce yourself and ask for basic personal information politely in English.\n2. Describe daily school schedules using simple present tense (I study, She reads).\n3. Read a short student profile and answer comprehension questions accurately.\n\n[PENJELASAN MATERI]\nTo introduce yourself in English, you can say:\n\'Hello, my name is Sinta. I am a seventh-grade student at Sekolah Pilot AksesKelas. I live in Bandung and I enjoy reading science articles.\'\n\nSimple Present Tense is used for habits and schedules:\n- Subject I/You/We/They + base verb: \'We study Mathematics on Monday.\'\n- Subject He/She/It + verb-s/es: \'Raka goes to the library at 10 a.m.\'\n\n[KONSEP KUNCI & GLOSARIUM]\n- Routine: kegiatan yang dilakukan secara teratur setiap hari atau setiap minggu.\n- Simple Present Tense: bentuk kata kerja untuk menyatakan fakta umum dan kebiasaan.\n- Schedule: jadwal pelajaran atau kegiatan.\n\n[MODE SEDERHANA]\n1. Perkenalan singkat: \'Hello, my name is [Nama]. I am in Grade 7.\'\n2. Untuk jadwal rutin, gunakan kata kerja dasar: \'I study English on Tuesday.\'\n3. Khusus subjek He/She/It, tambahkan -s/-es pada kata kerja: \'She reads a book.\'\n\n[SARAN VISUAL & MEDIA]\nSertakan contoh kartu jadwal mingguan (Monday-Friday) dalam tabel teks terstruktur dan audio pelafalan lambat (0.75x - 1.00x) melalui fitur TTS.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nSummary: Use clear greetings for introductions and remember the -s/-es rule for third-person singular subjects.\n\nReview Questions:\n1. Write 3 sentences about your Monday school schedule.\n2. Complete: \'My teacher ___ (explain) the lesson clearly.\'\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Menyimak-Berbicara; Membaca-Memirsa; Menulis-Mempresentasikan (Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-01 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(7, 1, 7, 2, 'Berpikir Komputasional: Dekomposisi, Pola, Abstraksi, dan Algoritma', 'Memecahkan masalah sehari-hari secara sistematis menggunakan dekomposisi, pengenalan pola, abstraksi, dan penyusunan algoritma langkah demi langkah.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Informatika\nTopik: Empat Pilar Berpikir Komputasional\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Pengalaman menyusun langkah kerja sederhana.\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Menjelaskan empat pilar berpikir komputasional dengan bahasa sendiri.\n2. Menyusun algoritma penyelesaian masalah sederhana secara runtut dan tidak ambigu.\n3. Mengidentifikasi pola berulang untuk membuat solusi lebih efisien.\n\n[PENJELASAN MATERI]\n1. Pengertian Berpikir Komputasional\nBerpikir komputasional (computational thinking) adalah pendekatan pemecahan masalah secara sistematis, logis, dan terukur sehingga solusinya dapat dipahami manusia maupun dieksekusi oleh sistem komputer. Kemampuan ini tidak terbatas pada pemrograman, melainkan berguna untuk merencanakan kegiatan, mengolah data, dan menyelesaikan persoalan harian.\n\n2. Empat Pilar Utama Berpikir Komputasional\n- Dekomposisi: menguraikan persoalan besar menjadi beberapa subpersoalan yang lebih kecil dan mudah dikelola.\n- Pengenalan Pola (Pattern Recognition): mengidentifikasi kesamaan, keteraturan, atau pengulangan di antara subpersoalan sehingga solusi yang sama dapat digunakan ulang.\n- Abstraksi: menyaring informasi untuk mempertahankan elemen penting dan menyingkirkan detail yang tidak berpengaruh pada solusi.\n- Algoritma: merumuskan urutan langkah kerja yang jelas, terbatas, dan tidak ambigu dari keadaan awal hingga tujuan tercapai.\n\n3. Studi Kasus: Mengatur Jadwal Piket Kelas VII B\n- Dekomposisi: pecah tugas menjadi menyapu lantai, merapikan meja, menghapus papan tulis, dan memeriksa lampu.\n- Pola: jadwal berulang setiap hari Senin sampai Jumat dengan pembagian 5 kelompok tetap.\n- Abstraksi: fokus pada nama siswa, hari tugas, dan jenis pekerjaan (abaikan warna tas atau hobi siswa).\n- Algoritma: (1) Datang 15 menit lebih awal, (2) Cek daftar tugas kelompok, (3) Kerjakan tugas sesuai pembagian, (4) Periksa kerapian bersama, (5) Tandai selesai pada lembar piket.\n\n[VIDEO PEMBELAJARAN]\nJudul: Berpikir Komputasional | Informatika Kelas 7 Bagian 1 | Guru Teknik\nPenyedia: Ayootech (YouTube Pembelajaran Informatika SMP)\nURL: https://www.youtube.com/watch?v=PI4Sl0Yhe-E\nBahasa: Bahasa Indonesia\nCaption: Gunakan fitur CC di pemutar YouTube untuk mengaktifkan subtitle otomatis.\nRelevansi: Menjelaskan konsep dasar berpikir komputasional dan penerapan 4 pilarnya pada mata pelajaran Informatika Kelas VII Kurikulum Merdeka.\nRingkasan: Video menguraikan cara memecah masalah kompleks (dekomposisi), mengenali pola, melakukan abstraksi, dan menyusun algoritma langkah demi langkah.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Dekomposisi: pemecahan masalah kompleks menjadi bagian-bagian kecil.\n- Pengenalan pola: menemukan kesamaan atau aturan yang berulang pada data/masalah.\n- Abstraksi: memilih informasi inti dan mengabaikan detail yang tidak relevan.\n- Algoritma: urutan langkah logis dan jelas untuk menyelesaikan masalah.\n\n[MODE SEDERHANA]\nLangkah 1: Dekomposisi (Pecah Masalah)\nMasalah besar terasa berat. Pecah dulu jadi tugas-tugas kecil yang mudah dikerjakan satu per satu.\n\nLangkah 2: Pengenalan Pola (Cari yang Berulang)\nLihat bagian mana yang sama atau berulang. Misalnya jadwal piket yang berulang setiap minggu.\n\nLangkah 3: Abstraksi (Ambil yang Penting Saja)\nFokus pada informasi yang benar-benar dibutuhkan. Abaikan hal yang tidak memengaruhi hasil.\n\nLangkah 4: Algoritma (Tulis Langkah Berurutan)\nBuat daftar langkah dari nomor 1 sampai selesai secara urut dan jelas agar siapa pun bisa mengikutinya.\n\n[SARAN VISUAL & MEDIA]\nDiagram alir (flowchart) 4 kotak berurutan untuk algoritma berangkat sekolah disertai daftar bernomor sebagai alternatif teks bagi pembaca layar.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Berpikir komputasional membantu kita menyelesaikan masalah lebih rapi, cepat, dan mudah diperiksa ulang.\n\nPertanyaan Ulasan:\n1. Jelaskan perbedaan abstraksi dan dekomposisi.\n2. Buat 5 langkah algoritma menyiapkan tas sekolah sesuai jadwal besok.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Berpikir Komputasional (BK) (Fase D)\nBuku Teks Rujukan (SIBI): Maresha Caroline Wijanto, Irya Wisnubhadra, Vania Natali, dkk. (2021). Informatika untuk SMP Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-11-30 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(8, 1, 8, 2, 'Akhlak Mulia: Kejujuran, Empati, dan Toleransi dalam Pergaulan Remaja', 'Memahami makna kejujuran, empati, dan toleransi antarumat beragama sebagai wujud perilaku berakhlak mulia di lingkungan sekolah dan masyarakat.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Pendidikan Agama dan Budi Pekerti\nTopik: Penerapan Nilai Kejujuran dan Saling Menghargai\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Pemahaman perilaku terpuji dalam kehidupan sehari-hari di Fase C.\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Menjelaskan makna kejujuran dan empati dalam kehidupan remaja.\n2. Menunjukkan contoh sikap toleransi dan saling menghormati antar teman yang berbeda latar belakang.\n\n[PENJELASAN MATERI]\nKejujuran adalah kesesuaian antara niat, ucapan, dan perbuatan. Dalam belajar, kejujuran ditunjukkan dengan mengerjakan tugas secara mandiri, mengakui kesalahan bila keliru, dan tidak menyontek.\n\nEmpati dan toleransi mendorong kita memahami perasaan orang lain serta menghormati keyakinan dan kebiasaan baik teman di sekolah tanpa merendahkan siapa pun.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Kejujuran: keselarasan antara perkataan dan tindakan yang benar.\n- Empati: kemampuan memahami dan peduli terhadap kondisi orang lain.\n- Toleransi: sikap saling menghormati perbedaan keyakinan dan latar belakang.\n\n[MODE SEDERHANA]\n1. Jujur berarti berkata dan bertindak sesuai kenyataan, termasuk saat mengerjakan tugas.\n2. Empati berarti peduli pada kesulitan teman.\n3. Toleransi berarti menghormati perbedaan di sekolah agar suasana belajar damai.\n\n[SARAN VISUAL & MEDIA]\nGunakan skenario studi kasus bergambar tentang kerja kelompok yang adil dan saling menghargai, lengkap dengan transkrip dialog.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Kejujuran membangun kepercayaan, sementara empati dan toleransi menjaga kerukunan.\n\nPertanyaan Ulasan:\n1. Mengapa jujur saat evaluasi penting bagi perkembangan belajarmu sendiri?\n2. Berikan satu contoh sikap empati di kelas.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Akhlak / Budi Pekerti (Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-11-29 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(9, 1, 9, 2, 'Kebugaran Jasmani, Pemanasan Aman, dan Pola Hidup Sehat Remaja', 'Memahami komponen kebugaran jasmani, pentingnya pemanasan dan pendinginan, serta latihan gerak yang dapat disesuaikan dengan kemampuan setiap siswa.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Pendidikan Jasmani, Olahraga, dan Kesehatan\nTopik: Aktivitas Kebugaran Jasmani yang Adaptif dan Gizi Seimbang\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Pengetahuan gerak dasar lokomotor dan nonlokomotor.\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Menjelaskan fungsi pemanasan sebelum olahraga dan pendinginan setelah olahraga.\n2. Mengidentifikasi komponen kebugaran jasmani (daya tahan, kekuatan, kelenturan) dan variasi gerak yang aman.\n3. Menerapkan kebiasaan gizi seimbang dan istirahat cukup.\n\n[PENJELASAN MATERI]\nKebugaran jasmani adalah kemampuan tubuh melakukan aktivitas sehari-hari tanpa kelelahan berlebihan. Setiap latihan fisik sebaiknya dimulai dengan pemanasan (5 sampai 10 menit) untuk meningkatkan aliran darah dan mencegah cedera, lalu diakhiri dengan pendinginan.\n\nAktivitas kebugaran bersifat adaptif: peregangan lengan, jalan cepat, atau latihan pernapasan dapat disesuaikan intensitasnya mengikuti kondisi masing-masing siswa agar semua dapat berpartisipasi dengan aman.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Pemanasan (warm-up): gerakan ringan sebelum latihan inti untuk menyiapkan otot dan sendi.\n- Kelenturan: kemampuan sendi bergerak secara nyaman dalam rentang gerak yang aman.\n- Gizi seimbang: pola makan harian yang memuat karbohidrat, protein, sayur, buah, dan air cukup.\n\n[MODE SEDERHANA]\n1. Selalu mulai olahraga dengan pemanasan 5-10 menit agar otot tidak kaget.\n2. Akhiri dengan pendinginan agar detak jantung kembali tenang.\n3. Gerakan olahraga bisa disesuaikan dengan kemampuan tubuh masing-masing.\n\n[SARAN VISUAL & MEDIA]\nIlustrasi langkah peregangan leher, bahu, dan pergelangan tangan yang dapat dilakukan sambil berdiri maupun duduk, lengkap dengan deskripsi teks setiap pose.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Olahraga teratur yang aman, gizi seimbang, dan tidur cukup menjaga fokus belajar.\n\nPertanyaan Ulasan:\n1. Mengapa pemanasan tidak boleh dilewatkan sebelum latihan inti?\n2. Sebutkan tiga komponen kebugaran jasmani.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Keterampilan Gerak; Gaya Hidup Aktif dan Sehat (Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-11-28 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(10, 1, 10, 2, 'Unsur Seni Rupa dan Prinsip Komposisi pada Karya Poster Edukasi', 'Mengenal unsur dasar seni rupa dan menerapkannya untuk merancang poster informasi sekolah yang rapi, kontras, dan mudah dibaca semua orang.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Seni dan Prakarya\nTopik: Garis, Bentuk, Warna, Tipografi, dan Keseimbangan Visual\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Menggambar bentuk dasar dan mengenal warna primer/sekunder.\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Mengidentifikasi unsur seni rupa (garis, bentuk, warna, tekstur, ruang) pada karya poster.\n2. Menerapkan prinsip hierarki visual dan kontras warna agar informasi mudah dibaca.\n\n[PENJELASAN MATERI]\nPoster edukasi yang efektif memadukan unsur seni rupa (garis, bidang, warna, ruang kosong) dengan prinsip desain seperti keseimbangan, penekanan (focal point), dan kesatuan.\n\nSalah satu prinsip terpenting adalah keterbacaan: gunakan kontras warna yang kuat antara teks dan latar belakang, ukuran judul yang jauh lebih besar daripada isi, serta ruang kosong yang cukup agar mata pembaca tidak lelah.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Komposisi: penataan unsur visual dalam satu bidang karya agar harmonis.\n- Focal point: pusat perhatian utama yang pertama kali dilihat pembaca.\n- Kontras: perbedaan tingkat terang-gelap warna untuk memperjelas keterbacaan.\n\n[MODE SEDERHANA]\n1. Unsur seni rupa meliputi garis, bentuk, warna, tekstur, dan ruang kosong.\n2. Poster yang baik punya satu judul besar yang jelas, warna teks kontras dengan latar, dan tidak terlalu penuh.\n3. Ruang kosong membantu pembaca menangkap pesan lebih cepat.\n\n[SARAN VISUAL & MEDIA]\nPerbandingan visual dua poster sederhana (satu terlalu padat, satu tersusun rapi dengan hierarki judul dan kontras kuat) beserta deskripsi teks alasan perbedaannya.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Prinsip komposisi dan kontras membuat karya seni sekaligus komunikatif dan inklusif.\n\nPertanyaan Ulasan:\n1. Apa fungsi ruang kosong (whitespace) dalam sebuah poster?\n2. Mengapa warna teks abu-abu muda di atas latar putih sebaiknya dihindari?\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Mengalami; Menciptakan; Merefleksikan (Seni Rupa Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-11-27 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(11, 1, 11, 2, 'Pengenalan Logika Koding Blok dan Prinsip Dasar Kecerdasan Artifisial', 'Materi mata pelajaran pilihan (Permendikdasmen No. 13/2025): memahami logika urutan/percabangan serta mengenal contoh dan batasan kecerdasan artifisial secara kritis.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VII)\nMata Pelajaran: Koding dan Kecerdasan Artifisial (Pilihan)\nTopik: Urutan Perintah, Percabangan Sederhana, dan Cara Kerja AI Sehari-hari\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Berpikir komputasional dasar (urutan langkah/algoritma).\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Menyusun logika perintah berurutan dan percabangan \'jika-maka\' (if-else) sederhana.\n2. Mengidentifikasi contoh pemanfaatan Kecerdasan Artifisial (AI) di sekitar kita (penerjemah teks, pembaca suara, filter spam).\n3. Menjelaskan mengapa hasil AI tetap harus diperiksa ulang oleh manusia.\n\n[PENJELASAN MATERI]\nDalam pemrograman dasar, komputer menjalankan instruksi secara tepat sesuai urutan (sekuens) dan dapat mengambil keputusan menggunakan percabangan (jika syarat terpenuhi, lakukan A; jika tidak, lakukan B).\n\nKecerdasan Artifisial (AI) adalah sistem komputer yang dilatih menggunakan data dalam jumlah besar untuk mengenali pola, misalnya mengubah teks menjadi suara atau merekomendasikan bacaan. Namun, AI tidak memiliki kesadaran atau tanggung jawab moral, serta bisa keliru jika datanya bias atau tidak lengkap. Oleh karena itu, manusia tetap menjadi pengambil keputusan utama.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Percabangan (if-else): aturan logika yang memilih tindakan berdasarkan syarat benar atau salah.\n- Kecerdasan Artifisial (AI): sistem perangkat lunak yang mengenali pola dari data untuk membantu tugas tertentu.\n- Verifikasi fakta: pemeriksaan kebenaran informasi dengan sumber tepercaya.\n\n[MODE SEDERHANA]\n1. Koding memberi instruksi jelas ke komputer menggunakan urutan langkah dan syarat \'jika-maka\'.\n2. AI belajar dari banyak contoh data untuk membantu tugas seperti menerjemahkan bahasa atau membaca teks.\n3. AI bisa salah, jadi kita harus selalu memeriksa kembali hasilnya.\n\n[SARAN VISUAL & MEDIA]\nDiagram blok alur \'Jika nilai >= 75 maka Tuntas, Jika tidak maka Latihan Ulang\' disajikan sebagai blok teks terstruktur yang mudah dibaca screen reader.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Logika koding melatih ketelitian bernalar, sementara literasi AI melatih kita memanfaatkan teknologi secara kritis dan etis.\n\nPertanyaan Ulasan:\n1. Buat satu contoh aturan \'jika-maka\' dalam kegiatan sekolah.\n2. Mengapa jawaban AI tidak boleh langsung dianggap pasti benar?\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Koding dan Kecerdasan Artifisial (Mata Pelajaran Pilihan SMP)\nDasar Regulasi: Permendikdasmen No. 13 Tahun 2025 tentang Perubahan atas Permendikbudristek No. 12 Tahun 2024 (Mata pelajaran pilihan, diselenggarakan sesuai kesiapan sekolah).\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-11-26 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(12, 1, 12, 2, 'Sistem Persamaan Linear Dua Variabel (SPLDV) untuk Masalah Kontekstual', 'Menyusun model matematika dua variabel dari persoalan harga barang dan menyelesaikannya menggunakan metode substitusi serta eliminasi.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VIII)\nMata Pelajaran: Matematika\nTopik: Pemodelan SPLDV dengan Metode Substitusi dan Eliminasi\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Persamaan linear satu variabel dan operasi bentuk aljabar (Kelas VII).\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Mengubah masalah kontekstual menjadi dua persamaan linear dua variabel.\n2. Menentukan penyelesaian SPLDV dengan metode substitusi atau eliminasi.\n3. Memeriksa kembali kebenaran nilai variabel pada persamaan awal.\n\n[PENJELASAN MATERI]\n1. Bentuk Umum SPLDV\nSistem Persamaan Linear Dua Variabel (SPLDV) adalah pasangan dua persamaan linear dengan dua variabel (umumnya x dan y) berpangkat satu: a1x + b1y = c1 dan a2x + b2y = c2. Penyelesaian SPLDV adalah pasangan nilai (x, y) yang memenuhi kedua persamaan sekaligus.\n\n2. Metode Penyelesaian (Eliminasi, Substitusi, dan Gabungan)\n- Eliminasi: menyamakan koefisien salah satu variabel lalu menjumlahkan atau mengurangkan kedua persamaan agar variabel tersebut hilang.\n- Substitusi: menyatakan satu variabel dalam bentuk variabel lain, lalu memasukkannya ke persamaan kedua.\n- Metode Gabungan: menggunakan eliminasi untuk menemukan nilai variabel pertama, lalu substitusi untuk menemukan variabel kedua (paling cepat dan akurat).\n\n3. Contoh Soal Bertahap\nHarga 2 buku tulis (x) dan 1 pensil (y) adalah Rp11.000 -> 2x + y = 11.000 (Persamaan 1).\nHarga 1 buku tulis (x) dan 1 pensil (y) adalah Rp7.000 -> x + y = 7.000 (Persamaan 2).\nLangkah 1 (Eliminasi y): (2x + y) - (x + y) = 11.000 - 7.000 -> x = 4.000.\nLangkah 2 (Substitusi x = 4.000 ke Persamaan 2): 4.000 + y = 7.000 -> y = 3.000.\nLangkah 3 (Verifikasi): 2(4.000) + 3.000 = 11.000 (cocok). Jadi harga 1 buku Rp4.000 dan 1 pensil Rp3.000.\n\n[VIDEO PEMBELAJARAN]\nJudul: SISTEM PERSAMAAN LINEAR DUA VARIABEL (METODE GABUNGAN)\nPenyedia: Seekor Lebah (YouTube Pembelajaran Matematika SMP)\nURL: https://www.youtube.com/watch?v=6blFBrVKcyA\nBahasa: Bahasa Indonesia\nCaption: Gunakan fitur CC di pemutar YouTube untuk mengaktifkan subtitle otomatis.\nRelevansi: Mendemonstrasikan langkah penyelesaian SPLDV dengan metode gabungan eliminasi dan substitusi secara runtut.\nRingkasan: Video membahas cara menyamakan koefisien pada eliminasi, dilanjutkan substitusi untuk memperoleh himpunan penyelesaian (x, y) pada beberapa contoh soal SMP.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Variabel: huruf pengganti nilai yang belum diketahui (x, y).\n- Koefisien: bilangan pengali di depan variabel.\n- Eliminasi: menghilangkan satu variabel dengan penjumlahan atau pengurangan persamaan.\n- Substitusi: mengganti satu variabel dengan nilai yang sudah ditemukan.\n\n[MODE SEDERHANA]\nLangkah 1: Beri Nama Huruf\nMisalkan harga buku = x, harga pensil = y.\n\nLangkah 2: Tulis Dua Persamaan\n2x + y = 11.000 dan x + y = 7.000.\n\nLangkah 3: Hilangkan Satu Huruf (Eliminasi)\nKurangkan persamaan atas dengan bawah: 2x - x = x, y - y = 0, 11.000 - 7.000 = 4.000. Jadi x = 4.000.\n\nLangkah 4: Masukkan Nilainya (Substitusi)\nGanti x dengan 4.000 di x + y = 7.000 -> 4.000 + y = 7.000 -> y = 3.000.\n\n[SARAN VISUAL & MEDIA]\nGrafik dua garis lurus yang berpotongan di titik (4000, 3000) dengan label sumbu jelas dan deskripsi teks koordinat titik potong.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: SPLDV efektif menyelesaikan persoalan yang melibatkan dua besaran tak diketahui sekaligus.\n\nPertanyaan Ulasan:\n1. Selesaikan SPLDV: x + y = 10 dan x - y = 2.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Aljabar (Fase D)\nBuku Teks Rujukan (SIBI): Mohammad Tohir, Abdur Rahman Asari, Ahmad Choirul Anam, & Ibnu Taufiq (2022). Matematika untuk SMP/MTs Kelas VIII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-05 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:12', NULL),
(13, 1, 13, 2, 'Usaha, Daya, dan Pesawat Sederhana dalam Aktivitas Sehari-hari', 'Menghitung usaha serta menganalisis prinsip kerja tuas, katrol, dan bidang miring termasuk jalur landai (ramp) yang memudahkan mobilitas semua orang.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VIII)\nMata Pelajaran: Ilmu Pengetahuan Alam\nTopik: Rumus Usaha (W = F x s) dan Keuntungan Mekanis Bidang Miring serta Tuas\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Konsep gaya, satuan Newton, dan perpindahan (Kelas VII).\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Menghitung besar usaha (W = F x s) beserta satuan Joule.\n2. Menjelaskan cara kerja bidang miring dan tuas dalam memperkecil gaya kuasa.\n3. Mengaitkan konsep bidang miring dengan rancangan jalur landai ramah akses di sekolah.\n\n[PENJELASAN MATERI]\nDalam fisika, usaha (W) terjadi jika gaya (F) menyebabkan benda berpindah sejauh s searah gaya: W = F x s (satuan Joule).\n\nPesawat sederhana membantu mempermudah pekerjaan dengan memperkecil gaya yang diperlukan atau mengubah arah gaya. Pada bidang miring (seperti jalur landai/ramp di gedung sekolah), keuntungan mekanisnya adalah KM = panjang lintasan (l) / tinggi (h). Semakin landai bidang miring, semakin kecil gaya dorong yang diperlukan.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Usaha (W): hasil kali gaya dengan perpindahan searah gaya (Joule).\n- Keuntungan Mekanis (KM): perbandingan beban dengan gaya kuasa.\n- Bidang miring: permukaan datar miring yang mengurangi gaya untuk memindahkan beban ke tempat lebih tinggi.\n\n[MODE SEDERHANA]\n1. Usaha = Gaya x Jarak perpindahan (W = F x s).\n2. Bidang miring seperti jalur landai (ramp) membuat dorongan lebih ringan karena jarak tempuh dibuat lebih panjang dan landai.\n3. Contoh pesawat sederhana lain: gunting (tuas) dan katrol sumur.\n\n[SARAN VISUAL & MEDIA]\nSkema bidang miring dengan label tinggi h = 1 m dan panjang l = 4 m (KM = 4) beserta teks alternatif lengkap.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Pesawat sederhana tidak menghilangkan usaha, tetapi memperkecil gaya kuasa agar pekerjaan lebih ringan dan aman.\n\nPertanyaan Ulasan:\n1. Gaya 50 N mendorong meja berpindah 3 m. Berapa usaha yang dilakukan?\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Pemahaman IPA (Usaha, Energi, dan Pesawat Sederhana) (Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-04 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:13', NULL);
INSERT INTO `learning_materials` (`id`, `school_id`, `class_subject_id`, `created_by`, `title`, `description`, `content_type`, `body`, `external_url`, `status`, `published_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(14, 1, 14, 2, 'Menganalisis Sebab-Akibat dalam Teks Eksplanasi Fenomena Alam', 'Memahami struktur identifikasi fenomena, rangkaian kejadian, dan ulasan serta penggunaan konjungsi sebab-akibat dan kronologis pada teks eksplanasi.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas VIII)\nMata Pelajaran: Bahasa Indonesia\nTopik: Struktur dan Konjungsi Kausalitas Teks Eksplanasi\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Teks deskripsi dan paragraf efektif (Kelas VII).\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Mengidentifikasi struktur teks eksplanasi (identifikasi fenomena, penggambaran rangkaian kejadian, ulasan).\n2. Menggunakan konjungsi kausalitas (karena, sehingga, akibatnya) secara tepat.\n\n[PENJELASAN MATERI]\nTeks eksplanasi menjelaskan proses terjadinya suatu fenomena alam atau sosial secara faktual dan berurutan. Bagian utamanya adalah identifikasi fenomena, rangkaian kejadian (sebab-akibat atau kronologis), dan ulasan/kesimpulan.\n\nContoh konjungsi kausalitas: \'Curah hujan tinggi dan saluran air yang tersumbat menyebabkan air meluap ke jalan.\'\n\n[KONSEP KUNCI & GLOSARIUM]\n- Teks eksplanasi: teks nonfiksi yang menerangkan proses \'mengapa\' dan \'bagaimana\' suatu peristiwa terjadi.\n- Konjungsi kausalitas: kata hubung penanda sebab-akibat (karena, sebab, sehingga).\n\n[MODE SEDERHANA]\n1. Teks eksplanasi menjawab pertanyaan \'mengapa\' dan \'bagaimana\' suatu kejadian terjadi secara nyata.\n2. Strukturnya: pengenalan fenomena, urutan sebab-akibat, lalu ulasan.\n3. Gunakan kata hubung sebab-akibat seperti karena dan sehingga.\n\n[SARAN VISUAL & MEDIA]\nDiagram alur siklus hujan (penguapan -> kondensasi -> presipitasi) dengan keterangan teks berurutan.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Teks eksplanasi menyajikan fakta berurutan secara objektif tanpa opini berlebihan.\n\nPertanyaan Ulasan:\n1. Sebutkan tiga bagian struktur teks eksplanasi.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Membaca dan Memirsa; Menulis (Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-03 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:13', NULL),
(15, 1, 15, 2, 'Luas Permukaan dan Volume Bangun Ruang Sisi Lengkung (Tabung & Kerucut)', 'Menghitung luas permukaan dan volume tabung serta kerucut untuk menyelesaikan masalah kapasitas wadah dan kebutuhan bahan.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas IX)\nMata Pelajaran: Matematika\nTopik: Pengukuran Tabung, Kerucut, dan Bola dalam Konteks Nyata\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Luas dan keliling lingkaran serta Teorema Pythagoras (Kelas VIII).\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Menentukan luas permukaan dan volume tabung serta kerucut.\n2. Menyelesaikan masalah kontekstual kapasitas tangki air dan kemasan berbentuk silinder.\n\n[PENJELASAN MATERI]\nTabung memiliki dua alas lingkaran kongruen berjari-jari r dan tinggi t.\n- Volume tabung: V = π × r² × t.\n- Luas permukaan tabung tertutup: L = 2 × π × r × (r + t).\n\nContoh: Tangki air silinder memiliki r = 70 cm dan t = 100 cm (π = 22/7). Volumenya = (22/7) × 70 × 70 × 100 = 1.540.000 cm³ = 1.540 liter.\n\nVolume kerucut dengan jari-jari dan tinggi yang sama adalah 1/3 dari volume tabung: V = (1/3) × π × r² × t.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Jari-jari (r): jarak dari titik pusat lingkaran ke tepi lingkaran.\n- Garis pelukis (s): sisi miring kerucut yang memenuhi s² = r² + t².\n- Kapasitas: daya tampung ruang (1 liter = 1.000 cm³).\n\n[MODE SEDERHANA]\n1. Volume tabung = luas alas lingkaran × tinggi (π × r × r × t).\n2. Volume kerucut = 1/3 × volume tabung.\n3. Ingat konversi: 1.000 cm³ = 1 liter.\n\n[SARAN VISUAL & MEDIA]\nGambar jaring-jaring tabung (dua lingkaran + satu persegi panjang) dengan label r dan t yang jelas serta deskripsi teks dimensi.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Rumus bangun ruang sisi lengkung memudahkan perencanaan kapasitas dan bahan kemasan.\n\nPertanyaan Ulasan:\n1. Hitung volume tabung dengan r = 7 cm dan t = 10 cm (pi = 22/7).\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Pengukuran & Geometri (Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-05 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:13', NULL),
(16, 1, 16, 2, 'Pewarisan Sifat dan Penerapan Bioteknologi Pangan Konvensional', 'Memahami dasar pewarisan sifat Mendel dan peran mikroorganisme dalam bioteknologi pangan lokal seperti tempe, tapai, dan yogurt.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas IX)\nMata Pelajaran: Ilmu Pengetahuan Alam\nTopik: Gen, Kromosom, Persilangan Monohibrid, dan Fermentasi Pangan\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Struktur sel dan klasifikasi makhluk hidup (Kelas VII-VIII).\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Membedakan genotipe, fenotipe, sifat dominan, dan sifat resesif.\n2. Menjelaskan peran mikroorganisme pada produk bioteknologi konvensional di Indonesia.\n\n[PENJELASAN MATERI]\nSifat makhluk hidup diwariskan melalui gen yang tersusun dalam kromosom. Sifat yang tampak disebut fenotipe (misalnya bunga merah), sedangkan susunan gennya disebut genotipe (MM atau Mm).\n\nBioteknologi konvensional memanfaatkan mikroorganisme secara langsung melalui fermentasi, misalnya jamur Rhizopus oryzae untuk membuat tempe dari kedelai dan bakteri Lactobacillus bulgaricus untuk membuat yogurt.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Fenotipe: sifat yang dapat diamati secara langsung.\n- Genotipe: komposisi gen yang menentukan sifat.\n- Fermentasi: proses penguraian bahan organik oleh mikroorganisme untuk menghasilkan produk pangan.\n\n[MODE SEDERHANA]\n1. Fenotipe = sifat yang kelihatan; Genotipe = kode gen di dalam sel.\n2. Bioteknologi konvensional memakai mikroorganisme seperti jamur dan bakteri untuk mengolah makanan (contoh: kedelai -> tempe).\n\n[SARAN VISUAL & MEDIA]\nTabel Punnett 2x2 untuk persilangan Mm x Mm ditulis dalam tabel HTML aksesibel lengkap dengan rasio fenotipe 3:1.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Pemahaman genetika dan bioteknologi membantu meningkatkan kualitas pangan secara berkelanjutan.\n\nPertanyaan Ulasan:\n1. Sebutkan dua contoh produk bioteknologi pangan di sekitar rumahmu beserta mikroorganismenya.\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Pemahaman IPA (Pewarisan Sifat & Bioteknologi) (Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-04 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:13', NULL),
(17, 1, 17, 2, 'Menyusun Argumen Berimbang dalam Teks Diskusi', 'Menganalisis isu aktual secara kritis dan menulis teks diskusi yang memuat sudut pandang mendukung, menentang, serta simpulan yang adil.', 'text', '[INFORMASI MATERI]\nJenjang & Fase: SMP / Fase D (Usulan Progresi Kelas IX)\nMata Pelajaran: Bahasa Indonesia\nTopik: Isu, Argumen Pro-Kontra, dan Simpulan pada Teks Diskusi\nEstimasi Durasi: 2 × 40 menit (80 menit)\nPrasyarat: Teks eksplanasi dan teks tanggapan (Kelas VIII).\nCatatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.\n\n[TUJUAN PEMBELAJARAN]\n1. Membedakan bagian isu, argumen mendukung (pro), argumen menentang (kontra), dan simpulan.\n2. Menyajikan argumen berdasarkan bukti nyata dengan bahasa santun dan objektif.\n\n[PENJELASAN MATERI]\nTeks diskusi membahas satu persoalan dari minimal dua sudut pandang secara seimbang. Strukturnya terdiri atas: (1) Isu, (2) Argumen Mendukung (Pro), (3) Argumen Menentang (Kontra), dan (4) Simpulan/Saran.\n\nGunakan konjungsi pertentangan yang jelas seperti \'namun\', \'sebaliknya\', dan \'di sisi lain\' untuk menghubungkan dua pandangan tanpa menyudutkan pihak tertentu.\n\n[KONSEP KUNCI & GLOSARIUM]\n- Isu: topik atau persoalan yang memiliki lebih dari satu sudut pandang.\n- Argumen pro/kontra: alasan pendukung dan alasan penentang yang disertai bukti.\n- Konjungsi pertentangan: kata hubung pembanding dua gagasan berbeda (namun, sedangkan).\n\n[MODE SEDERHANA]\n1. Teks diskusi melihat satu masalah dari dua sisi: yang setuju (pro) dan yang tidak setuju (kontra).\n2. Tutup dengan simpulan yang adil dan masuk akal.\n3. Gunakan kata penghubung seperti namun dan di sisi lain.\n\n[SARAN VISUAL & MEDIA]\nTabel dua kolom Pro vs Kontra untuk isu \'Penggunaan Gawai untuk Mencatat Pelajaran di Kelas\' dengan bukti konkret.\n\n[RANGKUMAN & PERTANYAAN ULASAN]\nRangkuman: Teks diskusi melatih berpikir kritis, terbuka, dan menghargai perbedaan pendapat.\n\nPertanyaan Ulasan:\n1. Mengapa teks diskusi perlu menyertakan bukti pada argumen pro dan kontra?\n\n[REFERENSI KURIKULUM]\nElemen CP Fase D: Berbicara dan Mempresentasikan; Menulis (Fase D)\nDasar Regulasi: Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs.\nTautan Resmi: https://kurikulum.kemendikdasmen.go.id dan https://buku.kemdikbud.go.id', NULL, 'published', '2026-12-03 14:05:53', '2026-12-07 14:05:53', '2026-12-07 14:45:13', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `learning_material_attachments`
--

CREATE TABLE `learning_material_attachments` (
  `id` bigint UNSIGNED NOT NULL,
  `learning_material_id` bigint UNSIGNED NOT NULL,
  `disk` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(127) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_20_202426_create_schools_table', 2),
(5, '2026_11_20_202442_create_roles_table', 2),
(6, '2026_11_20_202454_add_school_id_to_users_table', 2),
(7, '2026_11_20_202537_create_user_roles_table', 2),
(8, '2026_11_21_063814_create_classes_table', 3),
(9, '2026_11_21_064107_create_class_members_table', 3),
(10, '2026_11_21_072850_create_personal_access_tokens_table', 4),
(11, '2026_11_21_083836_enforce_single_admin_user_role', 5),
(12, '2026_11_21_094847_add_is_active_to_users_table', 6),
(13, '2026_11_21_111644_enforce_one_active_class_per_student_year_on_class_members_table', 7),
(14, '2026_11_23_080000_create_academic_years_table', 8),
(15, '2026_11_23_080100_link_classes_and_members_to_academic_years', 8),
(16, '2026_11_23_080200_create_subjects_table', 8),
(17, '2026_11_23_080300_create_class_subjects_table', 8),
(18, '2026_11_30_090000_backfill_personal_access_token_expirations', 8),
(19, '2026_11_30_100000_create_user_role_histories_and_enforce_single_role', 8),
(20, '2026_11_30_100100_enforce_school_relationship_integrity', 8),
(21, '2026_11_30_140000_add_is_active_to_academic_years_table', 8),
(22, '2026_12_01_090000_create_learning_materials_tables', 9),
(23, '2026_12_05_090000_create_accessibility_preferences_table', 10),
(24, '2026_12_06_090000_create_evaluation_tables', 10),
(25, '2026_12_08_100000_create_student_learning_engagement_tables', 11);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint UNSIGNED NOT NULL,
  `name` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\User', 1, 'AksesKelas Admin Web', '47119e737c3b7bce4233cb581b1497d0f9711ae6e778e4d30438bca9678cda7f', '[\"*\"]', '2026-11-21 02:44:11', '2026-12-21 01:35:32', '2026-11-21 01:35:32', '2026-11-21 02:44:11'),
(2, 'App\\Models\\User', 1, 'AksesKelas-Admin-Test', '0097c442f6a0b38a1126a761b8ed6f27c0270d5f6f0d8309b4550c1ac956a608', '[\"*\"]', '2026-11-21 08:47:11', '2026-12-21 03:16:25', '2026-11-21 03:16:25', '2026-11-21 08:47:11'),
(5, 'App\\Models\\User', 2, 'AksesKelas-Android-Guru', '8ad5500c6dacbb896b31128ce8f6fa1f7b7471ccc787ae5ea758f27aab047376', '[\"*\"]', '2026-11-21 03:42:29', '2026-12-21 03:32:05', '2026-11-21 03:32:05', '2026-11-21 03:42:29'),
(6, 'App\\Models\\User', 2, 'akseskelas-security-test', 'b7b12c0032a894574ecf2555b1b660ac309cad2495c1a4b4dd08e7f98416dea2', '[\"*\"]', '2026-11-21 08:15:04', '2026-12-21 07:58:29', '2026-11-21 07:58:29', '2026-11-21 08:15:04'),
(7, 'App\\Models\\User', 3, 'akseskelas-security-test', '1448b2d25bcf6c0e6ad977a690d54abc4fe2b461d01d378d92a97065fab93f7b', '[\"*\"]', '2026-11-21 08:46:16', '2026-12-21 08:19:45', '2026-11-21 08:19:45', '2026-11-21 08:46:16'),
(8, 'App\\Models\\User', 3, 'AksesKelas Android', '74b26b1a455d3c4b3df5a77e538317d4c786c91cf4226643b5c683464068470f', '[\"*\"]', '2026-11-22 11:47:22', '2026-12-22 11:47:20', '2026-11-22 11:47:20', '2026-11-22 11:47:22'),
(9, 'App\\Models\\User', 3, 'AksesKelas Android', '876fe7e4e938922b232fdfea1cc20c7a965bb73ffabfbe3d6f976b94d34609ae', '[\"*\"]', '2026-11-22 15:02:15', '2026-12-22 14:16:49', '2026-11-22 14:16:49', '2026-11-22 15:02:15'),
(10, 'App\\Models\\User', 3, 'AksesKelas Android', 'faf6561f18b49e903d3767b704a1bdf780d6eddbce9f7158535f10893132ef33', '[\"*\"]', '2026-11-24 14:04:46', '2026-12-24 14:01:48', '2026-11-24 14:01:48', '2026-11-24 14:04:46'),
(11, 'App\\Models\\User', 3, 'AksesKelas Android', '69944841921a805f03102727501a3f4351e9f55d7e33a37deb64c46fc27c678f', '[\"*\"]', '2026-12-01 17:04:52', '2026-12-30 23:25:53', '2026-11-30 23:25:53', '2026-12-01 17:04:52'),
(12, 'App\\Models\\User', 3, 'AksesKelas Android', '2d62f6ea1004016e9a9451faed2e56bdd9ab07f5a4880677410f1dd2aee9911b', '[\"*\"]', '2026-12-01 17:07:46', '2026-12-31 17:05:48', '2026-12-01 17:05:48', '2026-12-01 17:07:46'),
(13, 'App\\Models\\User', 3, 'AksesKelas Android', '6d5b36dd96e04868f08b9196b69e1beb1bd8828093793600565c0e78f8a02e7e', '[\"*\"]', NULL, '2027-01-07 00:12:50', '2026-12-08 00:12:50', '2026-12-08 00:12:50'),
(14, 'App\\Models\\User', 3, 'AksesKelas Android', '8477f2c33cc8e855ad1c2f06c70c06029d4567be813e6b20fb1163d7606f8457', '[\"*\"]', '2026-12-08 00:31:01', '2027-01-07 00:13:15', '2026-12-08 00:13:15', '2026-12-08 00:31:01'),
(15, 'App\\Models\\User', 3, 'AksesKelas Android', '6bb14a47f2faf7445adf1101d3505a9c912279f3c2c4ecefe232f09b2f952408', '[\"*\"]', '2026-12-08 04:34:15', '2027-01-07 00:36:21', '2026-12-08 00:36:21', '2026-12-08 04:34:15'),
(16, 'App\\Models\\User', 3, 'AksesKelas Android', '837108068c8adaf0d9a662b66820b97d88524ec80207df3c59e0b3a696eb9368', '[\"*\"]', '2026-12-08 04:45:45', '2027-01-07 04:35:03', '2026-12-08 04:35:04', '2026-12-08 04:45:45'),
(17, 'App\\Models\\User', 3, 'AksesKelas Android', 'a9c5f72d2c3a6cc77204dcab5c95553cf9e6340d59b2bd0f8abd065e44d301d5', '[\"*\"]', '2026-12-08 05:33:38', '2027-01-07 04:46:17', '2026-12-08 04:46:17', '2026-12-08 05:33:38');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Student', 'student', 'Pengguna siswa AksesKelas.', '2026-11-20 14:16:51', '2026-11-20 14:16:51'),
(2, 'Teacher', 'teacher', 'Pengguna guru AksesKelas.', '2026-11-20 14:16:51', '2026-11-20 14:16:51'),
(3, 'Admin', 'admin', 'Administrator utama AksesKelas dengan akses global.', '2026-11-20 14:16:51', '2026-11-20 14:16:51');

-- --------------------------------------------------------

--
-- Table structure for table `schools`
--

CREATE TABLE `schools` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `schools`
--

INSERT INTO `schools` (`id`, `name`, `code`, `email`, `phone`, `address`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Sekolah Pilot AksesKelas', 'AKS001', NULL, NULL, NULL, 1, '2026-11-21 01:15:50', '2026-11-21 01:15:50');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('igBzpreQMxGkTjjl9SUHzSDmwzV1M33YmdXyfoy8', 4, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiI4dU1tNmphNlZMcTZwZkxBMldRV1FWNDBUUGxnRXpTQ0lxWHRjcUZjIiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2FwaVwvc3R1ZGVudFwvbm90aWZpY2F0aW9ucyIsInJvdXRlIjpudWxsfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjQsInBhc3N3b3JkX2hhc2hfd2ViIjoiM2Q1ZTFiNWYxNTE4OTE2MzYyZGZkMjc0MzU1YzZkN2M1MzJhZGVkMzllZDdhNzQxMzVhODhmMGQwOGRlNjdkMSJ9', 1796733455);

-- --------------------------------------------------------

--
-- Table structure for table `student_material_bookmarks`
--

CREATE TABLE `student_material_bookmarks` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `learning_material_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_material_progress`
--

CREATE TABLE `student_material_progress` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `learning_material_id` bigint UNSIGNED NOT NULL,
  `is_completed` tinyint(1) NOT NULL DEFAULT '0',
  `completed_at` timestamp NULL DEFAULT NULL,
  `last_accessed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_material_progress`
--

INSERT INTO `student_material_progress` (`id`, `user_id`, `learning_material_id`, `is_completed`, `completed_at`, `last_accessed_at`, `created_at`, `updated_at`) VALUES
(1, 3, 1, 0, NULL, '2026-12-08 05:33:38', '2026-12-08 05:33:38', '2026-12-08 05:33:38');

-- --------------------------------------------------------

--
-- Table structure for table `student_notification_reads`
--

CREATE TABLE `student_notification_reads` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `notification_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_notification_reads`
--

INSERT INTO `student_notification_reads` (`id`, `user_id`, `notification_key`, `read_at`, `created_at`, `updated_at`) VALUES
(1, 3, 'material:1', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(2, 3, 'material:2', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(3, 3, 'evaluation:1', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(4, 3, 'evaluation:2', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(5, 3, 'evaluation:3', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(6, 3, 'evaluation:4', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(7, 3, 'evaluation:5', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(8, 3, 'evaluation:6', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(9, 3, 'material:3', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(10, 3, 'material:4', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(11, 3, 'material:5', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(12, 3, 'material:6', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(13, 3, 'material:7', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(14, 3, 'material:8', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(15, 3, 'material:9', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35'),
(16, 3, 'material:10', '2026-12-08 05:33:35', '2026-12-08 05:33:35', '2026-12-08 05:33:35');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED NOT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `school_id`, `code`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'PABP', 'Pendidikan Agama dan Budi Pekerti', 'Pembentukan akhlak mulia, pemahaman ajaran agama, dan toleransi pada Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(2, 1, 'PPKN', 'Pendidikan Pancasila', 'Pengamalan nilai Pancasila, UUD NRI Tahun 1945, Bhinneka Tunggal Ika, dan NKRI pada Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(3, 1, 'BIND', 'Bahasa Indonesia', 'Literasi menyimak, membaca, memirsa, berbicara, dan menulis beragam teks Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(4, 1, 'MTK', 'Matematika', 'Bilangan, aljabar, pengukuran, geometri, serta analisis data dan peluang Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(5, 1, 'IPA', 'Ilmu Pengetahuan Alam', 'Pemahaman sains dan keterampilan proses inkuiri tentang makhluk hidup, zat, energi, dan bumi Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(6, 1, 'IPS', 'Ilmu Pengetahuan Sosial', 'Konektivitas ruang, interaksi sosial, ekonomi, dan dinamika masyarakat Indonesia Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(7, 1, 'BING', 'Bahasa Inggris', 'Komunikasi lisan, tulisan, dan multimodal Bahasa Inggris kontekstual remaja Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(8, 1, 'PJOK', 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'Keterampilan gerak, kebugaran jasmani, dan perilaku hidup sehat inklusif Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(9, 1, 'INF', 'Informatika', 'Berpikir komputasional, TIK, sistem komputer, jaringan, analisis data, dan dampak sosial informatika Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(10, 1, 'SENI', 'Seni dan Prakarya', 'Apresiasi, kreasi seni rupa/budaya, dan rekayasa/kerajinan prakarya kontekstual Fase D SMP.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53'),
(11, 1, 'KAI', 'Koding dan Kecerdasan Artifisial (Pilihan)', 'Mata pelajaran pilihan sesuai Permendikdasmen No. 13 Tahun 2025 yang diselenggarakan bila sekolah menawarkan.', 1, '2026-12-07 14:05:53', '2026-12-07 14:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `school_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `school_id`, `name`, `email`, `email_verified_at`, `password`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 1, 'Administrator AksesKelas', 'admin@akseskelas.id', NULL, '$2y$12$kRTQRx0eqLXlhUfpgBr0uuuEgNxLmF5jqGDSje9w1uimSddZ0IafC', 1, 'BofuBXzIapPgESl2UL7dw65lzjKvLAXeUYMgXUzUF9IndpBabsi9qM3VGd6Q', '2026-11-21 01:22:57', '2026-11-21 01:22:57'),
(2, 1, 'Neni Fitriyani S, Pd', 'guru1@akseskelas.id', NULL, '$2y$12$EpjPVujPvz2UV7Nt.MNauusCETuqxXKH31Kb1bZfEZYiBX6dV7m/e', 1, 'bF4DPpVhCZUGG1tZsppnD33oj08Zb1NLntTw4ngzXFKOHGnwwFtz499N7Swd', '2026-11-21 03:20:12', '2026-11-21 03:31:52'),
(3, 1, 'Sinta', 'sinta@akseskelas.id', NULL, '$2y$12$MPwEIviJ5UgZiKl/ybShRuAE/a3FQSpT7Grqjp8kn/Ywy2w85Sq12', 1, 'MRfJmfRbJbd5ImY9Gl7zXlMXn51uxMvIICKddEEKOhkpxLPOzTt8bx1plUyy', '2026-11-21 04:07:01', '2026-11-21 08:19:23'),
(4, 1, 'Dirga', 'dirga@akseskelas.id', NULL, '$2y$12$qqb8USBFoa3W7FbhOJL6be.hbt5z/9.hPepbS3DHK7euFWgmDSf7.', 1, '6ywCqIVTMpz6h9JIqkUIqF7UI2UZZM0saUT9JswhLlhp6IpZkuELKzyxDZRv', '2026-12-08 05:00:51', '2026-12-08 05:00:51');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `admin_role_guard` tinyint UNSIGNED GENERATED ALWAYS AS ((case when (`role_id` = 3) then 1 else NULL end)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`id`, `user_id`, `role_id`, `created_at`, `updated_at`) VALUES
(1, 1, 3, '2026-11-21 01:23:05', '2026-11-21 01:23:05'),
(2, 2, 2, '2026-11-21 03:20:12', '2026-11-21 03:20:12'),
(3, 3, 1, '2026-11-21 04:07:01', '2026-11-21 04:07:01'),
(4, 4, 1, '2026-12-08 05:00:51', '2026-12-08 05:00:51');

-- --------------------------------------------------------

--
-- Table structure for table `user_role_histories`
--

CREATE TABLE `user_role_histories` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `old_role_id` bigint UNSIGNED DEFAULT NULL,
  `new_role_id` bigint UNSIGNED NOT NULL,
  `changed_by` bigint UNSIGNED DEFAULT NULL,
  `changed_at` timestamp NOT NULL,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_role_histories`
--

INSERT INTO `user_role_histories` (`id`, `user_id`, `old_role_id`, `new_role_id`, `changed_by`, `changed_at`, `reason`, `created_at`) VALUES
(1, 1, NULL, 3, NULL, '2026-11-21 01:23:05', 'snapshot_initial_backfill', '2026-11-30 03:15:53'),
(2, 2, NULL, 2, NULL, '2026-11-21 03:20:12', 'snapshot_initial_backfill', '2026-11-30 03:15:53'),
(3, 3, NULL, 1, NULL, '2026-11-21 04:07:01', 'snapshot_initial_backfill', '2026-11-30 03:15:53'),
(4, 4, NULL, 1, 1, '2026-12-08 05:00:51', 'initial_student_account', '2026-12-08 05:00:51');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_years`
--
ALTER TABLE `academic_years`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `academic_years_school_name_unique` (`school_id`,`name`),
  ADD UNIQUE KEY `academic_years_school_id_id_unique` (`school_id`,`id`),
  ADD UNIQUE KEY `academic_years_one_current_per_school_unique` (`current_school_guard`),
  ADD KEY `academic_years_school_current_index` (`school_id`,`is_current`),
  ADD KEY `academic_years_school_active_current_index` (`school_id`,`is_active`,`is_current`);

--
-- Indexes for table `accessibility_preferences`
--
ALTER TABLE `accessibility_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `accessibility_preferences_user_unique` (`user_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `classes_school_id_name_academic_year_unique` (`school_id`,`name`,`academic_year`),
  ADD UNIQUE KEY `classes_id_academic_year_unique` (`id`,`academic_year_id`),
  ADD UNIQUE KEY `classes_id_school_unique` (`id`,`school_id`),
  ADD KEY `classes_academic_year_id_foreign` (`academic_year_id`),
  ADD KEY `classes_school_year_index` (`school_id`,`academic_year_id`);

--
-- Indexes for table `class_members`
--
ALTER TABLE `class_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `class_members_class_id_user_id_academic_year_unique` (`class_id`,`user_id`,`academic_year`),
  ADD UNIQUE KEY `class_members_one_active_student_per_year_unique` (`active_student_user_guard`,`active_student_year_guard`),
  ADD KEY `class_members_user_id_academic_year_is_active_index` (`user_id`,`academic_year`,`is_active`),
  ADD KEY `class_members_class_school_index` (`class_id`,`school_id`),
  ADD KEY `class_members_user_school_index` (`user_id`,`school_id`),
  ADD KEY `class_members_class_year_foreign` (`class_id`,`academic_year_id`);

--
-- Indexes for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `class_subjects_class_subject_unique` (`class_id`,`subject_id`),
  ADD UNIQUE KEY `class_subjects_id_school_unique` (`id`,`school_id`),
  ADD KEY `class_subjects_class_active_order_index` (`class_id`,`is_active`,`sort_order`),
  ADD KEY `class_subjects_subject_school_index` (`subject_id`,`school_id`),
  ADD KEY `class_subjects_class_school_foreign` (`class_id`,`school_id`);

--
-- Indexes for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `evaluations_id_school_unique` (`id`,`school_id`),
  ADD UNIQUE KEY `evaluations_scope_unique` (`id`,`class_subject_id`,`school_id`),
  ADD KEY `evaluations_mapping_status_schedule_index` (`class_subject_id`,`status`,`opens_at`,`closes_at`),
  ADD KEY `evaluations_creator_status_index` (`school_id`,`created_by`,`status`),
  ADD KEY `evaluations_mapping_school_foreign` (`class_subject_id`,`school_id`),
  ADD KEY `evaluations_creator_school_foreign` (`created_by`,`school_id`);

--
-- Indexes for table `evaluation_answers`
--
ALTER TABLE `evaluation_answers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `evaluation_answers_attempt_question_unique` (`attempt_id`,`question_id`),
  ADD KEY `evaluation_answers_question_index` (`evaluation_id`,`question_id`),
  ADD KEY `evaluation_answers_attempt_scope_foreign` (`attempt_id`,`evaluation_id`,`school_id`),
  ADD KEY `evaluation_answers_question_scope_foreign` (`question_id`,`evaluation_id`,`school_id`),
  ADD KEY `evaluation_answers_option_question_foreign` (`selected_option_id`,`question_id`),
  ADD KEY `evaluation_answers_grader_school_foreign` (`graded_by`,`school_id`);

--
-- Indexes for table `evaluation_attempts`
--
ALTER TABLE `evaluation_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `evaluation_attempt_student_unique` (`evaluation_id`,`student_id`),
  ADD UNIQUE KEY `evaluation_attempt_scope_unique` (`id`,`evaluation_id`,`school_id`),
  ADD KEY `evaluation_attempt_student_status_index` (`student_id`,`status`),
  ADD KEY `evaluation_attempt_evaluation_status_index` (`evaluation_id`,`status`),
  ADD KEY `evaluation_attempt_evaluation_school_foreign` (`evaluation_id`,`school_id`),
  ADD KEY `evaluation_attempt_student_school_foreign` (`student_id`,`school_id`);

--
-- Indexes for table `evaluation_questions`
--
ALTER TABLE `evaluation_questions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `evaluation_questions_scope_unique` (`id`,`evaluation_id`,`school_id`),
  ADD UNIQUE KEY `evaluation_questions_position_unique` (`evaluation_id`,`position`),
  ADD KEY `evaluation_questions_order_index` (`evaluation_id`,`is_active`,`position`),
  ADD KEY `evaluation_questions_evaluation_school_foreign` (`evaluation_id`,`school_id`);

--
-- Indexes for table `evaluation_question_attachments`
--
ALTER TABLE `evaluation_question_attachments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `evaluation_attachments_disk_path_unique` (`disk`,`file_path`),
  ADD KEY `evaluation_attachments_question_deleted_index` (`question_id`,`deleted_at`),
  ADD KEY `evaluation_attachments_question_scope_foreign` (`question_id`,`evaluation_id`,`school_id`);

--
-- Indexes for table `evaluation_question_options`
--
ALTER TABLE `evaluation_question_options`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `evaluation_options_position_unique` (`question_id`,`position`),
  ADD UNIQUE KEY `evaluation_options_id_question_unique` (`id`,`question_id`),
  ADD KEY `evaluation_options_question_order_index` (`question_id`,`position`),
  ADD KEY `evaluation_options_question_scope_foreign` (`question_id`,`evaluation_id`,`school_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `learning_materials`
--
ALTER TABLE `learning_materials`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `learning_materials_id_school_unique` (`id`,`school_id`),
  ADD KEY `learning_materials_class_status_published_index` (`class_subject_id`,`status`,`published_at`),
  ADD KEY `learning_materials_school_author_status_index` (`school_id`,`created_by`,`status`),
  ADD KEY `learning_materials_class_subject_school_foreign` (`class_subject_id`,`school_id`),
  ADD KEY `learning_materials_creator_school_foreign` (`created_by`,`school_id`);

--
-- Indexes for table `learning_material_attachments`
--
ALTER TABLE `learning_material_attachments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `learning_material_attachments_disk_path_unique` (`disk`,`file_path`),
  ADD KEY `learning_material_attachments_material_deleted_index` (`learning_material_id`,`deleted_at`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_slug_unique` (`slug`);

--
-- Indexes for table `schools`
--
ALTER TABLE `schools`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `schools_code_unique` (`code`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `student_material_bookmarks`
--
ALTER TABLE `student_material_bookmarks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_mat_bookmark_unique` (`user_id`,`learning_material_id`),
  ADD KEY `student_material_bookmarks_learning_material_id_foreign` (`learning_material_id`);

--
-- Indexes for table `student_material_progress`
--
ALTER TABLE `student_material_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_mat_progress_unique` (`user_id`,`learning_material_id`),
  ADD KEY `student_material_progress_learning_material_id_foreign` (`learning_material_id`);

--
-- Indexes for table `student_notification_reads`
--
ALTER TABLE `student_notification_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_notif_read_unique` (`user_id`,`notification_key`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subjects_school_code_unique` (`school_id`,`code`),
  ADD UNIQUE KEY `subjects_id_school_unique` (`id`,`school_id`),
  ADD KEY `subjects_school_active_index` (`school_id`,`is_active`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_id_school_unique` (`id`,`school_id`),
  ADD KEY `users_school_id_foreign` (`school_id`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_roles_user_id_role_id_unique` (`user_id`,`role_id`),
  ADD UNIQUE KEY `user_roles_one_role_per_user_unique` (`user_id`),
  ADD UNIQUE KEY `user_roles_single_admin_unique` (`admin_role_guard`),
  ADD KEY `user_roles_role_id_foreign` (`role_id`);

--
-- Indexes for table `user_role_histories`
--
ALTER TABLE `user_role_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_role_histories_old_role_id_foreign` (`old_role_id`),
  ADD KEY `user_role_histories_new_role_id_foreign` (`new_role_id`),
  ADD KEY `user_role_histories_user_changed_index` (`user_id`,`changed_at`),
  ADD KEY `user_role_histories_actor_changed_index` (`changed_by`,`changed_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_years`
--
ALTER TABLE `academic_years`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `accessibility_preferences`
--
ALTER TABLE `accessibility_preferences`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `class_members`
--
ALTER TABLE `class_members`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `class_subjects`
--
ALTER TABLE `class_subjects`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `evaluations`
--
ALTER TABLE `evaluations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `evaluation_answers`
--
ALTER TABLE `evaluation_answers`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `evaluation_attempts`
--
ALTER TABLE `evaluation_attempts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `evaluation_questions`
--
ALTER TABLE `evaluation_questions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `evaluation_question_attachments`
--
ALTER TABLE `evaluation_question_attachments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `evaluation_question_options`
--
ALTER TABLE `evaluation_question_options`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `learning_materials`
--
ALTER TABLE `learning_materials`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `learning_material_attachments`
--
ALTER TABLE `learning_material_attachments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `schools`
--
ALTER TABLE `schools`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `student_material_bookmarks`
--
ALTER TABLE `student_material_bookmarks`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_material_progress`
--
ALTER TABLE `student_material_progress`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `student_notification_reads`
--
ALTER TABLE `student_notification_reads`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `user_roles`
--
ALTER TABLE `user_roles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `user_role_histories`
--
ALTER TABLE `user_role_histories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_years`
--
ALTER TABLE `academic_years`
  ADD CONSTRAINT `academic_years_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `accessibility_preferences`
--
ALTER TABLE `accessibility_preferences`
  ADD CONSTRAINT `accessibility_preferences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `classes_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `classes_school_academic_year_foreign` FOREIGN KEY (`school_id`,`academic_year_id`) REFERENCES `academic_years` (`school_id`, `id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `classes_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `class_members`
--
ALTER TABLE `class_members`
  ADD CONSTRAINT `class_members_class_school_foreign` FOREIGN KEY (`class_id`,`school_id`) REFERENCES `classes` (`id`, `school_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `class_members_class_year_foreign` FOREIGN KEY (`class_id`,`academic_year_id`) REFERENCES `classes` (`id`, `academic_year_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `class_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `class_members_user_school_foreign` FOREIGN KEY (`user_id`,`school_id`) REFERENCES `users` (`id`, `school_id`) ON DELETE RESTRICT;

--
-- Constraints for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD CONSTRAINT `class_subjects_class_school_foreign` FOREIGN KEY (`class_id`,`school_id`) REFERENCES `classes` (`id`, `school_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `class_subjects_subject_school_foreign` FOREIGN KEY (`subject_id`,`school_id`) REFERENCES `subjects` (`id`, `school_id`) ON DELETE RESTRICT;

--
-- Constraints for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD CONSTRAINT `evaluations_creator_school_foreign` FOREIGN KEY (`created_by`,`school_id`) REFERENCES `users` (`id`, `school_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `evaluations_mapping_school_foreign` FOREIGN KEY (`class_subject_id`,`school_id`) REFERENCES `class_subjects` (`id`, `school_id`) ON DELETE RESTRICT;

--
-- Constraints for table `evaluation_answers`
--
ALTER TABLE `evaluation_answers`
  ADD CONSTRAINT `evaluation_answers_attempt_scope_foreign` FOREIGN KEY (`attempt_id`,`evaluation_id`,`school_id`) REFERENCES `evaluation_attempts` (`id`, `evaluation_id`, `school_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `evaluation_answers_grader_school_foreign` FOREIGN KEY (`graded_by`,`school_id`) REFERENCES `users` (`id`, `school_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `evaluation_answers_option_question_foreign` FOREIGN KEY (`selected_option_id`,`question_id`) REFERENCES `evaluation_question_options` (`id`, `question_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `evaluation_answers_question_scope_foreign` FOREIGN KEY (`question_id`,`evaluation_id`,`school_id`) REFERENCES `evaluation_questions` (`id`, `evaluation_id`, `school_id`) ON DELETE RESTRICT;

--
-- Constraints for table `evaluation_attempts`
--
ALTER TABLE `evaluation_attempts`
  ADD CONSTRAINT `evaluation_attempt_evaluation_school_foreign` FOREIGN KEY (`evaluation_id`,`school_id`) REFERENCES `evaluations` (`id`, `school_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `evaluation_attempt_student_school_foreign` FOREIGN KEY (`student_id`,`school_id`) REFERENCES `users` (`id`, `school_id`) ON DELETE RESTRICT;

--
-- Constraints for table `evaluation_questions`
--
ALTER TABLE `evaluation_questions`
  ADD CONSTRAINT `evaluation_questions_evaluation_school_foreign` FOREIGN KEY (`evaluation_id`,`school_id`) REFERENCES `evaluations` (`id`, `school_id`) ON DELETE RESTRICT;

--
-- Constraints for table `evaluation_question_attachments`
--
ALTER TABLE `evaluation_question_attachments`
  ADD CONSTRAINT `evaluation_attachments_question_scope_foreign` FOREIGN KEY (`question_id`,`evaluation_id`,`school_id`) REFERENCES `evaluation_questions` (`id`, `evaluation_id`, `school_id`) ON DELETE RESTRICT;

--
-- Constraints for table `evaluation_question_options`
--
ALTER TABLE `evaluation_question_options`
  ADD CONSTRAINT `evaluation_options_question_scope_foreign` FOREIGN KEY (`question_id`,`evaluation_id`,`school_id`) REFERENCES `evaluation_questions` (`id`, `evaluation_id`, `school_id`) ON DELETE RESTRICT;

--
-- Constraints for table `learning_materials`
--
ALTER TABLE `learning_materials`
  ADD CONSTRAINT `learning_materials_class_subject_school_foreign` FOREIGN KEY (`class_subject_id`,`school_id`) REFERENCES `class_subjects` (`id`, `school_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `learning_materials_creator_school_foreign` FOREIGN KEY (`created_by`,`school_id`) REFERENCES `users` (`id`, `school_id`) ON DELETE RESTRICT;

--
-- Constraints for table `learning_material_attachments`
--
ALTER TABLE `learning_material_attachments`
  ADD CONSTRAINT `learning_material_attachments_material_foreign` FOREIGN KEY (`learning_material_id`) REFERENCES `learning_materials` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `student_material_bookmarks`
--
ALTER TABLE `student_material_bookmarks`
  ADD CONSTRAINT `student_material_bookmarks_learning_material_id_foreign` FOREIGN KEY (`learning_material_id`) REFERENCES `learning_materials` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_material_bookmarks_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_material_progress`
--
ALTER TABLE `student_material_progress`
  ADD CONSTRAINT `student_material_progress_learning_material_id_foreign` FOREIGN KEY (`learning_material_id`) REFERENCES `learning_materials` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_material_progress_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_notification_reads`
--
ALTER TABLE `student_notification_reads`
  ADD CONSTRAINT `student_notification_reads_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subjects`
--
ALTER TABLE `subjects`
  ADD CONSTRAINT `subjects_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `user_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `user_roles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_role_histories`
--
ALTER TABLE `user_role_histories`
  ADD CONSTRAINT `user_role_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `user_role_histories_new_role_id_foreign` FOREIGN KEY (`new_role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `user_role_histories_old_role_id_foreign` FOREIGN KEY (`old_role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `user_role_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
