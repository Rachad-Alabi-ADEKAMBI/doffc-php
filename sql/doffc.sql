-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 19 jan. 2026 à 12:17
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `doffc`
--

-- --------------------------------------------------------

--
-- Structure de la table `claims`
--

CREATE TABLE `claims` (
  `id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `date` datetime DEFAULT current_timestamp(),
  `client_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `claims_payments`
--

CREATE TABLE `claims_payments` (
  `id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `date` datetime DEFAULT current_timestamp(),
  `claim_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `date` date NOT NULL,
  `type_id` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `expenses`
--

INSERT INTO `expenses` (`id`, `created_at`, `date`, `type_id`, `comment`, `image`, `amount`) VALUES
(2, '2025-12-07 01:23:37', '2025-01-22', 6, 'Achat de gazoil, facture GH2502221634', '1765067017_WhatsApp Image 2025-10-03 at 11.49.43.jpeg', 18000.00),
(3, '2025-12-07 12:17:11', '2025-09-04', 6, 'Achat de gazoil, facture no 00785', '1765106231_WhatsApp_Image_2025-10-03_at_11.49.45.jpeg', 19000.00),
(4, '2025-12-07 12:21:45', '2025-03-28', 6, 'Péage', '1765106505_WhatsApp_Image_2025-10-03_at_11.49.46__2_.jpeg', 12000.00),
(5, '2025-12-07 12:31:27', '2025-04-02', 6, 'Péage', '1765107087_WhatsApp_Image_2025-10-03_at_11.49.46__4_.jpeg', 12000.00),
(6, '2025-12-07 12:33:08', '2025-04-11', 6, 'Péage', '1765107188_WhatsApp_Image_2025-10-03_at_11.49.46.jpeg', 12000.00),
(7, '2025-12-07 12:35:09', '2025-01-18', 10, 'Divers', '1765107309_WhatsApp_Image_2025-10-03_at_11.49.47__1_.jpeg', 10000.00),
(8, '2025-12-07 12:37:10', '2025-01-09', 6, 'Achat de gazoil', '1765107430_WhatsApp_Image_2025-10-03_at_11.49.47.jpeg', 18000.00),
(9, '2025-12-07 12:40:18', '2025-02-05', 7, 'Achat d\'énergie électrique', '1765107618_WhatsApp_Image_2025-10-03_at_11.49.48__1_.jpeg', 5000.00),
(10, '2025-12-07 12:42:02', '2025-01-23', 6, 'Achat de gazoil', '1765107722_WhatsApp_Image_2025-10-03_at_11.49.48.jpeg', 18000.00),
(11, '2025-12-07 12:43:32', '2022-02-11', 6, 'Achat de gazoil', '1765107812_WhatsApp_Image_2025-10-03_at_11.49.49__1_.jpeg', 5000.00),
(12, '2025-12-07 12:44:50', '2025-02-06', 6, 'Achat de gazoil', '1765107890_WhatsApp_Image_2025-10-03_at_11.49.49.jpeg', 18000.00),
(13, '2025-12-07 12:45:55', '2025-02-18', 6, 'Achat de gazoil', '1765107955_WhatsApp_Image_2025-10-03_at_11.49.50__1_.jpeg', 10000.00),
(14, '2025-12-07 12:48:36', '2025-04-11', 6, 'Achat de gazoil', '1765108116_WhatsApp_Image_2025-10-03_at_11.49.51__1_.jpeg', 14400.00),
(15, '2025-12-07 12:50:12', '2025-04-11', 6, 'Achat de gazoil', '1765108212_WhatsApp_Image_2025-10-03_at_11.49.51__2_.jpeg', 79200.00),
(16, '2025-12-07 12:51:28', '2025-03-28', 6, 'Péage', '1765108288_WhatsApp_Image_2025-10-03_at_11.49.51__3_.jpeg', 12000.00),
(17, '2025-12-07 12:53:04', '2025-02-26', 6, 'Achat de gazoil', '1765108384_WhatsApp_Image_2025-10-03_at_11.49.51.jpeg', 79200.00),
(18, '2025-12-07 12:59:01', '2025-07-17', 6, 'Achat de gazoil', '1765108741_WhatsApp_Image_2025-10-03_at_11.49.52__1_.jpeg', 5000.00),
(19, '2025-12-07 13:00:41', '2025-09-04', 6, 'Achat de gazoil', '1765108841_WhatsApp_Image_2025-10-03_at_11.49.52__2_.jpeg', 19000.00),
(20, '2025-12-07 13:01:59', '2025-03-31', 6, 'Péage', '1765108919_WhatsApp_Image_2025-10-03_at_11.49.52.jpeg', 12000.00),
(21, '2025-12-07 13:05:24', '2025-03-31', 6, 'Péage', '1765109124_WhatsApp_Image_2025-10-03_at_11.49.53__1_.jpeg', 1000.00),
(22, '2025-12-07 13:07:02', '2025-04-04', 6, 'Péage', '1765109222_WhatsApp_Image_2025-10-03_at_11.49.53__2_.jpeg', 12000.00),
(23, '2025-12-07 13:09:45', '2025-03-20', 6, 'Péage', '1765109385_WhatsApp_Image_2025-10-03_at_11.49.53.jpeg', 12000.00),
(24, '2025-12-07 13:11:18', '2025-06-03', 6, 'Achat de gazoil', '1765109478_WhatsApp_Image_2025-10-03_at_11.49.54__3_.jpeg', 8000.00),
(25, '2025-12-07 13:13:39', '2025-04-17', 6, 'Péage', '1765109619_WhatsApp_Image_2025-10-03_at_11.49.54.jpeg', 1000.00),
(26, '2025-12-07 13:15:42', '2025-02-18', 6, 'Péage', '1765109742_WhatsApp_Image_2025-10-03_at_11.49.55__1_.jpeg', 1000.00),
(27, '2025-12-07 13:17:57', '2025-07-11', 6, 'Achat de gazoil', '1765109877_WhatsApp_Image_2025-10-03_at_11.49.55__2_.jpeg', 5000.00),
(28, '2025-12-07 13:18:49', '2025-03-12', 6, 'Péage', '1765109929_WhatsApp_Image_2025-10-03_at_11.49.55.jpeg', 12000.00),
(29, '2025-12-07 13:20:44', '2025-07-10', 6, 'Achat de gazoil', '1765110044_WhatsApp_Image_2025-10-03_at_11.49.56.jpeg', 30000.00),
(30, '2025-12-07 13:21:57', '2025-06-20', 6, 'Achat de gazoil', '1765110117_WhatsApp_Image_2025-10-03_at_11.50.01__1_.jpeg', 5000.00),
(31, '2025-12-07 13:22:49', '2025-07-22', 6, 'Achat de gazoil', '1765110169_WhatsApp_Image_2025-10-03_at_11.50.01__2_.jpeg', 5000.00),
(32, '2025-12-07 13:24:58', '2025-05-09', 6, 'Achat de gazoil', '1765110298_WhatsApp_Image_2025-10-03_at_11.50.01.jpeg', 20000.00),
(33, '2025-12-07 13:46:18', '2025-03-11', 6, 'Péage', '1765111578_WhatsApp_Image_2025-10-03_at_11.50.02__2_.jpeg', 12000.00),
(34, '2025-12-07 13:48:38', '2025-03-13', 6, 'Péage', '1765111718_WhatsApp_Image_2025-10-03_at_11.50.03__2_.jpeg', 12000.00),
(35, '2025-12-07 13:49:50', '2023-03-13', 6, 'Péage', '1765111790_WhatsApp_Image_2025-10-03_at_11.50.03__3_.jpeg', 1000.00),
(36, '2025-12-07 13:51:35', '2025-03-10', 6, 'Péage', '1765111895_WhatsApp_Image_2025-10-03_at_11.50.03__5_.jpeg', 12000.00),
(37, '2025-12-07 13:52:42', '2025-03-03', 6, 'Péage', '1765111962_WhatsApp_Image_2025-10-03_at_11.50.04__1_.jpeg', 12000.00),
(38, '2025-12-07 13:53:54', '2025-07-03', 6, 'Achat de gazoil', '1765112034_WhatsApp_Image_2025-10-03_at_11.50.05__2_.jpeg', 10000.00),
(39, '2025-12-07 13:56:22', '2025-07-07', 6, 'Achat de gazoil', '1765112182_WhatsApp_Image_2025-10-03_at_11.50.06__1_.jpeg', 15000.00),
(40, '2025-12-07 16:40:05', '2025-12-07', 6, 'Achat de gazoil, date illisible', '1765122005_WhatsApp_Image_2025-10-03_at_11.50.06__2_.jpeg', 15000.00),
(41, '2025-12-07 16:41:19', '2025-07-05', 6, 'Achat de gazoil', '1765122079_WhatsApp_Image_2025-10-03_at_11.50.06.jpeg', 15000.00),
(42, '2025-12-07 16:42:36', '2025-07-04', 6, 'Achat de gazoil', '1765122156_WhatsApp_Image_2025-10-03_at_11.50.08__1_.jpeg', 50000.00),
(43, '2025-12-07 16:43:33', '2025-07-08', 6, 'Achat de gazoil', '1765122213_WhatsApp_Image_2025-10-03_at_11.50.08__2_.jpeg', 20000.00),
(44, '2025-12-07 16:44:47', '2025-07-09', 6, 'Achat de gazoil', '1765122287_WhatsApp_Image_2025-10-03_at_11.50.08.jpeg', 20000.00),
(45, '2025-12-07 16:45:39', '2025-07-09', 6, 'Achat de gazoil', '1765122339_WhatsApp_Image_2025-10-03_at_11.50.09__1_.jpeg', 10000.00),
(46, '2025-12-07 16:46:40', '2025-04-28', 6, 'Péage', '1765122400_WhatsApp_Image_2025-10-03_at_11.50.09__2_.jpeg', 1000.00),
(47, '2025-12-07 16:50:44', '2025-07-09', 6, 'Achat de gazoil', '1765122656_WhatsApp_Image_2025-10-03_at_11.50.09.jpeg', 30000.00),
(48, '2025-12-07 16:52:18', '2025-05-13', 6, 'Péage', '1765122738_WhatsApp_Image_2025-10-03_at_11.50.10.jpeg', 12000.00),
(49, '2025-12-07 16:53:55', '2025-10-04', 6, 'Achat de gazoil', '1765122835_WhatsApp_Image_2025-10-04_at_14.51.28__1_.jpeg', 15000.00),
(50, '2025-12-07 16:55:09', '2025-10-04', 6, 'Achat de gazoil', '1765122909_WhatsApp_Image_2025-10-04_at_14.51.28.jpeg', 8000.00),
(51, '2025-12-07 16:58:12', '2025-10-16', 6, 'Achat de gazoil', '1765123092_WhatsApp_Image_2025-11-06_at_09.36.52.jpeg', 400000.00),
(53, '2025-12-07 17:06:14', '2025-10-16', 6, 'Achat de gazoil', '1765123574_WhatsApp_Image_2025-11-06_at_09.36.58.jpeg', 350000.00),
(54, '2025-12-07 17:08:38', '2025-10-16', 6, 'Achat de gazoil', '1765123718_WhatsApp_Image_2025-11-06_at_09.36.59__1_.jpeg', 455000.00),
(55, '2025-12-07 17:10:18', '2025-10-16', 6, 'Achat de gazoil', '1765123818_WhatsApp_Image_2025-11-06_at_09.36.59.jpeg', 300000.00),
(56, '2025-12-07 17:11:37', '2025-12-07', 6, 'Achat de gazoil, Date illisible', '1765123897_WhatsApp_Image_2025-11-06_at_09.37.00.jpeg', 221600.00),
(57, '2025-12-07 17:18:17', '2025-11-06', 2, 'Achat de sable', '1765124297_WhatsApp_Image_2025-11-06_at_21.08.18__1_.jpeg', 5565000.00),
(58, '2025-12-07 17:19:32', '2025-11-06', 2, 'achat de marchandises', '1765124372_WhatsApp_Image_2025-11-06_at_21.08.18__2_.jpeg', 13600000.00),
(59, '2025-12-07 17:21:37', '2025-01-27', 2, 'achat de sable', '1765124497_882000_1.jpeg', 882000.00),
(60, '2025-12-07 17:24:26', '2025-01-23', 2, 'achat de sable, date à vérifier car autre facture du 27 Janvier 2025 similaire', '1765124666_882000_2.jpeg', 882000.00),
(61, '2025-12-07 17:28:59', '2025-01-17', 2, 'achat de sable', '1765124939_WhatsApp_Image_2025-09-09_at_13.10.34.jpeg', 245000.00),
(62, '2025-12-07 17:30:15', '2025-03-11', 2, 'Achat de sable', '1765125015_WhatsApp_Image_2025-09-09_at_13.10.36__1_.jpeg', 735000.00),
(63, '2025-12-07 17:32:59', '2025-04-18', 2, 'achat de sable', '1765125179_WhatsApp_Image_2025-09-09_at_13.10.36__2_.jpeg', 388000.00),
(64, '2025-12-07 17:34:18', '2025-04-18', 2, 'achat de sable', '1765125258_WhatsApp_Image_2025-09-09_at_13.10.37.jpeg', 1074000.00),
(65, '2025-12-07 17:36:00', '2025-07-11', 2, 'achat de sable', '1765125360_WhatsApp_Image_2025-10-03_at_11.50.07__1_.jpeg', 686000.00),
(66, '2025-12-07 17:38:34', '2025-07-04', 2, 'achat de sable', '1765125514_WhatsApp_Image_2025-10-03_at_11.50.07.jpeg', 882000.00),
(67, '2025-12-07 17:39:47', '2025-12-07', 6, 'Péage, Date illisible', '1765125587_WhatsApp_Image_2025-10-03_at_11.49.54__1_.jpeg', 1000.00),
(68, '2025-12-07 17:42:10', '2025-03-13', 6, 'Péage', '1765125730_WhatsApp_Image_2025-10-03_at_11.50.03.jpeg', 12000.00),
(69, '2025-12-07 17:42:52', '2025-03-03', 6, 'Péage', '1765125772_WhatsApp_Image_2025-10-03_at_11.50.04__2_.jpeg', 1000.00),
(70, '2025-12-07 17:43:49', '2025-02-18', 6, 'Péage', '1765125829_WhatsApp_Image_2025-10-03_at_11.50.04.jpeg', 1000.00),
(71, '2025-12-07 17:45:42', '2025-07-04', 6, 'Achat de gazoil', '1765125942_WhatsApp_Image_2025-10-03_at_11.50.05__3_.jpeg', 15000.00),
(72, '2025-12-07 17:49:37', '2025-06-17', 6, 'Achat de gazoil', '1765126177_CamScanner_03-10-2025_07.17.pdf', 50000.00),
(73, '2025-12-07 17:53:00', '2025-10-04', 10, 'Bordereau EBB', '1765126380_CamScanner_07-10-2025_16.29.pdf', 510000.00),
(74, '2025-12-07 17:54:37', '2025-06-19', 6, 'Location d\'engin poids lourds pour 11 jours', '1765126477_Facture_EM01220841-317_20250619093344.pdf', 1100000.00),
(75, '2025-12-07 17:55:51', '2025-04-11', 6, 'Achat de gazoil', '1765126551_FI2504110000001964__5_.pdf', 14400.00),
(76, '2025-12-07 17:57:46', '2025-04-11', 6, 'Achat de gazoil', '1765126666_FI2504110000001965__4_.pdf', 79200.00),
(77, '2025-12-07 17:59:57', '2025-05-09', 6, 'Achat d\'essence', '1765126797_GH2505090509.pdf', 20000.00),
(78, '2025-12-07 18:02:50', '2025-01-13', 6, 'Achat d\'essence', '1765126970_GH2506130676.pdf', 10000.00),
(80, '2025-12-09 17:04:48', '2025-11-22', 6, 'Achat de gazoil', '1765302675_CamScanner_22-11-2025_19.53.pdf', 5000.00),
(81, '2025-12-09 17:06:21', '2025-11-18', 6, 'Achat de gazoil', '1765302636_WhatsApp_Image_2025-12-01_at_17.27.38.jpeg', 54000.00),
(82, '2025-12-09 17:08:39', '2025-11-22', 6, 'Achat de gazoil', '1765302658_WhatsApp_Image_2025-11-22_at_19.53.01.jpeg', 5000.00),
(83, '2025-12-09 17:09:47', '2025-12-03', 6, 'Achat de gazoil', '1765302563_FAC2512030027.pdf', 7200.00);

-- --------------------------------------------------------

--
-- Structure de la table `expense_types`
--

CREATE TABLE `expense_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `expense_types`
--

INSERT INTO `expense_types` (`id`, `name`) VALUES
(1, 'Achats de marchandises'),
(2, 'Matériel et fournitures'),
(3, 'Salaire du personnel'),
(4, 'Loyers et charges locatives'),
(5, 'Frais de transport'),
(6, 'Internet / Eau / Électricité'),
(7, 'Entretien et réparations'),
(8, 'Publicité et marketing'),
(9, 'Services extérieurs'),
(10, 'Autres');

-- --------------------------------------------------------

--
-- Structure de la table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `comment` text DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `api_token` varchar(64) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `api_token`, `created_at`) VALUES
(1, 'zul', 'admin@example.com', '$2a$12$8aJ82pcQNgoE.7VaIuX.2uW0FC1VqfsqKqO3MU.ICgm4E/7LDdWoa', '00e2104c70c4523c9ad21d67a1a86944e01710f835b8ac760ac1fcdc4f82068a', '2025-12-06 14:01:21');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Index pour la table `claims_payments`
--
ALTER TABLE `claims_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `claim_id` (`claim_id`);

--
-- Index pour la table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `type_id` (`type_id`);

--
-- Index pour la table `expense_types`
--
ALTER TABLE `expense_types`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `claims`
--
ALTER TABLE `claims`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `claims_payments`
--
ALTER TABLE `claims_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT pour la table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT pour la table `expense_types`
--
ALTER TABLE `expense_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `claims`
--
ALTER TABLE `claims`
  ADD CONSTRAINT `claims_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `claims_payments`
--
ALTER TABLE `claims_payments`
  ADD CONSTRAINT `claims_payments_ibfk_1` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`type_id`) REFERENCES `expense_types` (`id`);

--
-- Contraintes pour la table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
