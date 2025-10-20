-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Tempo de geração: 19/10/2025 às 22:47
-- Versão do servidor: 10.11.6-MariaDB-log
-- Versão do PHP: 8.3.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `cobraplus`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `accounts_payable`
--

CREATE TABLE `accounts_payable` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `due_date` date NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_method` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_number` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `installment_number` int(11) DEFAULT NULL,
  `installments` int(11) DEFAULT NULL,
  `parent_payable_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `campaigns`
--

CREATE TABLE `campaigns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cobranca',
  `trigger_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `trigger_days` int(11) DEFAULT NULL,
  `trigger_time` time NOT NULL DEFAULT '09:00:00',
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ativa',
  `target_filters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `send_to_overdue` tinyint(1) NOT NULL DEFAULT 0,
  `send_to_pending` tinyint(1) NOT NULL DEFAULT 1,
  `max_attempts` int(11) NOT NULL DEFAULT 3,
  `interval_hours` int(11) NOT NULL DEFAULT 24,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `campaign_contacts`
--

CREATE TABLE `campaign_contacts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `campaign_execution_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `custom_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `variables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `source` enum('customers','csv_import','manual_input') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'customers',
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `retry_count` int(11) NOT NULL DEFAULT 0,
  `last_retry_at` timestamp NULL DEFAULT NULL,
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `technical_error` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Erro técnico detalhado para debug',
  `sent_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `whatsapp_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `campaign_executions`
--

CREATE TABLE `campaign_executions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `campaign_id` bigint(20) UNSIGNED DEFAULT NULL,
  `campaign_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message_template` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `media_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `financial_transaction_id` bigint(20) UNSIGNED DEFAULT NULL,
  `scheduled_at` datetime NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `total_contacts` int(11) NOT NULL DEFAULT 0,
  `total_messages` int(11) NOT NULL DEFAULT 0,
  `messages_sent` int(11) NOT NULL DEFAULT 0,
  `messages_failed` int(11) NOT NULL DEFAULT 0,
  `pending_count` int(11) NOT NULL DEFAULT 0,
  `success_count` int(11) NOT NULL DEFAULT 0,
  `failed_count` int(11) NOT NULL DEFAULT 0,
  `delay_between_messages` int(11) NOT NULL DEFAULT 2,
  `max_retries` int(11) NOT NULL DEFAULT 3,
  `progress_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `filters_applied` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `execution_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'individual',
  `attempt_number` int(11) NOT NULL DEFAULT 1,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'agendada',
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `execution_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `campaign_messages`
--

CREATE TABLE `campaign_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `campaign_execution_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `phone_number` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message_content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `whatsapp_message_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'enviada',
  `whatsapp_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `sent_at` datetime NOT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `campaign_templates`
--

CREATE TABLE `campaign_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `campaign_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `media_url` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `variables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `attempt_number` int(11) NOT NULL DEFAULT 1,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) NOT NULL DEFAULT '#10B981',
  `icon` varchar(255) NOT NULL DEFAULT 'fas fa-folder',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `categories`
--

INSERT INTO `categories` (`id`, `team_id`, `name`, `description`, `color`, `icon`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Sky', NULL, '#10B981', 'fas fa-laptop', 1, 0, '2025-10-01 05:30:43', '2025-10-01 05:30:43'),
(2, 1, 'Focaliza', NULL, '#10B981', 'fas fa-folder', 1, 0, '2025-10-13 00:58:24', '2025-10-13 00:58:24');

-- --------------------------------------------------------

--
-- Estrutura para tabela `checkout_events`
--

CREATE TABLE `checkout_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_method` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `step` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `error_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `customers`
--

CREATE TABLE `customers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `document` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `address` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `customers`
--

INSERT INTO `customers` (`id`, `team_id`, `name`, `document`, `email`, `phone`, `birth_date`, `address`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 'Diego Alexandre Carvalho dos santos', '058.275.855-64', 'diego.haidmann@gmail.com', '(27) 98852-3427', '1992-05-01', '{\"street\":\"RUA JORD\\u00c3O MAGNO DE OURO\",\"number\":\"5\",\"complement\":null,\"neighborhood\":null,\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":null}', 'active', NULL, '2025-10-01 05:30:04', '2025-10-01 03:00:40'),
(2, 1, 'BRUNO SALOMAO DUARTE', '040.314.506-64', NULL, '(27) 98874-7730', '1980-05-05', '{\"street\":\"Rua Iguatemi\",\"number\":\"1538\",\"complement\":\"casa\",\"neighborhood\":\"Vila Nova de Colares\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29172-849\"}', 'active', NULL, '2025-10-01 09:19:19', '2025-10-01 09:19:19'),
(3, 1, 'GIOVANA AVANCINI FELICIANO', '016.962.787-08', NULL, '(27) 99531-4385', '1967-11-29', '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-01 09:49:51', '2025-10-01 09:49:51'),
(4, 1, 'SIMONE DO AMARAL SANTOS', '847.291.045-87', NULL, '(27) 99670-6054', NULL, '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-01 09:57:11', '2025-10-01 09:57:11'),
(5, 1, 'LUCAS GARCIA TEIXEIRA', '123.426.257-66', NULL, '(27) 99711-0013', '1987-09-15', '{\"street\":\"Rua Hawa\\u00ed\",\"number\":\"220\",\"complement\":null,\"neighborhood\":\"Portal de Jacara\\u00edpe\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29173-805\"}', 'active', NULL, '2025-10-01 10:25:40', '2025-10-01 10:25:40'),
(6, 1, 'BERTONI VINICIUS DO NASCIMENTO SANTOS', '036.525.815-63', 'beh.bration@hotmail.com', '(73) 99133-9924', '1987-07-15', '{\"street\":\"ALVARENGA PEIXOTO\",\"number\":\"72\",\"complement\":null,\"neighborhood\":\"Centro\",\"city\":\"Itamaraju\",\"state\":\"BA\",\"zipcode\":\"45836-000\"}', 'active', NULL, '2025-10-01 10:29:18', '2025-10-01 10:29:18'),
(7, 1, 'ROBERTO LUIZ SBARDELOTTI JUNIOR', '073.191.797-92', NULL, '(73) 98875-2802', '1976-03-16', '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-01 10:34:44', '2025-10-01 10:34:44'),
(8, 1, 'CARLOS ALBERTO MOREIRA', '042.827.736-50', NULL, '(27) 99645-3779', '1976-04-02', '{\"street\":\"Rua Vinte e Nove\",\"number\":\"33\",\"complement\":null,\"neighborhood\":\"Vila Nova\",\"city\":\"Vila Velha\",\"state\":\"ES\",\"zipcode\":\"29105-161\"}', 'active', NULL, '2025-10-01 10:42:40', '2025-10-01 10:42:40'),
(9, 1, 'CARLOS ALBERTO LOPES', '996.106.637-53', NULL, '(27) 99784-3594', '1957-06-06', '{\"street\":\"Rua Manoel Lopes(beco ao lado do sal\\u00e3o de cabeleleiro)\",\"number\":null,\"complement\":null,\"neighborhood\":\"Taquara II\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29167-638\"}', 'active', 'Carlos Taquara', '2025-10-01 10:49:41', '2025-10-01 10:49:41'),
(10, 1, 'JOSE CARLOS MERLO', '817.907.677-68', NULL, '(27) 99702-4555', '1966-02-22', '{\"street\":\"Rua Laranjais\",\"number\":\"145\",\"complement\":null,\"neighborhood\":\"Ilha dos Bentos\",\"city\":\"Vila Velha\",\"state\":\"ES\",\"zipcode\":\"29104-350\"}', 'active', NULL, '2025-10-01 10:51:42', '2025-10-01 10:51:42'),
(11, 1, 'MARCO ANTONIO GONCALVES', '034.781.486-77', NULL, '(27) 99703-1159', '1976-05-29', '{\"street\":\"R CAVIUNA\",\"number\":\"2C\",\"complement\":null,\"neighborhood\":\"Feu Rosa\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29172-530\"}', 'active', 'numero da renata mulher dele', '2025-10-01 10:53:52', '2025-10-01 10:55:42'),
(12, 1, 'MARILZA NUNES DE SOUZA', '124.846.517-24', NULL, '(27) 99832-6295', '1987-11-03', '{\"street\":\"Rua Agenor Vasconcelos\",\"number\":\"41\",\"complement\":null,\"neighborhood\":\"S\\u00e3o Francisco\",\"city\":\"Cariacica\",\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-01 10:59:42', '2025-10-01 10:59:42'),
(13, 1, 'JOSE DE ASSIS PAULA', '307.443.006-06', NULL, '(27) 98143-2388', '1958-10-03', '{\"street\":\"Rua Carapebus\",\"number\":\"105\",\"complement\":\"Paradiso Condominio Clube\",\"neighborhood\":\"Valparaiso\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29165-822\"}', 'active', NULL, '2025-10-01 11:13:27', '2025-10-01 11:28:39'),
(14, 1, 'RICARDO EMILIO ALVES', '739.015.717-87', NULL, '(27) 99989-8943', '1963-04-26', '{\"street\":\"Avenida Desembargador Santos Neves\",\"number\":\"610\",\"complement\":\"Ed Neturno\",\"neighborhood\":\"Santa Helena\",\"city\":\"Vit\\u00f3ria\",\"state\":\"ES\",\"zipcode\":\"29055-100\"}', 'active', NULL, '2025-10-01 11:56:00', '2025-10-01 11:56:00'),
(15, 1, 'MICHEL DE SOUZA', '127.309.407-74', NULL, '(27) 98849-7887', '1990-01-05', '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-01 12:06:49', '2025-10-01 12:06:49'),
(16, 1, 'WALLACE VAQUIMAX DOS SANTOS', '125.074.807-00', NULL, '(27) 99899-7737', '1989-09-20', '{\"street\":\"Avenida Pau Brasil\",\"number\":\"7C\",\"complement\":\"Braseiros\",\"neighborhood\":\"Cidade Pomar\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-710\"}', 'active', NULL, '2025-10-01 12:21:07', '2025-10-01 12:21:07'),
(17, 1, 'ALAN BORGES NUNES', '153.436.317-38', NULL, '(27) 99845-1272', '1994-01-18', '{\"street\":\"Rua S\\u00e3o Paulo\",\"number\":\"1605\",\"complement\":null,\"neighborhood\":\"Jacaraipe\",\"city\":\"Serra\",\"state\":\"Es\",\"zipcode\":\"29175-490\"}', 'active', NULL, '2025-10-01 12:22:40', '2025-10-01 12:23:45'),
(18, 1, 'CARLITO SILVA DE SOUZA', '095.295.457-54', NULL, '(27) 99605-2015', '1982-05-03', '{\"street\":\"Rua D 6\",\"number\":\"11\",\"complement\":null,\"neighborhood\":\"H\\u00e9lio Ferraz\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29160-552\"}', 'active', NULL, '2025-10-01 12:26:48', '2025-10-01 12:26:48'),
(19, 1, 'LAIO SOUSA DOS SANTOS', '130.589.857-54', NULL, '(27) 99747-8411', '1989-01-30', '{\"street\":\"Rua Presidente Jo\\u00e3o Goulart\",\"number\":\"7\",\"complement\":\"Thundercar\",\"neighborhood\":\"Vila Nova de Colares\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29172-801\"}', 'active', NULL, '2025-10-01 12:31:48', '2025-10-01 12:31:48'),
(20, 1, 'WILLIAN ALVES NUNES DA SILVA', '133.151.657-93', NULL, '(27) 99233-4434', '1990-01-01', '{\"street\":\"Rua Rio Pelotas\",\"number\":\"27\",\"complement\":null,\"neighborhood\":\"Eldorado\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-510\"}', 'active', 'william eldorado', '2025-10-01 12:35:48', '2025-10-01 12:35:48'),
(21, 1, 'YURI BARROS DOS SANTOS PEREIRA', '162.128.177-90', NULL, '(27) 99760-6255', '1993-12-18', '{\"street\":\"Avenida Quinze de Novembro\",\"number\":\"78\",\"complement\":null,\"neighborhood\":\"Centro\",\"city\":\"Jaboticabal\",\"state\":\"SP\",\"zipcode\":\"14870-600\"}', 'active', NULL, '2025-10-01 12:41:10', '2025-10-01 12:41:10'),
(22, 1, 'LUIS GUSTAVO SOARES VENTURA', '076.681.677-06', NULL, '(27) 99517-3217', '1978-02-08', '{\"street\":\"Rua Laurentino Proen\\u00e7a Filho\",\"number\":\"251\",\"complement\":\"Apto 304 - proximo do Sesi\",\"neighborhood\":\"Jardim da Penha\",\"city\":\"Vitoria\",\"state\":\"eS\",\"zipcode\":null}', 'active', NULL, '2025-10-01 13:53:10', '2025-10-01 13:53:10'),
(23, 1, 'EDERILSON GONCALVES GOMES', '575.427.917-53', NULL, '(27) 99923-6330', '1959-08-23', '{\"street\":\"Avenida Vit\\u00f3ria R\\u00e9gia\",\"number\":\"500\",\"complement\":null,\"neighborhood\":\"Jardim Guadalajara\",\"city\":\"Vila Velha\",\"state\":\"ES\",\"zipcode\":\"29109-035\"}', 'active', NULL, '2025-10-01 14:03:00', '2025-10-01 14:03:00'),
(24, 1, 'JEFFERSON NEVES BATISTA', '055.370.197-52', NULL, '(27) 99867-2119', '1981-11-11', '{\"street\":\"Rua Lisboa\",\"number\":\"89\",\"complement\":null,\"neighborhood\":\"Parque Residencial Tubar\\u00e3o\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29171-710\"}', 'active', NULL, '2025-10-01 15:56:32', '2025-10-01 15:56:32'),
(25, 1, 'EDINE ANDRADE DE ALMEIDA', '052.250.767-00', NULL, '(27) 99620-5604', '1976-07-29', '{\"street\":\"Rua das D\\u00e1lias\",\"number\":\"43\",\"complement\":null,\"neighborhood\":\"Feu Rosa\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29172-370\"}', 'active', NULL, '2025-10-01 15:59:46', '2025-10-01 15:59:46'),
(26, 1, 'JESSE SILVA PORTELA', '118.878.417-09', NULL, '(27) 99717-4812', '1987-03-23', '{\"street\":\"Rua Professor Renato Ribeiro dos Santos\",\"number\":\"72\",\"complement\":null,\"neighborhood\":\"Maria Ortiz\",\"city\":\"Vit\\u00f3ria\",\"state\":\"ES\",\"zipcode\":\"29070-310\"}', 'active', NULL, '2025-10-01 16:06:16', '2025-10-01 16:06:16'),
(27, 1, 'ERLAN DE JESUS SANTOS', '039.716.845-48', NULL, '(27) 98833-7256', '1989-01-21', '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-01 16:09:42', '2025-10-01 16:09:42'),
(28, 1, 'CLAUDIO MANOEL GOMES DA CRUZ', '121.808.647-52', NULL, '(27) 99926-4131', '1987-08-03', '{\"street\":\"Rua Pingo-de-ouro\",\"number\":\"170\",\"complement\":null,\"neighborhood\":\"Campinho da Serra I\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29178-029\"}', 'active', NULL, '2025-10-02 23:34:03', '2025-10-02 23:34:03'),
(29, 1, 'JOAO MENDONCA FILHO', '055.077.437-89', NULL, '(27) 99769-3660', '1981-06-24', '{\"street\":\"Rua Bol\\u00edvia\",\"number\":\"434\",\"complement\":\"rua sem sa\\u00edda\",\"neighborhood\":\"Pres M\\u00e9dice\",\"city\":\"Cariacica\",\"state\":\"ES\",\"zipcode\":null}', 'active', NULL, '2025-10-02 23:39:53', '2025-10-02 23:39:53'),
(30, 1, 'EDISON CABRAL DE OLIVEIRA', '574.781.397-87', NULL, '(27) 99933-4287', '1958-08-06', '{\"street\":\"Avenida Blumenau\",\"number\":\"121\",\"complement\":null,\"neighborhood\":\"Barcelona\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29166-071\"}', 'active', NULL, '2025-10-03 04:20:22', '2025-10-03 04:20:22'),
(31, 1, 'Fusion', '254.162.326-96', NULL, '(11) 91756-0293', '2000-02-05', '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-05 23:59:39', '2025-10-05 23:59:39'),
(32, 1, 'DANIEL DE SOUZA MENDES', '368.078.345-00', NULL, '(73) 8101-6363', '1966-04-26', '{\"street\":\"Avenida Copacabana\",\"number\":\"39\",\"complement\":null,\"neighborhood\":\"Vivendas Costa Azul\",\"city\":\"Eun\\u00e1polis\",\"state\":\"BA\",\"zipcode\":\"45820-660\"}', 'active', NULL, '2025-10-06 01:11:56', '2025-10-06 01:11:56'),
(33, 1, 'SUELEN FRAGA BASSETI', '116.900.937-90', NULL, '(27) 99996-7593', '1988-05-27', '{\"street\":\"Rua Guaraciaba\",\"number\":\"sn\",\"complement\":null,\"neighborhood\":\"Jardim Atl\\u00e2ntico\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29175-277\"}', 'active', NULL, '2025-10-06 08:08:38', '2025-10-06 08:08:38'),
(34, 1, 'GUILHERME FERNANDES BARBOSA', '172.350.917-54', NULL, '(27) 99785-0449', '1997-05-11', '{\"street\":\"Rua 13 de Maio\",\"number\":\"8\",\"complement\":null,\"neighborhood\":\"Jardim Tropical\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29162-040\"}', 'active', NULL, '2025-10-06 08:32:39', '2025-10-06 08:32:39'),
(35, 1, 'LUCIMARA DE JESUS LIMA', '041.651.515-05', NULL, '(73) 99112-3116', '1987-12-20', '{\"street\":\"Rua parana\",\"number\":\"74\",\"complement\":null,\"neighborhood\":\"Centro\",\"city\":\"Itamaraju\",\"state\":\"BA\",\"zipcode\":\"45836-000\"}', 'active', NULL, '2025-10-06 15:32:06', '2025-10-06 15:32:06'),
(36, 1, 'IGOR BORGES LUZ', '133.739.257-03', NULL, '(27) 99822-7988', '1990-12-03', '{\"street\":\"Rua Angico\",\"number\":\"11 C\",\"complement\":null,\"neighborhood\":\"Serra Dourada I\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29171-069\"}', 'active', NULL, '2025-10-06 21:45:37', '2025-10-06 21:45:37'),
(37, 1, 'ANTONIO LUCIO SOUZA EPIFANIO', '085.183.477-93', NULL, '(27) 9940-8112', '1978-02-25', '{\"street\":\"Rua Andrel\\u00e2ndia\",\"number\":\"85 C\",\"complement\":null,\"neighborhood\":\"Nova Carapina II\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29170-208\"}', 'active', NULL, '2025-10-07 18:07:19', '2025-10-07 18:07:19'),
(38, 1, 'LUZIA APARECIDA DE OLIVEIRA', '510.487.872-49', NULL, '(27) 99224-3877', '1975-11-18', '{\"street\":\"Rua Arara\",\"number\":\"32\",\"complement\":null,\"neighborhood\":\"Serra Dourada III\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29171-448\"}', 'active', NULL, '2025-10-07 18:12:10', '2025-10-07 18:12:10'),
(39, 1, 'ANDRE DAS NEVES SOARES', '100.333.257-90', NULL, '(27) 99773-1272', '1977-05-06', '{\"street\":\"Rua Alfredo S\\u00e1 Rodrigues\",\"number\":\"22\",\"complement\":null,\"neighborhood\":\"Santa B\\u00e1rbara\",\"city\":\"Cariacica\",\"state\":\"ES\",\"zipcode\":\"29145-016\"}', 'active', NULL, '2025-10-07 19:28:49', '2025-10-07 19:28:49'),
(40, 1, 'WAINER DO QUINTO CEZAR', '129.593.507-40', NULL, '(27) 99872-0130', '1990-02-13', '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', 'Boulevard lagoa', '2025-10-07 19:53:39', '2025-10-07 19:53:39'),
(41, 1, 'SAMUEL / NUBIA CASSIA', '258.352.035-00', NULL, '(27) 99917-4613', '1962-09-19', '{\"street\":\"Avenida Domingos Jos\\u00e9 Martins\",\"number\":\"870\",\"complement\":null,\"neighborhood\":\"Novo Porto Canoa\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29167-523\"}', 'active', NULL, '2025-10-07 21:13:14', '2025-10-07 21:13:14'),
(42, 1, 'ELIEZER ANTONIO DA SILVA PEREIRA GOMES', '101.443.427-07', NULL, '(27) 99894-7325', '1985-04-02', '{\"street\":\"Rua Telavive\",\"number\":\"65\",\"complement\":null,\"neighborhood\":\"Parque Residencial Tubar\\u00e3o\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29171-716\"}', 'active', NULL, '2025-10-09 17:52:58', '2025-10-09 17:52:58'),
(43, 1, 'HELVECIO LYRA NETO', '076.199.967-10', NULL, '(73) 9909-2753', '1977-10-13', '{\"street\":\"Rua Mem de S\\u00e1\",\"number\":\"205\",\"complement\":null,\"neighborhood\":\"Centro\",\"city\":\"Eun\\u00e1polis\",\"state\":\"BA\",\"zipcode\":\"45820-470\"}', 'active', NULL, '2025-10-09 18:58:07', '2025-10-09 18:58:07'),
(44, 1, 'MANOEL LAURO DA VITORIA', '364.600.607-20', NULL, '(27) 99663-4725', '1949-12-11', '{\"street\":\"Avenida Miguel Jos\\u00e9\",\"number\":\"1521\",\"complement\":null,\"neighborhood\":\"Pitanga\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-830\"}', 'active', 'numero da neta', '2025-10-10 09:40:09', '2025-10-10 09:40:09'),
(45, 1, 'VICENTE DE JESUS SIMOES', '780.556.797-20', NULL, '(27) 99820-8051', '1957-08-23', '{\"street\":\"Avenida Regi\\u00e3o Sul\",\"number\":\"843\",\"complement\":null,\"neighborhood\":\"Barcelona\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29166-500\"}', 'active', NULL, '2025-10-10 10:33:01', '2025-10-10 10:33:01'),
(46, 1, 'IVONE GOMES DA SILVA FOGOS', '780.852.417-49', NULL, '(27) 99793-5234', '1963-12-27', '{\"street\":\"Proximo Rede Farmes\",\"number\":null,\"complement\":null,\"neighborhood\":\"Bairro de F\\u00e1tima\",\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-10 11:00:54', '2025-10-10 11:00:54'),
(47, 1, 'RONIS OLIVEIRA DA SILVA PEDRA', '855.195.023-15', NULL, '(27) 99750-3215', '1981-08-16', '{\"street\":\"Rua Acerola\",\"number\":\"10\",\"complement\":null,\"neighborhood\":\"Cidade Pomar\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-681\"}', 'active', NULL, '2025-10-10 11:21:54', '2025-10-10 11:21:54'),
(48, 1, 'RAYANI GUEDES DE OLIVEIRA MARTINS', '147.920.507-90', NULL, '(27) 99900-0092', '1992-06-19', '{\"street\":\"Rua da Concei\\u00e7\\u00e3o\",\"number\":\"28\",\"complement\":null,\"neighborhood\":\"Taquara II\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29167-644\"}', 'active', NULL, '2025-10-10 11:30:23', '2025-10-10 11:30:23'),
(49, 1, 'ULISSES BORGES CHALITA', '054.363.647-05', NULL, '(27) 98809-6414', '1982-02-12', '{\"street\":\"Rua Rio Marinho\",\"number\":\"500\",\"complement\":null,\"neighborhood\":\"Eldorado\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-290\"}', 'active', NULL, '2025-10-10 11:34:35', '2025-10-10 11:34:35'),
(50, 1, 'MARIA MARTA PEREIRA DE OLIVEIRA', '051.999.597-00', NULL, '(27) 98891-7695', '1977-11-06', '{\"street\":\"Rua Alijor\",\"number\":\"57\",\"complement\":null,\"neighborhood\":\"Mucuri\",\"city\":\"Cariacica\",\"state\":\"ES\",\"zipcode\":\"29148-368\"}', 'active', NULL, '2025-10-11 08:53:49', '2025-10-11 08:53:49'),
(51, 1, 'CLEYTON SOARES DA SILVA', '122.855.487-02', NULL, '(27) 98816-7312', '1989-06-16', '{\"street\":\"Rua Manoel Freire Correa\",\"number\":null,\"complement\":null,\"neighborhood\":\"Santa B\\u00e1rbara\",\"city\":\"Cariacica\",\"state\":\"ES\",\"zipcode\":\"29145-210\"}', 'active', NULL, '2025-10-12 18:34:12', '2025-10-12 18:34:12'),
(52, 1, 'PAULO CESAR COUTINHO MOISES', '091.954.467-37', NULL, '(27) 99288-5748', '1982-09-18', '{\"street\":\"Rua Presidente Pedreira\",\"number\":\"234\",\"complement\":null,\"neighborhood\":\"Vila Nova de Colares\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29172-832\"}', 'active', NULL, '2025-10-12 18:53:21', '2025-10-12 18:53:21'),
(53, 1, 'WILKER OLIVEIRA FRAGA', '112.719.917-05', NULL, '(27) 99642-8487', '1986-02-05', '{\"street\":\"Rua das Ac\\u00e1cias\",\"number\":\"28\",\"complement\":null,\"neighborhood\":\"Serra Dourada II\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29171-227\"}', 'active', NULL, '2025-10-12 19:03:22', '2025-10-12 19:03:22'),
(54, 1, 'WILLIAN SOUSA DA SILVA', '132.706.407-30', NULL, '(27) 99978-9319', '1991-10-17', '{\"street\":\"Rua Lima\",\"number\":\"1\",\"complement\":null,\"neighborhood\":\"Cidade Pomar\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-661\"}', 'active', NULL, '2025-10-12 19:13:37', '2025-10-12 19:13:37'),
(55, 1, 'TARCISIO DOS SANTOS PATRICIO', '035.767.627-01', NULL, '(27) 99926-5214', '1974-02-18', '{\"street\":\"Avenida Muria\\u00e9\",\"number\":\"472\",\"complement\":null,\"neighborhood\":\"Nova Carapina II\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29170-162\"}', 'active', NULL, '2025-10-12 19:21:31', '2025-10-12 19:21:31'),
(56, 1, 'WAGNER S PEREIRA', NULL, NULL, '(27) 99311-4388', NULL, '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-12 20:35:03', '2025-10-12 20:35:03'),
(57, 1, 'MARCELO ALVES DA COSTA', '113.363.467-28', NULL, '(27) 99798-5396', '1986-07-30', '{\"street\":\"Rua Maracatu\",\"number\":\"14\",\"complement\":null,\"neighborhood\":\"Eldorado\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-480\"}', 'active', NULL, '2025-10-12 20:43:19', '2025-10-12 20:43:19'),
(58, 1, 'LEANDRO DE SOUZA CORDEIRO', '117.340.077-02', NULL, '(27) 99923-6570', '1991-11-28', '{\"street\":\"Condominio\",\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-12 20:47:21', '2025-10-12 20:47:21'),
(59, 1, 'ALCEMIR MEDEIROS DA CONCEICAO', '682.022.377-34', NULL, '(27) 99954-1877', '1954-02-28', '{\"street\":\"Escadaria Olavo Bilac\",\"number\":\"38\",\"complement\":null,\"neighborhood\":\"Vila Batista\",\"city\":\"Vila Velha\",\"state\":\"ES\",\"zipcode\":\"29116-030\"}', 'active', NULL, '2025-10-12 21:05:03', '2025-10-12 21:05:03'),
(60, 1, 'LUCIANE FERNANDES BATISTA', '042.344.677-07', NULL, '(27) 98825-9308', '1969-10-29', '{\"street\":\"Rua Carlos Ant\\u00f4nio Daniel Tosta\",\"number\":\"34\",\"complement\":null,\"neighborhood\":\"Jardim Tropical\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29162-021\"}', 'active', NULL, '2025-10-12 21:15:55', '2025-10-12 21:15:55'),
(61, 1, 'PAULO ROBERTO SANTOS CORDEIRO', '076.893.677-20', NULL, '(27) 99801-3924', '1977-03-20', '{\"street\":\"Rua Jo\\u00e3o Lopes\",\"number\":\"26\",\"complement\":null,\"neighborhood\":\"Taquara II\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29167-639\"}', 'active', NULL, '2025-10-12 21:20:47', '2025-10-12 21:20:47'),
(62, 1, 'JOAO PAULO DEMONER', '106.996.077-28', NULL, '(27) 98827-6888', '1984-07-18', '{\"street\":\"Avenida Pelotas\",\"number\":\"136\",\"complement\":null,\"neighborhood\":\"Barcelona\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29166-063\"}', 'active', NULL, '2025-10-12 21:32:03', '2025-10-12 21:32:03'),
(63, 1, 'CLEVERSON APRIGIO DA SILVA', '098.061.277-22', NULL, '(27) 99936-6340', '1985-02-25', '{\"street\":\"Rua Bougainville\",\"number\":\"59\",\"complement\":null,\"neighborhood\":\"Serra Dourada II\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29171-231\"}', 'active', NULL, '2025-10-12 21:42:14', '2025-10-12 21:42:14'),
(64, 1, 'WESLEY SILOTE DE ASSIS', '094.081.087-52', NULL, '(27) 99958-4191', '1981-04-18', '{\"street\":\"Rua Leopoldina\",\"number\":\"8\",\"complement\":null,\"neighborhood\":\"S\\u00e3o  Torquato\",\"city\":\"VV\",\"state\":\"ES\",\"zipcode\":\"29114-230\"}', 'active', NULL, '2025-10-12 22:23:47', '2025-10-12 22:25:26'),
(65, 1, 'SUEELLEN KRUGER SANCIO', '102.614.237-70', NULL, '(27) 99864-4768', '1985-02-20', '{\"street\":\"Avenida Copacabana\",\"number\":\"739\",\"complement\":\"BL 4 AP 703 - BL 4 AP 703\",\"neighborhood\":\"Morada de Laranjeiras\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29166-820\"}', 'active', NULL, '2025-10-12 22:30:47', '2025-10-12 22:30:47'),
(66, 1, 'MARCIO ANDRE FERNANDES DA SILVA', '103.767.536-33', NULL, '(27) 98812-0192', '1980-10-09', '{\"street\":\"Rua Dom Pedro II\",\"number\":\"222\",\"complement\":null,\"neighborhood\":\"Jaburuna\",\"city\":\"Vila Velha\",\"state\":\"ES\",\"zipcode\":\"29100-612\"}', 'active', NULL, '2025-10-12 22:38:07', '2025-10-12 22:38:07'),
(67, 1, 'SIDNEY MARCOS CALOTT', '115.386.127-55', NULL, '(27) 99881-9779', '1986-08-13', '{\"street\":\"Rua da Gl\\u00f3ria\",\"number\":\"25\",\"complement\":null,\"neighborhood\":\"Taquara I\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29167-738\"}', 'active', NULL, '2025-10-12 22:41:47', '2025-10-12 22:41:47'),
(68, 1, 'MARCONDES DA SILVA PIMENTA', '603.892.065-04', NULL, '(27) 99282-0097', '1971-04-11', '{\"street\":\"Rua Jequitib\\u00e1\",\"number\":\"4\",\"complement\":null,\"neighborhood\":\"Cidade Pomar\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-684\"}', 'active', NULL, '2025-10-12 22:44:25', '2025-10-12 22:44:25'),
(69, 1, 'WENDEL DE AGUIAR BASTOS', '118.121.586-29', NULL, '(27) 9957-0267', '1992-08-18', '{\"street\":\"Travessa Santa Marta\",\"number\":\"580\",\"complement\":null,\"neighborhood\":\"Presidente M\\u00e9dici\",\"city\":\"Cariacica\",\"state\":\"ES\",\"zipcode\":\"29153-532\"}', 'active', NULL, '2025-10-12 22:49:07', '2025-10-12 22:49:07'),
(70, 1, 'GENARIO DE OLIVEIRA', '655.642.276-20', NULL, '(27) 99769-6049', '1966-10-13', '{\"street\":\"Rua Maril\\u00e2ndia\",\"number\":\"1500\",\"complement\":null,\"neighborhood\":\"Presidente M\\u00e9dici\",\"city\":\"Cariacica\",\"state\":\"ES\",\"zipcode\":\"29153-644\"}', 'active', NULL, '2025-10-12 22:55:36', '2025-10-12 22:55:36'),
(71, 1, 'WILIAN FERNANDO SILVA', '095.615.867-62', NULL, '(27) 99912-2713', '1981-07-10', '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":\"Central Capina\",\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-12 23:01:53', '2025-10-12 23:01:53'),
(72, 1, 'ARIANA ALVES NUNES DA SILVA', '105.757.687-54', NULL, '(27) 98896-4263', '1986-07-16', '{\"street\":\"Rua Rio Pelotas\",\"number\":\"27\",\"complement\":null,\"neighborhood\":\"Eldorado\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-510\"}', 'active', NULL, '2025-10-12 23:04:21', '2025-10-12 23:04:21'),
(73, 1, 'ANDRE BASTOS DA COSTA', '874.284.747-87', NULL, NULL, '1966-11-01', '{\"street\":\"Avenida Regi\\u00e3o Sudeste\",\"number\":\"1516\",\"complement\":null,\"neighborhood\":\"Barcelona\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29166-200\"}', 'active', NULL, '2025-10-12 23:06:27', '2025-10-12 23:06:27'),
(74, 1, 'LUIZ AUGUSTO FERNANDES JUNIOR', '073.966.037-30', NULL, '(27) 99707-7477', '1978-05-27', '{\"street\":\"Rua Itaipava\",\"number\":\"2\",\"complement\":null,\"neighborhood\":\"Morada de Laranjeiras\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29166-864\"}', 'active', NULL, '2025-10-12 23:10:04', '2025-10-12 23:10:04'),
(75, 1, 'DELAIR RODRIGUES ANDRADE JUNIOR', '128.578.637-80', NULL, '(27) 99501-5763', '1991-07-11', '{\"street\":\"Avenida Rio Amazonas\",\"number\":\"39\",\"complement\":null,\"neighborhood\":\"Eldorado\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-210\"}', 'active', NULL, '2025-10-12 23:14:58', '2025-10-12 23:14:58'),
(76, 1, 'RODOLFO FARIA DOS SANTOS', '140.327.517-30', NULL, '(27) 99712-0984', '1993-01-04', '{\"street\":\"Avenida Blumenau\",\"number\":\"223\",\"complement\":null,\"neighborhood\":\"Barcelona\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29166-071\"}', 'active', NULL, '2025-10-12 23:27:04', '2025-10-12 23:27:04'),
(77, 1, 'ROSEMERI GARCIA TEIXEIRA', '069.045.427-99', NULL, '(27) 99803-9389', '1964-11-01', '{\"street\":\"RUA INACIO DA PENHA AMARAL\",\"number\":\"345\",\"complement\":null,\"neighborhood\":null,\"city\":\"Fund\\u00e3o\",\"state\":\"ES\",\"zipcode\":\"29185-000\"}', 'active', NULL, '2025-10-12 23:32:32', '2025-10-12 23:32:32'),
(78, 1, 'LEONARDO OLIVEIRA DE SOUZA', '118.861.017-10', NULL, '(27) 98824-0222', '1985-06-29', '{\"street\":\"Rua Rosemberg\",\"number\":\"14\",\"complement\":null,\"neighborhood\":\"Cidade Continental\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29163-663\"}', 'active', NULL, '2025-10-12 23:39:12', '2025-10-12 23:39:12'),
(79, 1, 'LEANDRO PEREIRA BOTACIN', '098.684.727-50', NULL, '(27) 99827-0730', '1983-08-31', '{\"street\":\"Rua Manoel Lopes\",\"number\":\"23\",\"complement\":null,\"neighborhood\":\"Taquara II\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29167-638\"}', 'active', NULL, '2025-10-13 00:28:51', '2025-10-13 00:28:51'),
(80, 1, 'MARIA DAS GRACAS ALVES LINS', '691.315.897-15', NULL, '(27) 99894-6262', '1961-04-26', '{\"street\":\"Rua Ana Nery\",\"number\":\"356\",\"complement\":null,\"neighborhood\":\"Aribiri\",\"city\":\"Vila Velha\",\"state\":\"ES\",\"zipcode\":\"29120-630\"}', 'active', NULL, '2025-10-13 00:36:48', '2025-10-13 00:36:48'),
(81, 1, 'THIAGO SOUZA DOS SANTOS', '132.931.897-84', NULL, '(27) 99850-2271', '1992-11-19', '{\"street\":\"Rua Graviola\",\"number\":\"10\",\"complement\":null,\"neighborhood\":\"Cidade Pomar\",\"city\":\"Serra\",\"state\":\"ES\",\"zipcode\":\"29169-667\"}', 'active', 'Thiago distribuidora', '2025-10-13 00:48:43', '2025-10-13 00:48:43'),
(82, 1, 'Mariano', NULL, NULL, '(27) 98121-4449', NULL, '{\"street\":\"nova carapina\",\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', 'Pai de Andressa, lucas que recebe.', '2025-10-13 09:43:06', '2025-10-13 09:43:06'),
(83, 1, 'DIONI HONORATO SCHULTZ', '120.118.707-98', NULL, '(27) 99859-2061', '1989-07-20', '{\"street\":\"Rua Adelaide Schwab Braga\",\"number\":\"118\",\"complement\":null,\"neighborhood\":\"Porto de Cariacica\",\"city\":\"Cariacica\",\"state\":\"ES\",\"zipcode\":\"29156-612\"}', 'active', NULL, '2025-10-17 01:52:48', '2025-10-17 01:52:48'),
(84, 1, 'Alessandra Dos Santos Reis', '039.685.075-84', NULL, '(73) 99817-3849', NULL, '{\"street\":null,\"number\":null,\"complement\":null,\"neighborhood\":null,\"city\":null,\"state\":null,\"zipcode\":null}', 'active', NULL, '2025-10-18 11:51:56', '2025-10-18 11:51:56');

-- --------------------------------------------------------

--
-- Estrutura para tabela `export_histories`
--

CREATE TABLE `export_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `report_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `format` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `filters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `exported_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `file_size` bigint(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `financial_transactions`
--

CREATE TABLE `financial_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'receivable',
  `amount` decimal(10,2) NOT NULL,
  `due_date` date NOT NULL,
  `paid_at` date DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `description` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `quantidade_mensalidades` int(11) DEFAULT NULL,
  `ciclo_cobranca` varchar(255) DEFAULT NULL,
  `intervalo_cobranca` int(11) DEFAULT NULL,
  `is_recurring` tinyint(1) NOT NULL DEFAULT 0,
  `parent_transaction_id` bigint(20) UNSIGNED DEFAULT NULL,
  `installment_number` int(11) DEFAULT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `supplier_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `financial_transactions`
--

INSERT INTO `financial_transactions` (`id`, `team_id`, `sale_id`, `customer_id`, `product_id`, `type`, `amount`, `due_date`, `paid_at`, `status`, `description`, `notes`, `quantidade_mensalidades`, `ciclo_cobranca`, `intervalo_cobranca`, `is_recurring`, `parent_transaction_id`, `installment_number`, `payment_method`, `reference_number`, `category`, `created_at`, `updated_at`, `supplier_id`) VALUES
(4, 1, NULL, 7, 1, 'receivable', 120.00, '2025-10-05', '2025-10-03', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:47:52', NULL),
(5, 1, NULL, 7, 1, 'receivable', 120.00, '2025-11-05', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 4, 2, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(6, 1, NULL, 7, 1, 'receivable', 120.00, '2025-12-05', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 4, 3, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(7, 1, NULL, 7, 1, 'receivable', 120.00, '2026-01-05', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 4, 4, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(8, 1, NULL, 7, 1, 'receivable', 120.00, '2026-02-05', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 4, 5, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(9, 1, NULL, 7, 1, 'receivable', 120.00, '2026-03-05', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 4, 6, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(10, 1, NULL, 7, 1, 'receivable', 120.00, '2026-04-05', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 4, 7, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(11, 1, NULL, 7, 1, 'receivable', 120.00, '2026-05-05', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 4, 8, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(12, 1, NULL, 7, 1, 'receivable', 120.00, '2026-06-05', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 4, 9, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(13, 1, NULL, 7, 1, 'receivable', 120.00, '2026-07-05', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 4, 10, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(14, 1, NULL, 7, 1, 'receivable', 120.00, '2026-08-05', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 4, 11, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(15, 1, NULL, 7, 1, 'receivable', 120.00, '2026-09-05', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 4, 12, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(16, 1, NULL, 7, 1, 'receivable', 120.00, '2026-10-05', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 4, 13, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(17, 1, NULL, 7, 1, 'receivable', 120.00, '2026-11-05', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 4, 14, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(18, 1, NULL, 7, 1, 'receivable', 120.00, '2026-12-05', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 4, 15, NULL, NULL, 'servico', '2025-10-03 03:44:53', '2025-10-03 03:44:53', NULL),
(19, 1, NULL, 14, 2, 'receivable', 140.00, '2025-10-02', '2025-10-03', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:57', NULL),
(20, 1, NULL, 14, 2, 'receivable', 140.00, '2025-11-02', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 19, 2, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(21, 1, NULL, 14, 2, 'receivable', 140.00, '2025-12-02', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 19, 3, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(22, 1, NULL, 14, 2, 'receivable', 140.00, '2026-01-02', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 19, 4, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(23, 1, NULL, 14, 2, 'receivable', 140.00, '2026-02-02', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 19, 5, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(24, 1, NULL, 14, 2, 'receivable', 140.00, '2026-03-02', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 19, 6, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(25, 1, NULL, 14, 2, 'receivable', 140.00, '2026-04-02', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 19, 7, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(26, 1, NULL, 14, 2, 'receivable', 140.00, '2026-05-02', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 19, 8, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(27, 1, NULL, 14, 2, 'receivable', 140.00, '2026-06-02', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 19, 9, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(28, 1, NULL, 14, 2, 'receivable', 140.00, '2026-07-02', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 19, 10, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(29, 1, NULL, 14, 2, 'receivable', 140.00, '2026-08-02', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 19, 11, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(30, 1, NULL, 14, 2, 'receivable', 140.00, '2026-09-02', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 19, 12, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(31, 1, NULL, 14, 2, 'receivable', 140.00, '2026-10-02', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 19, 13, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(32, 1, NULL, 14, 2, 'receivable', 140.00, '2026-11-02', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 19, 14, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(33, 1, NULL, 14, 2, 'receivable', 140.00, '2026-12-02', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 19, 15, NULL, NULL, 'servico', '2025-10-03 04:13:25', '2025-10-03 04:13:25', NULL),
(34, 1, NULL, 30, 1, 'receivable', 120.00, '2025-10-20', '2025-10-03', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 01:29:59', NULL),
(35, 1, NULL, 30, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 34, 2, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(36, 1, NULL, 30, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 34, 3, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(37, 1, NULL, 30, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 34, 4, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(38, 1, NULL, 30, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 34, 5, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(39, 1, NULL, 30, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 34, 6, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(40, 1, NULL, 30, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 34, 7, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(41, 1, NULL, 30, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 34, 8, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(42, 1, NULL, 30, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 34, 9, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(43, 1, NULL, 30, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 34, 10, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(44, 1, NULL, 30, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 34, 11, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(45, 1, NULL, 30, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 34, 12, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(46, 1, NULL, 30, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 34, 13, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(47, 1, NULL, 30, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 34, 14, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(48, 1, NULL, 30, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 34, 15, NULL, NULL, 'servico', '2025-10-03 04:21:10', '2025-10-03 04:21:10', NULL),
(50, 1, NULL, 29, 1, 'receivable', 120.00, '2025-10-20', NULL, 'pending', 'Sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(51, 1, NULL, 29, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'Sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 50, 2, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(52, 1, NULL, 29, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'Sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 50, 3, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(53, 1, NULL, 29, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'Sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 50, 4, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(54, 1, NULL, 29, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'Sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 50, 5, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(55, 1, NULL, 29, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'Sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 50, 6, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(56, 1, NULL, 29, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'Sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 50, 7, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(57, 1, NULL, 29, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'Sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 50, 8, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(58, 1, NULL, 29, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'Sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 50, 9, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(59, 1, NULL, 29, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'Sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 50, 10, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(60, 1, NULL, 29, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'Sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 50, 11, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(61, 1, NULL, 29, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'Sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 50, 12, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(62, 1, NULL, 29, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'Sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 50, 13, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(63, 1, NULL, 29, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'Sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 50, 14, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(64, 1, NULL, 29, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'Sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 50, 15, NULL, NULL, 'servico', '2025-10-03 02:16:45', '2025-10-03 02:16:45', NULL),
(93, 1, NULL, 32, 1, 'receivable', 120.00, '2025-10-10', '2025-10-06', 'paid', 'sky - Parcela 1/12', NULL, 12, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:51', NULL),
(94, 1, NULL, 32, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/12', NULL, 12, 'meses', 1, 1, 93, 2, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(95, 1, NULL, 32, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/12', NULL, 12, 'meses', 1, 1, 93, 3, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(96, 1, NULL, 32, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/12', NULL, 12, 'meses', 1, 1, 93, 4, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(97, 1, NULL, 32, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/12', NULL, 12, 'meses', 1, 1, 93, 5, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(98, 1, NULL, 32, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/12', NULL, 12, 'meses', 1, 1, 93, 6, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(99, 1, NULL, 32, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/12', NULL, 12, 'meses', 1, 1, 93, 7, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(100, 1, NULL, 32, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/12', NULL, 12, 'meses', 1, 1, 93, 8, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(101, 1, NULL, 32, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/12', NULL, 12, 'meses', 1, 1, 93, 9, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(102, 1, NULL, 32, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/12', NULL, 12, 'meses', 1, 1, 93, 10, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(103, 1, NULL, 32, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/12', NULL, 12, 'meses', 1, 1, 93, 11, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(104, 1, NULL, 32, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/12', NULL, 12, 'meses', 1, 1, 93, 12, NULL, NULL, 'servico', '2025-10-06 01:13:40', '2025-10-06 01:13:40', NULL),
(105, 1, NULL, 2, 2, 'receivable', 130.00, '2025-09-16', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-17 00:17:51', NULL),
(106, 1, NULL, 2, 2, 'receivable', 130.00, '2025-10-16', '2025-10-16', 'paid', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 105, 2, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-17 00:18:23', NULL),
(107, 1, NULL, 2, 2, 'receivable', 130.00, '2025-11-16', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 105, 3, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(108, 1, NULL, 2, 2, 'receivable', 130.00, '2025-12-16', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 105, 4, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(109, 1, NULL, 2, 2, 'receivable', 130.00, '2026-01-16', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 105, 5, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(110, 1, NULL, 2, 2, 'receivable', 130.00, '2026-02-16', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 105, 6, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(111, 1, NULL, 2, 2, 'receivable', 130.00, '2026-03-16', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 105, 7, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(112, 1, NULL, 2, 2, 'receivable', 130.00, '2026-04-16', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 105, 8, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(113, 1, NULL, 2, 2, 'receivable', 130.00, '2026-05-16', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 105, 9, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(114, 1, NULL, 2, 2, 'receivable', 130.00, '2026-06-16', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 105, 10, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(115, 1, NULL, 2, 2, 'receivable', 130.00, '2026-07-16', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 105, 11, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(116, 1, NULL, 2, 2, 'receivable', 130.00, '2026-08-16', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 105, 12, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(117, 1, NULL, 2, 2, 'receivable', 130.00, '2026-09-16', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 105, 13, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(118, 1, NULL, 2, 2, 'receivable', 130.00, '2026-10-16', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 105, 14, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(119, 1, NULL, 2, 2, 'receivable', 130.00, '2026-11-16', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 105, 15, NULL, NULL, 'servico', '2025-10-06 07:44:45', '2025-10-06 07:44:45', NULL),
(120, 1, NULL, 3, 1, 'receivable', 120.00, '2025-10-02', '2025-10-08', 'paid', 'sky - Parcela 1/14', NULL, 14, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-08 13:56:37', NULL),
(121, 1, NULL, 3, 1, 'receivable', 120.00, '2025-11-02', NULL, 'pending', 'sky - Parcela 2/14', NULL, 14, 'meses', 1, 1, 120, 2, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(122, 1, NULL, 3, 1, 'receivable', 120.00, '2025-12-02', NULL, 'pending', 'sky - Parcela 3/14', NULL, 14, 'meses', 1, 1, 120, 3, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(123, 1, NULL, 3, 1, 'receivable', 120.00, '2026-01-02', NULL, 'pending', 'sky - Parcela 4/14', NULL, 14, 'meses', 1, 1, 120, 4, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(124, 1, NULL, 3, 1, 'receivable', 120.00, '2026-02-02', NULL, 'pending', 'sky - Parcela 5/14', NULL, 14, 'meses', 1, 1, 120, 5, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(125, 1, NULL, 3, 1, 'receivable', 120.00, '2026-03-02', NULL, 'pending', 'sky - Parcela 6/14', NULL, 14, 'meses', 1, 1, 120, 6, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(126, 1, NULL, 3, 1, 'receivable', 120.00, '2026-04-02', NULL, 'pending', 'sky - Parcela 7/14', NULL, 14, 'meses', 1, 1, 120, 7, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(127, 1, NULL, 3, 1, 'receivable', 120.00, '2026-05-02', NULL, 'pending', 'sky - Parcela 8/14', NULL, 14, 'meses', 1, 1, 120, 8, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(128, 1, NULL, 3, 1, 'receivable', 120.00, '2026-06-02', NULL, 'pending', 'sky - Parcela 9/14', NULL, 14, 'meses', 1, 1, 120, 9, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(129, 1, NULL, 3, 1, 'receivable', 120.00, '2026-07-02', NULL, 'pending', 'sky - Parcela 10/14', NULL, 14, 'meses', 1, 1, 120, 10, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(130, 1, NULL, 3, 1, 'receivable', 120.00, '2026-08-02', NULL, 'pending', 'sky - Parcela 11/14', NULL, 14, 'meses', 1, 1, 120, 11, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(131, 1, NULL, 3, 1, 'receivable', 120.00, '2026-09-02', NULL, 'pending', 'sky - Parcela 12/14', NULL, 14, 'meses', 1, 1, 120, 12, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(132, 1, NULL, 3, 1, 'receivable', 120.00, '2026-10-02', NULL, 'pending', 'sky - Parcela 13/14', NULL, 14, 'meses', 1, 1, 120, 13, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(133, 1, NULL, 3, 1, 'receivable', 120.00, '2026-11-02', NULL, 'pending', 'sky - Parcela 14/14', NULL, 14, 'meses', 1, 1, 120, 14, NULL, NULL, 'servico', '2025-10-06 07:47:50', '2025-10-06 07:47:50', NULL),
(134, 1, NULL, 6, 1, 'receivable', 120.00, '2025-10-02', NULL, 'overdue', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(135, 1, NULL, 6, 1, 'receivable', 120.00, '2025-11-02', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 134, 2, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(136, 1, NULL, 6, 1, 'receivable', 120.00, '2025-12-02', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 134, 3, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(137, 1, NULL, 6, 1, 'receivable', 120.00, '2026-01-02', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 134, 4, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(138, 1, NULL, 6, 1, 'receivable', 120.00, '2026-02-02', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 134, 5, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(139, 1, NULL, 6, 1, 'receivable', 120.00, '2026-03-02', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 134, 6, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(140, 1, NULL, 6, 1, 'receivable', 120.00, '2026-04-02', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 134, 7, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(141, 1, NULL, 6, 1, 'receivable', 120.00, '2026-05-02', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 134, 8, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(142, 1, NULL, 6, 1, 'receivable', 120.00, '2026-06-02', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 134, 9, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(143, 1, NULL, 6, 1, 'receivable', 120.00, '2026-07-02', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 134, 10, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(144, 1, NULL, 6, 1, 'receivable', 120.00, '2026-08-02', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 134, 11, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(145, 1, NULL, 6, 1, 'receivable', 120.00, '2026-09-02', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 134, 12, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(146, 1, NULL, 6, 1, 'receivable', 120.00, '2026-10-02', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 134, 13, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(147, 1, NULL, 6, 1, 'receivable', 120.00, '2026-11-02', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 134, 14, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(148, 1, NULL, 6, 1, 'receivable', 120.00, '2026-12-02', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 134, 15, NULL, NULL, 'servico', '2025-10-06 07:49:19', '2025-10-06 07:49:19', NULL),
(149, 1, NULL, 4, 1, 'receivable', 110.00, '2025-10-02', '2025-10-06', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 22:03:47', NULL),
(150, 1, NULL, 4, 1, 'receivable', 110.00, '2025-11-02', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 149, 2, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(151, 1, NULL, 4, 1, 'receivable', 110.00, '2025-12-02', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 149, 3, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(152, 1, NULL, 4, 1, 'receivable', 110.00, '2026-01-02', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 149, 4, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(153, 1, NULL, 4, 1, 'receivable', 110.00, '2026-02-02', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 149, 5, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(154, 1, NULL, 4, 1, 'receivable', 110.00, '2026-03-02', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 149, 6, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(155, 1, NULL, 4, 1, 'receivable', 110.00, '2026-04-02', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 149, 7, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(156, 1, NULL, 4, 1, 'receivable', 110.00, '2026-05-02', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 149, 8, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(157, 1, NULL, 4, 1, 'receivable', 110.00, '2026-06-02', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 149, 9, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(158, 1, NULL, 4, 1, 'receivable', 110.00, '2026-07-02', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 149, 10, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(159, 1, NULL, 4, 1, 'receivable', 110.00, '2026-08-02', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 149, 11, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(160, 1, NULL, 4, 1, 'receivable', 110.00, '2026-09-02', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 149, 12, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(161, 1, NULL, 4, 1, 'receivable', 110.00, '2026-10-02', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 149, 13, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(162, 1, NULL, 4, 1, 'receivable', 110.00, '2026-11-02', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 149, 14, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(163, 1, NULL, 4, 1, 'receivable', 110.00, '2026-12-02', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 149, 15, NULL, NULL, 'servico', '2025-10-06 07:50:26', '2025-10-06 07:50:26', NULL),
(164, 1, NULL, 5, 1, 'receivable', 120.00, '2025-10-10', '2025-10-10', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-10 16:34:17', NULL),
(165, 1, NULL, 5, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 164, 2, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(166, 1, NULL, 5, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 164, 3, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(167, 1, NULL, 5, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 164, 4, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(168, 1, NULL, 5, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 164, 5, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(169, 1, NULL, 5, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 164, 6, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(170, 1, NULL, 5, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 164, 7, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(171, 1, NULL, 5, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 164, 8, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(172, 1, NULL, 5, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 164, 9, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(173, 1, NULL, 5, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 164, 10, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(174, 1, NULL, 5, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 164, 11, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(175, 1, NULL, 5, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 164, 12, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(176, 1, NULL, 5, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 164, 13, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(177, 1, NULL, 5, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 164, 14, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(178, 1, NULL, 5, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 164, 15, NULL, NULL, 'servico', '2025-10-06 07:52:25', '2025-10-06 07:52:25', NULL),
(179, 1, NULL, 13, 1, 'receivable', 120.00, '2026-01-06', NULL, 'pending', 'sky anual - Parcela 1/3', NULL, 3, 'anos', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 07:55:23', '2025-10-06 07:55:23', NULL),
(180, 1, NULL, 13, 1, 'receivable', 120.00, '2027-01-06', NULL, 'pending', 'sky anual - Parcela 2/3', NULL, 3, 'anos', 1, 1, 179, 2, NULL, NULL, 'servico', '2025-10-06 07:55:23', '2025-10-06 07:55:23', NULL),
(181, 1, NULL, 13, 1, 'receivable', 120.00, '2028-01-06', NULL, 'pending', 'sky anual - Parcela 3/3', NULL, 3, 'anos', 1, 1, 179, 3, NULL, NULL, 'servico', '2025-10-06 07:55:23', '2025-10-06 07:55:23', NULL),
(182, 1, NULL, 10, 1, 'receivable', 120.00, '2025-09-20', NULL, 'overdue', 'sky - Parcela 1/16', NULL, 16, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(183, 1, NULL, 10, 1, 'receivable', 120.00, '2025-10-20', NULL, 'pending', 'sky - Parcela 2/16', NULL, 16, 'meses', 1, 1, 182, 2, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(184, 1, NULL, 10, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 3/16', NULL, 16, 'meses', 1, 1, 182, 3, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(185, 1, NULL, 10, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 4/16', NULL, 16, 'meses', 1, 1, 182, 4, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(186, 1, NULL, 10, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 5/16', NULL, 16, 'meses', 1, 1, 182, 5, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(187, 1, NULL, 10, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 6/16', NULL, 16, 'meses', 1, 1, 182, 6, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(188, 1, NULL, 10, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 7/16', NULL, 16, 'meses', 1, 1, 182, 7, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(189, 1, NULL, 10, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 8/16', NULL, 16, 'meses', 1, 1, 182, 8, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(190, 1, NULL, 10, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 9/16', NULL, 16, 'meses', 1, 1, 182, 9, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(191, 1, NULL, 10, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 10/16', NULL, 16, 'meses', 1, 1, 182, 10, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(192, 1, NULL, 10, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 11/16', NULL, 16, 'meses', 1, 1, 182, 11, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(193, 1, NULL, 10, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 12/16', NULL, 16, 'meses', 1, 1, 182, 12, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(194, 1, NULL, 10, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 13/16', NULL, 16, 'meses', 1, 1, 182, 13, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(195, 1, NULL, 10, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 14/16', NULL, 16, 'meses', 1, 1, 182, 14, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(196, 1, NULL, 10, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 15/16', NULL, 16, 'meses', 1, 1, 182, 15, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(197, 1, NULL, 10, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 16/16', NULL, 16, 'meses', 1, 1, 182, 16, NULL, NULL, 'servico', '2025-10-06 07:57:48', '2025-10-06 07:57:48', NULL),
(198, 1, NULL, 22, 1, 'receivable', 120.00, '2025-10-06', '2025-10-06', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 09:02:42', NULL),
(199, 1, NULL, 22, 1, 'receivable', 120.00, '2025-11-06', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 198, 2, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(200, 1, NULL, 22, 1, 'receivable', 120.00, '2025-12-06', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 198, 3, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(201, 1, NULL, 22, 1, 'receivable', 120.00, '2026-01-06', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 198, 4, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(202, 1, NULL, 22, 1, 'receivable', 120.00, '2026-02-06', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 198, 5, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(203, 1, NULL, 22, 1, 'receivable', 120.00, '2026-03-06', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 198, 6, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(204, 1, NULL, 22, 1, 'receivable', 120.00, '2026-04-06', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 198, 7, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(205, 1, NULL, 22, 1, 'receivable', 120.00, '2026-05-06', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 198, 8, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(206, 1, NULL, 22, 1, 'receivable', 120.00, '2026-06-06', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 198, 9, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(207, 1, NULL, 22, 1, 'receivable', 120.00, '2026-07-06', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 198, 10, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(208, 1, NULL, 22, 1, 'receivable', 120.00, '2026-08-06', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 198, 11, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(209, 1, NULL, 22, 1, 'receivable', 120.00, '2026-09-06', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 198, 12, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(210, 1, NULL, 22, 1, 'receivable', 120.00, '2026-10-06', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 198, 13, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(211, 1, NULL, 22, 1, 'receivable', 120.00, '2026-11-06', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 198, 14, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(212, 1, NULL, 22, 1, 'receivable', 120.00, '2026-12-06', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 198, 15, NULL, NULL, 'servico', '2025-10-06 07:59:27', '2025-10-06 07:59:27', NULL),
(213, 1, NULL, 15, 1, 'receivable', 120.00, '2025-10-10', '2025-10-06', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 18:38:26', NULL),
(214, 1, NULL, 15, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 213, 2, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(215, 1, NULL, 15, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 213, 3, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(216, 1, NULL, 15, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 213, 4, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(217, 1, NULL, 15, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 213, 5, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(218, 1, NULL, 15, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 213, 6, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(219, 1, NULL, 15, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 213, 7, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(220, 1, NULL, 15, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 213, 8, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(221, 1, NULL, 15, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 213, 9, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(222, 1, NULL, 15, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 213, 10, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(223, 1, NULL, 15, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 213, 11, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(224, 1, NULL, 15, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 213, 12, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(225, 1, NULL, 15, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 213, 13, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(226, 1, NULL, 15, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 213, 14, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(227, 1, NULL, 15, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 213, 15, NULL, NULL, 'servico', '2025-10-06 08:00:12', '2025-10-06 08:00:12', NULL),
(228, 1, NULL, 17, 1, 'receivable', 120.00, '2025-10-05', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-17 00:18:05', NULL),
(229, 1, NULL, 17, 1, 'receivable', 120.00, '2025-11-05', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 228, 2, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(230, 1, NULL, 17, 1, 'receivable', 120.00, '2025-12-05', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 228, 3, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(231, 1, NULL, 17, 1, 'receivable', 120.00, '2026-01-05', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 228, 4, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(232, 1, NULL, 17, 1, 'receivable', 120.00, '2026-02-05', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 228, 5, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(233, 1, NULL, 17, 1, 'receivable', 120.00, '2026-03-05', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 228, 6, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(234, 1, NULL, 17, 1, 'receivable', 120.00, '2026-04-05', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 228, 7, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(235, 1, NULL, 17, 1, 'receivable', 120.00, '2026-05-05', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 228, 8, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(236, 1, NULL, 17, 1, 'receivable', 120.00, '2026-06-05', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 228, 9, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(237, 1, NULL, 17, 1, 'receivable', 120.00, '2026-07-05', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 228, 10, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(238, 1, NULL, 17, 1, 'receivable', 120.00, '2026-08-05', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 228, 11, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(239, 1, NULL, 17, 1, 'receivable', 120.00, '2026-09-05', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 228, 12, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(240, 1, NULL, 17, 1, 'receivable', 120.00, '2026-10-05', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 228, 13, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(241, 1, NULL, 17, 1, 'receivable', 120.00, '2026-11-05', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 228, 14, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(242, 1, NULL, 17, 1, 'receivable', 120.00, '2026-12-05', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 228, 15, NULL, NULL, 'servico', '2025-10-06 08:03:14', '2025-10-06 08:03:14', NULL),
(243, 1, NULL, 33, 1, 'receivable', 120.00, '2025-10-10', '2025-10-06', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:12:41', NULL),
(244, 1, NULL, 33, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 243, 2, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(245, 1, NULL, 33, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 243, 3, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(246, 1, NULL, 33, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 243, 4, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(247, 1, NULL, 33, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 243, 5, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(248, 1, NULL, 33, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 243, 6, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(249, 1, NULL, 33, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 243, 7, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(250, 1, NULL, 33, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 243, 8, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(251, 1, NULL, 33, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 243, 9, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(252, 1, NULL, 33, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 243, 10, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(253, 1, NULL, 33, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 243, 11, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(254, 1, NULL, 33, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 243, 12, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(255, 1, NULL, 33, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 243, 13, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(256, 1, NULL, 33, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 243, 14, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(257, 1, NULL, 33, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 243, 15, NULL, NULL, 'servico', '2025-10-06 08:09:20', '2025-10-06 08:09:20', NULL),
(258, 1, NULL, 21, 1, 'receivable', 120.00, '2025-10-05', NULL, 'overdue', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(259, 1, NULL, 21, 1, 'receivable', 120.00, '2025-11-05', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 258, 2, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(260, 1, NULL, 21, 1, 'receivable', 120.00, '2025-12-05', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 258, 3, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(261, 1, NULL, 21, 1, 'receivable', 120.00, '2026-01-05', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 258, 4, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(262, 1, NULL, 21, 1, 'receivable', 120.00, '2026-02-05', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 258, 5, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(263, 1, NULL, 21, 1, 'receivable', 120.00, '2026-03-05', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 258, 6, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(264, 1, NULL, 21, 1, 'receivable', 120.00, '2026-04-05', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 258, 7, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(265, 1, NULL, 21, 1, 'receivable', 120.00, '2026-05-05', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 258, 8, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(266, 1, NULL, 21, 1, 'receivable', 120.00, '2026-06-05', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 258, 9, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(267, 1, NULL, 21, 1, 'receivable', 120.00, '2026-07-05', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 258, 10, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(268, 1, NULL, 21, 1, 'receivable', 120.00, '2026-08-05', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 258, 11, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(269, 1, NULL, 21, 1, 'receivable', 120.00, '2026-09-05', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 258, 12, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(270, 1, NULL, 21, 1, 'receivable', 120.00, '2026-10-05', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 258, 13, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(271, 1, NULL, 21, 1, 'receivable', 120.00, '2026-11-05', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 258, 14, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(272, 1, NULL, 21, 1, 'receivable', 120.00, '2026-12-05', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 258, 15, NULL, NULL, 'servico', '2025-10-06 08:13:55', '2025-10-06 08:13:55', NULL),
(273, 1, NULL, 26, 1, 'receivable', 120.00, '2025-10-07', '2025-10-09', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-09 18:16:55', NULL),
(274, 1, NULL, 26, 1, 'receivable', 120.00, '2025-11-07', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 273, 2, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL);
INSERT INTO `financial_transactions` (`id`, `team_id`, `sale_id`, `customer_id`, `product_id`, `type`, `amount`, `due_date`, `paid_at`, `status`, `description`, `notes`, `quantidade_mensalidades`, `ciclo_cobranca`, `intervalo_cobranca`, `is_recurring`, `parent_transaction_id`, `installment_number`, `payment_method`, `reference_number`, `category`, `created_at`, `updated_at`, `supplier_id`) VALUES
(275, 1, NULL, 26, 1, 'receivable', 120.00, '2025-12-07', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 273, 3, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(276, 1, NULL, 26, 1, 'receivable', 120.00, '2026-01-07', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 273, 4, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(277, 1, NULL, 26, 1, 'receivable', 120.00, '2026-02-07', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 273, 5, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(278, 1, NULL, 26, 1, 'receivable', 120.00, '2026-03-07', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 273, 6, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(279, 1, NULL, 26, 1, 'receivable', 120.00, '2026-04-07', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 273, 7, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(280, 1, NULL, 26, 1, 'receivable', 120.00, '2026-05-07', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 273, 8, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(281, 1, NULL, 26, 1, 'receivable', 120.00, '2026-06-07', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 273, 9, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(282, 1, NULL, 26, 1, 'receivable', 120.00, '2026-07-07', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 273, 10, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(283, 1, NULL, 26, 1, 'receivable', 120.00, '2026-08-07', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 273, 11, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(284, 1, NULL, 26, 1, 'receivable', 120.00, '2026-09-07', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 273, 12, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(285, 1, NULL, 26, 1, 'receivable', 120.00, '2026-10-07', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 273, 13, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(286, 1, NULL, 26, 1, 'receivable', 120.00, '2026-11-07', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 273, 14, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(287, 1, NULL, 26, 1, 'receivable', 120.00, '2026-12-07', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 273, 15, NULL, NULL, 'servico', '2025-10-06 08:17:05', '2025-10-06 08:17:05', NULL),
(288, 1, NULL, 24, 1, 'receivable', 110.00, '2025-10-10', '2025-10-06', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:43', NULL),
(289, 1, NULL, 24, 1, 'receivable', 110.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 288, 2, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(290, 1, NULL, 24, 1, 'receivable', 110.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 288, 3, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(291, 1, NULL, 24, 1, 'receivable', 110.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 288, 4, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(292, 1, NULL, 24, 1, 'receivable', 110.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 288, 5, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(293, 1, NULL, 24, 1, 'receivable', 110.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 288, 6, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(294, 1, NULL, 24, 1, 'receivable', 110.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 288, 7, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(295, 1, NULL, 24, 1, 'receivable', 110.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 288, 8, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(296, 1, NULL, 24, 1, 'receivable', 110.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 288, 9, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(297, 1, NULL, 24, 1, 'receivable', 110.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 288, 10, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(298, 1, NULL, 24, 1, 'receivable', 110.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 288, 11, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(299, 1, NULL, 24, 1, 'receivable', 110.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 288, 12, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(300, 1, NULL, 24, 1, 'receivable', 110.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 288, 13, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(301, 1, NULL, 24, 1, 'receivable', 110.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 288, 14, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(302, 1, NULL, 24, 1, 'receivable', 110.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 288, 15, NULL, NULL, 'servico', '2025-10-06 08:19:26', '2025-10-06 08:19:26', NULL),
(303, 1, NULL, 8, 1, 'receivable', 120.00, '2025-10-05', '2025-10-11', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-11 02:55:23', NULL),
(304, 1, NULL, 8, 1, 'receivable', 120.00, '2025-11-05', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 303, 2, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(305, 1, NULL, 8, 1, 'receivable', 120.00, '2025-12-05', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 303, 3, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(306, 1, NULL, 8, 1, 'receivable', 120.00, '2026-01-05', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 303, 4, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(307, 1, NULL, 8, 1, 'receivable', 120.00, '2026-02-05', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 303, 5, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(308, 1, NULL, 8, 1, 'receivable', 120.00, '2026-03-05', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 303, 6, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(309, 1, NULL, 8, 1, 'receivable', 120.00, '2026-04-05', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 303, 7, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(310, 1, NULL, 8, 1, 'receivable', 120.00, '2026-05-05', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 303, 8, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(311, 1, NULL, 8, 1, 'receivable', 120.00, '2026-06-05', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 303, 9, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(312, 1, NULL, 8, 1, 'receivable', 120.00, '2026-07-05', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 303, 10, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(313, 1, NULL, 8, 1, 'receivable', 120.00, '2026-08-05', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 303, 11, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(314, 1, NULL, 8, 1, 'receivable', 120.00, '2026-09-05', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 303, 12, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(315, 1, NULL, 8, 1, 'receivable', 120.00, '2026-10-05', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 303, 13, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(316, 1, NULL, 8, 1, 'receivable', 120.00, '2026-11-05', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 303, 14, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(317, 1, NULL, 8, 1, 'receivable', 120.00, '2026-12-05', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 303, 15, NULL, NULL, 'servico', '2025-10-06 08:23:34', '2025-10-06 08:23:34', NULL),
(318, 1, NULL, 9, 1, 'receivable', 120.00, '2025-10-22', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(319, 1, NULL, 9, 1, 'receivable', 120.00, '2025-11-22', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 318, 2, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(320, 1, NULL, 9, 1, 'receivable', 120.00, '2025-12-22', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 318, 3, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(321, 1, NULL, 9, 1, 'receivable', 120.00, '2026-01-22', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 318, 4, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(322, 1, NULL, 9, 1, 'receivable', 120.00, '2026-02-22', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 318, 5, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(323, 1, NULL, 9, 1, 'receivable', 120.00, '2026-03-22', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 318, 6, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(324, 1, NULL, 9, 1, 'receivable', 120.00, '2026-04-22', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 318, 7, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(325, 1, NULL, 9, 1, 'receivable', 120.00, '2026-05-22', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 318, 8, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(326, 1, NULL, 9, 1, 'receivable', 120.00, '2026-06-22', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 318, 9, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(327, 1, NULL, 9, 1, 'receivable', 120.00, '2026-07-22', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 318, 10, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(328, 1, NULL, 9, 1, 'receivable', 120.00, '2026-08-22', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 318, 11, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(329, 1, NULL, 9, 1, 'receivable', 120.00, '2026-09-22', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 318, 12, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(330, 1, NULL, 9, 1, 'receivable', 120.00, '2026-10-22', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 318, 13, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(331, 1, NULL, 9, 1, 'receivable', 120.00, '2026-11-22', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 318, 14, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(332, 1, NULL, 9, 1, 'receivable', 120.00, '2026-12-22', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 318, 15, NULL, NULL, 'servico', '2025-10-06 08:26:25', '2025-10-06 08:26:25', NULL),
(333, 1, NULL, 34, 1, 'receivable', 120.00, '2025-10-16', '2025-10-06', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:35', NULL),
(334, 1, NULL, 34, 1, 'receivable', 120.00, '2025-11-16', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 333, 2, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(335, 1, NULL, 34, 1, 'receivable', 120.00, '2025-12-16', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 333, 3, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(336, 1, NULL, 34, 1, 'receivable', 120.00, '2026-01-16', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 333, 4, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(337, 1, NULL, 34, 1, 'receivable', 120.00, '2026-02-16', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 333, 5, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(338, 1, NULL, 34, 1, 'receivable', 120.00, '2026-03-16', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 333, 6, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(339, 1, NULL, 34, 1, 'receivable', 120.00, '2026-04-16', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 333, 7, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(340, 1, NULL, 34, 1, 'receivable', 120.00, '2026-05-16', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 333, 8, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(341, 1, NULL, 34, 1, 'receivable', 120.00, '2026-06-16', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 333, 9, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(342, 1, NULL, 34, 1, 'receivable', 120.00, '2026-07-16', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 333, 10, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(343, 1, NULL, 34, 1, 'receivable', 120.00, '2026-08-16', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 333, 11, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(344, 1, NULL, 34, 1, 'receivable', 120.00, '2026-09-16', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 333, 12, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(345, 1, NULL, 34, 1, 'receivable', 120.00, '2026-10-16', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 333, 13, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(346, 1, NULL, 34, 1, 'receivable', 120.00, '2026-11-16', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 333, 14, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(347, 1, NULL, 34, 1, 'receivable', 120.00, '2026-12-16', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 333, 15, NULL, NULL, 'servico', '2025-10-06 08:34:23', '2025-10-06 08:34:23', NULL),
(348, 1, NULL, 11, 1, 'receivable', 120.00, '2025-10-30', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(349, 1, NULL, 11, 1, 'receivable', 120.00, '2025-11-30', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 348, 2, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(350, 1, NULL, 11, 1, 'receivable', 120.00, '2025-12-30', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 348, 3, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(351, 1, NULL, 11, 1, 'receivable', 120.00, '2026-01-30', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 348, 4, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(352, 1, NULL, 11, 1, 'receivable', 120.00, '2026-03-30', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 348, 5, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(353, 1, NULL, 11, 1, 'receivable', 120.00, '2026-03-30', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 348, 6, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(354, 1, NULL, 11, 1, 'receivable', 120.00, '2026-04-30', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 348, 7, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(355, 1, NULL, 11, 1, 'receivable', 120.00, '2026-05-30', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 348, 8, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(356, 1, NULL, 11, 1, 'receivable', 120.00, '2026-06-30', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 348, 9, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(357, 1, NULL, 11, 1, 'receivable', 120.00, '2026-07-30', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 348, 10, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(358, 1, NULL, 11, 1, 'receivable', 120.00, '2026-08-30', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 348, 11, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(359, 1, NULL, 11, 1, 'receivable', 120.00, '2026-09-30', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 348, 12, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(360, 1, NULL, 11, 1, 'receivable', 120.00, '2026-10-30', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 348, 13, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(361, 1, NULL, 11, 1, 'receivable', 120.00, '2026-11-30', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 348, 14, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(362, 1, NULL, 11, 1, 'receivable', 120.00, '2026-12-30', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 348, 15, NULL, NULL, 'servico', '2025-10-06 08:36:30', '2025-10-06 08:36:30', NULL),
(363, 1, NULL, 12, 2, 'receivable', 130.00, '2025-10-30', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(364, 1, NULL, 12, 2, 'receivable', 130.00, '2025-11-30', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 363, 2, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(365, 1, NULL, 12, 2, 'receivable', 130.00, '2025-12-30', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 363, 3, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(366, 1, NULL, 12, 2, 'receivable', 130.00, '2026-01-30', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 363, 4, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(367, 1, NULL, 12, 2, 'receivable', 130.00, '2026-03-30', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 363, 5, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(368, 1, NULL, 12, 2, 'receivable', 130.00, '2026-03-30', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 363, 6, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(369, 1, NULL, 12, 2, 'receivable', 130.00, '2026-04-30', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 363, 7, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(370, 1, NULL, 12, 2, 'receivable', 130.00, '2026-05-30', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 363, 8, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(371, 1, NULL, 12, 2, 'receivable', 130.00, '2026-06-30', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 363, 9, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(372, 1, NULL, 12, 2, 'receivable', 130.00, '2026-07-30', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 363, 10, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(373, 1, NULL, 12, 2, 'receivable', 130.00, '2026-08-30', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 363, 11, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(374, 1, NULL, 12, 2, 'receivable', 130.00, '2026-09-30', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 363, 12, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(375, 1, NULL, 12, 2, 'receivable', 130.00, '2026-10-30', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 363, 13, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(376, 1, NULL, 12, 2, 'receivable', 130.00, '2026-11-30', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 363, 14, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(377, 1, NULL, 12, 2, 'receivable', 130.00, '2026-12-30', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 363, 15, NULL, NULL, 'servico', '2025-10-06 08:37:43', '2025-10-06 08:37:43', NULL),
(378, 1, NULL, 35, 1, 'receivable', 120.00, '2025-10-20', '2025-10-06', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:54', NULL),
(379, 1, NULL, 35, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 378, 2, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(380, 1, NULL, 35, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 378, 3, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(381, 1, NULL, 35, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 378, 4, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(382, 1, NULL, 35, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 378, 5, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(383, 1, NULL, 35, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 378, 6, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(384, 1, NULL, 35, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 378, 7, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(385, 1, NULL, 35, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 378, 8, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(386, 1, NULL, 35, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 378, 9, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(387, 1, NULL, 35, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 378, 10, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(388, 1, NULL, 35, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 378, 11, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(389, 1, NULL, 35, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 378, 12, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(390, 1, NULL, 35, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 378, 13, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(391, 1, NULL, 35, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 378, 14, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(392, 1, NULL, 35, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 378, 15, NULL, NULL, 'servico', '2025-10-06 15:32:37', '2025-10-06 15:32:37', NULL),
(393, 1, NULL, 36, 1, 'receivable', 120.00, '2025-10-07', '2025-10-06', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:52', NULL),
(394, 1, NULL, 36, 1, 'receivable', 120.00, '2025-11-07', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 393, 2, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(395, 1, NULL, 36, 1, 'receivable', 120.00, '2025-12-07', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 393, 3, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(396, 1, NULL, 36, 1, 'receivable', 120.00, '2026-01-07', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 393, 4, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(397, 1, NULL, 36, 1, 'receivable', 120.00, '2026-02-07', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 393, 5, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(398, 1, NULL, 36, 1, 'receivable', 120.00, '2026-03-07', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 393, 6, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(399, 1, NULL, 36, 1, 'receivable', 120.00, '2026-04-07', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 393, 7, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(400, 1, NULL, 36, 1, 'receivable', 120.00, '2026-05-07', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 393, 8, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(401, 1, NULL, 36, 1, 'receivable', 120.00, '2026-06-07', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 393, 9, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(402, 1, NULL, 36, 1, 'receivable', 120.00, '2026-07-07', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 393, 10, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(403, 1, NULL, 36, 1, 'receivable', 120.00, '2026-08-07', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 393, 11, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(404, 1, NULL, 36, 1, 'receivable', 120.00, '2026-09-07', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 393, 12, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(405, 1, NULL, 36, 1, 'receivable', 120.00, '2026-10-07', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 393, 13, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(406, 1, NULL, 36, 1, 'receivable', 120.00, '2026-11-07', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 393, 14, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(407, 1, NULL, 36, 1, 'receivable', 120.00, '2026-12-07', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 393, 15, NULL, NULL, 'servico', '2025-10-06 22:01:35', '2025-10-06 22:01:35', NULL),
(408, 1, NULL, 37, 1, 'receivable', 120.00, '2025-10-10', '2025-10-07', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:42', NULL),
(409, 1, NULL, 37, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 408, 2, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(410, 1, NULL, 37, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 408, 3, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(411, 1, NULL, 37, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 408, 4, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(412, 1, NULL, 37, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 408, 5, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(413, 1, NULL, 37, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 408, 6, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(414, 1, NULL, 37, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 408, 7, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(415, 1, NULL, 37, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 408, 8, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(416, 1, NULL, 37, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 408, 9, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(417, 1, NULL, 37, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 408, 10, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(418, 1, NULL, 37, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 408, 11, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(419, 1, NULL, 37, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 408, 12, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(420, 1, NULL, 37, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 408, 13, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(421, 1, NULL, 37, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 408, 14, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(422, 1, NULL, 37, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 408, 15, NULL, NULL, 'servico', '2025-10-07 18:08:26', '2025-10-07 18:08:26', NULL),
(423, 1, NULL, 38, 1, 'receivable', 120.00, '2025-10-20', '2025-10-07', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:14:24', NULL),
(424, 1, NULL, 38, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 423, 2, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(425, 1, NULL, 38, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 423, 3, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(426, 1, NULL, 38, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 423, 4, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(427, 1, NULL, 38, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 423, 5, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(428, 1, NULL, 38, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 423, 6, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(429, 1, NULL, 38, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 423, 7, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(430, 1, NULL, 38, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 423, 8, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(431, 1, NULL, 38, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 423, 9, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(432, 1, NULL, 38, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 423, 10, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(433, 1, NULL, 38, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 423, 11, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(434, 1, NULL, 38, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 423, 12, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(435, 1, NULL, 38, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 423, 13, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(436, 1, NULL, 38, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 423, 14, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(437, 1, NULL, 38, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 423, 15, NULL, NULL, 'servico', '2025-10-07 18:13:39', '2025-10-07 18:13:39', NULL),
(438, 1, NULL, 39, 1, 'receivable', 120.00, '2025-10-12', '2025-10-07', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:30:04', NULL),
(439, 1, NULL, 39, 1, 'receivable', 120.00, '2025-11-12', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 438, 2, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(440, 1, NULL, 39, 1, 'receivable', 120.00, '2025-12-12', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 438, 3, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(441, 1, NULL, 39, 1, 'receivable', 120.00, '2026-01-12', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 438, 4, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(442, 1, NULL, 39, 1, 'receivable', 120.00, '2026-02-12', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 438, 5, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(443, 1, NULL, 39, 1, 'receivable', 120.00, '2026-03-12', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 438, 6, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(444, 1, NULL, 39, 1, 'receivable', 120.00, '2026-04-12', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 438, 7, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(445, 1, NULL, 39, 1, 'receivable', 120.00, '2026-05-12', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 438, 8, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(446, 1, NULL, 39, 1, 'receivable', 120.00, '2026-06-12', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 438, 9, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(447, 1, NULL, 39, 1, 'receivable', 120.00, '2026-07-12', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 438, 10, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(448, 1, NULL, 39, 1, 'receivable', 120.00, '2026-08-12', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 438, 11, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(449, 1, NULL, 39, 1, 'receivable', 120.00, '2026-09-12', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 438, 12, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(450, 1, NULL, 39, 1, 'receivable', 120.00, '2026-10-12', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 438, 13, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(451, 1, NULL, 39, 1, 'receivable', 120.00, '2026-11-12', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 438, 14, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(452, 1, NULL, 39, 1, 'receivable', 120.00, '2026-12-12', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 438, 15, NULL, NULL, 'servico', '2025-10-07 19:29:48', '2025-10-07 19:29:48', NULL),
(453, 1, NULL, 40, 1, 'receivable', 200.00, '2025-10-10', '2025-10-07', 'paid', 'sky - 2m - Parcela 1/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:55:11', NULL),
(454, 1, NULL, 40, 1, 'receivable', 200.00, '2025-11-10', NULL, 'pending', 'sky - 2m - Parcela 2/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 2, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(455, 1, NULL, 40, 1, 'receivable', 200.00, '2025-12-10', NULL, 'pending', 'sky - 2m - Parcela 3/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 3, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(456, 1, NULL, 40, 1, 'receivable', 200.00, '2026-01-10', NULL, 'pending', 'sky - 2m - Parcela 4/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 4, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(457, 1, NULL, 40, 1, 'receivable', 200.00, '2026-02-10', NULL, 'pending', 'sky - 2m - Parcela 5/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 5, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(458, 1, NULL, 40, 1, 'receivable', 200.00, '2026-03-10', NULL, 'pending', 'sky - 2m - Parcela 6/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 6, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(459, 1, NULL, 40, 1, 'receivable', 200.00, '2026-04-10', NULL, 'pending', 'sky - 2m - Parcela 7/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 7, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(460, 1, NULL, 40, 1, 'receivable', 200.00, '2026-05-10', NULL, 'pending', 'sky - 2m - Parcela 8/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 8, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(461, 1, NULL, 40, 1, 'receivable', 200.00, '2026-06-10', NULL, 'pending', 'sky - 2m - Parcela 9/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 9, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(462, 1, NULL, 40, 1, 'receivable', 200.00, '2026-07-10', NULL, 'pending', 'sky - 2m - Parcela 10/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 10, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(463, 1, NULL, 40, 1, 'receivable', 200.00, '2026-08-10', NULL, 'pending', 'sky - 2m - Parcela 11/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 11, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(464, 1, NULL, 40, 1, 'receivable', 200.00, '2026-09-10', NULL, 'pending', 'sky - 2m - Parcela 12/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 12, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(465, 1, NULL, 40, 1, 'receivable', 200.00, '2026-10-10', NULL, 'pending', 'sky - 2m - Parcela 13/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 13, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(466, 1, NULL, 40, 1, 'receivable', 200.00, '2026-11-10', NULL, 'pending', 'sky - 2m - Parcela 14/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 14, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(467, 1, NULL, 40, 1, 'receivable', 200.00, '2026-12-10', NULL, 'pending', 'sky - 2m - Parcela 15/15', '2 mensalidades com desconto', 15, 'meses', 1, 1, 453, 15, NULL, NULL, 'servico', '2025-10-07 19:54:49', '2025-10-07 19:54:49', NULL),
(468, 1, NULL, 41, 1, 'receivable', 100.00, '2025-10-07', '2025-10-07', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:14:21', NULL),
(469, 1, NULL, 41, 1, 'receivable', 100.00, '2025-11-07', '2025-10-07', 'paid', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 468, 2, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:14:25', NULL),
(470, 1, NULL, 41, 1, 'receivable', 100.00, '2025-12-07', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 468, 3, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(471, 1, NULL, 41, 1, 'receivable', 100.00, '2026-01-07', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 468, 4, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(472, 1, NULL, 41, 1, 'receivable', 100.00, '2026-02-07', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 468, 5, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(473, 1, NULL, 41, 1, 'receivable', 100.00, '2026-03-07', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 468, 6, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(474, 1, NULL, 41, 1, 'receivable', 100.00, '2026-04-07', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 468, 7, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(475, 1, NULL, 41, 1, 'receivable', 100.00, '2026-05-07', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 468, 8, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(476, 1, NULL, 41, 1, 'receivable', 100.00, '2026-06-07', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 468, 9, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(477, 1, NULL, 41, 1, 'receivable', 100.00, '2026-07-07', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 468, 10, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(478, 1, NULL, 41, 1, 'receivable', 100.00, '2026-08-07', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 468, 11, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(479, 1, NULL, 41, 1, 'receivable', 100.00, '2026-09-07', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 468, 12, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(480, 1, NULL, 41, 1, 'receivable', 100.00, '2026-10-07', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 468, 13, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(481, 1, NULL, 41, 1, 'receivable', 100.00, '2026-11-07', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 468, 14, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(482, 1, NULL, 41, 1, 'receivable', 100.00, '2026-12-07', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 468, 15, NULL, NULL, 'servico', '2025-10-07 21:13:54', '2025-10-07 21:13:54', NULL),
(483, 1, NULL, 18, 2, 'receivable', 130.00, '2025-10-02', '2025-10-08', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-08 13:14:51', NULL),
(484, 1, NULL, 18, 2, 'receivable', 130.00, '2025-11-02', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 483, 2, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(485, 1, NULL, 18, 2, 'receivable', 130.00, '2025-12-02', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 483, 3, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(486, 1, NULL, 18, 2, 'receivable', 130.00, '2026-01-02', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 483, 4, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(487, 1, NULL, 18, 2, 'receivable', 130.00, '2026-02-02', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 483, 5, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(488, 1, NULL, 18, 2, 'receivable', 130.00, '2026-03-02', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 483, 6, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(489, 1, NULL, 18, 2, 'receivable', 130.00, '2026-04-02', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 483, 7, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(490, 1, NULL, 18, 2, 'receivable', 130.00, '2026-05-02', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 483, 8, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(491, 1, NULL, 18, 2, 'receivable', 130.00, '2026-06-02', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 483, 9, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(492, 1, NULL, 18, 2, 'receivable', 130.00, '2026-07-02', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 483, 10, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(493, 1, NULL, 18, 2, 'receivable', 130.00, '2026-08-02', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 483, 11, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(494, 1, NULL, 18, 2, 'receivable', 130.00, '2026-09-02', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 483, 12, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(495, 1, NULL, 18, 2, 'receivable', 130.00, '2026-10-02', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 483, 13, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(496, 1, NULL, 18, 2, 'receivable', 130.00, '2026-11-02', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 483, 14, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(497, 1, NULL, 18, 2, 'receivable', 130.00, '2026-12-02', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 483, 15, NULL, NULL, 'servico', '2025-10-07 21:21:57', '2025-10-07 21:21:57', NULL),
(498, 1, NULL, 19, 1, 'receivable', 200.00, '2025-10-06', NULL, 'overdue', 'sky - 3M - Parcela 1/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-09 18:03:26', NULL),
(499, 1, NULL, 19, 1, 'receivable', 300.00, '2025-11-06', NULL, 'pending', 'sky - 3M - Parcela 2/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 2, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(500, 1, NULL, 19, 1, 'receivable', 300.00, '2025-12-06', NULL, 'pending', 'sky - 3M - Parcela 3/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 3, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(501, 1, NULL, 19, 1, 'receivable', 300.00, '2026-01-06', NULL, 'pending', 'sky - 3M - Parcela 4/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 4, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(502, 1, NULL, 19, 1, 'receivable', 300.00, '2026-02-06', NULL, 'pending', 'sky - 3M - Parcela 5/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 5, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(503, 1, NULL, 19, 1, 'receivable', 300.00, '2026-03-06', NULL, 'pending', 'sky - 3M - Parcela 6/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 6, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(504, 1, NULL, 19, 1, 'receivable', 300.00, '2026-04-06', NULL, 'pending', 'sky - 3M - Parcela 7/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 7, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(505, 1, NULL, 19, 1, 'receivable', 300.00, '2026-05-06', NULL, 'pending', 'sky - 3M - Parcela 8/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 8, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(506, 1, NULL, 19, 1, 'receivable', 300.00, '2026-06-06', NULL, 'pending', 'sky - 3M - Parcela 9/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 9, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(507, 1, NULL, 19, 1, 'receivable', 300.00, '2026-07-06', NULL, 'pending', 'sky - 3M - Parcela 10/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 10, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(508, 1, NULL, 19, 1, 'receivable', 300.00, '2026-08-06', NULL, 'pending', 'sky - 3M - Parcela 11/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 11, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(509, 1, NULL, 19, 1, 'receivable', 300.00, '2026-09-06', NULL, 'pending', 'sky - 3M - Parcela 12/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 12, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(510, 1, NULL, 19, 1, 'receivable', 300.00, '2026-10-06', NULL, 'pending', 'sky - 3M - Parcela 13/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 13, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(511, 1, NULL, 19, 1, 'receivable', 300.00, '2026-11-06', NULL, 'pending', 'sky - 3M - Parcela 14/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 14, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL);
INSERT INTO `financial_transactions` (`id`, `team_id`, `sale_id`, `customer_id`, `product_id`, `type`, `amount`, `due_date`, `paid_at`, `status`, `description`, `notes`, `quantidade_mensalidades`, `ciclo_cobranca`, `intervalo_cobranca`, `is_recurring`, `parent_transaction_id`, `installment_number`, `payment_method`, `reference_number`, `category`, `created_at`, `updated_at`, `supplier_id`) VALUES
(512, 1, NULL, 19, 1, 'receivable', 300.00, '2026-12-06', NULL, 'pending', 'sky - 3M - Parcela 15/15', '3 mensalidades com desconto', 15, 'meses', 1, 1, 498, 15, NULL, NULL, 'servico', '2025-10-07 21:23:55', '2025-10-07 21:23:55', NULL),
(515, 1, NULL, 42, 1, 'receivable', 120.00, '2025-10-10', '2025-10-09', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:44', NULL),
(516, 1, NULL, 42, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 515, 2, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(517, 1, NULL, 42, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 515, 3, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(518, 1, NULL, 42, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 515, 4, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(519, 1, NULL, 42, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 515, 5, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(520, 1, NULL, 42, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 515, 6, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(521, 1, NULL, 42, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 515, 7, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(522, 1, NULL, 42, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 515, 8, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(523, 1, NULL, 42, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 515, 9, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(524, 1, NULL, 42, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 515, 10, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(525, 1, NULL, 42, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 515, 11, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(526, 1, NULL, 42, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 515, 12, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(527, 1, NULL, 42, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 515, 13, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(528, 1, NULL, 42, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 515, 14, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(529, 1, NULL, 42, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 515, 15, NULL, NULL, 'servico', '2025-10-09 17:53:31', '2025-10-09 17:53:31', NULL),
(530, 1, NULL, 16, 1, 'receivable', 120.00, '2025-10-15', NULL, 'overdue', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-16 10:29:15', NULL),
(531, 1, NULL, 16, 1, 'receivable', 120.00, '2025-11-15', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 530, 2, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(532, 1, NULL, 16, 1, 'receivable', 120.00, '2025-12-15', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 530, 3, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(533, 1, NULL, 16, 1, 'receivable', 120.00, '2026-01-15', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 530, 4, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(534, 1, NULL, 16, 1, 'receivable', 120.00, '2026-02-15', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 530, 5, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(535, 1, NULL, 16, 1, 'receivable', 120.00, '2026-03-15', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 530, 6, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(536, 1, NULL, 16, 1, 'receivable', 120.00, '2026-04-15', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 530, 7, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(537, 1, NULL, 16, 1, 'receivable', 120.00, '2026-05-15', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 530, 8, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(538, 1, NULL, 16, 1, 'receivable', 120.00, '2026-06-15', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 530, 9, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(539, 1, NULL, 16, 1, 'receivable', 120.00, '2026-07-15', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 530, 10, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(540, 1, NULL, 16, 1, 'receivable', 120.00, '2026-08-15', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 530, 11, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(541, 1, NULL, 16, 1, 'receivable', 120.00, '2026-09-15', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 530, 12, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(542, 1, NULL, 16, 1, 'receivable', 120.00, '2026-10-15', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 530, 13, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(543, 1, NULL, 16, 1, 'receivable', 120.00, '2026-11-15', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 530, 14, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(544, 1, NULL, 16, 1, 'receivable', 120.00, '2026-12-15', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 530, 15, NULL, NULL, 'servico', '2025-10-09 18:00:25', '2025-10-09 18:00:25', NULL),
(545, 1, NULL, 20, 1, 'receivable', 120.00, '2025-10-05', '2025-10-17', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-17 17:16:53', NULL),
(546, 1, NULL, 20, 1, 'receivable', 120.00, '2025-11-05', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 545, 2, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(547, 1, NULL, 20, 1, 'receivable', 120.00, '2025-12-05', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 545, 3, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(548, 1, NULL, 20, 1, 'receivable', 120.00, '2026-01-05', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 545, 4, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(549, 1, NULL, 20, 1, 'receivable', 120.00, '2026-02-05', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 545, 5, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(550, 1, NULL, 20, 1, 'receivable', 120.00, '2026-03-05', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 545, 6, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(551, 1, NULL, 20, 1, 'receivable', 120.00, '2026-04-05', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 545, 7, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(552, 1, NULL, 20, 1, 'receivable', 120.00, '2026-05-05', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 545, 8, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(553, 1, NULL, 20, 1, 'receivable', 120.00, '2026-06-05', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 545, 9, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(554, 1, NULL, 20, 1, 'receivable', 120.00, '2026-07-05', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 545, 10, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(555, 1, NULL, 20, 1, 'receivable', 120.00, '2026-08-05', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 545, 11, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(556, 1, NULL, 20, 1, 'receivable', 120.00, '2026-09-05', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 545, 12, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(557, 1, NULL, 20, 1, 'receivable', 120.00, '2026-10-05', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 545, 13, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(558, 1, NULL, 20, 1, 'receivable', 120.00, '2026-11-05', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 545, 14, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(559, 1, NULL, 20, 1, 'receivable', 120.00, '2026-12-05', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 545, 15, NULL, NULL, 'servico', '2025-10-09 18:05:16', '2025-10-09 18:05:16', NULL),
(560, 1, NULL, 23, 1, 'receivable', 120.00, '2025-10-05', '2025-10-11', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-11 02:55:34', NULL),
(561, 1, NULL, 23, 1, 'receivable', 120.00, '2025-11-05', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 560, 2, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(562, 1, NULL, 23, 1, 'receivable', 120.00, '2025-12-05', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 560, 3, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(563, 1, NULL, 23, 1, 'receivable', 120.00, '2026-01-05', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 560, 4, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(564, 1, NULL, 23, 1, 'receivable', 120.00, '2026-02-05', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 560, 5, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(565, 1, NULL, 23, 1, 'receivable', 120.00, '2026-03-05', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 560, 6, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(566, 1, NULL, 23, 1, 'receivable', 120.00, '2026-04-05', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 560, 7, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(567, 1, NULL, 23, 1, 'receivable', 120.00, '2026-05-05', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 560, 8, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(568, 1, NULL, 23, 1, 'receivable', 120.00, '2026-06-05', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 560, 9, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(569, 1, NULL, 23, 1, 'receivable', 120.00, '2026-07-05', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 560, 10, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(570, 1, NULL, 23, 1, 'receivable', 120.00, '2026-08-05', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 560, 11, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(571, 1, NULL, 23, 1, 'receivable', 120.00, '2026-09-05', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 560, 12, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(572, 1, NULL, 23, 1, 'receivable', 120.00, '2026-10-05', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 560, 13, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(573, 1, NULL, 23, 1, 'receivable', 120.00, '2026-11-05', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 560, 14, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(574, 1, NULL, 23, 1, 'receivable', 120.00, '2026-12-05', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 560, 15, NULL, NULL, 'servico', '2025-10-09 18:12:30', '2025-10-09 18:12:30', NULL),
(575, 1, NULL, 25, 1, 'receivable', 120.00, '2025-10-07', '2025-10-09', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:18:02', NULL),
(576, 1, NULL, 25, 1, 'receivable', 120.00, '2025-11-07', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 575, 2, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(577, 1, NULL, 25, 1, 'receivable', 120.00, '2025-12-07', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 575, 3, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(578, 1, NULL, 25, 1, 'receivable', 120.00, '2026-01-07', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 575, 4, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(579, 1, NULL, 25, 1, 'receivable', 120.00, '2026-02-07', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 575, 5, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(580, 1, NULL, 25, 1, 'receivable', 120.00, '2026-03-07', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 575, 6, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(581, 1, NULL, 25, 1, 'receivable', 120.00, '2026-04-07', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 575, 7, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(582, 1, NULL, 25, 1, 'receivable', 120.00, '2026-05-07', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 575, 8, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(583, 1, NULL, 25, 1, 'receivable', 120.00, '2026-06-07', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 575, 9, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(584, 1, NULL, 25, 1, 'receivable', 120.00, '2026-07-07', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 575, 10, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(585, 1, NULL, 25, 1, 'receivable', 120.00, '2026-08-07', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 575, 11, NULL, NULL, 'servico', '2025-10-09 18:13:52', '2025-10-09 18:13:52', NULL),
(586, 1, NULL, 25, 1, 'receivable', 120.00, '2026-09-07', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 575, 12, NULL, NULL, 'servico', '2025-10-09 18:13:53', '2025-10-09 18:13:53', NULL),
(587, 1, NULL, 25, 1, 'receivable', 120.00, '2026-10-07', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 575, 13, NULL, NULL, 'servico', '2025-10-09 18:13:53', '2025-10-09 18:13:53', NULL),
(588, 1, NULL, 25, 1, 'receivable', 120.00, '2026-11-07', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 575, 14, NULL, NULL, 'servico', '2025-10-09 18:13:53', '2025-10-09 18:13:53', NULL),
(589, 1, NULL, 25, 1, 'receivable', 120.00, '2026-12-07', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 575, 15, NULL, NULL, 'servico', '2025-10-09 18:13:53', '2025-10-09 18:13:53', NULL),
(590, 1, NULL, 27, 1, 'receivable', 120.00, '2025-10-15', NULL, 'overdue', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-16 10:29:15', NULL),
(591, 1, NULL, 27, 1, 'receivable', 120.00, '2025-11-15', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 590, 2, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(592, 1, NULL, 27, 1, 'receivable', 120.00, '2025-12-15', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 590, 3, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(593, 1, NULL, 27, 1, 'receivable', 120.00, '2026-01-15', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 590, 4, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(594, 1, NULL, 27, 1, 'receivable', 120.00, '2026-02-15', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 590, 5, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(595, 1, NULL, 27, 1, 'receivable', 120.00, '2026-03-15', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 590, 6, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(596, 1, NULL, 27, 1, 'receivable', 120.00, '2026-04-15', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 590, 7, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(597, 1, NULL, 27, 1, 'receivable', 120.00, '2026-05-15', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 590, 8, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(598, 1, NULL, 27, 1, 'receivable', 120.00, '2026-06-15', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 590, 9, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(599, 1, NULL, 27, 1, 'receivable', 120.00, '2026-07-15', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 590, 10, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(600, 1, NULL, 27, 1, 'receivable', 120.00, '2026-08-15', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 590, 11, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(601, 1, NULL, 27, 1, 'receivable', 120.00, '2026-09-15', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 590, 12, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(602, 1, NULL, 27, 1, 'receivable', 120.00, '2026-10-15', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 590, 13, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(603, 1, NULL, 27, 1, 'receivable', 120.00, '2026-11-15', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 590, 14, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(604, 1, NULL, 27, 1, 'receivable', 120.00, '2026-12-15', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 590, 15, NULL, NULL, 'servico', '2025-10-09 18:16:40', '2025-10-09 18:16:40', NULL),
(605, 1, NULL, 28, 2, 'receivable', 130.00, '2025-10-22', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(606, 1, NULL, 28, 2, 'receivable', 130.00, '2025-11-22', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 605, 2, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(607, 1, NULL, 28, 2, 'receivable', 130.00, '2025-12-22', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 605, 3, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(608, 1, NULL, 28, 2, 'receivable', 130.00, '2026-01-22', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 605, 4, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(609, 1, NULL, 28, 2, 'receivable', 130.00, '2026-02-22', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 605, 5, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(610, 1, NULL, 28, 2, 'receivable', 130.00, '2026-03-22', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 605, 6, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(611, 1, NULL, 28, 2, 'receivable', 130.00, '2026-04-22', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 605, 7, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(612, 1, NULL, 28, 2, 'receivable', 130.00, '2026-05-22', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 605, 8, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(613, 1, NULL, 28, 2, 'receivable', 130.00, '2026-06-22', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 605, 9, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(614, 1, NULL, 28, 2, 'receivable', 130.00, '2026-07-22', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 605, 10, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(615, 1, NULL, 28, 2, 'receivable', 130.00, '2026-08-22', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 605, 11, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(616, 1, NULL, 28, 2, 'receivable', 130.00, '2026-09-22', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 605, 12, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(617, 1, NULL, 28, 2, 'receivable', 130.00, '2026-10-22', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 605, 13, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(618, 1, NULL, 28, 2, 'receivable', 130.00, '2026-11-22', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 605, 14, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(619, 1, NULL, 28, 2, 'receivable', 130.00, '2026-12-22', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 605, 15, NULL, NULL, 'servico', '2025-10-09 18:23:05', '2025-10-09 18:23:05', NULL),
(620, 1, NULL, 43, 1, 'receivable', 840.00, '2025-10-17', NULL, 'overdue', 'sky', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 'servico', '2025-10-09 19:01:22', '2025-10-18 07:23:00', NULL),
(621, 1, NULL, 43, 1, 'receivable', 120.00, '2025-11-17', NULL, 'pending', 'sky - Parcela 1/14', NULL, 14, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(622, 1, NULL, 43, 1, 'receivable', 120.00, '2025-12-17', NULL, 'pending', 'sky - Parcela 2/14', NULL, 14, 'meses', 1, 1, 621, 2, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(623, 1, NULL, 43, 1, 'receivable', 120.00, '2026-01-17', NULL, 'pending', 'sky - Parcela 3/14', NULL, 14, 'meses', 1, 1, 621, 3, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(624, 1, NULL, 43, 1, 'receivable', 120.00, '2026-02-17', NULL, 'pending', 'sky - Parcela 4/14', NULL, 14, 'meses', 1, 1, 621, 4, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(625, 1, NULL, 43, 1, 'receivable', 120.00, '2026-03-17', NULL, 'pending', 'sky - Parcela 5/14', NULL, 14, 'meses', 1, 1, 621, 5, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(626, 1, NULL, 43, 1, 'receivable', 120.00, '2026-04-17', NULL, 'pending', 'sky - Parcela 6/14', NULL, 14, 'meses', 1, 1, 621, 6, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(627, 1, NULL, 43, 1, 'receivable', 120.00, '2026-05-17', NULL, 'pending', 'sky - Parcela 7/14', NULL, 14, 'meses', 1, 1, 621, 7, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(628, 1, NULL, 43, 1, 'receivable', 120.00, '2026-06-17', NULL, 'pending', 'sky - Parcela 8/14', NULL, 14, 'meses', 1, 1, 621, 8, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(629, 1, NULL, 43, 1, 'receivable', 120.00, '2026-07-17', NULL, 'pending', 'sky - Parcela 9/14', NULL, 14, 'meses', 1, 1, 621, 9, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(630, 1, NULL, 43, 1, 'receivable', 120.00, '2026-08-17', NULL, 'pending', 'sky - Parcela 10/14', NULL, 14, 'meses', 1, 1, 621, 10, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(631, 1, NULL, 43, 1, 'receivable', 120.00, '2026-09-17', NULL, 'pending', 'sky - Parcela 11/14', NULL, 14, 'meses', 1, 1, 621, 11, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(632, 1, NULL, 43, 1, 'receivable', 120.00, '2026-10-17', NULL, 'pending', 'sky - Parcela 12/14', NULL, 14, 'meses', 1, 1, 621, 12, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(633, 1, NULL, 43, 1, 'receivable', 120.00, '2026-11-17', NULL, 'pending', 'sky - Parcela 13/14', NULL, 14, 'meses', 1, 1, 621, 13, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(634, 1, NULL, 43, 1, 'receivable', 120.00, '2026-12-17', NULL, 'pending', 'sky - Parcela 14/14', NULL, 14, 'meses', 1, 1, 621, 14, NULL, NULL, 'servico', '2025-10-09 19:02:06', '2025-10-09 19:02:06', NULL),
(635, 1, NULL, 44, 1, 'receivable', 120.00, '2025-10-10', NULL, 'overdue', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-11 02:08:28', NULL),
(636, 1, NULL, 44, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 635, 2, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(637, 1, NULL, 44, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 635, 3, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(638, 1, NULL, 44, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 635, 4, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(639, 1, NULL, 44, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 635, 5, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(640, 1, NULL, 44, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 635, 6, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(641, 1, NULL, 44, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 635, 7, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(642, 1, NULL, 44, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 635, 8, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(643, 1, NULL, 44, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 635, 9, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(644, 1, NULL, 44, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 635, 10, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(645, 1, NULL, 44, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 635, 11, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(646, 1, NULL, 44, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 635, 12, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(647, 1, NULL, 44, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 635, 13, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(648, 1, NULL, 44, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 635, 14, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(649, 1, NULL, 44, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 635, 15, NULL, NULL, 'servico', '2025-10-10 09:41:39', '2025-10-10 09:41:39', NULL),
(650, 1, NULL, 45, 1, 'receivable', 120.00, '2025-10-20', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-10 10:33:32', '2025-10-17 00:56:19', NULL),
(651, 1, NULL, 45, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 650, 2, NULL, NULL, 'servico', '2025-10-10 10:33:32', '2025-10-10 10:33:32', NULL),
(652, 1, NULL, 45, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 650, 3, NULL, NULL, 'servico', '2025-10-10 10:33:32', '2025-10-10 10:33:32', NULL),
(653, 1, NULL, 45, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 650, 4, NULL, NULL, 'servico', '2025-10-10 10:33:32', '2025-10-10 10:33:32', NULL),
(654, 1, NULL, 45, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 650, 5, NULL, NULL, 'servico', '2025-10-10 10:33:32', '2025-10-10 10:33:32', NULL),
(655, 1, NULL, 45, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 650, 6, NULL, NULL, 'servico', '2025-10-10 10:33:32', '2025-10-10 10:33:32', NULL),
(656, 1, NULL, 45, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 650, 7, NULL, NULL, 'servico', '2025-10-10 10:33:32', '2025-10-10 10:33:32', NULL),
(657, 1, NULL, 45, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 650, 8, NULL, NULL, 'servico', '2025-10-10 10:33:33', '2025-10-10 10:33:33', NULL),
(658, 1, NULL, 45, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 650, 9, NULL, NULL, 'servico', '2025-10-10 10:33:33', '2025-10-10 10:33:33', NULL),
(659, 1, NULL, 45, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 650, 10, NULL, NULL, 'servico', '2025-10-10 10:33:33', '2025-10-10 10:33:33', NULL),
(660, 1, NULL, 45, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 650, 11, NULL, NULL, 'servico', '2025-10-10 10:33:33', '2025-10-10 10:33:33', NULL),
(661, 1, NULL, 45, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 650, 12, NULL, NULL, 'servico', '2025-10-10 10:33:33', '2025-10-10 10:33:33', NULL),
(662, 1, NULL, 45, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 650, 13, NULL, NULL, 'servico', '2025-10-10 10:33:33', '2025-10-10 10:33:33', NULL),
(663, 1, NULL, 45, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 650, 14, NULL, NULL, 'servico', '2025-10-10 10:33:33', '2025-10-10 10:33:33', NULL),
(664, 1, NULL, 45, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 650, 15, NULL, NULL, 'servico', '2025-10-10 10:33:33', '2025-10-10 10:33:33', NULL),
(680, 1, NULL, 47, 1, 'receivable', 210.00, '2025-09-12', NULL, 'overdue', 'mensalidadade atrasada', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 'servico', '2025-10-10 11:24:03', '2025-10-10 11:24:03', NULL),
(681, 1, NULL, 47, 1, 'receivable', 120.00, '2025-10-12', NULL, 'overdue', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-13 00:28:54', NULL),
(682, 1, NULL, 47, 1, 'receivable', 120.00, '2025-11-12', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 681, 2, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(683, 1, NULL, 47, 1, 'receivable', 120.00, '2025-12-12', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 681, 3, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(684, 1, NULL, 47, 1, 'receivable', 120.00, '2026-01-12', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 681, 4, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(685, 1, NULL, 47, 1, 'receivable', 120.00, '2026-02-12', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 681, 5, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(686, 1, NULL, 47, 1, 'receivable', 120.00, '2026-03-12', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 681, 6, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(687, 1, NULL, 47, 1, 'receivable', 120.00, '2026-04-12', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 681, 7, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(688, 1, NULL, 47, 1, 'receivable', 120.00, '2026-05-12', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 681, 8, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(689, 1, NULL, 47, 1, 'receivable', 120.00, '2026-06-12', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 681, 9, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(690, 1, NULL, 47, 1, 'receivable', 120.00, '2026-07-12', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 681, 10, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(691, 1, NULL, 47, 1, 'receivable', 120.00, '2026-08-12', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 681, 11, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(692, 1, NULL, 47, 1, 'receivable', 120.00, '2026-09-12', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 681, 12, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(693, 1, NULL, 47, 1, 'receivable', 120.00, '2026-10-12', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 681, 13, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(694, 1, NULL, 47, 1, 'receivable', 120.00, '2026-11-12', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 681, 14, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(695, 1, NULL, 47, 1, 'receivable', 120.00, '2026-12-12', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 681, 15, NULL, NULL, 'servico', '2025-10-10 11:24:38', '2025-10-10 11:24:38', NULL),
(696, 1, NULL, 48, 1, 'receivable', 120.00, '2025-10-10', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-17 00:19:18', NULL),
(697, 1, NULL, 48, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 696, 2, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(698, 1, NULL, 48, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 696, 3, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(699, 1, NULL, 48, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 696, 4, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(700, 1, NULL, 48, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 696, 5, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(701, 1, NULL, 48, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 696, 6, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(702, 1, NULL, 48, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 696, 7, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(703, 1, NULL, 48, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 696, 8, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(704, 1, NULL, 48, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 696, 9, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(705, 1, NULL, 48, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 696, 10, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(706, 1, NULL, 48, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 696, 11, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(707, 1, NULL, 48, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 696, 12, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(708, 1, NULL, 48, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 696, 13, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(709, 1, NULL, 48, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 696, 14, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(710, 1, NULL, 48, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 696, 15, NULL, NULL, 'servico', '2025-10-10 11:31:12', '2025-10-10 11:31:12', NULL),
(711, 1, NULL, 49, 1, 'receivable', 120.00, '2025-10-10', '2025-10-11', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-11 02:55:48', NULL),
(712, 1, NULL, 49, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 711, 2, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(713, 1, NULL, 49, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 711, 3, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(714, 1, NULL, 49, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 711, 4, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(715, 1, NULL, 49, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 711, 5, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(716, 1, NULL, 49, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 711, 6, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(717, 1, NULL, 49, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 711, 7, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(718, 1, NULL, 49, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 711, 8, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(719, 1, NULL, 49, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 711, 9, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(720, 1, NULL, 49, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 711, 10, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(721, 1, NULL, 49, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 711, 11, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(722, 1, NULL, 49, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 711, 12, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(723, 1, NULL, 49, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 711, 13, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(724, 1, NULL, 49, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 711, 14, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(725, 1, NULL, 49, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 711, 15, NULL, NULL, 'servico', '2025-10-10 11:35:21', '2025-10-10 11:35:21', NULL),
(726, 1, NULL, 46, 2, 'receivable', 130.00, '2025-10-20', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-10 12:17:23', '2025-10-10 12:17:24', NULL),
(727, 1, NULL, 46, 2, 'receivable', 130.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 726, 2, NULL, NULL, 'servico', '2025-10-10 12:17:23', '2025-10-10 12:17:23', NULL),
(728, 1, NULL, 46, 2, 'receivable', 130.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 726, 3, NULL, NULL, 'servico', '2025-10-10 12:17:23', '2025-10-10 12:17:23', NULL),
(729, 1, NULL, 46, 2, 'receivable', 130.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 726, 4, NULL, NULL, 'servico', '2025-10-10 12:17:23', '2025-10-10 12:17:23', NULL),
(730, 1, NULL, 46, 2, 'receivable', 130.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 726, 5, NULL, NULL, 'servico', '2025-10-10 12:17:23', '2025-10-10 12:17:23', NULL),
(731, 1, NULL, 46, 2, 'receivable', 130.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 726, 6, NULL, NULL, 'servico', '2025-10-10 12:17:23', '2025-10-10 12:17:23', NULL),
(732, 1, NULL, 46, 2, 'receivable', 130.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 726, 7, NULL, NULL, 'servico', '2025-10-10 12:17:24', '2025-10-10 12:17:24', NULL),
(733, 1, NULL, 46, 2, 'receivable', 130.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 726, 8, NULL, NULL, 'servico', '2025-10-10 12:17:24', '2025-10-10 12:17:24', NULL),
(734, 1, NULL, 46, 2, 'receivable', 130.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 726, 9, NULL, NULL, 'servico', '2025-10-10 12:17:24', '2025-10-10 12:17:24', NULL),
(735, 1, NULL, 46, 2, 'receivable', 130.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 726, 10, NULL, NULL, 'servico', '2025-10-10 12:17:24', '2025-10-10 12:17:24', NULL),
(736, 1, NULL, 46, 2, 'receivable', 130.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 726, 11, NULL, NULL, 'servico', '2025-10-10 12:17:24', '2025-10-10 12:17:24', NULL),
(737, 1, NULL, 46, 2, 'receivable', 130.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 726, 12, NULL, NULL, 'servico', '2025-10-10 12:17:24', '2025-10-10 12:17:24', NULL),
(738, 1, NULL, 46, 2, 'receivable', 130.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 726, 13, NULL, NULL, 'servico', '2025-10-10 12:17:24', '2025-10-10 12:17:24', NULL),
(739, 1, NULL, 46, 2, 'receivable', 130.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 726, 14, NULL, NULL, 'servico', '2025-10-10 12:17:24', '2025-10-10 12:17:24', NULL),
(740, 1, NULL, 46, 2, 'receivable', 130.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 726, 15, NULL, NULL, 'servico', '2025-10-10 12:17:24', '2025-10-10 12:17:24', NULL),
(741, 1, NULL, 50, 1, 'receivable', 110.00, '2025-10-10', '2025-10-11', 'paid', 'Sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:57:18', NULL),
(742, 1, NULL, 50, 1, 'receivable', 110.00, '2025-11-10', '2025-10-12', 'paid', 'Sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 741, 2, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-12 00:08:45', NULL),
(743, 1, NULL, 50, 1, 'receivable', 110.00, '2025-12-10', NULL, 'pending', 'Sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 741, 3, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(744, 1, NULL, 50, 1, 'receivable', 110.00, '2026-01-10', NULL, 'pending', 'Sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 741, 4, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(745, 1, NULL, 50, 1, 'receivable', 110.00, '2026-02-10', NULL, 'pending', 'Sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 741, 5, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(746, 1, NULL, 50, 1, 'receivable', 110.00, '2026-03-10', NULL, 'pending', 'Sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 741, 6, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(747, 1, NULL, 50, 1, 'receivable', 110.00, '2026-04-10', NULL, 'pending', 'Sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 741, 7, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(748, 1, NULL, 50, 1, 'receivable', 110.00, '2026-05-10', NULL, 'pending', 'Sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 741, 8, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(749, 1, NULL, 50, 1, 'receivable', 110.00, '2026-06-10', NULL, 'pending', 'Sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 741, 9, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(750, 1, NULL, 50, 1, 'receivable', 110.00, '2026-07-10', NULL, 'pending', 'Sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 741, 10, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(751, 1, NULL, 50, 1, 'receivable', 110.00, '2026-08-10', NULL, 'pending', 'Sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 741, 11, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(752, 1, NULL, 50, 1, 'receivable', 110.00, '2026-09-10', NULL, 'pending', 'Sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 741, 12, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(753, 1, NULL, 50, 1, 'receivable', 110.00, '2026-10-10', NULL, 'pending', 'Sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 741, 13, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(754, 1, NULL, 50, 1, 'receivable', 110.00, '2026-11-10', NULL, 'pending', 'Sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 741, 14, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(755, 1, NULL, 50, 1, 'receivable', 110.00, '2026-12-10', NULL, 'pending', 'Sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 741, 15, NULL, NULL, 'servico', '2025-10-11 08:54:41', '2025-10-11 08:54:41', NULL),
(756, 1, NULL, 51, 1, 'receivable', 120.00, '2025-10-10', '2025-10-12', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:53', NULL),
(757, 1, NULL, 51, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 756, 2, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(758, 1, NULL, 51, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 756, 3, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(759, 1, NULL, 51, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 756, 4, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(760, 1, NULL, 51, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 756, 5, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(761, 1, NULL, 51, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 756, 6, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(762, 1, NULL, 51, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 756, 7, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(763, 1, NULL, 51, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 756, 8, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(764, 1, NULL, 51, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 756, 9, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(765, 1, NULL, 51, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 756, 10, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(766, 1, NULL, 51, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 756, 11, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(767, 1, NULL, 51, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 756, 12, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(768, 1, NULL, 51, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 756, 13, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(769, 1, NULL, 51, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 756, 14, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL);
INSERT INTO `financial_transactions` (`id`, `team_id`, `sale_id`, `customer_id`, `product_id`, `type`, `amount`, `due_date`, `paid_at`, `status`, `description`, `notes`, `quantidade_mensalidades`, `ciclo_cobranca`, `intervalo_cobranca`, `is_recurring`, `parent_transaction_id`, `installment_number`, `payment_method`, `reference_number`, `category`, `created_at`, `updated_at`, `supplier_id`) VALUES
(770, 1, NULL, 51, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 756, 15, NULL, NULL, 'servico', '2025-10-12 18:35:34', '2025-10-12 18:35:34', NULL),
(771, 1, NULL, 52, 1, 'receivable', 120.00, '2025-10-10', '2025-10-12', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:55:00', NULL),
(772, 1, NULL, 52, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 771, 2, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(773, 1, NULL, 52, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 771, 3, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(774, 1, NULL, 52, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 771, 4, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(775, 1, NULL, 52, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 771, 5, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(776, 1, NULL, 52, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 771, 6, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(777, 1, NULL, 52, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 771, 7, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(778, 1, NULL, 52, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 771, 8, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(779, 1, NULL, 52, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 771, 9, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(780, 1, NULL, 52, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 771, 10, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(781, 1, NULL, 52, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 771, 11, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(782, 1, NULL, 52, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 771, 12, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(783, 1, NULL, 52, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 771, 13, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(784, 1, NULL, 52, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 771, 14, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(785, 1, NULL, 52, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 771, 15, NULL, NULL, 'servico', '2025-10-12 18:54:09', '2025-10-12 18:54:09', NULL),
(786, 1, NULL, 53, 1, 'receivable', 240.00, '2025-10-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 1/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(787, 1, NULL, 53, 1, 'receivable', 240.00, '2025-11-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 2/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 2, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(788, 1, NULL, 53, 1, 'receivable', 240.00, '2025-12-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 3/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 3, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(789, 1, NULL, 53, 1, 'receivable', 240.00, '2026-01-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 4/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 4, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(790, 1, NULL, 53, 1, 'receivable', 240.00, '2026-02-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 5/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 5, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(791, 1, NULL, 53, 1, 'receivable', 240.00, '2026-03-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 6/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 6, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(792, 1, NULL, 53, 1, 'receivable', 240.00, '2026-04-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 7/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 7, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(793, 1, NULL, 53, 1, 'receivable', 240.00, '2026-05-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 8/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 8, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(794, 1, NULL, 53, 1, 'receivable', 240.00, '2026-06-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 9/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 9, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(795, 1, NULL, 53, 1, 'receivable', 240.00, '2026-07-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 10/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 10, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(796, 1, NULL, 53, 1, 'receivable', 240.00, '2026-08-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 11/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 11, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(797, 1, NULL, 53, 1, 'receivable', 240.00, '2026-09-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 12/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 12, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(798, 1, NULL, 53, 1, 'receivable', 240.00, '2026-10-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 13/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 13, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(799, 1, NULL, 53, 1, 'receivable', 240.00, '2026-11-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 14/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 14, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(800, 1, NULL, 53, 1, 'receivable', 240.00, '2026-12-20', NULL, 'pending', 'sky/ dele + mãe - Parcela 15/15', 'A mensalidade da mãe é todo dia 5', 15, 'meses', 1, 1, 786, 15, NULL, NULL, 'servico', '2025-10-12 19:05:57', '2025-10-12 19:05:57', NULL),
(801, 1, NULL, 54, 1, 'receivable', 120.00, '2025-10-20', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(802, 1, NULL, 54, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 801, 2, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(803, 1, NULL, 54, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 801, 3, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(804, 1, NULL, 54, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 801, 4, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(805, 1, NULL, 54, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 801, 5, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(806, 1, NULL, 54, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 801, 6, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(807, 1, NULL, 54, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 801, 7, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(808, 1, NULL, 54, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 801, 8, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(809, 1, NULL, 54, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 801, 9, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(810, 1, NULL, 54, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 801, 10, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(811, 1, NULL, 54, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 801, 11, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(812, 1, NULL, 54, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 801, 12, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(813, 1, NULL, 54, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 801, 13, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(814, 1, NULL, 54, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 801, 14, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(815, 1, NULL, 54, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 801, 15, NULL, NULL, 'servico', '2025-10-12 19:14:12', '2025-10-12 19:14:12', NULL),
(816, 1, NULL, 55, 1, 'receivable', 240.00, '2025-10-20', NULL, 'pending', 'sky - 2Men - Parcela 1/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(817, 1, NULL, 55, 1, 'receivable', 240.00, '2025-11-20', NULL, 'pending', 'sky - 2Men - Parcela 2/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 2, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(818, 1, NULL, 55, 1, 'receivable', 240.00, '2025-12-20', NULL, 'pending', 'sky - 2Men - Parcela 3/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 3, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(819, 1, NULL, 55, 1, 'receivable', 240.00, '2026-01-20', NULL, 'pending', 'sky - 2Men - Parcela 4/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 4, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(820, 1, NULL, 55, 1, 'receivable', 240.00, '2026-02-20', NULL, 'pending', 'sky - 2Men - Parcela 5/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 5, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(821, 1, NULL, 55, 1, 'receivable', 240.00, '2026-03-20', NULL, 'pending', 'sky - 2Men - Parcela 6/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 6, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(822, 1, NULL, 55, 1, 'receivable', 240.00, '2026-04-20', NULL, 'pending', 'sky - 2Men - Parcela 7/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 7, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(823, 1, NULL, 55, 1, 'receivable', 240.00, '2026-05-20', NULL, 'pending', 'sky - 2Men - Parcela 8/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 8, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(824, 1, NULL, 55, 1, 'receivable', 240.00, '2026-06-20', NULL, 'pending', 'sky - 2Men - Parcela 9/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 9, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(825, 1, NULL, 55, 1, 'receivable', 240.00, '2026-07-20', NULL, 'pending', 'sky - 2Men - Parcela 10/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 10, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(826, 1, NULL, 55, 1, 'receivable', 240.00, '2026-08-20', NULL, 'pending', 'sky - 2Men - Parcela 11/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 11, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(827, 1, NULL, 55, 1, 'receivable', 240.00, '2026-09-20', NULL, 'pending', 'sky - 2Men - Parcela 12/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 12, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(828, 1, NULL, 55, 1, 'receivable', 240.00, '2026-10-20', NULL, 'pending', 'sky - 2Men - Parcela 13/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 13, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(829, 1, NULL, 55, 1, 'receivable', 240.00, '2026-11-20', NULL, 'pending', 'sky - 2Men - Parcela 14/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 14, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(830, 1, NULL, 55, 1, 'receivable', 240.00, '2026-12-20', NULL, 'pending', 'sky - 2Men - Parcela 15/15', 'mensalidade dele e da sogra', 15, 'meses', 1, 1, 816, 15, NULL, NULL, 'servico', '2025-10-12 19:22:49', '2025-10-12 19:22:49', NULL),
(831, 1, NULL, 56, 1, 'receivable', 120.00, '2025-10-20', '2025-10-17', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-17 17:23:48', NULL),
(832, 1, NULL, 56, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 831, 2, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(833, 1, NULL, 56, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 831, 3, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(834, 1, NULL, 56, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 831, 4, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(835, 1, NULL, 56, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 831, 5, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(836, 1, NULL, 56, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 831, 6, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(837, 1, NULL, 56, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 831, 7, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(838, 1, NULL, 56, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 831, 8, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(839, 1, NULL, 56, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 831, 9, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(840, 1, NULL, 56, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 831, 10, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(841, 1, NULL, 56, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 831, 11, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(842, 1, NULL, 56, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 831, 12, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(843, 1, NULL, 56, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 831, 13, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(844, 1, NULL, 56, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 831, 14, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(845, 1, NULL, 56, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 831, 15, NULL, NULL, 'servico', '2025-10-12 20:36:12', '2025-10-12 20:36:12', NULL),
(846, 1, NULL, 57, 1, 'receivable', 100.00, '2025-10-20', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(847, 1, NULL, 57, 1, 'receivable', 100.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 846, 2, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(848, 1, NULL, 57, 1, 'receivable', 100.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 846, 3, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(849, 1, NULL, 57, 1, 'receivable', 100.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 846, 4, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(850, 1, NULL, 57, 1, 'receivable', 100.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 846, 5, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(851, 1, NULL, 57, 1, 'receivable', 100.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 846, 6, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(852, 1, NULL, 57, 1, 'receivable', 100.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 846, 7, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(853, 1, NULL, 57, 1, 'receivable', 100.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 846, 8, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(854, 1, NULL, 57, 1, 'receivable', 100.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 846, 9, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(855, 1, NULL, 57, 1, 'receivable', 100.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 846, 10, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(856, 1, NULL, 57, 1, 'receivable', 100.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 846, 11, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(857, 1, NULL, 57, 1, 'receivable', 100.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 846, 12, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(858, 1, NULL, 57, 1, 'receivable', 100.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 846, 13, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(859, 1, NULL, 57, 1, 'receivable', 100.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 846, 14, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(860, 1, NULL, 57, 1, 'receivable', 100.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 846, 15, NULL, NULL, 'servico', '2025-10-12 20:43:58', '2025-10-12 20:43:58', NULL),
(861, 1, NULL, 58, 1, 'receivable', 120.00, '2025-10-15', '2025-10-18', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-18 17:06:44', NULL),
(862, 1, NULL, 58, 1, 'receivable', 120.00, '2025-11-15', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 861, 2, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(863, 1, NULL, 58, 1, 'receivable', 120.00, '2025-12-15', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 861, 3, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(864, 1, NULL, 58, 1, 'receivable', 120.00, '2026-01-15', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 861, 4, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(865, 1, NULL, 58, 1, 'receivable', 120.00, '2026-02-15', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 861, 5, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(866, 1, NULL, 58, 1, 'receivable', 120.00, '2026-03-15', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 861, 6, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(867, 1, NULL, 58, 1, 'receivable', 120.00, '2026-04-15', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 861, 7, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(868, 1, NULL, 58, 1, 'receivable', 120.00, '2026-05-15', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 861, 8, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(869, 1, NULL, 58, 1, 'receivable', 120.00, '2026-06-15', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 861, 9, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(870, 1, NULL, 58, 1, 'receivable', 120.00, '2026-07-15', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 861, 10, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(871, 1, NULL, 58, 1, 'receivable', 120.00, '2026-08-15', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 861, 11, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(872, 1, NULL, 58, 1, 'receivable', 120.00, '2026-09-15', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 861, 12, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(873, 1, NULL, 58, 1, 'receivable', 120.00, '2026-10-15', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 861, 13, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(874, 1, NULL, 58, 1, 'receivable', 120.00, '2026-11-15', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 861, 14, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(875, 1, NULL, 58, 1, 'receivable', 120.00, '2026-12-15', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 861, 15, NULL, NULL, 'servico', '2025-10-12 20:48:19', '2025-10-12 20:48:19', NULL),
(876, 1, NULL, 59, 1, 'receivable', 120.00, '2025-10-10', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-17 00:19:26', NULL),
(877, 1, NULL, 59, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 876, 2, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(878, 1, NULL, 59, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 876, 3, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(879, 1, NULL, 59, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 876, 4, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(880, 1, NULL, 59, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 876, 5, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(881, 1, NULL, 59, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 876, 6, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(882, 1, NULL, 59, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 876, 7, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(883, 1, NULL, 59, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 876, 8, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(884, 1, NULL, 59, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 876, 9, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(885, 1, NULL, 59, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 876, 10, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(886, 1, NULL, 59, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 876, 11, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(887, 1, NULL, 59, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 876, 12, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(888, 1, NULL, 59, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 876, 13, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(889, 1, NULL, 59, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 876, 14, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(890, 1, NULL, 59, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 876, 15, NULL, NULL, 'servico', '2025-10-12 21:05:58', '2025-10-12 21:05:58', NULL),
(891, 1, NULL, 60, 1, 'receivable', 120.00, '2025-10-10', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-17 00:19:29', NULL),
(892, 1, NULL, 60, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 891, 2, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(893, 1, NULL, 60, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 891, 3, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(894, 1, NULL, 60, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 891, 4, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(895, 1, NULL, 60, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 891, 5, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(896, 1, NULL, 60, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 891, 6, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(897, 1, NULL, 60, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 891, 7, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(898, 1, NULL, 60, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 891, 8, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(899, 1, NULL, 60, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 891, 9, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(900, 1, NULL, 60, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 891, 10, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(901, 1, NULL, 60, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 891, 11, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(902, 1, NULL, 60, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 891, 12, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(903, 1, NULL, 60, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 891, 13, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(904, 1, NULL, 60, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 891, 14, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(905, 1, NULL, 60, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 891, 15, NULL, NULL, 'servico', '2025-10-12 21:16:48', '2025-10-12 21:16:48', NULL),
(906, 1, NULL, 61, 1, 'receivable', 100.00, '2025-10-20', '2025-10-18', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-18 17:00:52', NULL),
(907, 1, NULL, 61, 1, 'receivable', 100.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 906, 2, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(908, 1, NULL, 61, 1, 'receivable', 100.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 906, 3, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(909, 1, NULL, 61, 1, 'receivable', 100.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 906, 4, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(910, 1, NULL, 61, 1, 'receivable', 100.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 906, 5, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(911, 1, NULL, 61, 1, 'receivable', 100.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 906, 6, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(912, 1, NULL, 61, 1, 'receivable', 100.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 906, 7, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(913, 1, NULL, 61, 1, 'receivable', 100.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 906, 8, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(914, 1, NULL, 61, 1, 'receivable', 100.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 906, 9, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(915, 1, NULL, 61, 1, 'receivable', 100.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 906, 10, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(916, 1, NULL, 61, 1, 'receivable', 100.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 906, 11, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(917, 1, NULL, 61, 1, 'receivable', 100.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 906, 12, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(918, 1, NULL, 61, 1, 'receivable', 100.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 906, 13, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(919, 1, NULL, 61, 1, 'receivable', 100.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 906, 14, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(920, 1, NULL, 61, 1, 'receivable', 100.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 906, 15, NULL, NULL, 'servico', '2025-10-12 21:24:03', '2025-10-12 21:24:03', NULL),
(921, 1, NULL, 62, 2, 'receivable', 130.00, '2025-10-10', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-17 00:19:34', NULL),
(922, 1, NULL, 62, 2, 'receivable', 130.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 921, 2, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(923, 1, NULL, 62, 2, 'receivable', 130.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 921, 3, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(924, 1, NULL, 62, 2, 'receivable', 130.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 921, 4, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(925, 1, NULL, 62, 2, 'receivable', 130.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 921, 5, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(926, 1, NULL, 62, 2, 'receivable', 130.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 921, 6, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(927, 1, NULL, 62, 2, 'receivable', 130.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 921, 7, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(928, 1, NULL, 62, 2, 'receivable', 130.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 921, 8, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(929, 1, NULL, 62, 2, 'receivable', 130.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 921, 9, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(930, 1, NULL, 62, 2, 'receivable', 130.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 921, 10, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(931, 1, NULL, 62, 2, 'receivable', 130.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 921, 11, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(932, 1, NULL, 62, 2, 'receivable', 130.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 921, 12, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(933, 1, NULL, 62, 2, 'receivable', 130.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 921, 13, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(934, 1, NULL, 62, 2, 'receivable', 130.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 921, 14, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(935, 1, NULL, 62, 2, 'receivable', 130.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 921, 15, NULL, NULL, 'servico', '2025-10-12 21:33:21', '2025-10-12 21:33:21', NULL),
(936, 1, NULL, 63, 1, 'receivable', 120.00, '2025-10-10', '2025-10-12', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:33', NULL),
(937, 1, NULL, 63, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 936, 2, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(938, 1, NULL, 63, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 936, 3, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(939, 1, NULL, 63, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 936, 4, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(940, 1, NULL, 63, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 936, 5, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(941, 1, NULL, 63, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 936, 6, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(942, 1, NULL, 63, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 936, 7, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(943, 1, NULL, 63, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 936, 8, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(944, 1, NULL, 63, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 936, 9, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(945, 1, NULL, 63, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 936, 10, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(946, 1, NULL, 63, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 936, 11, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(947, 1, NULL, 63, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 936, 12, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(948, 1, NULL, 63, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 936, 13, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(949, 1, NULL, 63, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 936, 14, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(950, 1, NULL, 63, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 936, 15, NULL, NULL, 'servico', '2025-10-12 21:43:14', '2025-10-12 21:43:14', NULL),
(951, 1, NULL, 64, 1, 'receivable', 120.00, '2025-10-10', '2025-10-12', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:40', NULL),
(952, 1, NULL, 64, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 951, 2, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(953, 1, NULL, 64, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 951, 3, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(954, 1, NULL, 64, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 951, 4, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(955, 1, NULL, 64, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 951, 5, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(956, 1, NULL, 64, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 951, 6, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(957, 1, NULL, 64, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 951, 7, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(958, 1, NULL, 64, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 951, 8, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(959, 1, NULL, 64, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 951, 9, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(960, 1, NULL, 64, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 951, 10, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(961, 1, NULL, 64, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 951, 11, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(962, 1, NULL, 64, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 951, 12, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(963, 1, NULL, 64, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 951, 13, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(964, 1, NULL, 64, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 951, 14, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(965, 1, NULL, 64, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 951, 15, NULL, NULL, 'servico', '2025-10-12 22:26:26', '2025-10-12 22:26:26', NULL),
(966, 1, NULL, 65, 1, 'receivable', 120.00, '2025-10-30', '2025-10-12', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:32:09', NULL),
(967, 1, NULL, 65, 1, 'receivable', 120.00, '2025-11-30', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 966, 2, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(968, 1, NULL, 65, 1, 'receivable', 120.00, '2025-12-30', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 966, 3, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(969, 1, NULL, 65, 1, 'receivable', 120.00, '2026-01-30', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 966, 4, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(970, 1, NULL, 65, 1, 'receivable', 120.00, '2026-03-30', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 966, 5, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(971, 1, NULL, 65, 1, 'receivable', 120.00, '2026-03-30', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 966, 6, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(972, 1, NULL, 65, 1, 'receivable', 120.00, '2026-04-30', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 966, 7, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(973, 1, NULL, 65, 1, 'receivable', 120.00, '2026-05-30', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 966, 8, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(974, 1, NULL, 65, 1, 'receivable', 120.00, '2026-06-30', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 966, 9, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(975, 1, NULL, 65, 1, 'receivable', 120.00, '2026-07-30', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 966, 10, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(976, 1, NULL, 65, 1, 'receivable', 120.00, '2026-08-30', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 966, 11, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(977, 1, NULL, 65, 1, 'receivable', 120.00, '2026-09-30', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 966, 12, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(978, 1, NULL, 65, 1, 'receivable', 120.00, '2026-10-30', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 966, 13, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(979, 1, NULL, 65, 1, 'receivable', 120.00, '2026-11-30', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 966, 14, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(980, 1, NULL, 65, 1, 'receivable', 120.00, '2026-12-30', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 966, 15, NULL, NULL, 'servico', '2025-10-12 22:31:41', '2025-10-12 22:31:41', NULL),
(981, 1, NULL, 66, 1, 'receivable', 120.00, '2025-10-20', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(982, 1, NULL, 66, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 981, 2, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(983, 1, NULL, 66, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 981, 3, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(984, 1, NULL, 66, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 981, 4, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(985, 1, NULL, 66, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 981, 5, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(986, 1, NULL, 66, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 981, 6, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(987, 1, NULL, 66, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 981, 7, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(988, 1, NULL, 66, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 981, 8, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(989, 1, NULL, 66, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 981, 9, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(990, 1, NULL, 66, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 981, 10, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(991, 1, NULL, 66, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 981, 11, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(992, 1, NULL, 66, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 981, 12, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(993, 1, NULL, 66, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 981, 13, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(994, 1, NULL, 66, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 981, 14, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(995, 1, NULL, 66, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 981, 15, NULL, NULL, 'servico', '2025-10-12 22:38:51', '2025-10-12 22:38:51', NULL),
(996, 1, NULL, 67, 1, 'receivable', 120.00, '2025-10-20', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(997, 1, NULL, 67, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 996, 2, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(998, 1, NULL, 67, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 996, 3, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(999, 1, NULL, 67, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 996, 4, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1000, 1, NULL, 67, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 996, 5, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1001, 1, NULL, 67, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 996, 6, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1002, 1, NULL, 67, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 996, 7, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1003, 1, NULL, 67, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 996, 8, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1004, 1, NULL, 67, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 996, 9, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1005, 1, NULL, 67, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 996, 10, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL);
INSERT INTO `financial_transactions` (`id`, `team_id`, `sale_id`, `customer_id`, `product_id`, `type`, `amount`, `due_date`, `paid_at`, `status`, `description`, `notes`, `quantidade_mensalidades`, `ciclo_cobranca`, `intervalo_cobranca`, `is_recurring`, `parent_transaction_id`, `installment_number`, `payment_method`, `reference_number`, `category`, `created_at`, `updated_at`, `supplier_id`) VALUES
(1006, 1, NULL, 67, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 996, 11, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1007, 1, NULL, 67, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 996, 12, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1008, 1, NULL, 67, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 996, 13, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1009, 1, NULL, 67, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 996, 14, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1010, 1, NULL, 67, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 996, 15, NULL, NULL, 'servico', '2025-10-12 22:42:18', '2025-10-12 22:42:18', NULL),
(1011, 1, NULL, 68, 1, 'receivable', 120.00, '2025-10-12', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-17 00:19:56', NULL),
(1012, 1, NULL, 68, 1, 'receivable', 120.00, '2025-11-12', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1011, 2, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1013, 1, NULL, 68, 1, 'receivable', 120.00, '2025-12-12', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1011, 3, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1014, 1, NULL, 68, 1, 'receivable', 120.00, '2026-01-12', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1011, 4, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1015, 1, NULL, 68, 1, 'receivable', 120.00, '2026-02-12', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1011, 5, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1016, 1, NULL, 68, 1, 'receivable', 120.00, '2026-03-12', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1011, 6, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1017, 1, NULL, 68, 1, 'receivable', 120.00, '2026-04-12', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1011, 7, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1018, 1, NULL, 68, 1, 'receivable', 120.00, '2026-05-12', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1011, 8, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1019, 1, NULL, 68, 1, 'receivable', 120.00, '2026-06-12', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1011, 9, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1020, 1, NULL, 68, 1, 'receivable', 120.00, '2026-07-12', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1011, 10, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1021, 1, NULL, 68, 1, 'receivable', 120.00, '2026-08-12', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1011, 11, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1022, 1, NULL, 68, 1, 'receivable', 120.00, '2026-09-12', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1011, 12, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1023, 1, NULL, 68, 1, 'receivable', 120.00, '2026-10-12', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1011, 13, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1024, 1, NULL, 68, 1, 'receivable', 120.00, '2026-11-12', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1011, 14, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1025, 1, NULL, 68, 1, 'receivable', 120.00, '2026-12-12', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1011, 15, NULL, NULL, 'servico', '2025-10-12 22:45:09', '2025-10-12 22:45:09', NULL),
(1041, 1, NULL, 70, 1, 'receivable', 120.00, '2025-10-17', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-17 00:18:57', NULL),
(1042, 1, NULL, 70, 1, 'receivable', 120.00, '2025-11-17', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1041, 2, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1043, 1, NULL, 70, 1, 'receivable', 120.00, '2025-12-17', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1041, 3, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1044, 1, NULL, 70, 1, 'receivable', 120.00, '2026-01-17', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1041, 4, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1045, 1, NULL, 70, 1, 'receivable', 120.00, '2026-02-17', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1041, 5, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1046, 1, NULL, 70, 1, 'receivable', 120.00, '2026-03-17', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1041, 6, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1047, 1, NULL, 70, 1, 'receivable', 120.00, '2026-04-17', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1041, 7, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1048, 1, NULL, 70, 1, 'receivable', 120.00, '2026-05-17', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1041, 8, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1049, 1, NULL, 70, 1, 'receivable', 120.00, '2026-06-17', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1041, 9, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1050, 1, NULL, 70, 1, 'receivable', 120.00, '2026-07-17', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1041, 10, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1051, 1, NULL, 70, 1, 'receivable', 120.00, '2026-08-17', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1041, 11, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1052, 1, NULL, 70, 1, 'receivable', 120.00, '2026-09-17', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1041, 12, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1053, 1, NULL, 70, 1, 'receivable', 120.00, '2026-10-17', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1041, 13, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1054, 1, NULL, 70, 1, 'receivable', 120.00, '2026-11-17', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1041, 14, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1055, 1, NULL, 70, 1, 'receivable', 120.00, '2026-12-17', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1041, 15, NULL, NULL, 'servico', '2025-10-12 22:56:31', '2025-10-12 22:56:31', NULL),
(1056, 1, NULL, 71, 1, 'receivable', 120.00, '2025-10-10', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-17 00:19:49', NULL),
(1057, 1, NULL, 71, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1056, 2, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1058, 1, NULL, 71, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1056, 3, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1059, 1, NULL, 71, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1056, 4, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1060, 1, NULL, 71, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1056, 5, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1061, 1, NULL, 71, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1056, 6, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1062, 1, NULL, 71, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1056, 7, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1063, 1, NULL, 71, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1056, 8, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1064, 1, NULL, 71, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1056, 9, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1065, 1, NULL, 71, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1056, 10, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1066, 1, NULL, 71, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1056, 11, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1067, 1, NULL, 71, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1056, 12, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1068, 1, NULL, 71, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1056, 13, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1069, 1, NULL, 71, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1056, 14, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1070, 1, NULL, 71, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1056, 15, NULL, NULL, 'servico', '2025-10-12 23:02:29', '2025-10-12 23:02:29', NULL),
(1071, 1, NULL, 72, 1, 'receivable', 120.00, '2025-10-15', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-17 00:18:40', NULL),
(1072, 1, NULL, 72, 1, 'receivable', 120.00, '2025-11-15', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1071, 2, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1073, 1, NULL, 72, 1, 'receivable', 120.00, '2025-12-15', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1071, 3, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1074, 1, NULL, 72, 1, 'receivable', 120.00, '2026-01-15', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1071, 4, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1075, 1, NULL, 72, 1, 'receivable', 120.00, '2026-02-15', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1071, 5, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1076, 1, NULL, 72, 1, 'receivable', 120.00, '2026-03-15', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1071, 6, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1077, 1, NULL, 72, 1, 'receivable', 120.00, '2026-04-15', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1071, 7, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1078, 1, NULL, 72, 1, 'receivable', 120.00, '2026-05-15', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1071, 8, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1079, 1, NULL, 72, 1, 'receivable', 120.00, '2026-06-15', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1071, 9, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1080, 1, NULL, 72, 1, 'receivable', 120.00, '2026-07-15', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1071, 10, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1081, 1, NULL, 72, 1, 'receivable', 120.00, '2026-08-15', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1071, 11, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1082, 1, NULL, 72, 1, 'receivable', 120.00, '2026-09-15', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1071, 12, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1083, 1, NULL, 72, 1, 'receivable', 120.00, '2026-10-15', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1071, 13, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1084, 1, NULL, 72, 1, 'receivable', 120.00, '2026-11-15', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1071, 14, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1085, 1, NULL, 72, 1, 'receivable', 120.00, '2026-12-15', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1071, 15, NULL, NULL, 'servico', '2025-10-12 23:04:49', '2025-10-12 23:04:49', NULL),
(1086, 1, NULL, 73, 1, 'receivable', 120.00, '2025-10-12', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-17 00:19:42', NULL),
(1087, 1, NULL, 73, 1, 'receivable', 120.00, '2025-11-12', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1086, 2, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1088, 1, NULL, 73, 1, 'receivable', 120.00, '2025-12-12', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1086, 3, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1089, 1, NULL, 73, 1, 'receivable', 120.00, '2026-01-12', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1086, 4, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1090, 1, NULL, 73, 1, 'receivable', 120.00, '2026-02-12', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1086, 5, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1091, 1, NULL, 73, 1, 'receivable', 120.00, '2026-03-12', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1086, 6, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1092, 1, NULL, 73, 1, 'receivable', 120.00, '2026-04-12', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1086, 7, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1093, 1, NULL, 73, 1, 'receivable', 120.00, '2026-05-12', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1086, 8, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1094, 1, NULL, 73, 1, 'receivable', 120.00, '2026-06-12', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1086, 9, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1095, 1, NULL, 73, 1, 'receivable', 120.00, '2026-07-12', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1086, 10, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1096, 1, NULL, 73, 1, 'receivable', 120.00, '2026-08-12', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1086, 11, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1097, 1, NULL, 73, 1, 'receivable', 120.00, '2026-09-12', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1086, 12, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1098, 1, NULL, 73, 1, 'receivable', 120.00, '2026-10-12', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1086, 13, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1099, 1, NULL, 73, 1, 'receivable', 120.00, '2026-11-12', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1086, 14, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1100, 1, NULL, 73, 1, 'receivable', 120.00, '2026-12-12', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1086, 15, NULL, NULL, 'servico', '2025-10-12 23:07:05', '2025-10-12 23:07:05', NULL),
(1116, 1, NULL, 75, 1, 'receivable', 110.00, '2025-10-07', '2025-10-12', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:25', NULL),
(1117, 1, NULL, 75, 1, 'receivable', 110.00, '2025-11-07', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1116, 2, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1118, 1, NULL, 75, 1, 'receivable', 110.00, '2025-12-07', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1116, 3, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1119, 1, NULL, 75, 1, 'receivable', 110.00, '2026-01-07', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1116, 4, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1120, 1, NULL, 75, 1, 'receivable', 110.00, '2026-02-07', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1116, 5, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1121, 1, NULL, 75, 1, 'receivable', 110.00, '2026-03-07', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1116, 6, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1122, 1, NULL, 75, 1, 'receivable', 110.00, '2026-04-07', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1116, 7, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1123, 1, NULL, 75, 1, 'receivable', 110.00, '2026-05-07', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1116, 8, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1124, 1, NULL, 75, 1, 'receivable', 110.00, '2026-06-07', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1116, 9, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1125, 1, NULL, 75, 1, 'receivable', 110.00, '2026-07-07', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1116, 10, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1126, 1, NULL, 75, 1, 'receivable', 110.00, '2026-08-07', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1116, 11, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1127, 1, NULL, 75, 1, 'receivable', 110.00, '2026-09-07', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1116, 12, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1128, 1, NULL, 75, 1, 'receivable', 110.00, '2026-10-07', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1116, 13, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1129, 1, NULL, 75, 1, 'receivable', 110.00, '2026-11-07', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1116, 14, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1130, 1, NULL, 75, 1, 'receivable', 110.00, '2026-12-07', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1116, 15, NULL, NULL, 'servico', '2025-10-12 23:16:14', '2025-10-12 23:16:14', NULL),
(1131, 1, NULL, 76, 1, 'receivable', 120.00, '2025-10-28', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1132, 1, NULL, 76, 1, 'receivable', 120.00, '2025-11-28', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1131, 2, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1133, 1, NULL, 76, 1, 'receivable', 120.00, '2025-12-28', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1131, 3, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1134, 1, NULL, 76, 1, 'receivable', 120.00, '2026-01-28', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1131, 4, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1135, 1, NULL, 76, 1, 'receivable', 120.00, '2026-02-28', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1131, 5, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1136, 1, NULL, 76, 1, 'receivable', 120.00, '2026-03-28', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1131, 6, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1137, 1, NULL, 76, 1, 'receivable', 120.00, '2026-04-28', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1131, 7, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1138, 1, NULL, 76, 1, 'receivable', 120.00, '2026-05-28', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1131, 8, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1139, 1, NULL, 76, 1, 'receivable', 120.00, '2026-06-28', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1131, 9, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1140, 1, NULL, 76, 1, 'receivable', 120.00, '2026-07-28', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1131, 10, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1141, 1, NULL, 76, 1, 'receivable', 120.00, '2026-08-28', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1131, 11, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1142, 1, NULL, 76, 1, 'receivable', 120.00, '2026-09-28', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1131, 12, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1143, 1, NULL, 76, 1, 'receivable', 120.00, '2026-10-28', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1131, 13, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1144, 1, NULL, 76, 1, 'receivable', 120.00, '2026-11-28', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1131, 14, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1145, 1, NULL, 76, 1, 'receivable', 120.00, '2026-12-28', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1131, 15, NULL, NULL, 'servico', '2025-10-12 23:28:18', '2025-10-12 23:28:18', NULL),
(1146, 1, NULL, 77, 1, 'receivable', 120.00, '2025-10-30', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1147, 1, NULL, 77, 1, 'receivable', 120.00, '2025-11-30', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1146, 2, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1148, 1, NULL, 77, 1, 'receivable', 120.00, '2025-12-30', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1146, 3, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1149, 1, NULL, 77, 1, 'receivable', 120.00, '2026-01-30', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1146, 4, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1150, 1, NULL, 77, 1, 'receivable', 120.00, '2026-03-30', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1146, 5, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1151, 1, NULL, 77, 1, 'receivable', 120.00, '2026-03-30', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1146, 6, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1152, 1, NULL, 77, 1, 'receivable', 120.00, '2026-04-30', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1146, 7, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1153, 1, NULL, 77, 1, 'receivable', 120.00, '2026-05-30', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1146, 8, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1154, 1, NULL, 77, 1, 'receivable', 120.00, '2026-06-30', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1146, 9, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1155, 1, NULL, 77, 1, 'receivable', 120.00, '2026-07-30', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1146, 10, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1156, 1, NULL, 77, 1, 'receivable', 120.00, '2026-08-30', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1146, 11, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1157, 1, NULL, 77, 1, 'receivable', 120.00, '2026-09-30', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1146, 12, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1158, 1, NULL, 77, 1, 'receivable', 120.00, '2026-10-30', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1146, 13, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1159, 1, NULL, 77, 1, 'receivable', 120.00, '2026-11-30', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1146, 14, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1160, 1, NULL, 77, 1, 'receivable', 120.00, '2026-12-30', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1146, 15, NULL, NULL, 'servico', '2025-10-12 23:33:25', '2025-10-12 23:33:25', NULL),
(1161, 1, NULL, 78, 1, 'receivable', 120.00, '2025-10-25', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1162, 1, NULL, 78, 1, 'receivable', 120.00, '2025-11-25', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1161, 2, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1163, 1, NULL, 78, 1, 'receivable', 120.00, '2025-12-25', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1161, 3, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1164, 1, NULL, 78, 1, 'receivable', 120.00, '2026-01-25', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1161, 4, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1165, 1, NULL, 78, 1, 'receivable', 120.00, '2026-02-25', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1161, 5, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1166, 1, NULL, 78, 1, 'receivable', 120.00, '2026-03-25', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1161, 6, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1167, 1, NULL, 78, 1, 'receivable', 120.00, '2026-04-25', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1161, 7, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1168, 1, NULL, 78, 1, 'receivable', 120.00, '2026-05-25', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1161, 8, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1169, 1, NULL, 78, 1, 'receivable', 120.00, '2026-06-25', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1161, 9, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1170, 1, NULL, 78, 1, 'receivable', 120.00, '2026-07-25', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1161, 10, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1171, 1, NULL, 78, 1, 'receivable', 120.00, '2026-08-25', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1161, 11, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1172, 1, NULL, 78, 1, 'receivable', 120.00, '2026-09-25', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1161, 12, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1173, 1, NULL, 78, 1, 'receivable', 120.00, '2026-10-25', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1161, 13, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1174, 1, NULL, 78, 1, 'receivable', 120.00, '2026-11-25', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1161, 14, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1175, 1, NULL, 78, 1, 'receivable', 120.00, '2026-12-25', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1161, 15, NULL, NULL, 'servico', '2025-10-12 23:39:51', '2025-10-12 23:39:51', NULL),
(1176, 1, NULL, 79, 1, 'receivable', 120.00, '2025-10-20', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1177, 1, NULL, 79, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1176, 2, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1178, 1, NULL, 79, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1176, 3, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1179, 1, NULL, 79, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1176, 4, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1180, 1, NULL, 79, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1176, 5, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1181, 1, NULL, 79, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1176, 6, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1182, 1, NULL, 79, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1176, 7, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1183, 1, NULL, 79, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1176, 8, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1184, 1, NULL, 79, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1176, 9, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1185, 1, NULL, 79, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1176, 10, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1186, 1, NULL, 79, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1176, 11, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1187, 1, NULL, 79, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1176, 12, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1188, 1, NULL, 79, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1176, 13, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1189, 1, NULL, 79, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1176, 14, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1190, 1, NULL, 79, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1176, 15, NULL, NULL, 'servico', '2025-10-13 00:29:21', '2025-10-13 00:29:21', NULL),
(1191, 1, NULL, 80, 1, 'receivable', 120.00, '2025-10-20', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1192, 1, NULL, 80, 1, 'receivable', 120.00, '2025-11-20', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1191, 2, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1193, 1, NULL, 80, 1, 'receivable', 120.00, '2025-12-20', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1191, 3, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1194, 1, NULL, 80, 1, 'receivable', 120.00, '2026-01-20', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1191, 4, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1195, 1, NULL, 80, 1, 'receivable', 120.00, '2026-02-20', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1191, 5, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1196, 1, NULL, 80, 1, 'receivable', 120.00, '2026-03-20', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1191, 6, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1197, 1, NULL, 80, 1, 'receivable', 120.00, '2026-04-20', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1191, 7, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1198, 1, NULL, 80, 1, 'receivable', 120.00, '2026-05-20', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1191, 8, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1199, 1, NULL, 80, 1, 'receivable', 120.00, '2026-06-20', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1191, 9, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1200, 1, NULL, 80, 1, 'receivable', 120.00, '2026-07-20', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1191, 10, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1201, 1, NULL, 80, 1, 'receivable', 120.00, '2026-08-20', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1191, 11, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1202, 1, NULL, 80, 1, 'receivable', 120.00, '2026-09-20', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1191, 12, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1203, 1, NULL, 80, 1, 'receivable', 120.00, '2026-10-20', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1191, 13, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1204, 1, NULL, 80, 1, 'receivable', 120.00, '2026-11-20', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1191, 14, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1205, 1, NULL, 80, 1, 'receivable', 120.00, '2026-12-20', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1191, 15, NULL, NULL, 'servico', '2025-10-13 00:37:45', '2025-10-13 00:37:45', NULL),
(1221, 1, NULL, 82, 1, 'receivable', 110.00, '2025-10-18', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-17 01:26:52', NULL),
(1222, 1, NULL, 82, 1, 'receivable', 110.00, '2025-11-18', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1221, 2, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1223, 1, NULL, 82, 1, 'receivable', 110.00, '2025-12-18', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1221, 3, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1224, 1, NULL, 82, 1, 'receivable', 110.00, '2026-01-18', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1221, 4, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1225, 1, NULL, 82, 1, 'receivable', 110.00, '2026-02-18', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1221, 5, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1226, 1, NULL, 82, 1, 'receivable', 110.00, '2026-03-18', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1221, 6, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1227, 1, NULL, 82, 1, 'receivable', 110.00, '2026-04-18', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1221, 7, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1228, 1, NULL, 82, 1, 'receivable', 110.00, '2026-05-18', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1221, 8, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1229, 1, NULL, 82, 1, 'receivable', 110.00, '2026-06-18', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1221, 9, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1230, 1, NULL, 82, 1, 'receivable', 110.00, '2026-07-18', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1221, 10, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1231, 1, NULL, 82, 1, 'receivable', 110.00, '2026-08-18', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1221, 11, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1232, 1, NULL, 82, 1, 'receivable', 110.00, '2026-09-18', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1221, 12, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1233, 1, NULL, 82, 1, 'receivable', 110.00, '2026-10-18', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1221, 13, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1234, 1, NULL, 82, 1, 'receivable', 110.00, '2026-11-18', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1221, 14, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1235, 1, NULL, 82, 1, 'receivable', 110.00, '2026-12-18', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1221, 15, NULL, NULL, 'servico', '2025-10-13 09:49:09', '2025-10-13 09:49:09', NULL),
(1236, 1, NULL, 81, 1, 'receivable', 120.00, '2025-10-18', '2025-10-18', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-18 11:44:58', NULL),
(1237, 1, NULL, 81, 1, 'receivable', 120.00, '2025-11-18', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1236, 2, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1238, 1, NULL, 81, 1, 'receivable', 120.00, '2025-12-18', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1236, 3, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1239, 1, NULL, 81, 1, 'receivable', 120.00, '2026-01-18', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1236, 4, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1240, 1, NULL, 81, 1, 'receivable', 120.00, '2026-02-18', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1236, 5, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1241, 1, NULL, 81, 1, 'receivable', 120.00, '2026-03-18', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1236, 6, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1242, 1, NULL, 81, 1, 'receivable', 120.00, '2026-04-18', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1236, 7, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1243, 1, NULL, 81, 1, 'receivable', 120.00, '2026-05-18', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1236, 8, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1244, 1, NULL, 81, 1, 'receivable', 120.00, '2026-06-18', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1236, 9, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1245, 1, NULL, 81, 1, 'receivable', 120.00, '2026-07-18', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1236, 10, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1246, 1, NULL, 81, 1, 'receivable', 120.00, '2026-08-18', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1236, 11, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1247, 1, NULL, 81, 1, 'receivable', 120.00, '2026-09-18', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1236, 12, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1248, 1, NULL, 81, 1, 'receivable', 120.00, '2026-10-18', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1236, 13, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1249, 1, NULL, 81, 1, 'receivable', 120.00, '2026-11-18', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1236, 14, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1250, 1, NULL, 81, 1, 'receivable', 120.00, '2026-12-18', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1236, 15, NULL, NULL, 'servico', '2025-10-13 13:13:40', '2025-10-13 13:13:40', NULL),
(1251, 1, NULL, 74, 1, 'receivable', 230.00, '2025-10-17', '2025-10-17', 'paid', 'sky -2MEN - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-17 08:08:08', NULL),
(1252, 1, NULL, 74, 1, 'receivable', 230.00, '2025-11-17', NULL, 'pending', 'sky -2MEN - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1251, 2, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1253, 1, NULL, 74, 1, 'receivable', 230.00, '2025-12-17', NULL, 'pending', 'sky -2MEN - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1251, 3, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1254, 1, NULL, 74, 1, 'receivable', 230.00, '2026-01-17', NULL, 'pending', 'sky -2MEN - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1251, 4, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1255, 1, NULL, 74, 1, 'receivable', 230.00, '2026-02-17', NULL, 'pending', 'sky -2MEN - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1251, 5, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1256, 1, NULL, 74, 1, 'receivable', 230.00, '2026-03-17', NULL, 'pending', 'sky -2MEN - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1251, 6, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1257, 1, NULL, 74, 1, 'receivable', 230.00, '2026-04-17', NULL, 'pending', 'sky -2MEN - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1251, 7, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1258, 1, NULL, 74, 1, 'receivable', 230.00, '2026-05-17', NULL, 'pending', 'sky -2MEN - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1251, 8, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1259, 1, NULL, 74, 1, 'receivable', 230.00, '2026-06-17', NULL, 'pending', 'sky -2MEN - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1251, 9, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1260, 1, NULL, 74, 1, 'receivable', 230.00, '2026-07-17', NULL, 'pending', 'sky -2MEN - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1251, 10, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1261, 1, NULL, 74, 1, 'receivable', 230.00, '2026-08-17', NULL, 'pending', 'sky -2MEN - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1251, 11, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1262, 1, NULL, 74, 1, 'receivable', 230.00, '2026-09-17', NULL, 'pending', 'sky -2MEN - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1251, 12, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1263, 1, NULL, 74, 1, 'receivable', 230.00, '2026-10-17', NULL, 'pending', 'sky -2MEN - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1251, 13, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1264, 1, NULL, 74, 1, 'receivable', 230.00, '2026-11-17', NULL, 'pending', 'sky -2MEN - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1251, 14, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1265, 1, NULL, 74, 1, 'receivable', 230.00, '2026-12-17', NULL, 'pending', 'sky -2MEN - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1251, 15, NULL, NULL, 'servico', '2025-10-13 13:14:39', '2025-10-13 13:14:39', NULL),
(1266, 1, NULL, 69, 1, 'receivable', 120.00, '2025-10-21', NULL, 'pending', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1267, 1, NULL, 69, 1, 'receivable', 120.00, '2025-11-21', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1266, 2, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1268, 1, NULL, 69, 1, 'receivable', 120.00, '2025-12-21', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1266, 3, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1269, 1, NULL, 69, 1, 'receivable', 120.00, '2026-01-21', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1266, 4, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1270, 1, NULL, 69, 1, 'receivable', 120.00, '2026-02-21', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1266, 5, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1271, 1, NULL, 69, 1, 'receivable', 120.00, '2026-03-21', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1266, 6, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1272, 1, NULL, 69, 1, 'receivable', 120.00, '2026-04-21', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1266, 7, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1273, 1, NULL, 69, 1, 'receivable', 120.00, '2026-05-21', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1266, 8, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1274, 1, NULL, 69, 1, 'receivable', 120.00, '2026-06-21', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1266, 9, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1275, 1, NULL, 69, 1, 'receivable', 120.00, '2026-07-21', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1266, 10, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1276, 1, NULL, 69, 1, 'receivable', 120.00, '2026-08-21', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1266, 11, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1277, 1, NULL, 69, 1, 'receivable', 120.00, '2026-09-21', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1266, 12, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1278, 1, NULL, 69, 1, 'receivable', 120.00, '2026-10-21', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1266, 13, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1279, 1, NULL, 69, 1, 'receivable', 120.00, '2026-11-21', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1266, 14, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1280, 1, NULL, 69, 1, 'receivable', 120.00, '2026-12-21', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1266, 15, NULL, NULL, 'servico', '2025-10-17 00:58:33', '2025-10-17 00:58:33', NULL),
(1281, 1, NULL, 83, 1, 'receivable', 120.00, '2025-10-10', '2025-10-16', 'paid', 'sky - Parcela 1/15', NULL, 15, 'meses', 1, 1, NULL, 1, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:54:01', NULL),
(1282, 1, NULL, 83, 1, 'receivable', 120.00, '2025-11-10', NULL, 'pending', 'sky - Parcela 2/15', NULL, 15, 'meses', 1, 1, 1281, 2, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1283, 1, NULL, 83, 1, 'receivable', 120.00, '2025-12-10', NULL, 'pending', 'sky - Parcela 3/15', NULL, 15, 'meses', 1, 1, 1281, 3, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1284, 1, NULL, 83, 1, 'receivable', 120.00, '2026-01-10', NULL, 'pending', 'sky - Parcela 4/15', NULL, 15, 'meses', 1, 1, 1281, 4, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1285, 1, NULL, 83, 1, 'receivable', 120.00, '2026-02-10', NULL, 'pending', 'sky - Parcela 5/15', NULL, 15, 'meses', 1, 1, 1281, 5, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1286, 1, NULL, 83, 1, 'receivable', 120.00, '2026-03-10', NULL, 'pending', 'sky - Parcela 6/15', NULL, 15, 'meses', 1, 1, 1281, 6, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1287, 1, NULL, 83, 1, 'receivable', 120.00, '2026-04-10', NULL, 'pending', 'sky - Parcela 7/15', NULL, 15, 'meses', 1, 1, 1281, 7, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1288, 1, NULL, 83, 1, 'receivable', 120.00, '2026-05-10', NULL, 'pending', 'sky - Parcela 8/15', NULL, 15, 'meses', 1, 1, 1281, 8, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1289, 1, NULL, 83, 1, 'receivable', 120.00, '2026-06-10', NULL, 'pending', 'sky - Parcela 9/15', NULL, 15, 'meses', 1, 1, 1281, 9, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL);
INSERT INTO `financial_transactions` (`id`, `team_id`, `sale_id`, `customer_id`, `product_id`, `type`, `amount`, `due_date`, `paid_at`, `status`, `description`, `notes`, `quantidade_mensalidades`, `ciclo_cobranca`, `intervalo_cobranca`, `is_recurring`, `parent_transaction_id`, `installment_number`, `payment_method`, `reference_number`, `category`, `created_at`, `updated_at`, `supplier_id`) VALUES
(1290, 1, NULL, 83, 1, 'receivable', 120.00, '2026-07-10', NULL, 'pending', 'sky - Parcela 10/15', NULL, 15, 'meses', 1, 1, 1281, 10, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1291, 1, NULL, 83, 1, 'receivable', 120.00, '2026-08-10', NULL, 'pending', 'sky - Parcela 11/15', NULL, 15, 'meses', 1, 1, 1281, 11, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1292, 1, NULL, 83, 1, 'receivable', 120.00, '2026-09-10', NULL, 'pending', 'sky - Parcela 12/15', NULL, 15, 'meses', 1, 1, 1281, 12, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1293, 1, NULL, 83, 1, 'receivable', 120.00, '2026-10-10', NULL, 'pending', 'sky - Parcela 13/15', NULL, 15, 'meses', 1, 1, 1281, 13, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1294, 1, NULL, 83, 1, 'receivable', 120.00, '2026-11-10', NULL, 'pending', 'sky - Parcela 14/15', NULL, 15, 'meses', 1, 1, 1281, 14, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1295, 1, NULL, 83, 1, 'receivable', 120.00, '2026-12-10', NULL, 'pending', 'sky - Parcela 15/15', NULL, 15, 'meses', 1, 1, 1281, 15, NULL, NULL, 'servico', '2025-10-17 01:53:49', '2025-10-17 01:53:49', NULL),
(1299, 1, NULL, 84, 1, 'receivable', 120.00, '2025-10-18', NULL, 'overdue', 't4et', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 'servico', '2025-10-18 19:50:05', '2025-10-19 09:54:07', NULL),
(1301, 1, NULL, 1, 1, 'receivable', 125.00, '2025-10-19', NULL, 'pending', 'jknuigh', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 'servico', '2025-10-19 11:06:45', '2025-10-19 11:06:45', NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2025_07_21_185215_add_two_factor_columns_to_users_table', 1),
(5, '2025_07_21_185253_create_personal_access_tokens_table', 1),
(6, '2025_07_21_200321_create_teams_table', 1),
(7, '2025_07_21_200322_create_permissions_table', 1),
(8, '2025_07_21_200322_create_roles_table', 1),
(9, '2025_07_21_200323_create_role_permission_table', 1),
(10, '2025_07_21_200324_create_user_role_table', 1),
(11, '2025_07_21_200325_create_super_admin_role', 1),
(12, '2025_07_21_200409_add_team_fields_to_users_table', 1),
(13, '2025_07_21_204539_create_customers_table', 1),
(14, '2025_07_21_230000_create_categories_table', 1),
(15, '2025_07_21_230001_create_products_table', 1),
(16, '2025_07_22_024800_create_financial_transactions_table', 1),
(17, '2025_07_22_104042_add_recurring_fields_to_financial_transactions_table', 1),
(18, '2025_07_22_122859_create_sales_table', 1),
(19, '2025_07_22_122900_create_sale_items_table', 1),
(20, '2025_07_23_200500_create_system_configurations_table', 1),
(21, '2025_07_23_200501_remove_whatsapp_instance_name_violating_guide', 1),
(22, '2025_07_23_200600_create_subscription_plans_table', 1),
(23, '2025_07_23_200700_create_team_subscriptions_table', 1),
(24, '2025_07_24_000605_create_campaigns_table', 1),
(25, '2025_07_24_000606_create_campaign_templates_table', 1),
(26, '2025_07_24_000607_create_campaign_executions_table', 1),
(27, '2025_07_24_000607_create_campaign_messages_table', 1),
(28, '2025_07_24_043000_remove_whatsapp_instance_name_violating_guide', 1),
(29, '2025_07_25_000850_create_notification_rules_table', 1),
(30, '2025_07_25_000851_create_notification_histories_table', 1),
(31, '2025_07_25_021149_create_campaign_contacts_table', 1),
(32, '2025_07_25_021414_add_bulk_fields_to_campaign_executions_table', 1),
(33, '2025_07_25_024700_add_bulk_campaign_fields_to_campaign_executions_table', 1),
(34, '2025_07_25_025625_add_bulk_campaign_fields_to_campaign_executions_table', 1),
(35, '2025_07_25_175000_add_manual_input_to_campaign_contacts_source_enum', 1),
(36, '2025_07_25_193935_add_technical_error_to_campaign_contacts_table', 1),
(37, '2025_07_26_144800_create_tutorials_table', 1),
(38, '2025_07_26_144801_create_tutorial_views_table', 1),
(39, '2025_08_09_000352_create_payments_table', 1),
(40, '2025_08_21_010000_add_pix_fields_to_payments_table', 1),
(41, '2025_09_17_011428_create_checkout_events_table', 1),
(42, '2025_09_22_220054_add_search_indexes_to_tables', 1),
(43, '2025_09_23_231105_add_birth_date_to_customers_table', 1),
(44, '2025_09_24_235117_create_suppliers_table', 1),
(45, '2025_09_24_235227_create_accounts_payable_table', 1),
(46, '2025_09_25_002527_add_missing_columns_to_suppliers_table', 1),
(47, '2025_09_25_004535_fix_email_nullable_in_suppliers_table', 1),
(48, '2025_09_25_130520_fix_accounts_payable_columns', 1),
(49, '2025_09_26_160926_add_template_fields_to_notification_rules_table', 1),
(50, '2025_09_26_183617_create_user_notifications_table', 1),
(51, '2025_09_26_223904_add_verification_fields_to_users_table', 1),
(52, '2025_09_26_223905_create_verification_codes_table', 1),
(53, '2025_09_26_224742_fix_verification_codes_unique_constraint', 1),
(54, '2025_09_26_224815_fix_verification_codes_constraint_properly', 1),
(55, '2025_09_26_225010_fix_verification_codes_constraint_properly', 1),
(56, '2025_09_26_225128_fix_verification_codes_mysql_compatible', 1),
(57, '2025_09_29_142046_create_export_histories_table', 1),
(58, '2025_09_30_012424_insert_default_cobraplus_configurations', 1),
(59, '2025_09_30_022935_add_supplier_id_to_financial_transactions_table', 1),
(60, '2025_09_30_023426_make_customer_id_nullable_in_financial_transactions_table', 1),
(61, '2025_10_01_002439_add_scheduled_time_to_notification_rules_table', 1),
(62, '2025_10_01_100000_fix_team_subscriptions_foreign_key', 2),
(63, '2025_10_01_100001_update_subscription_plans_table', 2),
(64, '2025_10_01_100002_create_plan_usage_monthlies_table', 2),
(65, '2025_10_01_100105_add_plan_code_to_subscription_plans', 2),
(66, '2025_10_01_100809_create_webhook_events_table', 2),
(67, '2025_10_01_102540_add_payment_event_unique_to_webhook_events', 2),
(68, '2025_10_01_105413_create_plan_usage_increments_table', 2),
(69, '2025_10_01_155634_add_unique_index_to_plan_usage_increments_table', 2),
(70, '2025_10_06_224926_add_automation_indexes_to_campaigns_table', 3),
(71, '2025_10_06_234248_add_retry_tracking_to_campaign_contacts_table', 3),
(72, '2025_10_07_221105_add_sale_id_to_financial_transactions_table', 3),
(73, '2025_10_07_221941_add_installments_to_sales_table', 3),
(74, '2025_10_09_175843_add_antispam_unique_index_to_notification_histories_table', 4),
(75, '2025_10_10_092654_add_optimized_indexes_to_user_notifications_table', 5),
(76, '2025_10_10_111328_add_dismissed_at_to_user_notifications_table', 5),
(77, '2025_10_10_142814_create_support_ticket_categories_table', 6),
(78, '2025_10_10_142814_create_support_tickets_table', 6),
(79, '2025_10_10_142815_create_support_ticket_messages_table', 6),
(80, '2025_10_10_142816_create_support_ticket_attachments_table', 6),
(81, '2025_10_10_142817_create_support_ticket_audits_table', 6),
(82, '2025_10_10_142816_create_support_ticket_messages_table', 6),
(83, '2025_10_13_012905_add_external_support_fields_to_support_tickets_table', 7);

-- --------------------------------------------------------

--
-- Estrutura para tabela `notification_histories`
--

CREATE TABLE `notification_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `notification_rule_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `financial_transaction_id` bigint(20) UNSIGNED NOT NULL,
  `message_sent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sent',
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `whatsapp_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `notification_histories`
--

INSERT INTO `notification_histories` (`id`, `team_id`, `notification_rule_id`, `customer_id`, `financial_transaction_id`, `message_sent`, `phone`, `status`, `error_message`, `whatsapp_response`, `sent_at`, `created_at`, `updated_at`) VALUES
(2, 1, 6, 32, 93, 'Olá DANIEL DE SOUZA MENDES! ✅\n\n🎉 *PAGAMENTO CONFIRMADO!*\n\nRecebemos com sucesso o pagamento de R$ R$ 120,00 referente a Mensalidade Sky.\n\n📋 *Detalhes:*\n• Vencimento: 10/10/2025\n• Status: ✅ PAGO\n• Data do pagamento: hoje\n\nObrigado pela pontualidade! Seus serviços continuam ativos.\n\nAtenciosamente,\n 💙', '(73) 8101-6363', 'sent', NULL, NULL, '2025-10-06 01:13:51', '2025-10-06 01:13:51', '2025-10-06 01:13:51'),
(9, 1, 3, 1, 1301, 'Olá Diego Alexandre Carvalho dos santos! 📋\n\n*VENCIMENTO HOJE*\n\nO pagamento de R$ R$ 125,00 referente a Mensalidade Sky vence HOJE (19/10/2025).\n\nPara manter seus serviços ativos, efetue o pagamento até o final do dia.\n\nObrigado!\n\nAtenciosamente,\nPonto Sky', '(2***********27', 'sent', NULL, '{\"success\":true,\"message\":\"Mensagem enviada com sucesso\",\"response\":{\"key\":{\"remoteJid\":\"5527988523427@s.whatsapp.net\",\"fromMe\":true,\"id\":\"3EB0F8ABDFCA3B4E07F3B70692EB29C599C86202\"},\"pushName\":\"\",\"status\":\"PENDING\",\"message\":{\"conversation\":\"Ol\\u00e1 Diego Alexandre Carvalho dos santos! \\ud83d\\udccb\\n\\n*VENCIMENTO HOJE*\\n\\nO pagamento de R$ R$ 125,00 referente a Mensalidade Sky vence HOJE (19\\/10\\/2025).\\n\\nPara manter seus servi\\u00e7os ativos, efetue o pagamento at\\u00e9 o final do dia.\\n\\nObrigado!\\n\\nAtenciosamente,\\nPonto Sky\"},\"contextInfo\":null,\"messageType\":\"conversation\",\"messageTimestamp\":1760884201,\"instanceId\":\"13f7b3f6-08b7-4e73-bb36-3965b3dc58dd\",\"source\":\"unknown\"}}', '2025-10-19 11:30:01', '2025-10-19 11:30:01', '2025-10-19 11:30:01');

-- --------------------------------------------------------

--
-- Estrutura para tabela `notification_rules`
--

CREATE TABLE `notification_rules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `trigger_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `days_offset` int(11) NOT NULL,
  `message_template` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_category` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cobranca',
  `template_description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_system_template` tinyint(1) NOT NULL DEFAULT 0,
  `template_variables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `frequency` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'once',
  `scheduled_time` time DEFAULT NULL,
  `target_conditions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `notification_rules`
--

INSERT INTO `notification_rules` (`id`, `team_id`, `name`, `trigger_type`, `days_offset`, `message_template`, `template_category`, `template_description`, `is_system_template`, `template_variables`, `sort_order`, `is_active`, `frequency`, `scheduled_time`, `target_conditions`, `created_at`, `updated_at`) VALUES
(1, 1, 'Lembrete 5 dias antes do vencimento', 'before_due', 5, 'Olá {{nome}}! 📅\n\nLembramos que o pagamento de R$ {{valor}} referente a {{produto}} vence em {{vencimento}}.\n\nPara manter seus serviços em dia, não esqueça de efetuar o pagamento até a data de vencimento.\n\nObrigado pela preferência!\n\nAtenciosamente,\n{{empresa}}', 'lembrete', 'Lembrete amigável enviado 5 dias antes do vencimento para avisar o cliente', 1, NULL, 1, 0, 'once', NULL, NULL, '2025-10-01 05:27:56', '2025-10-01 05:27:56'),
(2, 1, 'Lembrete 3 dias antes do vencimento', 'before_due', 3, 'Olá {{nome}}! ⏰\n\n*LEMBRETE IMPORTANTE*\n\nO pagamento de R$ {{valor}} referente a {{produto}} vence em apenas 3 dias ({{vencimento}}).\n\nPara evitar qualquer inconveniente, efetue o pagamento o quanto antes.\n\nDúvidas? Entre em contato conosco!\n\nAtenciosamente,\n{{empresa}}', 'lembrete', 'Lembrete mais urgente enviado 3 dias antes do vencimento', 1, NULL, 2, 0, 'once', NULL, NULL, '2025-10-01 05:27:56', '2025-10-01 05:27:56'),
(3, 1, 'Aviso no dia do vencimento', 'on_due', 0, 'Olá {{nome}}! 📋\n\n*VENCIMENTO HOJE*\n\nO pagamento de R$ {{valor}} referente a {{produto}} vence HOJE ({{vencimento}}).\n\nPara manter seus serviços ativos, efetue o pagamento até o final do dia.\n\nObrigado!\n\nAtenciosamente,\n{{empresa}}', 'cobranca', 'Aviso enviado no dia exato do vencimento', 1, NULL, 3, 1, 'once', '11:30:00', NULL, '2025-10-01 05:27:56', '2025-10-19 11:27:35'),
(4, 1, 'Cobrança 2 dias após vencimento', 'after_due', 2, 'Olá {{nome}}! ⚠️\n\n*PAGAMENTO EM ATRASO*\n\nIdentificamos que o pagamento de R$ {{valor}} referente a {{produto}} venceu em {{vencimento}} ({{dias_atraso}} dias atrás).\n\nPara evitar juros e manter seus serviços ativos, efetue o pagamento o quanto antes.\n\nDúvidas? Entre em contato conosco!\n\nAtenciosamente,\n{{empresa}}', 'cobranca', 'Primeira cobrança após vencimento, tom amigável mas firme', 1, NULL, 4, 0, 'once', '01:25:00', NULL, '2025-10-01 05:27:56', '2025-10-08 01:24:07'),
(5, 1, 'Cobrança 7 dias após vencimento', 'after_due', 7, 'Olá {{nome}}! 🚨\n\n*PAGAMENTO VENCIDO - 2ª NOTIFICAÇÃO*\n\nO pagamento de R$ {{valor}} referente a {{produto}} está vencido há {{dias_atraso}} dias (vencimento: {{vencimento}}).\n\n*É URGENTE* que você regularize esta situação para evitar:\n• Suspensão dos serviços\n• Inclusão em órgãos de proteção\n• Cobrança de juros e multa\n\nEfetue o pagamento HOJE mesmo!\n\nAtenciosamente,\n{{empresa}}', 'cobranca', 'Segunda cobrança após vencimento, tom mais firme', 1, NULL, 5, 0, 'once', NULL, NULL, '2025-10-01 05:27:56', '2025-10-01 05:27:56'),
(6, 1, 'Confirmação de pagamento recebido', 'on_due', 0, 'Olá {{nome}}! ✅\n\n🎉 *PAGAMENTO CONFIRMADO!*\n\nRecebemos com sucesso o pagamento de R$ {{valor}} referente a {{produto}}.\n\n📋 *Detalhes:*\n• Vencimento: {{vencimento}}\n• Status: ✅ PAGO\n• Data do pagamento: hoje\n\nObrigado pela pontualidade! Seus serviços continuam ativos.\n\nAtenciosamente,\n{{empresa}} 💙', 'confirmacao', 'Mensagem automática de confirmação quando pagamento é marcado como pago', 1, NULL, 6, 0, 'once', NULL, NULL, '2025-10-01 05:27:56', '2025-10-11 22:18:36');

-- --------------------------------------------------------

--
-- Estrutura para tabela `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_subscription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `mp_payment_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BRL',
  `payment_method` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mp_status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mp_status_detail` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mp_payment_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `qr_code` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qr_code_base64` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payer_email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payer_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payer_document` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payer_document_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `failure_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `module` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `action`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Administração Global', 'global-admin', 'system', 'admin', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(2, 'Gerenciar Tenants', 'tenants-manage', 'tenants', 'manage', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(3, 'Ver Todos os Tenants', 'tenants-view-all', 'tenants', 'view-all', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(4, 'Criar Tenants', 'tenants-create', 'tenants', 'create', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(5, 'Editar Tenants', 'tenants-edit', 'tenants', 'edit', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(6, 'Excluir Tenants', 'tenants-delete', 'tenants', 'delete', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(7, 'Ativar/Desativar Tenants', 'tenants-toggle-status', 'tenants', 'toggle-status', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(8, 'Ver Todos os Usuários', 'users-view-all', 'users', 'view-all', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(9, 'Gerenciar Usuários Globalmente', 'users-manage-global', 'users', 'manage-global', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(10, 'Alterar Roles de Qualquer Usuário', 'users-change-roles-global', 'users', 'change-roles-global', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(11, 'Configurações Globais', 'system-config-global', 'system', 'config-global', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(12, 'Gerenciar Planos', 'plans-manage', 'plans', 'manage', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(13, 'Configurar Assinaturas', 'subscriptions-manage', 'subscriptions', 'manage', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(14, 'Relatórios Globais', 'reports-global', 'reports', 'global', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(15, 'Analytics do Sistema', 'analytics-system', 'analytics', 'system', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(16, 'Acessar Qualquer Equipe', 'teams-access-any', 'teams', 'access-any', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(17, 'Gerenciar Qualquer Equipe', 'teams-manage-any', 'teams', 'manage-any', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(18, 'Ver Logs do Sistema', 'logs-view', 'logs', 'view', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(19, 'Auditoria Completa', 'audit-full', 'audit', 'full', NULL, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(20, 'Ver Dashboard', 'dashboard-view', 'dashboard', 'view', 'Visualizar dashboard principal', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(21, 'Ver Métricas', 'dashboard-metrics', 'dashboard', 'metrics', 'Visualizar métricas e gráficos', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(22, 'Listar Clientes', 'customers-index', 'customers', 'index', 'Listar todos os clientes', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(23, 'Ver Cliente', 'customers-show', 'customers', 'show', 'Visualizar detalhes do cliente', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(24, 'Criar Cliente', 'customers-create', 'customers', 'create', 'Criar novo cliente', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(25, 'Editar Cliente', 'customers-edit', 'customers', 'edit', 'Editar dados do cliente', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(26, 'Excluir Cliente', 'customers-delete', 'customers', 'delete', 'Excluir cliente', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(27, 'Listar Produtos', 'products-index', 'products', 'index', 'Listar todos os produtos', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(28, 'Ver Produto', 'products-show', 'products', 'show', 'Visualizar detalhes do produto', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(29, 'Criar Produto', 'products-create', 'products', 'create', 'Criar novo produto', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(30, 'Editar Produto', 'products-edit', 'products', 'edit', 'Editar dados do produto', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(31, 'Excluir Produto', 'products-delete', 'products', 'delete', 'Excluir produto', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(32, 'Gerenciar Estoque', 'products-stock', 'products', 'stock', 'Gerenciar estoque de produtos', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(33, 'Listar Vendas', 'sales-index', 'sales', 'index', 'Listar todas as vendas', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(34, 'Ver Venda', 'sales-show', 'sales', 'show', 'Visualizar detalhes da venda', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(35, 'Criar Venda', 'sales-create', 'sales', 'create', 'Criar nova venda', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(36, 'Editar Venda', 'sales-edit', 'sales', 'edit', 'Editar dados da venda', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(37, 'Cancelar Venda', 'sales-cancel', 'sales', 'cancel', 'Cancelar venda', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(38, 'Ver Financeiro', 'financial-view', 'financial', 'view', 'Visualizar módulo financeiro', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(39, 'Contas a Receber', 'financial-receivable', 'financial', 'receivable', 'Gerenciar contas a receber', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(40, 'Contas a Pagar', 'financial-payable', 'financial', 'payable', 'Gerenciar contas a pagar', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(41, 'Relatórios Financeiros', 'financial-reports', 'financial', 'reports', 'Gerar relatórios financeiros', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(42, 'Gerenciar Equipe', 'team-manage', 'team', 'manage', 'Gerenciar membros da equipe', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(43, 'Convidar Usuários', 'team-invite', 'team', 'invite', 'Convidar novos usuários', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(44, 'Editar Permissões', 'team-permissions', 'team', 'permissions', 'Editar permissões de usuários', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(45, 'Remover Usuários', 'team-remove', 'team', 'remove', 'Remover usuários da equipe', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(46, 'Ver Configurações', 'settings-view', 'settings', 'view', 'Visualizar configurações', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(47, 'Editar Configurações', 'settings-edit', 'settings', 'edit', 'Editar configurações do sistema', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(48, 'Configurações da Empresa', 'settings-company', 'settings', 'company', 'Configurar dados da empresa', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(49, 'Ver Marketing', 'marketing-view', 'marketing', 'view', 'Visualizar módulo de marketing', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(50, 'Campanhas', 'marketing-campaigns', 'marketing', 'campaigns', 'Gerenciar campanhas de marketing', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(51, 'Leads', 'marketing-leads', 'marketing', 'leads', 'Gerenciar leads', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(52, 'Ver Relatórios', 'reports-view', 'reports', 'view', 'Visualizar relatórios', '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(53, 'Exportar Relatórios', 'reports-export', 'reports', 'export', 'Exportar relatórios', '2025-10-01 05:27:55', '2025-10-01 05:27:55');

-- --------------------------------------------------------

--
-- Estrutura para tabela `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `plan_usage_increments`
--

CREATE TABLE `plan_usage_increments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `period_month` varchar(255) NOT NULL,
  `resource` varchar(255) NOT NULL,
  `idempotency_key` varchar(255) NOT NULL,
  `result` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `plan_usage_increments`
--

INSERT INTO `plan_usage_increments` (`id`, `team_id`, `period_month`, `resource`, `idempotency_key`, `result`, `created_at`, `updated_at`) VALUES
(1, 1, '2025-10-01', 'transactions', 'transaction_92d93f3759918caaa790d8bb196ac3aa', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(2, 1, '2025-10-01', 'transactions', 'recurring_4_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(3, 1, '2025-10-01', 'transactions', 'recurring_4_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(4, 1, '2025-10-01', 'transactions', 'recurring_4_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(5, 1, '2025-10-01', 'transactions', 'recurring_4_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(6, 1, '2025-10-01', 'transactions', 'recurring_4_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(7, 1, '2025-10-01', 'transactions', 'recurring_4_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(8, 1, '2025-10-01', 'transactions', 'recurring_4_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(9, 1, '2025-10-01', 'transactions', 'recurring_4_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(10, 1, '2025-10-01', 'transactions', 'recurring_4_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(11, 1, '2025-10-01', 'transactions', 'recurring_4_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(12, 1, '2025-10-01', 'transactions', 'recurring_4_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(13, 1, '2025-10-01', 'transactions', 'recurring_4_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(14, 1, '2025-10-01', 'transactions', 'recurring_4_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(15, 1, '2025-10-01', 'transactions', 'recurring_4_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 03:44:53', '2025-10-03 03:44:53'),
(16, 1, '2025-10-01', 'transactions', 'transaction_79cbed6f6df0d4d18dbb0c5955c45828', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(17, 1, '2025-10-01', 'transactions', 'recurring_19_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(18, 1, '2025-10-01', 'transactions', 'recurring_19_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(19, 1, '2025-10-01', 'transactions', 'recurring_19_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(20, 1, '2025-10-01', 'transactions', 'recurring_19_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(21, 1, '2025-10-01', 'transactions', 'recurring_19_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(22, 1, '2025-10-01', 'transactions', 'recurring_19_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(23, 1, '2025-10-01', 'transactions', 'recurring_19_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(24, 1, '2025-10-01', 'transactions', 'recurring_19_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(25, 1, '2025-10-01', 'transactions', 'recurring_19_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(26, 1, '2025-10-01', 'transactions', 'recurring_19_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(27, 1, '2025-10-01', 'transactions', 'recurring_19_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(28, 1, '2025-10-01', 'transactions', 'recurring_19_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(29, 1, '2025-10-01', 'transactions', 'recurring_19_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(30, 1, '2025-10-01', 'transactions', 'recurring_19_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:13:25', '2025-10-03 04:13:25'),
(31, 1, '2025-10-01', 'customers', 'customer_cbd4fa2ba926834a08a63d502ac7bcef', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:20:22', '2025-10-03 04:20:22'),
(32, 1, '2025-10-01', 'transactions', 'transaction_f00a7146a13da1f4ded028b35421fb6d', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(33, 1, '2025-10-01', 'transactions', 'recurring_34_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(34, 1, '2025-10-01', 'transactions', 'recurring_34_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(35, 1, '2025-10-01', 'transactions', 'recurring_34_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(36, 1, '2025-10-01', 'transactions', 'recurring_34_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(37, 1, '2025-10-01', 'transactions', 'recurring_34_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(38, 1, '2025-10-01', 'transactions', 'recurring_34_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(39, 1, '2025-10-01', 'transactions', 'recurring_34_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(40, 1, '2025-10-01', 'transactions', 'recurring_34_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(41, 1, '2025-10-01', 'transactions', 'recurring_34_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(42, 1, '2025-10-01', 'transactions', 'recurring_34_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(43, 1, '2025-10-01', 'transactions', 'recurring_34_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(44, 1, '2025-10-01', 'transactions', 'recurring_34_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(45, 1, '2025-10-01', 'transactions', 'recurring_34_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(46, 1, '2025-10-01', 'transactions', 'recurring_34_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 04:21:10', '2025-10-03 04:21:10'),
(47, 1, '2025-10-01', 'transactions', 'transaction_8e0ce9d8e7f41c783bf5a00a949d0053', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 01:36:54', '2025-10-03 01:36:54'),
(48, 1, '2025-10-01', 'transactions', 'transaction_1a985c1499b485c8848fbca10005c918', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(49, 1, '2025-10-01', 'transactions', 'recurring_50_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(50, 1, '2025-10-01', 'transactions', 'recurring_50_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(51, 1, '2025-10-01', 'transactions', 'recurring_50_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(52, 1, '2025-10-01', 'transactions', 'recurring_50_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(53, 1, '2025-10-01', 'transactions', 'recurring_50_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(54, 1, '2025-10-01', 'transactions', 'recurring_50_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(55, 1, '2025-10-01', 'transactions', 'recurring_50_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(56, 1, '2025-10-01', 'transactions', 'recurring_50_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(57, 1, '2025-10-01', 'transactions', 'recurring_50_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(58, 1, '2025-10-01', 'transactions', 'recurring_50_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(59, 1, '2025-10-01', 'transactions', 'recurring_50_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(60, 1, '2025-10-01', 'transactions', 'recurring_50_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(61, 1, '2025-10-01', 'transactions', 'recurring_50_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(62, 1, '2025-10-01', 'transactions', 'recurring_50_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-03 02:16:45', '2025-10-03 02:16:45'),
(63, 1, '2025-10-01', 'transactions', 'transaction_9396339592c95127e013ddf34a968a75', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-04 23:19:03', '2025-10-04 23:19:03'),
(64, 1, '2025-10-01', 'transactions', 'transaction_ab86577a42ec51c8017ee4013b7fd0f8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-04 23:25:20', '2025-10-04 23:25:20'),
(65, 1, '2025-10-01', 'transactions', 'recurring_66_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-04 23:25:20', '2025-10-04 23:25:20'),
(66, 1, '2025-10-01', 'transactions', 'recurring_66_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-04 23:25:20', '2025-10-04 23:25:20'),
(67, 1, '2025-10-01', 'transactions', 'recurring_66_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-04 23:25:20', '2025-10-04 23:25:20'),
(68, 1, '2025-10-01', 'transactions', 'recurring_66_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-04 23:25:20', '2025-10-04 23:25:20'),
(69, 1, '2025-10-01', 'transactions', 'transaction_ff478b2ea9354d60179e6ed2e9d6066f', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 09:21:58', '2025-10-05 09:21:58'),
(70, 1, '2025-10-01', 'transactions', 'recurring_71_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 09:21:58', '2025-10-05 09:21:58'),
(71, 1, '2025-10-01', 'transactions', 'recurring_71_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 09:21:58', '2025-10-05 09:21:58'),
(72, 1, '2025-10-01', 'transactions', 'recurring_71_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 09:21:58', '2025-10-05 09:21:58'),
(73, 1, '2025-10-01', 'transactions', 'recurring_71_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 09:21:58', '2025-10-05 09:21:58'),
(74, 1, '2025-10-01', 'transactions', 'transaction_4d3e241db6d0f8bb455a6b7c41047923', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 11:26:35', '2025-10-05 11:26:35'),
(75, 1, '2025-10-01', 'transactions', 'recurring_76_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 11:26:35', '2025-10-05 11:26:35'),
(76, 1, '2025-10-01', 'transactions', 'recurring_76_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 11:26:35', '2025-10-05 11:26:35'),
(77, 1, '2025-10-01', 'transactions', 'recurring_76_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 11:26:35', '2025-10-05 11:26:35'),
(78, 1, '2025-10-01', 'transactions', 'recurring_76_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 11:26:35', '2025-10-05 11:26:35'),
(79, 1, '2025-10-01', 'transactions', 'transaction_c651781258b453238359b56f95b06b80', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 23:10:28', '2025-10-05 23:10:28'),
(80, 1, '2025-10-01', 'transactions', 'recurring_81_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 23:10:28', '2025-10-05 23:10:28'),
(81, 1, '2025-10-01', 'transactions', 'recurring_81_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 23:10:28', '2025-10-05 23:10:28'),
(82, 1, '2025-10-01', 'transactions', 'recurring_81_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 23:10:28', '2025-10-05 23:10:28'),
(83, 1, '2025-10-01', 'transactions', 'recurring_81_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 23:10:28', '2025-10-05 23:10:28'),
(84, 1, '2025-10-01', 'transactions', 'recurring_81_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 23:10:28', '2025-10-05 23:10:28'),
(85, 1, '2025-10-01', 'customers', 'customer_deb4b5639993206a80821e453d898a74', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-05 23:59:39', '2025-10-05 23:59:39'),
(86, 1, '2025-10-01', 'transactions', 'transaction_9c053b47966150ba910840e03feff031', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 00:00:33', '2025-10-06 00:00:33'),
(87, 1, '2025-10-01', 'transactions', 'recurring_87_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 00:00:33', '2025-10-06 00:00:33'),
(88, 1, '2025-10-01', 'transactions', 'recurring_87_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 00:00:33', '2025-10-06 00:00:33'),
(89, 1, '2025-10-01', 'transactions', 'recurring_87_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 00:00:33', '2025-10-06 00:00:33'),
(90, 1, '2025-10-01', 'transactions', 'recurring_87_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 00:00:33', '2025-10-06 00:00:33'),
(91, 1, '2025-10-01', 'transactions', 'transaction_4b0fff1a8c7892871d7960e1010370ea', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 00:11:58', '2025-10-06 00:11:58'),
(92, 1, '2025-10-01', 'customers', 'customer_a4e4921f10440d79387954c6287d328d', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:11:56', '2025-10-06 01:11:56'),
(93, 1, '2025-10-01', 'transactions', 'transaction_43601513155163e730a9f7746dc1c5ac', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(94, 1, '2025-10-01', 'transactions', 'recurring_93_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(95, 1, '2025-10-01', 'transactions', 'recurring_93_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(96, 1, '2025-10-01', 'transactions', 'recurring_93_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(97, 1, '2025-10-01', 'transactions', 'recurring_93_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(98, 1, '2025-10-01', 'transactions', 'recurring_93_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(99, 1, '2025-10-01', 'transactions', 'recurring_93_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(100, 1, '2025-10-01', 'transactions', 'recurring_93_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(101, 1, '2025-10-01', 'transactions', 'recurring_93_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(102, 1, '2025-10-01', 'transactions', 'recurring_93_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(103, 1, '2025-10-01', 'transactions', 'recurring_93_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(104, 1, '2025-10-01', 'transactions', 'recurring_93_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 01:13:40', '2025-10-06 01:13:40'),
(105, 1, '2025-10-01', 'transactions', 'transaction_e5e2904bdb3f10d44a228d987541085f', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(106, 1, '2025-10-01', 'transactions', 'recurring_105_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(107, 1, '2025-10-01', 'transactions', 'recurring_105_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(108, 1, '2025-10-01', 'transactions', 'recurring_105_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(109, 1, '2025-10-01', 'transactions', 'recurring_105_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(110, 1, '2025-10-01', 'transactions', 'recurring_105_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(111, 1, '2025-10-01', 'transactions', 'recurring_105_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(112, 1, '2025-10-01', 'transactions', 'recurring_105_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(113, 1, '2025-10-01', 'transactions', 'recurring_105_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(114, 1, '2025-10-01', 'transactions', 'recurring_105_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(115, 1, '2025-10-01', 'transactions', 'recurring_105_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(116, 1, '2025-10-01', 'transactions', 'recurring_105_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(117, 1, '2025-10-01', 'transactions', 'recurring_105_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(118, 1, '2025-10-01', 'transactions', 'recurring_105_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(119, 1, '2025-10-01', 'transactions', 'recurring_105_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:44:45', '2025-10-06 07:44:45'),
(120, 1, '2025-10-01', 'transactions', 'transaction_17b569ebc7332795f29e5e66dc62d420', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(121, 1, '2025-10-01', 'transactions', 'recurring_120_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(122, 1, '2025-10-01', 'transactions', 'recurring_120_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(123, 1, '2025-10-01', 'transactions', 'recurring_120_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(124, 1, '2025-10-01', 'transactions', 'recurring_120_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(125, 1, '2025-10-01', 'transactions', 'recurring_120_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(126, 1, '2025-10-01', 'transactions', 'recurring_120_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(127, 1, '2025-10-01', 'transactions', 'recurring_120_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(128, 1, '2025-10-01', 'transactions', 'recurring_120_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(129, 1, '2025-10-01', 'transactions', 'recurring_120_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(130, 1, '2025-10-01', 'transactions', 'recurring_120_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(131, 1, '2025-10-01', 'transactions', 'recurring_120_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(132, 1, '2025-10-01', 'transactions', 'recurring_120_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(133, 1, '2025-10-01', 'transactions', 'recurring_120_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:47:50', '2025-10-06 07:47:50'),
(134, 1, '2025-10-01', 'transactions', 'transaction_f8424d2155d40b46fa07578cedde9aca', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(135, 1, '2025-10-01', 'transactions', 'recurring_134_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(136, 1, '2025-10-01', 'transactions', 'recurring_134_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(137, 1, '2025-10-01', 'transactions', 'recurring_134_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(138, 1, '2025-10-01', 'transactions', 'recurring_134_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(139, 1, '2025-10-01', 'transactions', 'recurring_134_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(140, 1, '2025-10-01', 'transactions', 'recurring_134_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(141, 1, '2025-10-01', 'transactions', 'recurring_134_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(142, 1, '2025-10-01', 'transactions', 'recurring_134_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(143, 1, '2025-10-01', 'transactions', 'recurring_134_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(144, 1, '2025-10-01', 'transactions', 'recurring_134_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(145, 1, '2025-10-01', 'transactions', 'recurring_134_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(146, 1, '2025-10-01', 'transactions', 'recurring_134_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(147, 1, '2025-10-01', 'transactions', 'recurring_134_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(148, 1, '2025-10-01', 'transactions', 'recurring_134_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:49:19', '2025-10-06 07:49:19'),
(149, 1, '2025-10-01', 'transactions', 'transaction_c033ca96855595e8c4bb5304c9527e18', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(150, 1, '2025-10-01', 'transactions', 'recurring_149_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(151, 1, '2025-10-01', 'transactions', 'recurring_149_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(152, 1, '2025-10-01', 'transactions', 'recurring_149_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(153, 1, '2025-10-01', 'transactions', 'recurring_149_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(154, 1, '2025-10-01', 'transactions', 'recurring_149_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(155, 1, '2025-10-01', 'transactions', 'recurring_149_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(156, 1, '2025-10-01', 'transactions', 'recurring_149_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(157, 1, '2025-10-01', 'transactions', 'recurring_149_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(158, 1, '2025-10-01', 'transactions', 'recurring_149_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(159, 1, '2025-10-01', 'transactions', 'recurring_149_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(160, 1, '2025-10-01', 'transactions', 'recurring_149_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(161, 1, '2025-10-01', 'transactions', 'recurring_149_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(162, 1, '2025-10-01', 'transactions', 'recurring_149_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(163, 1, '2025-10-01', 'transactions', 'recurring_149_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:50:26', '2025-10-06 07:50:26'),
(164, 1, '2025-10-01', 'transactions', 'transaction_c5e42b31c967ea05e5c6bd9bed5eee79', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(165, 1, '2025-10-01', 'transactions', 'recurring_164_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(166, 1, '2025-10-01', 'transactions', 'recurring_164_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(167, 1, '2025-10-01', 'transactions', 'recurring_164_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(168, 1, '2025-10-01', 'transactions', 'recurring_164_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(169, 1, '2025-10-01', 'transactions', 'recurring_164_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(170, 1, '2025-10-01', 'transactions', 'recurring_164_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(171, 1, '2025-10-01', 'transactions', 'recurring_164_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(172, 1, '2025-10-01', 'transactions', 'recurring_164_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(173, 1, '2025-10-01', 'transactions', 'recurring_164_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(174, 1, '2025-10-01', 'transactions', 'recurring_164_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(175, 1, '2025-10-01', 'transactions', 'recurring_164_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(176, 1, '2025-10-01', 'transactions', 'recurring_164_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(177, 1, '2025-10-01', 'transactions', 'recurring_164_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(178, 1, '2025-10-01', 'transactions', 'recurring_164_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:52:25', '2025-10-06 07:52:25'),
(179, 1, '2025-10-01', 'transactions', 'transaction_73f2240a1ccff9ec0c5149dbee77ab9f', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:55:23', '2025-10-06 07:55:23'),
(180, 1, '2025-10-01', 'transactions', 'recurring_179_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:55:23', '2025-10-06 07:55:23'),
(181, 1, '2025-10-01', 'transactions', 'recurring_179_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:55:23', '2025-10-06 07:55:23'),
(182, 1, '2025-10-01', 'transactions', 'transaction_ae73b0f68aa7b97d61729ffb16454f04', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(183, 1, '2025-10-01', 'transactions', 'recurring_182_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(184, 1, '2025-10-01', 'transactions', 'recurring_182_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(185, 1, '2025-10-01', 'transactions', 'recurring_182_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(186, 1, '2025-10-01', 'transactions', 'recurring_182_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(187, 1, '2025-10-01', 'transactions', 'recurring_182_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(188, 1, '2025-10-01', 'transactions', 'recurring_182_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(189, 1, '2025-10-01', 'transactions', 'recurring_182_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(190, 1, '2025-10-01', 'transactions', 'recurring_182_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(191, 1, '2025-10-01', 'transactions', 'recurring_182_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(192, 1, '2025-10-01', 'transactions', 'recurring_182_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(193, 1, '2025-10-01', 'transactions', 'recurring_182_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(194, 1, '2025-10-01', 'transactions', 'recurring_182_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(195, 1, '2025-10-01', 'transactions', 'recurring_182_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(196, 1, '2025-10-01', 'transactions', 'recurring_182_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(197, 1, '2025-10-01', 'transactions', 'recurring_182_16', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:57:48', '2025-10-06 07:57:48'),
(198, 1, '2025-10-01', 'transactions', 'transaction_6b1d863a2b1697421d58dec2b7e9e755', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(199, 1, '2025-10-01', 'transactions', 'recurring_198_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(200, 1, '2025-10-01', 'transactions', 'recurring_198_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(201, 1, '2025-10-01', 'transactions', 'recurring_198_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(202, 1, '2025-10-01', 'transactions', 'recurring_198_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(203, 1, '2025-10-01', 'transactions', 'recurring_198_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(204, 1, '2025-10-01', 'transactions', 'recurring_198_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(205, 1, '2025-10-01', 'transactions', 'recurring_198_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(206, 1, '2025-10-01', 'transactions', 'recurring_198_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(207, 1, '2025-10-01', 'transactions', 'recurring_198_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(208, 1, '2025-10-01', 'transactions', 'recurring_198_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(209, 1, '2025-10-01', 'transactions', 'recurring_198_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(210, 1, '2025-10-01', 'transactions', 'recurring_198_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(211, 1, '2025-10-01', 'transactions', 'recurring_198_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(212, 1, '2025-10-01', 'transactions', 'recurring_198_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 07:59:27', '2025-10-06 07:59:27'),
(213, 1, '2025-10-01', 'transactions', 'transaction_bc0859f58ecc0d523f887e45c638d9f4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(214, 1, '2025-10-01', 'transactions', 'recurring_213_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(215, 1, '2025-10-01', 'transactions', 'recurring_213_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(216, 1, '2025-10-01', 'transactions', 'recurring_213_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(217, 1, '2025-10-01', 'transactions', 'recurring_213_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(218, 1, '2025-10-01', 'transactions', 'recurring_213_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(219, 1, '2025-10-01', 'transactions', 'recurring_213_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(220, 1, '2025-10-01', 'transactions', 'recurring_213_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12');
INSERT INTO `plan_usage_increments` (`id`, `team_id`, `period_month`, `resource`, `idempotency_key`, `result`, `created_at`, `updated_at`) VALUES
(221, 1, '2025-10-01', 'transactions', 'recurring_213_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(222, 1, '2025-10-01', 'transactions', 'recurring_213_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(223, 1, '2025-10-01', 'transactions', 'recurring_213_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(224, 1, '2025-10-01', 'transactions', 'recurring_213_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(225, 1, '2025-10-01', 'transactions', 'recurring_213_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(226, 1, '2025-10-01', 'transactions', 'recurring_213_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(227, 1, '2025-10-01', 'transactions', 'recurring_213_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:00:12', '2025-10-06 08:00:12'),
(228, 1, '2025-10-01', 'transactions', 'transaction_f265bf3d347801d2b0257fab6d875282', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(229, 1, '2025-10-01', 'transactions', 'recurring_228_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(230, 1, '2025-10-01', 'transactions', 'recurring_228_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(231, 1, '2025-10-01', 'transactions', 'recurring_228_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(232, 1, '2025-10-01', 'transactions', 'recurring_228_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(233, 1, '2025-10-01', 'transactions', 'recurring_228_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(234, 1, '2025-10-01', 'transactions', 'recurring_228_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(235, 1, '2025-10-01', 'transactions', 'recurring_228_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(236, 1, '2025-10-01', 'transactions', 'recurring_228_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(237, 1, '2025-10-01', 'transactions', 'recurring_228_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(238, 1, '2025-10-01', 'transactions', 'recurring_228_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(239, 1, '2025-10-01', 'transactions', 'recurring_228_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(240, 1, '2025-10-01', 'transactions', 'recurring_228_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(241, 1, '2025-10-01', 'transactions', 'recurring_228_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(242, 1, '2025-10-01', 'transactions', 'recurring_228_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:03:14', '2025-10-06 08:03:14'),
(243, 1, '2025-10-01', 'customers', 'customer_8ed36ad60128829be70987b579c90e8b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:08:38', '2025-10-06 08:08:38'),
(244, 1, '2025-10-01', 'transactions', 'transaction_1fccaab67cb8c0995915a29fc07579c5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(245, 1, '2025-10-01', 'transactions', 'recurring_243_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(246, 1, '2025-10-01', 'transactions', 'recurring_243_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(247, 1, '2025-10-01', 'transactions', 'recurring_243_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(248, 1, '2025-10-01', 'transactions', 'recurring_243_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(249, 1, '2025-10-01', 'transactions', 'recurring_243_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(250, 1, '2025-10-01', 'transactions', 'recurring_243_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(251, 1, '2025-10-01', 'transactions', 'recurring_243_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(252, 1, '2025-10-01', 'transactions', 'recurring_243_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(253, 1, '2025-10-01', 'transactions', 'recurring_243_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(254, 1, '2025-10-01', 'transactions', 'recurring_243_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(255, 1, '2025-10-01', 'transactions', 'recurring_243_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(256, 1, '2025-10-01', 'transactions', 'recurring_243_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(257, 1, '2025-10-01', 'transactions', 'recurring_243_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(258, 1, '2025-10-01', 'transactions', 'recurring_243_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:09:20', '2025-10-06 08:09:20'),
(259, 1, '2025-10-01', 'transactions', 'transaction_b8e02d0bc1cc711f9756b3eb4a33461b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(260, 1, '2025-10-01', 'transactions', 'recurring_258_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(261, 1, '2025-10-01', 'transactions', 'recurring_258_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(262, 1, '2025-10-01', 'transactions', 'recurring_258_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(263, 1, '2025-10-01', 'transactions', 'recurring_258_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(264, 1, '2025-10-01', 'transactions', 'recurring_258_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(265, 1, '2025-10-01', 'transactions', 'recurring_258_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(266, 1, '2025-10-01', 'transactions', 'recurring_258_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(267, 1, '2025-10-01', 'transactions', 'recurring_258_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(268, 1, '2025-10-01', 'transactions', 'recurring_258_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(269, 1, '2025-10-01', 'transactions', 'recurring_258_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(270, 1, '2025-10-01', 'transactions', 'recurring_258_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(271, 1, '2025-10-01', 'transactions', 'recurring_258_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(272, 1, '2025-10-01', 'transactions', 'recurring_258_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(273, 1, '2025-10-01', 'transactions', 'recurring_258_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:13:55', '2025-10-06 08:13:55'),
(274, 1, '2025-10-01', 'transactions', 'transaction_90a76993b4fb3fbc1e1f79a799d59919', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(275, 1, '2025-10-01', 'transactions', 'recurring_273_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(276, 1, '2025-10-01', 'transactions', 'recurring_273_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(277, 1, '2025-10-01', 'transactions', 'recurring_273_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(278, 1, '2025-10-01', 'transactions', 'recurring_273_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(279, 1, '2025-10-01', 'transactions', 'recurring_273_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(280, 1, '2025-10-01', 'transactions', 'recurring_273_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(281, 1, '2025-10-01', 'transactions', 'recurring_273_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(282, 1, '2025-10-01', 'transactions', 'recurring_273_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(283, 1, '2025-10-01', 'transactions', 'recurring_273_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(284, 1, '2025-10-01', 'transactions', 'recurring_273_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(285, 1, '2025-10-01', 'transactions', 'recurring_273_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(286, 1, '2025-10-01', 'transactions', 'recurring_273_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(287, 1, '2025-10-01', 'transactions', 'recurring_273_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(288, 1, '2025-10-01', 'transactions', 'recurring_273_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:17:05', '2025-10-06 08:17:05'),
(289, 1, '2025-10-01', 'transactions', 'transaction_dbc4a53630127cac75b3779c44b66351', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(290, 1, '2025-10-01', 'transactions', 'recurring_288_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(291, 1, '2025-10-01', 'transactions', 'recurring_288_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(292, 1, '2025-10-01', 'transactions', 'recurring_288_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(293, 1, '2025-10-01', 'transactions', 'recurring_288_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(294, 1, '2025-10-01', 'transactions', 'recurring_288_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(295, 1, '2025-10-01', 'transactions', 'recurring_288_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(296, 1, '2025-10-01', 'transactions', 'recurring_288_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(297, 1, '2025-10-01', 'transactions', 'recurring_288_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(298, 1, '2025-10-01', 'transactions', 'recurring_288_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(299, 1, '2025-10-01', 'transactions', 'recurring_288_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(300, 1, '2025-10-01', 'transactions', 'recurring_288_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(301, 1, '2025-10-01', 'transactions', 'recurring_288_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(302, 1, '2025-10-01', 'transactions', 'recurring_288_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(303, 1, '2025-10-01', 'transactions', 'recurring_288_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:19:26', '2025-10-06 08:19:26'),
(304, 1, '2025-10-01', 'transactions', 'transaction_b01b334b029ad5d3af9d852e095770ae', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(305, 1, '2025-10-01', 'transactions', 'recurring_303_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(306, 1, '2025-10-01', 'transactions', 'recurring_303_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(307, 1, '2025-10-01', 'transactions', 'recurring_303_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(308, 1, '2025-10-01', 'transactions', 'recurring_303_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(309, 1, '2025-10-01', 'transactions', 'recurring_303_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(310, 1, '2025-10-01', 'transactions', 'recurring_303_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(311, 1, '2025-10-01', 'transactions', 'recurring_303_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(312, 1, '2025-10-01', 'transactions', 'recurring_303_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(313, 1, '2025-10-01', 'transactions', 'recurring_303_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(314, 1, '2025-10-01', 'transactions', 'recurring_303_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(315, 1, '2025-10-01', 'transactions', 'recurring_303_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(316, 1, '2025-10-01', 'transactions', 'recurring_303_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(317, 1, '2025-10-01', 'transactions', 'recurring_303_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(318, 1, '2025-10-01', 'transactions', 'recurring_303_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:23:34', '2025-10-06 08:23:34'),
(319, 1, '2025-10-01', 'transactions', 'transaction_bbe367aecd43a2755fa3ad1bb79c21f2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(320, 1, '2025-10-01', 'transactions', 'recurring_318_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(321, 1, '2025-10-01', 'transactions', 'recurring_318_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(322, 1, '2025-10-01', 'transactions', 'recurring_318_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(323, 1, '2025-10-01', 'transactions', 'recurring_318_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(324, 1, '2025-10-01', 'transactions', 'recurring_318_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(325, 1, '2025-10-01', 'transactions', 'recurring_318_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(326, 1, '2025-10-01', 'transactions', 'recurring_318_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(327, 1, '2025-10-01', 'transactions', 'recurring_318_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(328, 1, '2025-10-01', 'transactions', 'recurring_318_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(329, 1, '2025-10-01', 'transactions', 'recurring_318_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(330, 1, '2025-10-01', 'transactions', 'recurring_318_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(331, 1, '2025-10-01', 'transactions', 'recurring_318_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(332, 1, '2025-10-01', 'transactions', 'recurring_318_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(333, 1, '2025-10-01', 'transactions', 'recurring_318_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:26:25', '2025-10-06 08:26:25'),
(334, 1, '2025-10-01', 'customers', 'customer_654aed580262859e760fc15c6de891e3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:32:39', '2025-10-06 08:32:39'),
(335, 1, '2025-10-01', 'transactions', 'transaction_4121be9fc70b4351f983c62dacdfeec8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(336, 1, '2025-10-01', 'transactions', 'recurring_333_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(337, 1, '2025-10-01', 'transactions', 'recurring_333_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(338, 1, '2025-10-01', 'transactions', 'recurring_333_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(339, 1, '2025-10-01', 'transactions', 'recurring_333_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(340, 1, '2025-10-01', 'transactions', 'recurring_333_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(341, 1, '2025-10-01', 'transactions', 'recurring_333_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(342, 1, '2025-10-01', 'transactions', 'recurring_333_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(343, 1, '2025-10-01', 'transactions', 'recurring_333_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(344, 1, '2025-10-01', 'transactions', 'recurring_333_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(345, 1, '2025-10-01', 'transactions', 'recurring_333_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(346, 1, '2025-10-01', 'transactions', 'recurring_333_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(347, 1, '2025-10-01', 'transactions', 'recurring_333_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(348, 1, '2025-10-01', 'transactions', 'recurring_333_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(349, 1, '2025-10-01', 'transactions', 'recurring_333_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:34:23', '2025-10-06 08:34:23'),
(350, 1, '2025-10-01', 'transactions', 'transaction_4315f7a7795a6f6d190feeb2fd7f932e', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(351, 1, '2025-10-01', 'transactions', 'recurring_348_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(352, 1, '2025-10-01', 'transactions', 'recurring_348_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(353, 1, '2025-10-01', 'transactions', 'recurring_348_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(354, 1, '2025-10-01', 'transactions', 'recurring_348_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(355, 1, '2025-10-01', 'transactions', 'recurring_348_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(356, 1, '2025-10-01', 'transactions', 'recurring_348_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(357, 1, '2025-10-01', 'transactions', 'recurring_348_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(358, 1, '2025-10-01', 'transactions', 'recurring_348_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(359, 1, '2025-10-01', 'transactions', 'recurring_348_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(360, 1, '2025-10-01', 'transactions', 'recurring_348_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(361, 1, '2025-10-01', 'transactions', 'recurring_348_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(362, 1, '2025-10-01', 'transactions', 'recurring_348_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(363, 1, '2025-10-01', 'transactions', 'recurring_348_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(364, 1, '2025-10-01', 'transactions', 'recurring_348_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:36:30', '2025-10-06 08:36:30'),
(365, 1, '2025-10-01', 'transactions', 'transaction_05d49bd2ba74080e6eacba98e06c1c89', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(366, 1, '2025-10-01', 'transactions', 'recurring_363_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(367, 1, '2025-10-01', 'transactions', 'recurring_363_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(368, 1, '2025-10-01', 'transactions', 'recurring_363_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(369, 1, '2025-10-01', 'transactions', 'recurring_363_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(370, 1, '2025-10-01', 'transactions', 'recurring_363_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(371, 1, '2025-10-01', 'transactions', 'recurring_363_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(372, 1, '2025-10-01', 'transactions', 'recurring_363_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(373, 1, '2025-10-01', 'transactions', 'recurring_363_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(374, 1, '2025-10-01', 'transactions', 'recurring_363_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(375, 1, '2025-10-01', 'transactions', 'recurring_363_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(376, 1, '2025-10-01', 'transactions', 'recurring_363_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(377, 1, '2025-10-01', 'transactions', 'recurring_363_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(378, 1, '2025-10-01', 'transactions', 'recurring_363_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(379, 1, '2025-10-01', 'transactions', 'recurring_363_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 08:37:43', '2025-10-06 08:37:43'),
(380, 1, '2025-10-01', 'customers', 'customer_721717dbbd5061efd5525e5f1d86a21c', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:06', '2025-10-06 15:32:06'),
(381, 1, '2025-10-01', 'transactions', 'transaction_55cb0e8db8386cadb01005a328b82d49', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(382, 1, '2025-10-01', 'transactions', 'recurring_378_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(383, 1, '2025-10-01', 'transactions', 'recurring_378_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(384, 1, '2025-10-01', 'transactions', 'recurring_378_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(385, 1, '2025-10-01', 'transactions', 'recurring_378_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(386, 1, '2025-10-01', 'transactions', 'recurring_378_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(387, 1, '2025-10-01', 'transactions', 'recurring_378_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(388, 1, '2025-10-01', 'transactions', 'recurring_378_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(389, 1, '2025-10-01', 'transactions', 'recurring_378_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(390, 1, '2025-10-01', 'transactions', 'recurring_378_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(391, 1, '2025-10-01', 'transactions', 'recurring_378_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(392, 1, '2025-10-01', 'transactions', 'recurring_378_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(393, 1, '2025-10-01', 'transactions', 'recurring_378_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(394, 1, '2025-10-01', 'transactions', 'recurring_378_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(395, 1, '2025-10-01', 'transactions', 'recurring_378_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 15:32:37', '2025-10-06 15:32:37'),
(396, 1, '2025-10-01', 'customers', 'customer_99665a88b6f7f06d25410eca9d314757', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 21:45:37', '2025-10-06 21:45:37'),
(397, 1, '2025-10-01', 'transactions', 'transaction_ff86bd410a88115a6438fa90efa9091c', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(398, 1, '2025-10-01', 'transactions', 'recurring_393_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(399, 1, '2025-10-01', 'transactions', 'recurring_393_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(400, 1, '2025-10-01', 'transactions', 'recurring_393_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(401, 1, '2025-10-01', 'transactions', 'recurring_393_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(402, 1, '2025-10-01', 'transactions', 'recurring_393_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(403, 1, '2025-10-01', 'transactions', 'recurring_393_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(404, 1, '2025-10-01', 'transactions', 'recurring_393_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(405, 1, '2025-10-01', 'transactions', 'recurring_393_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(406, 1, '2025-10-01', 'transactions', 'recurring_393_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(407, 1, '2025-10-01', 'transactions', 'recurring_393_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(408, 1, '2025-10-01', 'transactions', 'recurring_393_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(409, 1, '2025-10-01', 'transactions', 'recurring_393_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(410, 1, '2025-10-01', 'transactions', 'recurring_393_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(411, 1, '2025-10-01', 'transactions', 'recurring_393_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-06 22:01:35', '2025-10-06 22:01:35'),
(412, 1, '2025-10-01', 'customers', 'customer_3044737899b957f04149e6e82490ba85', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:07:19', '2025-10-07 18:07:19'),
(413, 1, '2025-10-01', 'transactions', 'transaction_8339bed80556720509dc0442c93a6430', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(414, 1, '2025-10-01', 'transactions', 'recurring_408_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(415, 1, '2025-10-01', 'transactions', 'recurring_408_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(416, 1, '2025-10-01', 'transactions', 'recurring_408_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(417, 1, '2025-10-01', 'transactions', 'recurring_408_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(418, 1, '2025-10-01', 'transactions', 'recurring_408_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(419, 1, '2025-10-01', 'transactions', 'recurring_408_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(420, 1, '2025-10-01', 'transactions', 'recurring_408_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(421, 1, '2025-10-01', 'transactions', 'recurring_408_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(422, 1, '2025-10-01', 'transactions', 'recurring_408_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(423, 1, '2025-10-01', 'transactions', 'recurring_408_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(424, 1, '2025-10-01', 'transactions', 'recurring_408_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(425, 1, '2025-10-01', 'transactions', 'recurring_408_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(426, 1, '2025-10-01', 'transactions', 'recurring_408_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(427, 1, '2025-10-01', 'transactions', 'recurring_408_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:08:26', '2025-10-07 18:08:26'),
(428, 1, '2025-10-01', 'customers', 'customer_c4f1d38853c05fca7cea8745971e004e', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:12:10', '2025-10-07 18:12:10'),
(429, 1, '2025-10-01', 'transactions', 'transaction_f79a14ca86266d2c9ab4daa0a83672a9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(430, 1, '2025-10-01', 'transactions', 'recurring_423_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(431, 1, '2025-10-01', 'transactions', 'recurring_423_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(432, 1, '2025-10-01', 'transactions', 'recurring_423_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(433, 1, '2025-10-01', 'transactions', 'recurring_423_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(434, 1, '2025-10-01', 'transactions', 'recurring_423_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(435, 1, '2025-10-01', 'transactions', 'recurring_423_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(436, 1, '2025-10-01', 'transactions', 'recurring_423_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(437, 1, '2025-10-01', 'transactions', 'recurring_423_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(438, 1, '2025-10-01', 'transactions', 'recurring_423_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(439, 1, '2025-10-01', 'transactions', 'recurring_423_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39');
INSERT INTO `plan_usage_increments` (`id`, `team_id`, `period_month`, `resource`, `idempotency_key`, `result`, `created_at`, `updated_at`) VALUES
(440, 1, '2025-10-01', 'transactions', 'recurring_423_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(441, 1, '2025-10-01', 'transactions', 'recurring_423_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(442, 1, '2025-10-01', 'transactions', 'recurring_423_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(443, 1, '2025-10-01', 'transactions', 'recurring_423_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 18:13:39', '2025-10-07 18:13:39'),
(444, 1, '2025-10-01', 'customers', 'customer_ca30d944215f3bb9696db6ac25e37475', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:28:49', '2025-10-07 19:28:49'),
(445, 1, '2025-10-01', 'transactions', 'transaction_9c095e0ac38358b8bd287017737c722b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(446, 1, '2025-10-01', 'transactions', 'recurring_438_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(447, 1, '2025-10-01', 'transactions', 'recurring_438_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(448, 1, '2025-10-01', 'transactions', 'recurring_438_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(449, 1, '2025-10-01', 'transactions', 'recurring_438_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(450, 1, '2025-10-01', 'transactions', 'recurring_438_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(451, 1, '2025-10-01', 'transactions', 'recurring_438_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(452, 1, '2025-10-01', 'transactions', 'recurring_438_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(453, 1, '2025-10-01', 'transactions', 'recurring_438_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(454, 1, '2025-10-01', 'transactions', 'recurring_438_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(455, 1, '2025-10-01', 'transactions', 'recurring_438_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(456, 1, '2025-10-01', 'transactions', 'recurring_438_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(457, 1, '2025-10-01', 'transactions', 'recurring_438_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(458, 1, '2025-10-01', 'transactions', 'recurring_438_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(459, 1, '2025-10-01', 'transactions', 'recurring_438_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:29:48', '2025-10-07 19:29:48'),
(460, 1, '2025-10-01', 'customers', 'customer_eaaf2f6afcb9e68a19463d406131b166', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:53:39', '2025-10-07 19:53:39'),
(461, 1, '2025-10-01', 'transactions', 'transaction_6fa32105033220b78e7bd2e7ddc9d31e', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(462, 1, '2025-10-01', 'transactions', 'recurring_453_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(463, 1, '2025-10-01', 'transactions', 'recurring_453_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(464, 1, '2025-10-01', 'transactions', 'recurring_453_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(465, 1, '2025-10-01', 'transactions', 'recurring_453_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(466, 1, '2025-10-01', 'transactions', 'recurring_453_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(467, 1, '2025-10-01', 'transactions', 'recurring_453_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(468, 1, '2025-10-01', 'transactions', 'recurring_453_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(469, 1, '2025-10-01', 'transactions', 'recurring_453_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(470, 1, '2025-10-01', 'transactions', 'recurring_453_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(471, 1, '2025-10-01', 'transactions', 'recurring_453_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(472, 1, '2025-10-01', 'transactions', 'recurring_453_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(473, 1, '2025-10-01', 'transactions', 'recurring_453_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(474, 1, '2025-10-01', 'transactions', 'recurring_453_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(475, 1, '2025-10-01', 'transactions', 'recurring_453_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 19:54:49', '2025-10-07 19:54:49'),
(476, 1, '2025-10-01', 'customers', 'customer_c4bfb14a9f5c8b389c7f0daac32f674b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:14', '2025-10-07 21:13:14'),
(477, 1, '2025-10-01', 'transactions', 'transaction_4712393f9d2c20b4f32149abb19f92ad', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(478, 1, '2025-10-01', 'transactions', 'recurring_468_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(479, 1, '2025-10-01', 'transactions', 'recurring_468_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(480, 1, '2025-10-01', 'transactions', 'recurring_468_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(481, 1, '2025-10-01', 'transactions', 'recurring_468_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(482, 1, '2025-10-01', 'transactions', 'recurring_468_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(483, 1, '2025-10-01', 'transactions', 'recurring_468_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(484, 1, '2025-10-01', 'transactions', 'recurring_468_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(485, 1, '2025-10-01', 'transactions', 'recurring_468_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(486, 1, '2025-10-01', 'transactions', 'recurring_468_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(487, 1, '2025-10-01', 'transactions', 'recurring_468_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(488, 1, '2025-10-01', 'transactions', 'recurring_468_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(489, 1, '2025-10-01', 'transactions', 'recurring_468_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(490, 1, '2025-10-01', 'transactions', 'recurring_468_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(491, 1, '2025-10-01', 'transactions', 'recurring_468_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:13:54', '2025-10-07 21:13:54'),
(492, 1, '2025-10-01', 'transactions', 'transaction_1a3c039d2815c62d23624e602654f1c5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(493, 1, '2025-10-01', 'transactions', 'recurring_483_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(494, 1, '2025-10-01', 'transactions', 'recurring_483_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(495, 1, '2025-10-01', 'transactions', 'recurring_483_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(496, 1, '2025-10-01', 'transactions', 'recurring_483_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(497, 1, '2025-10-01', 'transactions', 'recurring_483_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(498, 1, '2025-10-01', 'transactions', 'recurring_483_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(499, 1, '2025-10-01', 'transactions', 'recurring_483_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(500, 1, '2025-10-01', 'transactions', 'recurring_483_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(501, 1, '2025-10-01', 'transactions', 'recurring_483_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(502, 1, '2025-10-01', 'transactions', 'recurring_483_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(503, 1, '2025-10-01', 'transactions', 'recurring_483_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(504, 1, '2025-10-01', 'transactions', 'recurring_483_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(505, 1, '2025-10-01', 'transactions', 'recurring_483_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(506, 1, '2025-10-01', 'transactions', 'recurring_483_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:21:57', '2025-10-07 21:21:57'),
(507, 1, '2025-10-01', 'transactions', 'transaction_2829ad3de05e22537bf558065ce5b661', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(508, 1, '2025-10-01', 'transactions', 'recurring_498_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(509, 1, '2025-10-01', 'transactions', 'recurring_498_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(510, 1, '2025-10-01', 'transactions', 'recurring_498_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(511, 1, '2025-10-01', 'transactions', 'recurring_498_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(512, 1, '2025-10-01', 'transactions', 'recurring_498_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(513, 1, '2025-10-01', 'transactions', 'recurring_498_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(514, 1, '2025-10-01', 'transactions', 'recurring_498_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(515, 1, '2025-10-01', 'transactions', 'recurring_498_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(516, 1, '2025-10-01', 'transactions', 'recurring_498_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(517, 1, '2025-10-01', 'transactions', 'recurring_498_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(518, 1, '2025-10-01', 'transactions', 'recurring_498_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(519, 1, '2025-10-01', 'transactions', 'recurring_498_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(520, 1, '2025-10-01', 'transactions', 'recurring_498_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(521, 1, '2025-10-01', 'transactions', 'recurring_498_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-07 21:23:55', '2025-10-07 21:23:55'),
(522, 1, '2025-10-01', 'transactions', 'transaction_711784a81970c22ec89e747468e654bd', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-08 00:41:14', '2025-10-08 00:41:14'),
(523, 1, '2025-10-01', 'transactions', 'transaction_1257ba925b3f0da79193ac003b195485', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:22:27', '2025-10-09 17:22:27'),
(524, 1, '2025-10-01', 'customers', 'customer_0f8ae3083c8486892a6c2161c36c614d', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:52:58', '2025-10-09 17:52:58'),
(525, 1, '2025-10-01', 'transactions', 'transaction_f45d17912fe63653540f764385214887', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(526, 1, '2025-10-01', 'transactions', 'recurring_515_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(527, 1, '2025-10-01', 'transactions', 'recurring_515_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(528, 1, '2025-10-01', 'transactions', 'recurring_515_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(529, 1, '2025-10-01', 'transactions', 'recurring_515_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(530, 1, '2025-10-01', 'transactions', 'recurring_515_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(531, 1, '2025-10-01', 'transactions', 'recurring_515_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(532, 1, '2025-10-01', 'transactions', 'recurring_515_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(533, 1, '2025-10-01', 'transactions', 'recurring_515_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(534, 1, '2025-10-01', 'transactions', 'recurring_515_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(535, 1, '2025-10-01', 'transactions', 'recurring_515_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(536, 1, '2025-10-01', 'transactions', 'recurring_515_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(537, 1, '2025-10-01', 'transactions', 'recurring_515_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(538, 1, '2025-10-01', 'transactions', 'recurring_515_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(539, 1, '2025-10-01', 'transactions', 'recurring_515_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 17:53:31', '2025-10-09 17:53:31'),
(540, 1, '2025-10-01', 'transactions', 'transaction_9e28b8d3aef604f475e17b7edea5c421', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(541, 1, '2025-10-01', 'transactions', 'recurring_530_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(542, 1, '2025-10-01', 'transactions', 'recurring_530_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(543, 1, '2025-10-01', 'transactions', 'recurring_530_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(544, 1, '2025-10-01', 'transactions', 'recurring_530_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(545, 1, '2025-10-01', 'transactions', 'recurring_530_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(546, 1, '2025-10-01', 'transactions', 'recurring_530_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(547, 1, '2025-10-01', 'transactions', 'recurring_530_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(548, 1, '2025-10-01', 'transactions', 'recurring_530_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(549, 1, '2025-10-01', 'transactions', 'recurring_530_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(550, 1, '2025-10-01', 'transactions', 'recurring_530_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(551, 1, '2025-10-01', 'transactions', 'recurring_530_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(552, 1, '2025-10-01', 'transactions', 'recurring_530_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(553, 1, '2025-10-01', 'transactions', 'recurring_530_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(554, 1, '2025-10-01', 'transactions', 'recurring_530_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:00:25', '2025-10-09 18:00:25'),
(555, 1, '2025-10-01', 'transactions', 'transaction_a32234f11e5ac94074cc29f8940e1d78', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(556, 1, '2025-10-01', 'transactions', 'recurring_545_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(557, 1, '2025-10-01', 'transactions', 'recurring_545_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(558, 1, '2025-10-01', 'transactions', 'recurring_545_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(559, 1, '2025-10-01', 'transactions', 'recurring_545_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(560, 1, '2025-10-01', 'transactions', 'recurring_545_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(561, 1, '2025-10-01', 'transactions', 'recurring_545_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(562, 1, '2025-10-01', 'transactions', 'recurring_545_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(563, 1, '2025-10-01', 'transactions', 'recurring_545_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(564, 1, '2025-10-01', 'transactions', 'recurring_545_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(565, 1, '2025-10-01', 'transactions', 'recurring_545_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(566, 1, '2025-10-01', 'transactions', 'recurring_545_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(567, 1, '2025-10-01', 'transactions', 'recurring_545_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(568, 1, '2025-10-01', 'transactions', 'recurring_545_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(569, 1, '2025-10-01', 'transactions', 'recurring_545_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:05:16', '2025-10-09 18:05:16'),
(570, 1, '2025-10-01', 'transactions', 'transaction_33a2756964c05445f575e1731c55a88b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(571, 1, '2025-10-01', 'transactions', 'recurring_560_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(572, 1, '2025-10-01', 'transactions', 'recurring_560_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(573, 1, '2025-10-01', 'transactions', 'recurring_560_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(574, 1, '2025-10-01', 'transactions', 'recurring_560_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(575, 1, '2025-10-01', 'transactions', 'recurring_560_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(576, 1, '2025-10-01', 'transactions', 'recurring_560_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(577, 1, '2025-10-01', 'transactions', 'recurring_560_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(578, 1, '2025-10-01', 'transactions', 'recurring_560_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(579, 1, '2025-10-01', 'transactions', 'recurring_560_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(580, 1, '2025-10-01', 'transactions', 'recurring_560_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(581, 1, '2025-10-01', 'transactions', 'recurring_560_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(582, 1, '2025-10-01', 'transactions', 'recurring_560_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(583, 1, '2025-10-01', 'transactions', 'recurring_560_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(584, 1, '2025-10-01', 'transactions', 'recurring_560_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:12:30', '2025-10-09 18:12:30'),
(585, 1, '2025-10-01', 'transactions', 'transaction_1c3dd3265c748c75da4c97306ff86a10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(586, 1, '2025-10-01', 'transactions', 'recurring_575_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(587, 1, '2025-10-01', 'transactions', 'recurring_575_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(588, 1, '2025-10-01', 'transactions', 'recurring_575_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(589, 1, '2025-10-01', 'transactions', 'recurring_575_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(590, 1, '2025-10-01', 'transactions', 'recurring_575_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(591, 1, '2025-10-01', 'transactions', 'recurring_575_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(592, 1, '2025-10-01', 'transactions', 'recurring_575_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(593, 1, '2025-10-01', 'transactions', 'recurring_575_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(594, 1, '2025-10-01', 'transactions', 'recurring_575_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(595, 1, '2025-10-01', 'transactions', 'recurring_575_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:52', '2025-10-09 18:13:52'),
(596, 1, '2025-10-01', 'transactions', 'recurring_575_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:53', '2025-10-09 18:13:53'),
(597, 1, '2025-10-01', 'transactions', 'recurring_575_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:53', '2025-10-09 18:13:53'),
(598, 1, '2025-10-01', 'transactions', 'recurring_575_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:53', '2025-10-09 18:13:53'),
(599, 1, '2025-10-01', 'transactions', 'recurring_575_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:13:53', '2025-10-09 18:13:53'),
(600, 1, '2025-10-01', 'transactions', 'transaction_f9e719007ae6b46da08cf4e22ae2ec9a', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(601, 1, '2025-10-01', 'transactions', 'recurring_590_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(602, 1, '2025-10-01', 'transactions', 'recurring_590_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(603, 1, '2025-10-01', 'transactions', 'recurring_590_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(604, 1, '2025-10-01', 'transactions', 'recurring_590_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(605, 1, '2025-10-01', 'transactions', 'recurring_590_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(606, 1, '2025-10-01', 'transactions', 'recurring_590_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(607, 1, '2025-10-01', 'transactions', 'recurring_590_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(608, 1, '2025-10-01', 'transactions', 'recurring_590_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(609, 1, '2025-10-01', 'transactions', 'recurring_590_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(610, 1, '2025-10-01', 'transactions', 'recurring_590_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(611, 1, '2025-10-01', 'transactions', 'recurring_590_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(612, 1, '2025-10-01', 'transactions', 'recurring_590_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(613, 1, '2025-10-01', 'transactions', 'recurring_590_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(614, 1, '2025-10-01', 'transactions', 'recurring_590_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:16:40', '2025-10-09 18:16:40'),
(615, 1, '2025-10-01', 'transactions', 'transaction_82afdf879346c2dcaf25b8b6a94283f9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(616, 1, '2025-10-01', 'transactions', 'recurring_605_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(617, 1, '2025-10-01', 'transactions', 'recurring_605_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(618, 1, '2025-10-01', 'transactions', 'recurring_605_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(619, 1, '2025-10-01', 'transactions', 'recurring_605_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(620, 1, '2025-10-01', 'transactions', 'recurring_605_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(621, 1, '2025-10-01', 'transactions', 'recurring_605_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(622, 1, '2025-10-01', 'transactions', 'recurring_605_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(623, 1, '2025-10-01', 'transactions', 'recurring_605_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(624, 1, '2025-10-01', 'transactions', 'recurring_605_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(625, 1, '2025-10-01', 'transactions', 'recurring_605_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(626, 1, '2025-10-01', 'transactions', 'recurring_605_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(627, 1, '2025-10-01', 'transactions', 'recurring_605_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(628, 1, '2025-10-01', 'transactions', 'recurring_605_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(629, 1, '2025-10-01', 'transactions', 'recurring_605_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:23:05', '2025-10-09 18:23:05'),
(630, 1, '2025-10-01', 'customers', 'customer_9d5ca015a9aef312a47820f9b4971802', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 18:58:07', '2025-10-09 18:58:07'),
(631, 1, '2025-10-01', 'transactions', 'transaction_2f3f97c43d9605de70c6d47186288a3d', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:01:22', '2025-10-09 19:01:22'),
(632, 1, '2025-10-01', 'transactions', 'transaction_6bf03d388b41b19873e6e05b58962124', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(633, 1, '2025-10-01', 'transactions', 'recurring_621_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(634, 1, '2025-10-01', 'transactions', 'recurring_621_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(635, 1, '2025-10-01', 'transactions', 'recurring_621_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(636, 1, '2025-10-01', 'transactions', 'recurring_621_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(637, 1, '2025-10-01', 'transactions', 'recurring_621_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(638, 1, '2025-10-01', 'transactions', 'recurring_621_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(639, 1, '2025-10-01', 'transactions', 'recurring_621_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(640, 1, '2025-10-01', 'transactions', 'recurring_621_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(641, 1, '2025-10-01', 'transactions', 'recurring_621_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(642, 1, '2025-10-01', 'transactions', 'recurring_621_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(643, 1, '2025-10-01', 'transactions', 'recurring_621_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(644, 1, '2025-10-01', 'transactions', 'recurring_621_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(645, 1, '2025-10-01', 'transactions', 'recurring_621_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-09 19:02:06', '2025-10-09 19:02:06'),
(646, 1, '2025-10-01', 'customers', 'customer_10f25e38c97e2ac9a37a10259750c5cc', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:40:09', '2025-10-10 09:40:09'),
(647, 1, '2025-10-01', 'transactions', 'transaction_6b0de780288f8fd71cad3d1e70291266', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(648, 1, '2025-10-01', 'transactions', 'recurring_635_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(649, 1, '2025-10-01', 'transactions', 'recurring_635_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(650, 1, '2025-10-01', 'transactions', 'recurring_635_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(651, 1, '2025-10-01', 'transactions', 'recurring_635_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(652, 1, '2025-10-01', 'transactions', 'recurring_635_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(653, 1, '2025-10-01', 'transactions', 'recurring_635_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(654, 1, '2025-10-01', 'transactions', 'recurring_635_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(655, 1, '2025-10-01', 'transactions', 'recurring_635_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(656, 1, '2025-10-01', 'transactions', 'recurring_635_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(657, 1, '2025-10-01', 'transactions', 'recurring_635_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(658, 1, '2025-10-01', 'transactions', 'recurring_635_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39');
INSERT INTO `plan_usage_increments` (`id`, `team_id`, `period_month`, `resource`, `idempotency_key`, `result`, `created_at`, `updated_at`) VALUES
(659, 1, '2025-10-01', 'transactions', 'recurring_635_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(660, 1, '2025-10-01', 'transactions', 'recurring_635_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(661, 1, '2025-10-01', 'transactions', 'recurring_635_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 09:41:39', '2025-10-10 09:41:39'),
(662, 1, '2025-10-01', 'customers', 'customer_703c5abb00e379cd8c4acebbfe2819e7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:01', '2025-10-10 10:33:01'),
(663, 1, '2025-10-01', 'transactions', 'transaction_34a44762a6db23d9112a3e17022d62c6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:32', '2025-10-10 10:33:32'),
(664, 1, '2025-10-01', 'transactions', 'recurring_650_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:32', '2025-10-10 10:33:32'),
(665, 1, '2025-10-01', 'transactions', 'recurring_650_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:32', '2025-10-10 10:33:32'),
(666, 1, '2025-10-01', 'transactions', 'recurring_650_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:32', '2025-10-10 10:33:32'),
(667, 1, '2025-10-01', 'transactions', 'recurring_650_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:32', '2025-10-10 10:33:32'),
(668, 1, '2025-10-01', 'transactions', 'recurring_650_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:32', '2025-10-10 10:33:32'),
(669, 1, '2025-10-01', 'transactions', 'recurring_650_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:32', '2025-10-10 10:33:32'),
(670, 1, '2025-10-01', 'transactions', 'recurring_650_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:33', '2025-10-10 10:33:33'),
(671, 1, '2025-10-01', 'transactions', 'recurring_650_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:33', '2025-10-10 10:33:33'),
(672, 1, '2025-10-01', 'transactions', 'recurring_650_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:33', '2025-10-10 10:33:33'),
(673, 1, '2025-10-01', 'transactions', 'recurring_650_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:33', '2025-10-10 10:33:33'),
(674, 1, '2025-10-01', 'transactions', 'recurring_650_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:33', '2025-10-10 10:33:33'),
(675, 1, '2025-10-01', 'transactions', 'recurring_650_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:33', '2025-10-10 10:33:33'),
(676, 1, '2025-10-01', 'transactions', 'recurring_650_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:33', '2025-10-10 10:33:33'),
(677, 1, '2025-10-01', 'transactions', 'recurring_650_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 10:33:33', '2025-10-10 10:33:33'),
(678, 1, '2025-10-01', 'customers', 'customer_76572edc4c0d6edf1b8250560dc9455c', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:00:54', '2025-10-10 11:00:54'),
(679, 1, '2025-10-01', 'transactions', 'transaction_17693a282f8452f1b0d7b35fc3fd61fd', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(680, 1, '2025-10-01', 'transactions', 'recurring_665_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(681, 1, '2025-10-01', 'transactions', 'recurring_665_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(682, 1, '2025-10-01', 'transactions', 'recurring_665_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(683, 1, '2025-10-01', 'transactions', 'recurring_665_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(684, 1, '2025-10-01', 'transactions', 'recurring_665_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(685, 1, '2025-10-01', 'transactions', 'recurring_665_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(686, 1, '2025-10-01', 'transactions', 'recurring_665_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(687, 1, '2025-10-01', 'transactions', 'recurring_665_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(688, 1, '2025-10-01', 'transactions', 'recurring_665_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(689, 1, '2025-10-01', 'transactions', 'recurring_665_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(690, 1, '2025-10-01', 'transactions', 'recurring_665_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(691, 1, '2025-10-01', 'transactions', 'recurring_665_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(692, 1, '2025-10-01', 'transactions', 'recurring_665_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(693, 1, '2025-10-01', 'transactions', 'recurring_665_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:01:36', '2025-10-10 11:01:36'),
(694, 1, '2025-10-01', 'customers', 'customer_01d4118364a892fc40a2984d03dbee2b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:21:54', '2025-10-10 11:21:54'),
(695, 1, '2025-10-01', 'transactions', 'transaction_317725e7c1ae5f1c200b7112fcdca3b6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:03', '2025-10-10 11:24:03'),
(696, 1, '2025-10-01', 'transactions', 'transaction_d613aad74caef15324e3f7170a67909d', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(697, 1, '2025-10-01', 'transactions', 'recurring_681_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(698, 1, '2025-10-01', 'transactions', 'recurring_681_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(699, 1, '2025-10-01', 'transactions', 'recurring_681_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(700, 1, '2025-10-01', 'transactions', 'recurring_681_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(701, 1, '2025-10-01', 'transactions', 'recurring_681_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(702, 1, '2025-10-01', 'transactions', 'recurring_681_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(703, 1, '2025-10-01', 'transactions', 'recurring_681_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(704, 1, '2025-10-01', 'transactions', 'recurring_681_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(705, 1, '2025-10-01', 'transactions', 'recurring_681_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(706, 1, '2025-10-01', 'transactions', 'recurring_681_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(707, 1, '2025-10-01', 'transactions', 'recurring_681_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(708, 1, '2025-10-01', 'transactions', 'recurring_681_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(709, 1, '2025-10-01', 'transactions', 'recurring_681_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(710, 1, '2025-10-01', 'transactions', 'recurring_681_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:24:38', '2025-10-10 11:24:38'),
(711, 1, '2025-10-01', 'customers', 'customer_d98ee0fc2d6bfc65048643d1bafbb8d6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:30:23', '2025-10-10 11:30:23'),
(712, 1, '2025-10-01', 'transactions', 'transaction_c1d17b24f243905e17f6fa9c70a558d4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(713, 1, '2025-10-01', 'transactions', 'recurring_696_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(714, 1, '2025-10-01', 'transactions', 'recurring_696_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(715, 1, '2025-10-01', 'transactions', 'recurring_696_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(716, 1, '2025-10-01', 'transactions', 'recurring_696_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(717, 1, '2025-10-01', 'transactions', 'recurring_696_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(718, 1, '2025-10-01', 'transactions', 'recurring_696_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(719, 1, '2025-10-01', 'transactions', 'recurring_696_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(720, 1, '2025-10-01', 'transactions', 'recurring_696_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(721, 1, '2025-10-01', 'transactions', 'recurring_696_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(722, 1, '2025-10-01', 'transactions', 'recurring_696_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(723, 1, '2025-10-01', 'transactions', 'recurring_696_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(724, 1, '2025-10-01', 'transactions', 'recurring_696_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(725, 1, '2025-10-01', 'transactions', 'recurring_696_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(726, 1, '2025-10-01', 'transactions', 'recurring_696_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:31:12', '2025-10-10 11:31:12'),
(727, 1, '2025-10-01', 'customers', 'customer_4d20b858fc5e46eb6d3443433ef3ea58', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:34:35', '2025-10-10 11:34:35'),
(728, 1, '2025-10-01', 'transactions', 'transaction_826632e8ba64140f25f0db4c4116d8b1', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(729, 1, '2025-10-01', 'transactions', 'recurring_711_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(730, 1, '2025-10-01', 'transactions', 'recurring_711_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(731, 1, '2025-10-01', 'transactions', 'recurring_711_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(732, 1, '2025-10-01', 'transactions', 'recurring_711_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(733, 1, '2025-10-01', 'transactions', 'recurring_711_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(734, 1, '2025-10-01', 'transactions', 'recurring_711_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(735, 1, '2025-10-01', 'transactions', 'recurring_711_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(736, 1, '2025-10-01', 'transactions', 'recurring_711_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(737, 1, '2025-10-01', 'transactions', 'recurring_711_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(738, 1, '2025-10-01', 'transactions', 'recurring_711_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(739, 1, '2025-10-01', 'transactions', 'recurring_711_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(740, 1, '2025-10-01', 'transactions', 'recurring_711_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(741, 1, '2025-10-01', 'transactions', 'recurring_711_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(742, 1, '2025-10-01', 'transactions', 'recurring_711_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 11:35:21', '2025-10-10 11:35:21'),
(743, 1, '2025-10-01', 'transactions', 'transaction_79143328a20f5ac995002d23465d6258', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:23', '2025-10-10 12:17:23'),
(744, 1, '2025-10-01', 'transactions', 'recurring_726_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:23', '2025-10-10 12:17:23'),
(745, 1, '2025-10-01', 'transactions', 'recurring_726_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:23', '2025-10-10 12:17:23'),
(746, 1, '2025-10-01', 'transactions', 'recurring_726_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:23', '2025-10-10 12:17:23'),
(747, 1, '2025-10-01', 'transactions', 'recurring_726_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:23', '2025-10-10 12:17:23'),
(748, 1, '2025-10-01', 'transactions', 'recurring_726_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:23', '2025-10-10 12:17:23'),
(749, 1, '2025-10-01', 'transactions', 'recurring_726_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:23', '2025-10-10 12:17:23'),
(750, 1, '2025-10-01', 'transactions', 'recurring_726_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:24', '2025-10-10 12:17:24'),
(751, 1, '2025-10-01', 'transactions', 'recurring_726_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:24', '2025-10-10 12:17:24'),
(752, 1, '2025-10-01', 'transactions', 'recurring_726_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:24', '2025-10-10 12:17:24'),
(753, 1, '2025-10-01', 'transactions', 'recurring_726_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:24', '2025-10-10 12:17:24'),
(754, 1, '2025-10-01', 'transactions', 'recurring_726_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:24', '2025-10-10 12:17:24'),
(755, 1, '2025-10-01', 'transactions', 'recurring_726_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:24', '2025-10-10 12:17:24'),
(756, 1, '2025-10-01', 'transactions', 'recurring_726_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:24', '2025-10-10 12:17:24'),
(757, 1, '2025-10-01', 'transactions', 'recurring_726_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-10 12:17:24', '2025-10-10 12:17:24'),
(758, 1, '2025-10-01', 'customers', 'customer_15404852214a8e42c99dee5f374a3f19', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:53:49', '2025-10-11 08:53:49'),
(759, 1, '2025-10-01', 'transactions', 'transaction_77a2cef77c5e93d4a4950bd53d436964', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(760, 1, '2025-10-01', 'transactions', 'recurring_741_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(761, 1, '2025-10-01', 'transactions', 'recurring_741_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(762, 1, '2025-10-01', 'transactions', 'recurring_741_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(763, 1, '2025-10-01', 'transactions', 'recurring_741_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(764, 1, '2025-10-01', 'transactions', 'recurring_741_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(765, 1, '2025-10-01', 'transactions', 'recurring_741_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(766, 1, '2025-10-01', 'transactions', 'recurring_741_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(767, 1, '2025-10-01', 'transactions', 'recurring_741_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(768, 1, '2025-10-01', 'transactions', 'recurring_741_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(769, 1, '2025-10-01', 'transactions', 'recurring_741_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(770, 1, '2025-10-01', 'transactions', 'recurring_741_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(771, 1, '2025-10-01', 'transactions', 'recurring_741_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(772, 1, '2025-10-01', 'transactions', 'recurring_741_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(773, 1, '2025-10-01', 'transactions', 'recurring_741_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-11 08:54:41', '2025-10-11 08:54:41'),
(774, 1, '2025-10-01', 'customers', 'customer_183b064c9cf21a8c4b92d4ffe4314119', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:34:12', '2025-10-12 18:34:12'),
(775, 1, '2025-10-01', 'transactions', 'transaction_7d8c415f7e9f7da945b12b6ea8252d9e', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(776, 1, '2025-10-01', 'transactions', 'recurring_756_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(777, 1, '2025-10-01', 'transactions', 'recurring_756_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(778, 1, '2025-10-01', 'transactions', 'recurring_756_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(779, 1, '2025-10-01', 'transactions', 'recurring_756_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(780, 1, '2025-10-01', 'transactions', 'recurring_756_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(781, 1, '2025-10-01', 'transactions', 'recurring_756_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(782, 1, '2025-10-01', 'transactions', 'recurring_756_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(783, 1, '2025-10-01', 'transactions', 'recurring_756_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(784, 1, '2025-10-01', 'transactions', 'recurring_756_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(785, 1, '2025-10-01', 'transactions', 'recurring_756_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(786, 1, '2025-10-01', 'transactions', 'recurring_756_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(787, 1, '2025-10-01', 'transactions', 'recurring_756_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(788, 1, '2025-10-01', 'transactions', 'recurring_756_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(789, 1, '2025-10-01', 'transactions', 'recurring_756_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:35:34', '2025-10-12 18:35:34'),
(790, 1, '2025-10-01', 'customers', 'customer_fb86d77a1f882556cee2b6211dd7f976', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:53:21', '2025-10-12 18:53:21'),
(791, 1, '2025-10-01', 'transactions', 'transaction_81e82c730ca6096dffb80395e3ba3eb4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(792, 1, '2025-10-01', 'transactions', 'recurring_771_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(793, 1, '2025-10-01', 'transactions', 'recurring_771_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(794, 1, '2025-10-01', 'transactions', 'recurring_771_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(795, 1, '2025-10-01', 'transactions', 'recurring_771_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(796, 1, '2025-10-01', 'transactions', 'recurring_771_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(797, 1, '2025-10-01', 'transactions', 'recurring_771_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(798, 1, '2025-10-01', 'transactions', 'recurring_771_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(799, 1, '2025-10-01', 'transactions', 'recurring_771_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(800, 1, '2025-10-01', 'transactions', 'recurring_771_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(801, 1, '2025-10-01', 'transactions', 'recurring_771_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(802, 1, '2025-10-01', 'transactions', 'recurring_771_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(803, 1, '2025-10-01', 'transactions', 'recurring_771_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(804, 1, '2025-10-01', 'transactions', 'recurring_771_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(805, 1, '2025-10-01', 'transactions', 'recurring_771_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 18:54:09', '2025-10-12 18:54:09'),
(806, 1, '2025-10-01', 'customers', 'customer_a5413944591b0d0ca4d9b71260af70b8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:03:22', '2025-10-12 19:03:22'),
(807, 1, '2025-10-01', 'transactions', 'transaction_01f011c1fdcd59cb6ed02ae708f2a1c4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(808, 1, '2025-10-01', 'transactions', 'recurring_786_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(809, 1, '2025-10-01', 'transactions', 'recurring_786_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(810, 1, '2025-10-01', 'transactions', 'recurring_786_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(811, 1, '2025-10-01', 'transactions', 'recurring_786_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(812, 1, '2025-10-01', 'transactions', 'recurring_786_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(813, 1, '2025-10-01', 'transactions', 'recurring_786_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(814, 1, '2025-10-01', 'transactions', 'recurring_786_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(815, 1, '2025-10-01', 'transactions', 'recurring_786_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(816, 1, '2025-10-01', 'transactions', 'recurring_786_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(817, 1, '2025-10-01', 'transactions', 'recurring_786_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(818, 1, '2025-10-01', 'transactions', 'recurring_786_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(819, 1, '2025-10-01', 'transactions', 'recurring_786_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(820, 1, '2025-10-01', 'transactions', 'recurring_786_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(821, 1, '2025-10-01', 'transactions', 'recurring_786_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:05:57', '2025-10-12 19:05:57'),
(822, 1, '2025-10-01', 'customers', 'customer_dc51eb59c9492774bf1a5f1b2788430f', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:13:37', '2025-10-12 19:13:37'),
(823, 1, '2025-10-01', 'transactions', 'transaction_6d71b2c36db99eef1a78d83181b35bf3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(824, 1, '2025-10-01', 'transactions', 'recurring_801_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(825, 1, '2025-10-01', 'transactions', 'recurring_801_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(826, 1, '2025-10-01', 'transactions', 'recurring_801_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(827, 1, '2025-10-01', 'transactions', 'recurring_801_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(828, 1, '2025-10-01', 'transactions', 'recurring_801_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(829, 1, '2025-10-01', 'transactions', 'recurring_801_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(830, 1, '2025-10-01', 'transactions', 'recurring_801_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(831, 1, '2025-10-01', 'transactions', 'recurring_801_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(832, 1, '2025-10-01', 'transactions', 'recurring_801_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(833, 1, '2025-10-01', 'transactions', 'recurring_801_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(834, 1, '2025-10-01', 'transactions', 'recurring_801_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(835, 1, '2025-10-01', 'transactions', 'recurring_801_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(836, 1, '2025-10-01', 'transactions', 'recurring_801_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(837, 1, '2025-10-01', 'transactions', 'recurring_801_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:14:12', '2025-10-12 19:14:12'),
(838, 1, '2025-10-01', 'customers', 'customer_d6567fa8a7db9e9dbaba1cd89654a99c', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:21:31', '2025-10-12 19:21:31'),
(839, 1, '2025-10-01', 'transactions', 'transaction_516aa42f834268094a61038eab1281ab', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(840, 1, '2025-10-01', 'transactions', 'recurring_816_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(841, 1, '2025-10-01', 'transactions', 'recurring_816_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(842, 1, '2025-10-01', 'transactions', 'recurring_816_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(843, 1, '2025-10-01', 'transactions', 'recurring_816_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(844, 1, '2025-10-01', 'transactions', 'recurring_816_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(845, 1, '2025-10-01', 'transactions', 'recurring_816_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(846, 1, '2025-10-01', 'transactions', 'recurring_816_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(847, 1, '2025-10-01', 'transactions', 'recurring_816_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(848, 1, '2025-10-01', 'transactions', 'recurring_816_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(849, 1, '2025-10-01', 'transactions', 'recurring_816_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(850, 1, '2025-10-01', 'transactions', 'recurring_816_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(851, 1, '2025-10-01', 'transactions', 'recurring_816_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(852, 1, '2025-10-01', 'transactions', 'recurring_816_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(853, 1, '2025-10-01', 'transactions', 'recurring_816_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 19:22:49', '2025-10-12 19:22:49'),
(854, 1, '2025-10-01', 'customers', 'customer_89c1da2f960ae07731cc7f2fe8caeb12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:35:03', '2025-10-12 20:35:03'),
(855, 1, '2025-10-01', 'transactions', 'transaction_69973b28239addd62f16b8485be87126', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(856, 1, '2025-10-01', 'transactions', 'recurring_831_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(857, 1, '2025-10-01', 'transactions', 'recurring_831_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(858, 1, '2025-10-01', 'transactions', 'recurring_831_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(859, 1, '2025-10-01', 'transactions', 'recurring_831_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(860, 1, '2025-10-01', 'transactions', 'recurring_831_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(861, 1, '2025-10-01', 'transactions', 'recurring_831_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(862, 1, '2025-10-01', 'transactions', 'recurring_831_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(863, 1, '2025-10-01', 'transactions', 'recurring_831_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(864, 1, '2025-10-01', 'transactions', 'recurring_831_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(865, 1, '2025-10-01', 'transactions', 'recurring_831_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(866, 1, '2025-10-01', 'transactions', 'recurring_831_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(867, 1, '2025-10-01', 'transactions', 'recurring_831_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(868, 1, '2025-10-01', 'transactions', 'recurring_831_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(869, 1, '2025-10-01', 'transactions', 'recurring_831_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:36:12', '2025-10-12 20:36:12'),
(870, 1, '2025-10-01', 'customers', 'customer_40151d69eb8b11068cf85e21d46d59bf', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:19', '2025-10-12 20:43:19'),
(871, 1, '2025-10-01', 'transactions', 'transaction_0bd6171eac30a64321571170bf491491', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(872, 1, '2025-10-01', 'transactions', 'recurring_846_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(873, 1, '2025-10-01', 'transactions', 'recurring_846_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(874, 1, '2025-10-01', 'transactions', 'recurring_846_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(875, 1, '2025-10-01', 'transactions', 'recurring_846_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(876, 1, '2025-10-01', 'transactions', 'recurring_846_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58');
INSERT INTO `plan_usage_increments` (`id`, `team_id`, `period_month`, `resource`, `idempotency_key`, `result`, `created_at`, `updated_at`) VALUES
(877, 1, '2025-10-01', 'transactions', 'recurring_846_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(878, 1, '2025-10-01', 'transactions', 'recurring_846_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(879, 1, '2025-10-01', 'transactions', 'recurring_846_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(880, 1, '2025-10-01', 'transactions', 'recurring_846_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(881, 1, '2025-10-01', 'transactions', 'recurring_846_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(882, 1, '2025-10-01', 'transactions', 'recurring_846_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(883, 1, '2025-10-01', 'transactions', 'recurring_846_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(884, 1, '2025-10-01', 'transactions', 'recurring_846_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(885, 1, '2025-10-01', 'transactions', 'recurring_846_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:43:58', '2025-10-12 20:43:58'),
(886, 1, '2025-10-01', 'customers', 'customer_b25194c39457cef6220bea4d9edfd733', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:47:21', '2025-10-12 20:47:21'),
(887, 1, '2025-10-01', 'transactions', 'transaction_c50f6aedcd18b45cc2620ca1e5a06ef3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(888, 1, '2025-10-01', 'transactions', 'recurring_861_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(889, 1, '2025-10-01', 'transactions', 'recurring_861_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(890, 1, '2025-10-01', 'transactions', 'recurring_861_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(891, 1, '2025-10-01', 'transactions', 'recurring_861_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(892, 1, '2025-10-01', 'transactions', 'recurring_861_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(893, 1, '2025-10-01', 'transactions', 'recurring_861_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(894, 1, '2025-10-01', 'transactions', 'recurring_861_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(895, 1, '2025-10-01', 'transactions', 'recurring_861_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(896, 1, '2025-10-01', 'transactions', 'recurring_861_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(897, 1, '2025-10-01', 'transactions', 'recurring_861_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(898, 1, '2025-10-01', 'transactions', 'recurring_861_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(899, 1, '2025-10-01', 'transactions', 'recurring_861_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(900, 1, '2025-10-01', 'transactions', 'recurring_861_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(901, 1, '2025-10-01', 'transactions', 'recurring_861_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 20:48:19', '2025-10-12 20:48:19'),
(902, 1, '2025-10-01', 'customers', 'customer_ad2234d2f21fc732333bf5231cb5bbf4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:03', '2025-10-12 21:05:03'),
(903, 1, '2025-10-01', 'transactions', 'transaction_430dcb50ce853d43666071ad9c96e6dd', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(904, 1, '2025-10-01', 'transactions', 'recurring_876_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(905, 1, '2025-10-01', 'transactions', 'recurring_876_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(906, 1, '2025-10-01', 'transactions', 'recurring_876_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(907, 1, '2025-10-01', 'transactions', 'recurring_876_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(908, 1, '2025-10-01', 'transactions', 'recurring_876_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(909, 1, '2025-10-01', 'transactions', 'recurring_876_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(910, 1, '2025-10-01', 'transactions', 'recurring_876_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(911, 1, '2025-10-01', 'transactions', 'recurring_876_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(912, 1, '2025-10-01', 'transactions', 'recurring_876_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(913, 1, '2025-10-01', 'transactions', 'recurring_876_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(914, 1, '2025-10-01', 'transactions', 'recurring_876_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(915, 1, '2025-10-01', 'transactions', 'recurring_876_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(916, 1, '2025-10-01', 'transactions', 'recurring_876_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(917, 1, '2025-10-01', 'transactions', 'recurring_876_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:05:58', '2025-10-12 21:05:58'),
(918, 1, '2025-10-01', 'customers', 'customer_b8121432bb2f5bc3e1547858fc30f915', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:15:55', '2025-10-12 21:15:55'),
(919, 1, '2025-10-01', 'transactions', 'transaction_6e937764fe1c695a2a386ac427926deb', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(920, 1, '2025-10-01', 'transactions', 'recurring_891_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(921, 1, '2025-10-01', 'transactions', 'recurring_891_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(922, 1, '2025-10-01', 'transactions', 'recurring_891_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(923, 1, '2025-10-01', 'transactions', 'recurring_891_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(924, 1, '2025-10-01', 'transactions', 'recurring_891_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(925, 1, '2025-10-01', 'transactions', 'recurring_891_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(926, 1, '2025-10-01', 'transactions', 'recurring_891_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(927, 1, '2025-10-01', 'transactions', 'recurring_891_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(928, 1, '2025-10-01', 'transactions', 'recurring_891_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(929, 1, '2025-10-01', 'transactions', 'recurring_891_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(930, 1, '2025-10-01', 'transactions', 'recurring_891_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(931, 1, '2025-10-01', 'transactions', 'recurring_891_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(932, 1, '2025-10-01', 'transactions', 'recurring_891_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(933, 1, '2025-10-01', 'transactions', 'recurring_891_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:16:48', '2025-10-12 21:16:48'),
(934, 1, '2025-10-01', 'customers', 'customer_d54bbd51eb729b0e8a908c8c261c0b49', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:20:47', '2025-10-12 21:20:47'),
(935, 1, '2025-10-01', 'transactions', 'transaction_3fb1e0b1882ba600e6e814f85522dc25', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(936, 1, '2025-10-01', 'transactions', 'recurring_906_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(937, 1, '2025-10-01', 'transactions', 'recurring_906_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(938, 1, '2025-10-01', 'transactions', 'recurring_906_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(939, 1, '2025-10-01', 'transactions', 'recurring_906_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(940, 1, '2025-10-01', 'transactions', 'recurring_906_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(941, 1, '2025-10-01', 'transactions', 'recurring_906_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(942, 1, '2025-10-01', 'transactions', 'recurring_906_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(943, 1, '2025-10-01', 'transactions', 'recurring_906_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(944, 1, '2025-10-01', 'transactions', 'recurring_906_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(945, 1, '2025-10-01', 'transactions', 'recurring_906_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(946, 1, '2025-10-01', 'transactions', 'recurring_906_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(947, 1, '2025-10-01', 'transactions', 'recurring_906_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(948, 1, '2025-10-01', 'transactions', 'recurring_906_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(949, 1, '2025-10-01', 'transactions', 'recurring_906_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:24:03', '2025-10-12 21:24:03'),
(950, 1, '2025-10-01', 'customers', 'customer_9791b7c8c80df47a2f67ae4fe63a7458', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:32:03', '2025-10-12 21:32:03'),
(951, 1, '2025-10-01', 'transactions', 'transaction_693bd4a743ef2b178673c7a2372c88ba', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(952, 1, '2025-10-01', 'transactions', 'recurring_921_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(953, 1, '2025-10-01', 'transactions', 'recurring_921_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(954, 1, '2025-10-01', 'transactions', 'recurring_921_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(955, 1, '2025-10-01', 'transactions', 'recurring_921_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(956, 1, '2025-10-01', 'transactions', 'recurring_921_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(957, 1, '2025-10-01', 'transactions', 'recurring_921_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(958, 1, '2025-10-01', 'transactions', 'recurring_921_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(959, 1, '2025-10-01', 'transactions', 'recurring_921_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(960, 1, '2025-10-01', 'transactions', 'recurring_921_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(961, 1, '2025-10-01', 'transactions', 'recurring_921_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(962, 1, '2025-10-01', 'transactions', 'recurring_921_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(963, 1, '2025-10-01', 'transactions', 'recurring_921_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(964, 1, '2025-10-01', 'transactions', 'recurring_921_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(965, 1, '2025-10-01', 'transactions', 'recurring_921_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:33:21', '2025-10-12 21:33:21'),
(966, 1, '2025-10-01', 'customers', 'customer_d5fd53b7dcbd92a0e1348e32831c50cd', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:42:14', '2025-10-12 21:42:14'),
(967, 1, '2025-10-01', 'transactions', 'transaction_3b28fca344714f8119b6fd17be1bef2a', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:13', '2025-10-12 21:43:13'),
(968, 1, '2025-10-01', 'transactions', 'recurring_936_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(969, 1, '2025-10-01', 'transactions', 'recurring_936_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(970, 1, '2025-10-01', 'transactions', 'recurring_936_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(971, 1, '2025-10-01', 'transactions', 'recurring_936_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(972, 1, '2025-10-01', 'transactions', 'recurring_936_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(973, 1, '2025-10-01', 'transactions', 'recurring_936_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(974, 1, '2025-10-01', 'transactions', 'recurring_936_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(975, 1, '2025-10-01', 'transactions', 'recurring_936_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(976, 1, '2025-10-01', 'transactions', 'recurring_936_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(977, 1, '2025-10-01', 'transactions', 'recurring_936_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(978, 1, '2025-10-01', 'transactions', 'recurring_936_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(979, 1, '2025-10-01', 'transactions', 'recurring_936_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(980, 1, '2025-10-01', 'transactions', 'recurring_936_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(981, 1, '2025-10-01', 'transactions', 'recurring_936_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 21:43:14', '2025-10-12 21:43:14'),
(982, 1, '2025-10-01', 'customers', 'customer_8a1ebce258a7e42eb557756a00d157b7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:23:47', '2025-10-12 22:23:47'),
(983, 1, '2025-10-01', 'transactions', 'transaction_e46d4ee775484ef1ee272b32474a71d2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(984, 1, '2025-10-01', 'transactions', 'recurring_951_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(985, 1, '2025-10-01', 'transactions', 'recurring_951_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(986, 1, '2025-10-01', 'transactions', 'recurring_951_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(987, 1, '2025-10-01', 'transactions', 'recurring_951_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(988, 1, '2025-10-01', 'transactions', 'recurring_951_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(989, 1, '2025-10-01', 'transactions', 'recurring_951_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(990, 1, '2025-10-01', 'transactions', 'recurring_951_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(991, 1, '2025-10-01', 'transactions', 'recurring_951_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(992, 1, '2025-10-01', 'transactions', 'recurring_951_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(993, 1, '2025-10-01', 'transactions', 'recurring_951_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(994, 1, '2025-10-01', 'transactions', 'recurring_951_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(995, 1, '2025-10-01', 'transactions', 'recurring_951_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(996, 1, '2025-10-01', 'transactions', 'recurring_951_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(997, 1, '2025-10-01', 'transactions', 'recurring_951_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:26:26', '2025-10-12 22:26:26'),
(998, 1, '2025-10-01', 'customers', 'customer_b051250e736a260941c2b3f763950f96', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:30:47', '2025-10-12 22:30:47'),
(999, 1, '2025-10-01', 'transactions', 'transaction_73ce7966a5723b91d12d595127bcfa97', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1000, 1, '2025-10-01', 'transactions', 'recurring_966_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1001, 1, '2025-10-01', 'transactions', 'recurring_966_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1002, 1, '2025-10-01', 'transactions', 'recurring_966_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1003, 1, '2025-10-01', 'transactions', 'recurring_966_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1004, 1, '2025-10-01', 'transactions', 'recurring_966_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1005, 1, '2025-10-01', 'transactions', 'recurring_966_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1006, 1, '2025-10-01', 'transactions', 'recurring_966_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1007, 1, '2025-10-01', 'transactions', 'recurring_966_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1008, 1, '2025-10-01', 'transactions', 'recurring_966_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1009, 1, '2025-10-01', 'transactions', 'recurring_966_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1010, 1, '2025-10-01', 'transactions', 'recurring_966_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1011, 1, '2025-10-01', 'transactions', 'recurring_966_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1012, 1, '2025-10-01', 'transactions', 'recurring_966_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1013, 1, '2025-10-01', 'transactions', 'recurring_966_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:31:41', '2025-10-12 22:31:41'),
(1014, 1, '2025-10-01', 'customers', 'customer_9566c950256796a4ca20c32b4963219b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:07', '2025-10-12 22:38:07'),
(1015, 1, '2025-10-01', 'transactions', 'transaction_120c31af82dce7b6865283c1dd2bef5b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1016, 1, '2025-10-01', 'transactions', 'recurring_981_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1017, 1, '2025-10-01', 'transactions', 'recurring_981_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1018, 1, '2025-10-01', 'transactions', 'recurring_981_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1019, 1, '2025-10-01', 'transactions', 'recurring_981_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1020, 1, '2025-10-01', 'transactions', 'recurring_981_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1021, 1, '2025-10-01', 'transactions', 'recurring_981_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1022, 1, '2025-10-01', 'transactions', 'recurring_981_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1023, 1, '2025-10-01', 'transactions', 'recurring_981_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1024, 1, '2025-10-01', 'transactions', 'recurring_981_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1025, 1, '2025-10-01', 'transactions', 'recurring_981_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1026, 1, '2025-10-01', 'transactions', 'recurring_981_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1027, 1, '2025-10-01', 'transactions', 'recurring_981_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1028, 1, '2025-10-01', 'transactions', 'recurring_981_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1029, 1, '2025-10-01', 'transactions', 'recurring_981_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:38:51', '2025-10-12 22:38:51'),
(1030, 1, '2025-10-01', 'customers', 'customer_ed30c46e6a562e41f9c7f9fe34f54221', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:41:47', '2025-10-12 22:41:47'),
(1031, 1, '2025-10-01', 'transactions', 'transaction_c12ac657d6e91c2360488af483cabd31', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1032, 1, '2025-10-01', 'transactions', 'recurring_996_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1033, 1, '2025-10-01', 'transactions', 'recurring_996_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1034, 1, '2025-10-01', 'transactions', 'recurring_996_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1035, 1, '2025-10-01', 'transactions', 'recurring_996_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1036, 1, '2025-10-01', 'transactions', 'recurring_996_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1037, 1, '2025-10-01', 'transactions', 'recurring_996_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1038, 1, '2025-10-01', 'transactions', 'recurring_996_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1039, 1, '2025-10-01', 'transactions', 'recurring_996_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1040, 1, '2025-10-01', 'transactions', 'recurring_996_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1041, 1, '2025-10-01', 'transactions', 'recurring_996_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1042, 1, '2025-10-01', 'transactions', 'recurring_996_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1043, 1, '2025-10-01', 'transactions', 'recurring_996_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1044, 1, '2025-10-01', 'transactions', 'recurring_996_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1045, 1, '2025-10-01', 'transactions', 'recurring_996_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:42:18', '2025-10-12 22:42:18'),
(1046, 1, '2025-10-01', 'customers', 'customer_82c6e97fe4fe3cca7478b0b135aeba6f', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:44:25', '2025-10-12 22:44:25'),
(1047, 1, '2025-10-01', 'transactions', 'transaction_f3f5086d3a8fc21d0aa20f363fb093bd', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1048, 1, '2025-10-01', 'transactions', 'recurring_1011_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1049, 1, '2025-10-01', 'transactions', 'recurring_1011_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1050, 1, '2025-10-01', 'transactions', 'recurring_1011_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1051, 1, '2025-10-01', 'transactions', 'recurring_1011_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1052, 1, '2025-10-01', 'transactions', 'recurring_1011_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1053, 1, '2025-10-01', 'transactions', 'recurring_1011_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1054, 1, '2025-10-01', 'transactions', 'recurring_1011_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1055, 1, '2025-10-01', 'transactions', 'recurring_1011_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1056, 1, '2025-10-01', 'transactions', 'recurring_1011_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1057, 1, '2025-10-01', 'transactions', 'recurring_1011_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1058, 1, '2025-10-01', 'transactions', 'recurring_1011_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1059, 1, '2025-10-01', 'transactions', 'recurring_1011_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1060, 1, '2025-10-01', 'transactions', 'recurring_1011_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1061, 1, '2025-10-01', 'transactions', 'recurring_1011_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:45:09', '2025-10-12 22:45:09'),
(1062, 1, '2025-10-01', 'customers', 'customer_8af8bef088575bfd97e70bf92c3d9697', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:49:07', '2025-10-12 22:49:07'),
(1063, 1, '2025-10-01', 'transactions', 'transaction_51e3a8f8f6f61de8fe2a522e9b5b7d07', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1064, 1, '2025-10-01', 'transactions', 'recurring_1026_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1065, 1, '2025-10-01', 'transactions', 'recurring_1026_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1066, 1, '2025-10-01', 'transactions', 'recurring_1026_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1067, 1, '2025-10-01', 'transactions', 'recurring_1026_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1068, 1, '2025-10-01', 'transactions', 'recurring_1026_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1069, 1, '2025-10-01', 'transactions', 'recurring_1026_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1070, 1, '2025-10-01', 'transactions', 'recurring_1026_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1071, 1, '2025-10-01', 'transactions', 'recurring_1026_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1072, 1, '2025-10-01', 'transactions', 'recurring_1026_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1073, 1, '2025-10-01', 'transactions', 'recurring_1026_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1074, 1, '2025-10-01', 'transactions', 'recurring_1026_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1075, 1, '2025-10-01', 'transactions', 'recurring_1026_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1076, 1, '2025-10-01', 'transactions', 'recurring_1026_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1077, 1, '2025-10-01', 'transactions', 'recurring_1026_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:50:18', '2025-10-12 22:50:18'),
(1078, 1, '2025-10-01', 'customers', 'customer_63adce520be032e3620a0cbde3d53e1c', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:55:36', '2025-10-12 22:55:36'),
(1079, 1, '2025-10-01', 'transactions', 'transaction_ef1575d91f4c5508c04bc91785c4c723', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1080, 1, '2025-10-01', 'transactions', 'recurring_1041_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1081, 1, '2025-10-01', 'transactions', 'recurring_1041_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1082, 1, '2025-10-01', 'transactions', 'recurring_1041_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1083, 1, '2025-10-01', 'transactions', 'recurring_1041_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1084, 1, '2025-10-01', 'transactions', 'recurring_1041_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1085, 1, '2025-10-01', 'transactions', 'recurring_1041_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1086, 1, '2025-10-01', 'transactions', 'recurring_1041_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1087, 1, '2025-10-01', 'transactions', 'recurring_1041_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1088, 1, '2025-10-01', 'transactions', 'recurring_1041_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1089, 1, '2025-10-01', 'transactions', 'recurring_1041_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1090, 1, '2025-10-01', 'transactions', 'recurring_1041_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1091, 1, '2025-10-01', 'transactions', 'recurring_1041_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1092, 1, '2025-10-01', 'transactions', 'recurring_1041_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1093, 1, '2025-10-01', 'transactions', 'recurring_1041_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 22:56:31', '2025-10-12 22:56:31'),
(1094, 1, '2025-10-01', 'customers', 'customer_6354a1998ad0504d26595094dc1b7579', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:01:53', '2025-10-12 23:01:53');
INSERT INTO `plan_usage_increments` (`id`, `team_id`, `period_month`, `resource`, `idempotency_key`, `result`, `created_at`, `updated_at`) VALUES
(1095, 1, '2025-10-01', 'transactions', 'transaction_09fa92f9cf03529dca8f17b73f7b96f1', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1096, 1, '2025-10-01', 'transactions', 'recurring_1056_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1097, 1, '2025-10-01', 'transactions', 'recurring_1056_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1098, 1, '2025-10-01', 'transactions', 'recurring_1056_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1099, 1, '2025-10-01', 'transactions', 'recurring_1056_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1100, 1, '2025-10-01', 'transactions', 'recurring_1056_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1101, 1, '2025-10-01', 'transactions', 'recurring_1056_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1102, 1, '2025-10-01', 'transactions', 'recurring_1056_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1103, 1, '2025-10-01', 'transactions', 'recurring_1056_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1104, 1, '2025-10-01', 'transactions', 'recurring_1056_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1105, 1, '2025-10-01', 'transactions', 'recurring_1056_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1106, 1, '2025-10-01', 'transactions', 'recurring_1056_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1107, 1, '2025-10-01', 'transactions', 'recurring_1056_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1108, 1, '2025-10-01', 'transactions', 'recurring_1056_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1109, 1, '2025-10-01', 'transactions', 'recurring_1056_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:02:29', '2025-10-12 23:02:29'),
(1110, 1, '2025-10-01', 'customers', 'customer_bf64a6984fe2494b57b32c0529b48443', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:21', '2025-10-12 23:04:21'),
(1111, 1, '2025-10-01', 'transactions', 'transaction_baba720b8ea59d501657af28322230cc', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1112, 1, '2025-10-01', 'transactions', 'recurring_1071_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1113, 1, '2025-10-01', 'transactions', 'recurring_1071_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1114, 1, '2025-10-01', 'transactions', 'recurring_1071_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1115, 1, '2025-10-01', 'transactions', 'recurring_1071_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1116, 1, '2025-10-01', 'transactions', 'recurring_1071_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1117, 1, '2025-10-01', 'transactions', 'recurring_1071_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1118, 1, '2025-10-01', 'transactions', 'recurring_1071_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1119, 1, '2025-10-01', 'transactions', 'recurring_1071_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1120, 1, '2025-10-01', 'transactions', 'recurring_1071_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1121, 1, '2025-10-01', 'transactions', 'recurring_1071_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1122, 1, '2025-10-01', 'transactions', 'recurring_1071_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1123, 1, '2025-10-01', 'transactions', 'recurring_1071_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1124, 1, '2025-10-01', 'transactions', 'recurring_1071_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1125, 1, '2025-10-01', 'transactions', 'recurring_1071_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:04:49', '2025-10-12 23:04:49'),
(1126, 1, '2025-10-01', 'customers', 'customer_df87b538ca061805b3b7a804ec1cdd7c', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:06:27', '2025-10-12 23:06:27'),
(1127, 1, '2025-10-01', 'transactions', 'transaction_b0864c7c5ced1a664c9f0155151df544', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1128, 1, '2025-10-01', 'transactions', 'recurring_1086_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1129, 1, '2025-10-01', 'transactions', 'recurring_1086_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1130, 1, '2025-10-01', 'transactions', 'recurring_1086_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1131, 1, '2025-10-01', 'transactions', 'recurring_1086_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1132, 1, '2025-10-01', 'transactions', 'recurring_1086_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1133, 1, '2025-10-01', 'transactions', 'recurring_1086_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1134, 1, '2025-10-01', 'transactions', 'recurring_1086_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1135, 1, '2025-10-01', 'transactions', 'recurring_1086_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1136, 1, '2025-10-01', 'transactions', 'recurring_1086_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1137, 1, '2025-10-01', 'transactions', 'recurring_1086_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1138, 1, '2025-10-01', 'transactions', 'recurring_1086_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1139, 1, '2025-10-01', 'transactions', 'recurring_1086_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1140, 1, '2025-10-01', 'transactions', 'recurring_1086_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1141, 1, '2025-10-01', 'transactions', 'recurring_1086_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:07:05', '2025-10-12 23:07:05'),
(1142, 1, '2025-10-01', 'customers', 'customer_7531b37b30f5dbd02a8dba6c66d960d2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:10:04', '2025-10-12 23:10:04'),
(1143, 1, '2025-10-01', 'transactions', 'transaction_5368dd54800c015adba3b16aadf79127', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1144, 1, '2025-10-01', 'transactions', 'recurring_1101_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1145, 1, '2025-10-01', 'transactions', 'recurring_1101_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1146, 1, '2025-10-01', 'transactions', 'recurring_1101_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1147, 1, '2025-10-01', 'transactions', 'recurring_1101_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1148, 1, '2025-10-01', 'transactions', 'recurring_1101_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1149, 1, '2025-10-01', 'transactions', 'recurring_1101_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1150, 1, '2025-10-01', 'transactions', 'recurring_1101_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1151, 1, '2025-10-01', 'transactions', 'recurring_1101_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1152, 1, '2025-10-01', 'transactions', 'recurring_1101_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1153, 1, '2025-10-01', 'transactions', 'recurring_1101_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1154, 1, '2025-10-01', 'transactions', 'recurring_1101_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1155, 1, '2025-10-01', 'transactions', 'recurring_1101_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1156, 1, '2025-10-01', 'transactions', 'recurring_1101_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1157, 1, '2025-10-01', 'transactions', 'recurring_1101_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:11:41', '2025-10-12 23:11:41'),
(1158, 1, '2025-10-01', 'customers', 'customer_65aaa8e3dd5256c0d7bdd85d9a1d299c', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:14:58', '2025-10-12 23:14:58'),
(1159, 1, '2025-10-01', 'transactions', 'transaction_1ae1d1d709b6986e1f2f16bffd589441', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1160, 1, '2025-10-01', 'transactions', 'recurring_1116_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1161, 1, '2025-10-01', 'transactions', 'recurring_1116_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1162, 1, '2025-10-01', 'transactions', 'recurring_1116_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1163, 1, '2025-10-01', 'transactions', 'recurring_1116_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1164, 1, '2025-10-01', 'transactions', 'recurring_1116_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1165, 1, '2025-10-01', 'transactions', 'recurring_1116_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1166, 1, '2025-10-01', 'transactions', 'recurring_1116_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1167, 1, '2025-10-01', 'transactions', 'recurring_1116_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1168, 1, '2025-10-01', 'transactions', 'recurring_1116_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1169, 1, '2025-10-01', 'transactions', 'recurring_1116_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1170, 1, '2025-10-01', 'transactions', 'recurring_1116_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1171, 1, '2025-10-01', 'transactions', 'recurring_1116_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1172, 1, '2025-10-01', 'transactions', 'recurring_1116_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1173, 1, '2025-10-01', 'transactions', 'recurring_1116_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:16:14', '2025-10-12 23:16:14'),
(1174, 1, '2025-10-01', 'customers', 'customer_df875cfb403e17ffd8dd066eb0175fa3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:27:04', '2025-10-12 23:27:04'),
(1175, 1, '2025-10-01', 'transactions', 'transaction_b1b7fba4b41b5b3de4026f76e636a654', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1176, 1, '2025-10-01', 'transactions', 'recurring_1131_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1177, 1, '2025-10-01', 'transactions', 'recurring_1131_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1178, 1, '2025-10-01', 'transactions', 'recurring_1131_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1179, 1, '2025-10-01', 'transactions', 'recurring_1131_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1180, 1, '2025-10-01', 'transactions', 'recurring_1131_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1181, 1, '2025-10-01', 'transactions', 'recurring_1131_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1182, 1, '2025-10-01', 'transactions', 'recurring_1131_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1183, 1, '2025-10-01', 'transactions', 'recurring_1131_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1184, 1, '2025-10-01', 'transactions', 'recurring_1131_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1185, 1, '2025-10-01', 'transactions', 'recurring_1131_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1186, 1, '2025-10-01', 'transactions', 'recurring_1131_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1187, 1, '2025-10-01', 'transactions', 'recurring_1131_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1188, 1, '2025-10-01', 'transactions', 'recurring_1131_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1189, 1, '2025-10-01', 'transactions', 'recurring_1131_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:28:18', '2025-10-12 23:28:18'),
(1190, 1, '2025-10-01', 'customers', 'customer_af9d910cbd12c2670b855bb5bba3286f', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:32:32', '2025-10-12 23:32:32'),
(1191, 1, '2025-10-01', 'transactions', 'transaction_302e649ecc1105805d949ae398af39c0', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1192, 1, '2025-10-01', 'transactions', 'recurring_1146_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1193, 1, '2025-10-01', 'transactions', 'recurring_1146_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1194, 1, '2025-10-01', 'transactions', 'recurring_1146_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1195, 1, '2025-10-01', 'transactions', 'recurring_1146_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1196, 1, '2025-10-01', 'transactions', 'recurring_1146_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1197, 1, '2025-10-01', 'transactions', 'recurring_1146_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1198, 1, '2025-10-01', 'transactions', 'recurring_1146_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1199, 1, '2025-10-01', 'transactions', 'recurring_1146_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1200, 1, '2025-10-01', 'transactions', 'recurring_1146_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1201, 1, '2025-10-01', 'transactions', 'recurring_1146_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1202, 1, '2025-10-01', 'transactions', 'recurring_1146_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1203, 1, '2025-10-01', 'transactions', 'recurring_1146_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1204, 1, '2025-10-01', 'transactions', 'recurring_1146_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1205, 1, '2025-10-01', 'transactions', 'recurring_1146_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:33:25', '2025-10-12 23:33:25'),
(1206, 1, '2025-10-01', 'customers', 'customer_02eaf61aceb4ea5121b47bf2e205e7bd', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:12', '2025-10-12 23:39:12'),
(1207, 1, '2025-10-01', 'transactions', 'transaction_b4e5b1267080397319ace35368d5410c', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1208, 1, '2025-10-01', 'transactions', 'recurring_1161_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1209, 1, '2025-10-01', 'transactions', 'recurring_1161_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1210, 1, '2025-10-01', 'transactions', 'recurring_1161_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1211, 1, '2025-10-01', 'transactions', 'recurring_1161_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1212, 1, '2025-10-01', 'transactions', 'recurring_1161_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1213, 1, '2025-10-01', 'transactions', 'recurring_1161_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1214, 1, '2025-10-01', 'transactions', 'recurring_1161_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1215, 1, '2025-10-01', 'transactions', 'recurring_1161_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1216, 1, '2025-10-01', 'transactions', 'recurring_1161_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1217, 1, '2025-10-01', 'transactions', 'recurring_1161_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1218, 1, '2025-10-01', 'transactions', 'recurring_1161_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1219, 1, '2025-10-01', 'transactions', 'recurring_1161_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1220, 1, '2025-10-01', 'transactions', 'recurring_1161_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1221, 1, '2025-10-01', 'transactions', 'recurring_1161_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-12 23:39:51', '2025-10-12 23:39:51'),
(1222, 1, '2025-10-01', 'customers', 'customer_1b0f9e298250da829c329657bddcd0dd', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:28:51', '2025-10-13 00:28:51'),
(1223, 1, '2025-10-01', 'transactions', 'transaction_8f27465f89aaf8cdc0f1e6a8662ac051', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1224, 1, '2025-10-01', 'transactions', 'recurring_1176_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1225, 1, '2025-10-01', 'transactions', 'recurring_1176_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1226, 1, '2025-10-01', 'transactions', 'recurring_1176_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1227, 1, '2025-10-01', 'transactions', 'recurring_1176_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1228, 1, '2025-10-01', 'transactions', 'recurring_1176_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1229, 1, '2025-10-01', 'transactions', 'recurring_1176_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1230, 1, '2025-10-01', 'transactions', 'recurring_1176_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1231, 1, '2025-10-01', 'transactions', 'recurring_1176_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1232, 1, '2025-10-01', 'transactions', 'recurring_1176_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1233, 1, '2025-10-01', 'transactions', 'recurring_1176_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1234, 1, '2025-10-01', 'transactions', 'recurring_1176_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1235, 1, '2025-10-01', 'transactions', 'recurring_1176_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1236, 1, '2025-10-01', 'transactions', 'recurring_1176_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1237, 1, '2025-10-01', 'transactions', 'recurring_1176_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:29:21', '2025-10-13 00:29:21'),
(1238, 1, '2025-10-01', 'customers', 'customer_0c0680270c0ebe58439c9ed914694ab7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:36:48', '2025-10-13 00:36:48'),
(1239, 1, '2025-10-01', 'transactions', 'transaction_6c87ae3b38d3972590a2607e053e9caa', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1240, 1, '2025-10-01', 'transactions', 'recurring_1191_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1241, 1, '2025-10-01', 'transactions', 'recurring_1191_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1242, 1, '2025-10-01', 'transactions', 'recurring_1191_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1243, 1, '2025-10-01', 'transactions', 'recurring_1191_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1244, 1, '2025-10-01', 'transactions', 'recurring_1191_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1245, 1, '2025-10-01', 'transactions', 'recurring_1191_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1246, 1, '2025-10-01', 'transactions', 'recurring_1191_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1247, 1, '2025-10-01', 'transactions', 'recurring_1191_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1248, 1, '2025-10-01', 'transactions', 'recurring_1191_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1249, 1, '2025-10-01', 'transactions', 'recurring_1191_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1250, 1, '2025-10-01', 'transactions', 'recurring_1191_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1251, 1, '2025-10-01', 'transactions', 'recurring_1191_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1252, 1, '2025-10-01', 'transactions', 'recurring_1191_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1253, 1, '2025-10-01', 'transactions', 'recurring_1191_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:37:45', '2025-10-13 00:37:45'),
(1254, 1, '2025-10-01', 'customers', 'customer_98495927747cee7902433acfbebdb19c', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:48:43', '2025-10-13 00:48:43'),
(1255, 1, '2025-10-01', 'transactions', 'transaction_64363f614c67d64dfe0d867c13c61586', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1256, 1, '2025-10-01', 'transactions', 'recurring_1206_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1257, 1, '2025-10-01', 'transactions', 'recurring_1206_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1258, 1, '2025-10-01', 'transactions', 'recurring_1206_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1259, 1, '2025-10-01', 'transactions', 'recurring_1206_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1260, 1, '2025-10-01', 'transactions', 'recurring_1206_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1261, 1, '2025-10-01', 'transactions', 'recurring_1206_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1262, 1, '2025-10-01', 'transactions', 'recurring_1206_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1263, 1, '2025-10-01', 'transactions', 'recurring_1206_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1264, 1, '2025-10-01', 'transactions', 'recurring_1206_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1265, 1, '2025-10-01', 'transactions', 'recurring_1206_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1266, 1, '2025-10-01', 'transactions', 'recurring_1206_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1267, 1, '2025-10-01', 'transactions', 'recurring_1206_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1268, 1, '2025-10-01', 'transactions', 'recurring_1206_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1269, 1, '2025-10-01', 'transactions', 'recurring_1206_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:49:20', '2025-10-13 00:49:20'),
(1270, 1, '2025-10-01', 'products', 'product_40bdb1121531c8deeff4e2b85c743b36', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 00:59:46', '2025-10-13 00:59:46'),
(1271, 1, '2025-10-01', 'customers', 'customer_387d5ff4cf8d63eee7aef6d49bee7a74', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:43:06', '2025-10-13 09:43:06'),
(1272, 1, '2025-10-01', 'transactions', 'transaction_11da6534bab1abb7301e728ee6b1ba3d', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1273, 1, '2025-10-01', 'transactions', 'recurring_1221_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1274, 1, '2025-10-01', 'transactions', 'recurring_1221_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1275, 1, '2025-10-01', 'transactions', 'recurring_1221_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1276, 1, '2025-10-01', 'transactions', 'recurring_1221_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1277, 1, '2025-10-01', 'transactions', 'recurring_1221_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1278, 1, '2025-10-01', 'transactions', 'recurring_1221_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1279, 1, '2025-10-01', 'transactions', 'recurring_1221_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1280, 1, '2025-10-01', 'transactions', 'recurring_1221_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1281, 1, '2025-10-01', 'transactions', 'recurring_1221_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1282, 1, '2025-10-01', 'transactions', 'recurring_1221_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1283, 1, '2025-10-01', 'transactions', 'recurring_1221_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1284, 1, '2025-10-01', 'transactions', 'recurring_1221_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1285, 1, '2025-10-01', 'transactions', 'recurring_1221_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1286, 1, '2025-10-01', 'transactions', 'recurring_1221_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 09:49:09', '2025-10-13 09:49:09'),
(1288, 1, '2025-10-01', 'transactions', 'recurring_1236_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1289, 1, '2025-10-01', 'transactions', 'recurring_1236_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1290, 1, '2025-10-01', 'transactions', 'recurring_1236_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1291, 1, '2025-10-01', 'transactions', 'recurring_1236_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1292, 1, '2025-10-01', 'transactions', 'recurring_1236_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1293, 1, '2025-10-01', 'transactions', 'recurring_1236_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1294, 1, '2025-10-01', 'transactions', 'recurring_1236_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1295, 1, '2025-10-01', 'transactions', 'recurring_1236_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1296, 1, '2025-10-01', 'transactions', 'recurring_1236_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1297, 1, '2025-10-01', 'transactions', 'recurring_1236_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1298, 1, '2025-10-01', 'transactions', 'recurring_1236_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1299, 1, '2025-10-01', 'transactions', 'recurring_1236_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1300, 1, '2025-10-01', 'transactions', 'recurring_1236_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1301, 1, '2025-10-01', 'transactions', 'recurring_1236_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:13:40', '2025-10-13 13:13:40'),
(1302, 1, '2025-10-01', 'transactions', 'transaction_aa03810ed7941936fd944a6326d40db8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1303, 1, '2025-10-01', 'transactions', 'recurring_1251_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1304, 1, '2025-10-01', 'transactions', 'recurring_1251_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1305, 1, '2025-10-01', 'transactions', 'recurring_1251_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1306, 1, '2025-10-01', 'transactions', 'recurring_1251_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1307, 1, '2025-10-01', 'transactions', 'recurring_1251_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1308, 1, '2025-10-01', 'transactions', 'recurring_1251_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1309, 1, '2025-10-01', 'transactions', 'recurring_1251_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1310, 1, '2025-10-01', 'transactions', 'recurring_1251_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1311, 1, '2025-10-01', 'transactions', 'recurring_1251_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1312, 1, '2025-10-01', 'transactions', 'recurring_1251_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39');
INSERT INTO `plan_usage_increments` (`id`, `team_id`, `period_month`, `resource`, `idempotency_key`, `result`, `created_at`, `updated_at`) VALUES
(1313, 1, '2025-10-01', 'transactions', 'recurring_1251_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1314, 1, '2025-10-01', 'transactions', 'recurring_1251_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1315, 1, '2025-10-01', 'transactions', 'recurring_1251_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1316, 1, '2025-10-01', 'transactions', 'recurring_1251_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-13 13:14:39', '2025-10-13 13:14:39'),
(1317, 1, '2025-10-01', 'transactions', 'transaction_73244562588a1761be5a87601380bb12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1318, 1, '2025-10-01', 'transactions', 'recurring_1266_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1319, 1, '2025-10-01', 'transactions', 'recurring_1266_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1320, 1, '2025-10-01', 'transactions', 'recurring_1266_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1321, 1, '2025-10-01', 'transactions', 'recurring_1266_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1322, 1, '2025-10-01', 'transactions', 'recurring_1266_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1323, 1, '2025-10-01', 'transactions', 'recurring_1266_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1324, 1, '2025-10-01', 'transactions', 'recurring_1266_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1325, 1, '2025-10-01', 'transactions', 'recurring_1266_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1326, 1, '2025-10-01', 'transactions', 'recurring_1266_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1327, 1, '2025-10-01', 'transactions', 'recurring_1266_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1328, 1, '2025-10-01', 'transactions', 'recurring_1266_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1329, 1, '2025-10-01', 'transactions', 'recurring_1266_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1330, 1, '2025-10-01', 'transactions', 'recurring_1266_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1331, 1, '2025-10-01', 'transactions', 'recurring_1266_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 00:58:33', '2025-10-17 00:58:33'),
(1332, 1, '2025-10-01', 'customers', 'customer_8056007540eb6b5a8aaa3f8c5892687b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:52:48', '2025-10-17 01:52:48'),
(1333, 1, '2025-10-01', 'transactions', 'transaction_d083eaa37784bef6833157b12ee9a550', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1334, 1, '2025-10-01', 'transactions', 'recurring_1281_2', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1335, 1, '2025-10-01', 'transactions', 'recurring_1281_3', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1336, 1, '2025-10-01', 'transactions', 'recurring_1281_4', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1337, 1, '2025-10-01', 'transactions', 'recurring_1281_5', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1338, 1, '2025-10-01', 'transactions', 'recurring_1281_6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1339, 1, '2025-10-01', 'transactions', 'recurring_1281_7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1340, 1, '2025-10-01', 'transactions', 'recurring_1281_8', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1341, 1, '2025-10-01', 'transactions', 'recurring_1281_9', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1342, 1, '2025-10-01', 'transactions', 'recurring_1281_10', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1343, 1, '2025-10-01', 'transactions', 'recurring_1281_11', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1344, 1, '2025-10-01', 'transactions', 'recurring_1281_12', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1345, 1, '2025-10-01', 'transactions', 'recurring_1281_13', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1346, 1, '2025-10-01', 'transactions', 'recurring_1281_14', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1347, 1, '2025-10-01', 'transactions', 'recurring_1281_15', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 01:53:49', '2025-10-17 01:53:49'),
(1348, 1, '2025-10-01', 'transactions', 'transaction_7fa223215987492502bf425d24de7832', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-17 17:20:37', '2025-10-17 17:20:37'),
(1349, 1, '2025-10-01', 'transactions', 'transaction_fd1281df05ace9b08b1ac884369e93c6', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-18 10:59:51', '2025-10-18 10:59:51'),
(1350, 1, '2025-10-01', 'customers', 'customer_7c4bd0847b24879e1b8be5a5c7ee8856', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-18 11:51:56', '2025-10-18 11:51:56'),
(1351, 1, '2025-10-01', 'transactions', 'transaction_68dd60ce2bc36cbc70b4076c66db923b', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-18 11:52:30', '2025-10-18 11:52:30'),
(1352, 1, '2025-10-01', 'transactions', 'transaction_def291d21342b5e227004696e0a130b7', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-18 19:50:05', '2025-10-18 19:50:05'),
(1353, 1, '2025-10-01', 'transactions', 'transaction_444df9c8086877daab10e0dce6715b08', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-18 19:50:22', '2025-10-18 19:50:22'),
(1354, 1, '2025-10-01', 'transactions', 'transaction_3ebe87b62d75f9577c14172a4ecd978f', '{\"success\":true,\"limit\":null,\"remaining\":null,\"unlimited\":true,\"message\":\"Super admin: acesso ilimitado\"}', '2025-10-19 11:06:45', '2025-10-19 11:06:45');

-- --------------------------------------------------------

--
-- Estrutura para tabela `plan_usage_monthlies`
--

CREATE TABLE `plan_usage_monthlies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `period_month` varchar(255) NOT NULL,
  `whatsapp_messages_sent` int(11) NOT NULL DEFAULT 0,
  `transactions_count` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sku` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `cost_price` decimal(12,2) DEFAULT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `min_stock` int(11) NOT NULL DEFAULT 0,
  `unit` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UN',
  `barcode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `track_stock` tinyint(1) NOT NULL DEFAULT 1,
  `weight` decimal(8,3) DEFAULT NULL,
  `dimensions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `products`
--

INSERT INTO `products` (`id`, `team_id`, `category_id`, `name`, `description`, `sku`, `price`, `cost_price`, `stock_quantity`, `min_stock`, `unit`, `barcode`, `images`, `is_active`, `track_stock`, `weight`, `dimensions`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Mensalidade Sky', NULL, '0001', 120.00, 0.00, 0, 0, 'un', NULL, NULL, 1, 1, NULL, NULL, '2025-10-01 05:31:15', '2025-10-01 05:31:15'),
(2, 1, 1, 'Mensalidade Sky', NULL, '0002', 130.00, 0.00, 0, 0, 'un', NULL, NULL, 1, 1, NULL, NULL, '2025-10-01 05:31:32', '2025-10-01 05:31:32'),
(3, 1, 2, 'Mensalidade do Rastreamento Veicular', NULL, '489465149', 50.00, 0.00, 0, 0, 'un', NULL, NULL, 1, 1, NULL, NULL, '2025-10-13 00:59:46', '2025-10-13 00:59:46');

-- --------------------------------------------------------

--
-- Estrutura para tabela `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_system_role` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `roles`
--

INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `is_system_role`, `created_at`, `updated_at`) VALUES
(1, 'Super Administrador', 'super-admin', 'Controle total do sistema, gerenciamento de tenants e administração global', 0, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(2, 'Administrador', 'admin', 'Acesso total ao sistema', 1, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(3, 'Gerente', 'manager', 'Acesso de gerência com algumas restrições', 1, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(4, 'Vendedor', 'seller', 'Acesso focado em vendas e clientes', 1, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(5, 'Operador', 'operator', 'Acesso limitado para operações básicas', 1, '2025-10-01 05:27:55', '2025-10-01 05:27:55');

-- --------------------------------------------------------

--
-- Estrutura para tabela `role_permission`
--

CREATE TABLE `role_permission` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `role_permission`
--

INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(2, 1, 2, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(3, 1, 3, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(4, 1, 4, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(5, 1, 5, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(6, 1, 6, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(7, 1, 7, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(8, 1, 8, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(9, 1, 9, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(10, 1, 10, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(11, 1, 11, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(12, 1, 12, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(13, 1, 13, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(14, 1, 14, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(15, 1, 15, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(16, 1, 16, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(17, 1, 17, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(18, 1, 18, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(19, 1, 19, '2025-10-01 05:27:38', '2025-10-01 05:27:38'),
(20, 2, 1, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(21, 2, 2, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(22, 2, 3, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(23, 2, 4, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(24, 2, 5, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(25, 2, 6, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(26, 2, 7, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(27, 2, 8, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(28, 2, 9, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(29, 2, 10, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(30, 2, 11, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(31, 2, 12, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(32, 2, 13, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(33, 2, 14, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(34, 2, 15, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(35, 2, 16, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(36, 2, 17, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(37, 2, 18, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(38, 2, 19, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(39, 2, 20, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(40, 2, 21, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(41, 2, 22, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(42, 2, 23, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(43, 2, 24, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(44, 2, 25, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(45, 2, 26, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(46, 2, 27, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(47, 2, 28, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(48, 2, 29, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(49, 2, 30, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(50, 2, 31, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(51, 2, 32, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(52, 2, 33, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(53, 2, 34, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(54, 2, 35, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(55, 2, 36, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(56, 2, 37, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(57, 2, 38, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(58, 2, 39, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(59, 2, 40, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(60, 2, 41, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(61, 2, 42, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(62, 2, 43, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(63, 2, 44, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(64, 2, 45, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(65, 2, 46, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(66, 2, 47, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(67, 2, 48, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(68, 2, 49, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(69, 2, 50, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(70, 2, 51, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(71, 2, 52, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(72, 2, 53, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(73, 3, 1, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(74, 3, 2, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(75, 3, 3, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(76, 3, 4, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(77, 3, 5, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(78, 3, 6, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(79, 3, 7, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(80, 3, 8, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(81, 3, 9, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(82, 3, 10, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(83, 3, 11, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(84, 3, 12, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(85, 3, 13, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(86, 3, 14, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(87, 3, 15, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(88, 3, 16, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(89, 3, 17, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(90, 3, 18, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(91, 3, 19, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(92, 3, 20, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(93, 3, 21, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(94, 3, 22, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(95, 3, 23, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(96, 3, 24, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(97, 3, 25, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(98, 3, 26, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(99, 3, 27, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(100, 3, 28, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(101, 3, 29, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(102, 3, 30, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(103, 3, 31, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(104, 3, 32, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(105, 3, 33, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(106, 3, 34, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(107, 3, 35, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(108, 3, 36, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(109, 3, 37, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(110, 3, 38, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(111, 3, 39, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(112, 3, 40, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(113, 3, 41, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(114, 3, 42, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(115, 3, 43, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(116, 3, 44, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(117, 3, 46, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(118, 3, 49, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(119, 3, 50, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(120, 3, 51, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(121, 3, 52, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(122, 3, 53, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(123, 4, 20, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(124, 4, 21, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(125, 4, 22, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(126, 4, 23, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(127, 4, 24, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(128, 4, 25, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(129, 4, 27, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(130, 4, 28, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(131, 4, 29, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(132, 4, 30, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(133, 4, 32, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(134, 4, 33, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(135, 4, 34, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(136, 4, 35, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(137, 4, 36, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(138, 4, 37, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(139, 5, 20, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(140, 5, 22, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(141, 5, 23, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(142, 5, 27, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(143, 5, 28, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(144, 5, 33, '2025-10-01 05:27:55', '2025-10-01 05:27:55'),
(145, 5, 34, '2025-10-01 05:27:55', '2025-10-01 05:27:55');

-- --------------------------------------------------------

--
-- Estrutura para tabela `sales`
--

CREATE TABLE `sales` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `sale_number` varchar(255) NOT NULL,
  `sale_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `payment_method` varchar(255) DEFAULT NULL,
  `installments` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `sale_items`
--

CREATE TABLE `sale_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('1Bf4P6QeWaf4CdX37xXXbEUSNtumOTFb1CNDk5v6', NULL, '1.83.125.184', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiS1BObmU1YVRMcUZxZDREU3lFS09PNG5VUHYxUjdBR0JUVm5BUkdWTCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640638),
('216JKa5fYMvYwukj5BHOXg9RTbRXnTUULwhPzMti', NULL, '192.175.111.248', 'Python/3.11 aiohttp/3.11.18', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoieG1raVRzS0ZSTFZJSzljQW51V05YZ0dNZjBNTElOZXl1OWRzb0pPciI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjU6Imh0dHBzOi8vb21uaXBheWh1Yi5jb20uYnIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759670874),
('24osIvuPSS1H0u1CTpEcOgQO9CXS48Ufe8aVCBoy', NULL, '42.236.17.241', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0; 360Spider', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiQnZ2cGpsbGNrenlEcFBpTGFHWFF5cUxaMUFkZFJTYk5nTDZqVVN0MyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759657970),
('3fF77gyPG8tArtw46Q0tBsr9NNmUO69g0Clo8hTX', NULL, '192.175.111.237', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiRU9HdUU4QUQ2WFRNTlhmMFRxSm5BVlA3b0FXRzFCRUg1WUk1OWtuViI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759670822),
('3hS45qxoJ2AygzKtJ5UKBV17OM8OltMPFrm2cVcW', NULL, '36.32.3.40', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoibnRPeVQ0dmdXNjNNc255QXRjazB0SkxYZGp5YXFpbDdnZnVNRmJlUSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759642325),
('3pJsfqZTQJnOvQ5lUujZE9SnQSk4uvdqPHxOJsbE', NULL, '116.172.248.60', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiNmxrUndIR3ZxNzVSME5ENEptRkd5cjg2aFFUSE1KMWd5TDAyNzJJRiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759642456),
('3RCzk585imIrBQtl9xV717NVkcJOypAalqIhRDKH', NULL, '34.123.141.138', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4240.193 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiU3B1bFNSazdQaW5TSlNqWW9QaEZVVmt2Tk01cjByVmluVW1nalZVViI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759663737),
('40aCkZAJvGm1OCGWqjCUpRmuqgpWASMnLlG5DsFA', NULL, '118.212.121.1', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiU1hhTFUzOTBGZVVJZmFESzVpU3N3SUtvSklrdE9uRURzdktJQXBJMSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759641856),
('5CnVt4pRc2N14D38yHkJoHzMMdviivsNEfhCCiCM', NULL, '104.226.17.91', 'Mozilla/4.0 (compatible; MSIE 7.0; Windows NT 6.1; WOW64; Trident/5.0; SLCC2; .NET CLR 2.0.50727; .NET CLR 3.5.30729; .NET CLR 3.0.30729; Media Center PC 6.0; .NET4.0C; .NET4.0E; InfoPath.3; KB974488)', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoidnRvdjZ0TlJ4dUh2UFJPYzF4a2dtNDlzdXlJeTdPNlJvVzlQTlp1TSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759646044),
('6My1eqJoBjCW4NqPUDRaYx5NPOMitTntSrpObZTa', NULL, '51.81.46.212', '', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoidFp2NzdSZ0RHNHk3T1RSNk5UckFrTXZqUXpjcng1bGVQOTExZDREeSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6Mjk6Imh0dHBzOi8vYXBpLm9tbmlwYXlodWIuY29tLmJyIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1759640031),
('6VtOu9soVn9W0TKpUSHlUcHNMrBmjEU3GawTFC0V', NULL, '218.104.149.122', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiQ0JLT2RBVFBaSXJjVHRHZ09Mc3BYSlBmUTdDOTEyTGU5TkR4V1I4UCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759642200),
('6wXOM7kblpGnPuk81IpjJHGm7k3zSRb2pkODhjBy', NULL, '185.242.226.98', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.190 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiUkRzVmxxQVJZTThZY0w2UHF0NmdORlROQzQ5QzA4aVlCSzJmSVJqRiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759637467),
('aghdmOWdGiuEijnGxm6LOmFGLhiTtZH1oMoCYrsw', NULL, '59.52.177.186', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiRWdOelRMbm1rYnRIU0NieTdGS0pyOUZIM2xaN2dmR0JYRlNhYnBpRSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759641000),
('AZvl96WhdpE8PjILzik5Pqa5Klu3CZxuUQemmAgJ', NULL, '59.173.134.74', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiSFc4M2kyaHpiMjBMYk1DYWMzbDVIY29KbTB5RkduTHFVcDVQWFVjOSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640378),
('b5NxAxfCjA68EXpszMgFQJoYlsY2rb8heg1bfage', NULL, '120.210.0.33', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiWVBkeTJOOU1jcVdudFFPNE9uWmVXZlVKSXVSblFHbU5xZFV5dVdkRCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759639917),
('b7AfRj2eWqaphOx95fL6mFmtfiS0jjxRG2OcIVyb', NULL, '125.82.243.214', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiRkFCdWdWUWRXVnlmQ3hSaUQyb3dLbXIwdEZEVW4zWEVYYnE2aUFZUyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640853),
('bKDFgbB8hureQreINtEIizAz6d0muT5VdgIxhBav', NULL, '139.212.71.244', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoid1d1TW5tVjBIeXBDTW8zelI4b04zR3hrRlcwdEdhdk1nZmx5Q1g0QSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759641358),
('cF30OFj9aVeW5fV0RQYmmig6Rm07lbeRtuRufhBq', NULL, '64.15.129.115', 'Python/3.11 aiohttp/3.11.18', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiRjJiZzI3eHdZRDNvcnVBUGVOVUt0U0FSaW1JckFidkVoVlJ4akt5TiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjU6Imh0dHBzOi8vb21uaXBheWh1Yi5jb20uYnIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759648984),
('CIZ3vTdlnz1Io8QUOpptYycYTdvq5XzJyrqWM2eD', NULL, '64.15.129.121', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVzVBZ204YjJxYnZ4UEhzT0gzZUhiVDF0UlpBMnRlTGF1TktrTlV1cyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759648935),
('DkSD49yXW5RDyfS29jC92KMnRYWP45r6QKI9VvCE', NULL, '104.226.17.91', 'Mozilla/4.0 (compatible; MSIE 7.0; Windows NT 6.1; WOW64; Trident/5.0; SLCC2; .NET CLR 2.0.50727; .NET CLR 3.5.30729; .NET CLR 3.0.30729; Media Center PC 6.0; .NET4.0C; .NET4.0E; InfoPath.3; KB974488)', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiUURiTjd2S09ZZkF3cHRTMkR3bkNYdklYVmEweDVjODBlYTk4bDNsdiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MzE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNi9pbmRleC5waHAiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759646044),
('ekSQY27fJVihi98DQ5dEmL0kTWeyVOYu3JwIpcp7', NULL, '64.62.197.2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiRGJpWlpPaTJWMWZVRXM3b0NPUmJtYnoyU3dndnRGd2tzWGg2a3VYZSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759644305),
('GA05UzIXkI9DQwamqY5hfSNX7am1To9X2k1lgf2N', NULL, '149.50.97.212', 'Nokia6630/1.0 (2.3.129) SymbianOS/8.0 Series60/2.6 Profile/MIDP-2.0 Configuration/CLDC-1.1', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVEJWWk5jMnAwdzlZajJHVks2Z1A1bmkyaEZ1RHRlYVVRSDIzblltZSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759652389),
('ghf8Goaw8iiMMeQs751Jx7qSkynXgVKDqB3T2gJ8', NULL, '125.82.243.142', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiMUFPYW1Jb0RNcjJRbk1YTVU2c2N6WkVXVTh0SHZUelpoU0xNNFZTOCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759641960),
('hf5Frqj0YQaYyD4ejEwUaYYAlAFyW40QbLNizXEe', NULL, '117.14.157.83', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiQU0zbm9uVlRVMFA3bFBKYlhsN04wRjZYMXZDSXBjeUpLM2ZSenh0WSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640460),
('hHsg19A63BA83ccpdGO5wLxvHkjgO2nDoMsJFQwK', NULL, '192.175.111.233', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiaVdnNGd0cFdkdnRjazZ5N09vNUpEd21IU1VudHlaalkwMDFBQ25UQSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759648627),
('IJ2JszvxWQwPVR0Psowzok8dA6KyMTrvSWhFez29', NULL, '64.15.129.121', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/71.0.3578.98 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiWVM4QnNlNDVHU1lzWnRtRllkT2NMd1RnOG9MVUxsVTAxWlJxaEZTdCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjU6Imh0dHBzOi8vb21uaXBheWh1Yi5jb20uYnIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759670668),
('JfG7Q7h2MWaIGaIkLcer5Egnss0xXhhCZohoAb6E', NULL, '171.36.6.16', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiV3RYdFFKbVpsandDVUE4eDJHNWNJQjI1enhEZGFGamVQR3JEbHlPNiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640535),
('KAIbL6FPrskuVSf0uG8AwCgw2nQNVyeCf5hmEyC8', NULL, '43.248.108.207', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVTgzQmloZGRPUUFWNTFqVGowQmRwTVJaMGRmb1pKYnBXbUFiOUtpWSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640172),
('KWZWE33BrslOn4LLVF01sYettBVK7CTGwhyfEOgy', NULL, '64.15.129.106', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiaElwTWRkdGNjdjdJZWdDYU5KRjBTaDlnUWY3c1gwUXJMVnRudTc1ZyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759648934),
('LUatIVuJdGFp76vrS4wM7dZ2Wval405SmO1OwpV8', NULL, '64.15.129.119', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiQ3lyVnZkSndYRzRNUXNiaVV5SW9pSGdJVVJkOWNNUGxjWnJWb3hsWiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759648996),
('LUieosG0e9B7cRWfsFdAXPuiVrXGQT8I3vsbbc0t', NULL, '182.138.158.83', '', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiQmhMd3FsVUwxb2VQRUw0Q0xJQXlsMVA5ZEtrcUpudnJRcHdDeVJINyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759639559),
('odQiL59oXYz6NmgxwvdcFBfIQuygX0m7KlE1UMhU', NULL, '185.93.89.133', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiZ0Q0OVlmdUtTYThjRkhPczNPRGVGOWRBdDlPVVpOczVYQVV6ZU02OSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6Mjc6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNi9sb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759638409),
('oSy8UZ4CCcgWAeSny4Q2tRBWEqSRwGd4bNSJfx8c', NULL, '64.15.129.124', 'Python/3.11 aiohttp/3.11.18', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiZlVWVnczMFNPWW5jUjRyWURxRDZnUUo1Z2RjSTlBUlFMZnp6RUI5RSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjU6Imh0dHBzOi8vb21uaXBheWh1Yi5jb20uYnIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759670874),
('OW8cy3n1WgsT01w12dI3YDVfC5321gRDWdRDYDBo', NULL, '125.82.242.252', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiTzRrSUZBTE8zd1E3Z29jU1F0czVuVDlRVEg5aUpWTWt2aEhLclZ1cCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759641660),
('pdTlxsctyMzb35GF54GxcKQEKQSIoccjTEte93Bj', NULL, '143.110.167.172', 'Mozilla/5.0 (X11; Linux x86_64; rv:139.0) Gecko/20100101 Firefox/139.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiTmZqcjZhU2pQNTg0OXhxU25NbzZiWkpzRjNjQkZ2ZXZMbzE1UE5uOCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759656965),
('PjP4lr21sYdHd6kjOj7JuUwQ2bgdqrTfCOvJA5EL', NULL, '124.31.107.120', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiYTE5eFhlcGNyU2tRMlJHUFk2cDk1VmpkSUk3VXdwMkZwUVJHN2s5SSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759641240),
('PkueLgadAnSBL4Dl5qDdbHDsQRJZW7SFYzCMQwHr', NULL, '159.226.1.184', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoic0dMeG5XZTRsa2t6NmIzODFvWlIyaUl2MjdTMG8zOTNLemdBRktCRSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640038),
('PmYqtqqMMfnj0zaZgp6Dd05oH67MyUYkQnsxhC82', NULL, '192.175.111.244', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/71.0.3578.98 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiSmN3SjhXTjRMdFRXUXoxaG00YkRZb0NyaUcza1lhTGlEeHZwcFR4YyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjU6Imh0dHBzOi8vb21uaXBheWh1Yi5jb20uYnIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759648626),
('QMGJS51vRgkSciRnO91l8A3IAnlunFRTEn7M8Pl2', NULL, '58.59.246.194', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoia0xnQVp3R2RxY0ZGWVFDVjNJY2I4ejlXc016bGFYYURXZENkeFBOcSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640757),
('r08IbJXGOOjlRw6X15Xxs4rqOlpXP472vyvSP8bk', NULL, '64.15.129.115', 'Python/3.11 aiohttp/3.11.18', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVE9aak5uYktURkM5alhyMmxYbXNPREhYVnZYODVpNERQZndabnZpYyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjU6Imh0dHBzOi8vb21uaXBheWh1Yi5jb20uYnIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759648983),
('RCGJy6ckcfcC8pJ7RTYIGWP1lSG7UbRjJjSObhmd', 1, '179.199.117.217', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 Edg/141.0.0.0', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoieE5wSHhsRjJBYW42Vkc2bTRyU0Z1NEtkckdqZE1Rc3lxNmpER1pDTSI7czozOiJ1cmwiO2E6MDp7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6OToiX3ByZXZpb3VzIjthOjE6e3M6MzoidXJsIjtzOjUwOiJodHRwczovL29tbmlwYXlodWIuY29tLmJyL2FwaS9ub3RpZmljYXRpb25zL2FsZXJ0cyI7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoyMToicGFzc3dvcmRfaGFzaF9zYW5jdHVtIjtzOjYwOiIkMnkkMTIkWUlhZGtWSnAzTUdoeUJJQmpvWTZrLm9TRTBsUWF5RW13ZEdNdUlaSkFxZ21hQ1FZLjdIQkciO30=', 1759667014),
('RKsOpHos2qWYMVMWsCWKWBvIRffsqRkoah6jirLg', NULL, '135.237.125.213', 'Mozilla/5.0 zgrab/0.x', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoic3lRak5LcGZkaUh2anNyNjUxbDNEUDFtbzNxZDZkdzY1SVZScHFOTCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759665475),
('RmfoKEQYKbUawCFzW0iMW5bTEPKcoejv364n8Tba', NULL, '42.236.12.218', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0; 360Spider', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVXFQQjVKSXJ3MlhJeFdnZm01SHdRYno1SzRsSlZFMjJ0c2d0VlJUWiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MzQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5ici9pbmRleC5waHAiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759657984),
('RSPfrZ95gPqoQDdUQg0S6U4hDLqFezrNyM9bDuTN', NULL, '192.175.111.232', 'Python/3.11 aiohttp/3.11.18', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiYVVvUDI4dUJPR0dqNHdNTmg0enZsZUREQXk2eHVrbG5XdXlKZHg4WSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjU6Imh0dHBzOi8vb21uaXBheWh1Yi5jb20uYnIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759648984),
('sCFGgln2m1JI5aLGgeJQxk5ykFr6dAqWUpCOMkx9', NULL, '64.62.197.2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiN25nVE5TTXRvd20xRm53cTBGSURTVjhiWjM1cFBYSFRTV2hGODNtZCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759643693),
('t22twRK7gBRttHXHlcUSVCjPq8owjJFpWef6Fjzy', NULL, '192.175.111.234', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiOWFCVlFBZmVkZzdGNWFBakdIaUQzM3lBRHNGdTV3OWttUW1NU29HOSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759670669),
('tcvSijgd45U2fHkvAXHrsEdanQxZ1ynkzJ1UdenN', NULL, '192.175.111.236', 'Python/3.11 aiohttp/3.11.18', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoidE1QTVBPWDZvajVIMzM1WUpSV3VPbnZYdXV2VkUzbFZrU0RibnVCTiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759670873),
('TSEF8YSFCeeCwdgnfvlBXdZxZX1m7UEkhjoAkKlX', NULL, '192.175.111.229', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVE10R0NIUUdwS0g2dGh4UHRwb0NKV245TzFIbEY3cVowTDFzWEh0QyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759670822),
('uK49mVXIMtAprxOEzgeAOjFHcAEhoiuyxtZ7BZhG', NULL, '139.227.161.203', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiYmFiMll6WUNoUTJCbFlBQjZjNlpCMEIyakt0akE4OEFnS05zT3NIUSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759642440),
('Vb8vB3EndB3T5oscVol30kSir4H6Kr18wxHluqz5', NULL, '110.177.183.250', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoia2JhVVlJUzdXN3Bha1JsRFBUbjVobEZ6bW5qZkhjVVJTeEVFbnJ2eCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759641552),
('ViCBnKyjwpFa08fWNCh5g9GM0TVTqUsHiNPAUBya', NULL, '183.6.187.227', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoidHNRN1VJZEdCNmdDM2xrOFNkZGNWZ29LZ21uaklJYVNSYVljVzJXNyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759642080),
('WOKb2GK7XvPTjtlQVDgNjTfr7JfdBHTGhUWIzFkL', NULL, '60.13.138.46', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoibVUwMXAzb3lLM2FOVnEwS25waVpQSzdpR0NNVEdwbXhnQ1FGc3RVeiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759642018),
('WV1qhiAQ4SRutc4Jmc0qiDWtucToQgHaCuie6hj2', NULL, '192.175.111.249', 'Python/3.11 aiohttp/3.11.18', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiZ1MydDZ5d3k5cmxoQ2NZRkR0Sk4ybVFQUjBmTEFuMFJ6TDJLcmxFZyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759648983),
('wZuKyUjAhHoxGDHfPPHYOrbuFtjcxAgq1rTN3qct', NULL, '122.96.28.132', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoia3BqZTB0Uk05WjduOEdxZzlqemg0Sm42UTh1YUV1dFdqelBJcmxHbCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759641119),
('x10fRdrcQrLmjoyYbgERWGmXYTHp9EXQrE7m8kl3', NULL, '60.16.221.201', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiYmZhUDNiclVYbFJ4dHRRck40cEpPbTJqSkZqcGd6aW1EMnp3M1prWCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640937),
('xpIm1e6yizbkeEl9Z41LEn98J6AtizsuSvUSHMoC', NULL, '180.95.238.93', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiV1ZLc01hb0hSVkg1OGhUeEs5Umo3ejVrcDBSREJTU09NZUsyTEo5eSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759639798),
('YiOBEUFEhexA9V5fzuAIvAp7yHPUzhBuxIRuiLCI', NULL, '43.248.108.107', 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.112 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVFFqRkZvS2VyRUt1amczZDRvd296a1lKOWhoWlBOaDMxb2plMVFFTyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759640278),
('Zuwk6PjVrZh6LqHe2hLl6nASE0htLClZAL7ZlNuw', NULL, '64.15.129.107', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiRjI4OEI0ajhMVDVhblZEbmp4UFlIcjhmZjZyZE9EbFlqZDBGSnJLNCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly9vbW5pcGF5aHViLmNvbS5iciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759670874),
('ZvU1fB8kwwdGqWBPmzBiTBuiY5otb3t7qrynbXaT', NULL, '64.15.129.118', 'Python/3.11 aiohttp/3.11.18', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiSEZkU1hPMWhqc2RDRnp4eVRyNlpnZ0JnOUxXRnlFRTJ5UDU0NFlpNiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjU6Imh0dHBzOi8vb21uaXBheWh1Yi5jb20uYnIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1759670874),
('zyqClt0KNo2lgufJkp6FgUiPeDEdlQ5f8dWf2Je4', NULL, '185.247.137.86', 'Mozilla/5.0 (compatible; InternetMeasurement/1.0; +https://internet-measurement.com/)', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoibHFyQ0d1THQ0SVVBS1M1RW5aT096NTYwMmpXQlZKbVBkZWY3d2YxTyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjE6Imh0dHBzOi8vNTYuMTI1LjIzLjEyNiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1759644807);

-- --------------------------------------------------------

--
-- Estrutura para tabela `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_code` varchar(255) DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `billing_period` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `max_users` int(11) DEFAULT NULL,
  `max_customers` int(11) DEFAULT NULL,
  `max_products` int(11) DEFAULT NULL,
  `max_transactions_monthly` int(11) DEFAULT NULL,
  `has_whatsapp` tinyint(1) NOT NULL DEFAULT 0,
  `max_whatsapp_messages_monthly` int(11) DEFAULT NULL,
  `has_reports` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `name`, `plan_code`, `description`, `price`, `billing_period`, `features`, `max_users`, `max_customers`, `max_products`, `max_transactions_monthly`, `has_whatsapp`, `max_whatsapp_messages_monthly`, `has_reports`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Básico', NULL, 'Plano ideal para pequenas empresas que estão começando', 29.90, 'monthly', '[\"Dashboard completo\",\"Gest\\u00e3o de clientes\",\"Gest\\u00e3o de produtos\",\"Sistema de vendas\",\"Relat\\u00f3rios b\\u00e1sicos\"]', 2, 500, 100, 100, 0, NULL, 1, 'active', '2025-10-01 05:27:56', '2025-10-01 05:27:56'),
(2, 'Profissional', NULL, 'Plano completo para empresas em crescimento', 59.90, 'monthly', '[\"Tudo do plano B\\u00e1sico\",\"WhatsApp integrado\",\"Relat\\u00f3rios avan\\u00e7ados\",\"Cobran\\u00e7a autom\\u00e1tica\",\"Suporte priorit\\u00e1rio\"]', 5, 2000, 500, 500, 1, NULL, 1, 'active', '2025-10-01 05:27:56', '2025-10-01 05:27:56'),
(3, 'Empresarial', NULL, 'Solução completa para grandes empresas', 99.90, 'monthly', '[\"Tudo do plano Profissional\",\"Usu\\u00e1rios ilimitados\",\"API completa\",\"Integra\\u00e7\\u00f5es personalizadas\",\"Suporte 24\\/7\"]', NULL, NULL, NULL, NULL, 1, NULL, 1, 'active', '2025-10-01 05:27:56', '2025-10-01 05:27:56'),
(4, 'Trial', NULL, 'Teste gratuito por 7 dias', 0.00, 'monthly', '[\"Acesso limitado\",\"Dashboard b\\u00e1sico\",\"At\\u00e9 10 clientes\",\"7 dias de teste\"]', 1, 10, 10, 10, 0, NULL, 0, 'active', '2025-10-01 05:27:56', '2025-10-01 05:27:56');

-- --------------------------------------------------------

--
-- Estrutura para tabela `suppliers`
--

CREATE TABLE `suppliers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `zipcode` varchar(255) DEFAULT NULL,
  `document` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `channel_type` enum('internal','external') NOT NULL DEFAULT 'internal',
  `requester_team_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_external_support` tinyint(1) NOT NULL DEFAULT 0,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` enum('open','in_progress','waiting_customer','resolved','closed') NOT NULL DEFAULT 'open',
  `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `opened_by_user_id` bigint(20) UNSIGNED NOT NULL,
  `assigned_to_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `first_response_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `support_ticket_attachments`
--

CREATE TABLE `support_ticket_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `support_ticket_message_id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `disk` varchar(255) NOT NULL DEFAULT 'local',
  `path` varchar(255) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `mime_type` varchar(255) NOT NULL,
  `size` bigint(20) UNSIGNED NOT NULL,
  `virus_scan_status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `support_ticket_audits`
--

CREATE TABLE `support_ticket_audits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `support_ticket_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(255) NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `description` text DEFAULT NULL,
  `ip_address` varchar(255) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `support_ticket_categories`
--

CREATE TABLE `support_ticket_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `team_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `color` varchar(255) NOT NULL DEFAULT '#3B82F6',
  `display_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `support_ticket_messages`
--

CREATE TABLE `support_ticket_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `support_ticket_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `visibility` enum('public','internal') NOT NULL DEFAULT 'public',
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `is_edited` tinyint(1) NOT NULL DEFAULT 0,
  `edited_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `system_configurations`
--

CREATE TABLE `system_configurations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'string',
  `description` text DEFAULT NULL,
  `group` varchar(255) NOT NULL DEFAULT 'general',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `system_configurations`
--

INSERT INTO `system_configurations` (`id`, `team_id`, `key`, `value`, `type`, `description`, `group`, `created_at`, `updated_at`) VALUES
(1, 1, 'company_name', 'Ponto Sky', 'string', NULL, 'general', '2025-10-01 05:33:01', '2025-10-06 07:45:42'),
(2, 1, 'company_document', '00.454.821/0001-11', 'string', NULL, 'general', '2025-10-01 05:33:01', '2025-10-06 07:45:42'),
(3, 1, 'company_email', 'admin@codifystore.com', 'string', NULL, 'general', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(4, 1, 'company_phone', '(27) 98829-2633', 'string', NULL, 'general', '2025-10-01 05:33:01', '2025-10-06 07:45:42'),
(5, 1, 'whatsapp_api_url', 'http://3.138.194.124:8080', 'string', NULL, 'whatsapp', '2025-10-01 05:33:01', '2025-10-17 02:28:19'),
(6, 1, 'whatsapp_api_key', 'B6D711FCDE4D4FD5936544120E713978', 'string', NULL, 'whatsapp', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(7, 1, 'google_recaptcha_site_key', '6LfM69orAAAAAIWMuj43zsA75JRHdMw4aKOH_Ekt', 'string', NULL, 'google', '2025-10-01 05:33:01', '2025-10-01 08:51:01'),
(8, 1, 'google_recaptcha_secret_key', '6LfM69orAAAAAIVXtLM_fHMxEAKM_xLloy0mD69E', 'string', NULL, 'google', '2025-10-01 05:33:01', '2025-10-01 08:51:01'),
(9, 1, 'google_recaptcha_enabled', '0', 'boolean', NULL, 'google', '2025-10-01 05:33:01', '2025-10-09 14:01:09'),
(10, 1, 'whatsapp_enabled', '1', 'boolean', NULL, 'whatsapp', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(11, 1, 'tax_regime', 'simples', 'string', NULL, 'fiscal', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(12, 1, 'default_tax_rate', '0', 'integer', NULL, 'fiscal', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(13, 1, 'smtp_host', 'smtp.hostinger.com', 'string', NULL, 'email', '2025-10-01 05:33:01', '2025-10-01 08:53:57'),
(14, 1, 'smtp_port', '587', 'integer', NULL, 'email', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(15, 1, 'smtp_username', 'contato@alugueldepontosky.com.br', 'string', NULL, 'email', '2025-10-01 05:33:01', '2025-10-01 08:53:57'),
(16, 1, 'smtp_password', '7010digA#', 'string', NULL, 'email', '2025-10-01 05:33:01', '2025-10-01 08:53:57'),
(17, 1, 'mercado_pago_access_token', 'APP_USR-6767858387849956-051812-cb0fd231df2f2c7278341637d77684df-725166941', 'string', NULL, 'mercado_pago', '2025-10-01 05:33:01', '2025-10-01 08:53:00'),
(18, 1, 'mercado_pago_public_key', 'APP_USR-30ef39cc-b7a3-41a5-b658-137673164079', 'string', NULL, 'mercado_pago', '2025-10-01 05:33:01', '2025-10-01 08:53:00'),
(19, 1, 'mercado_pago_enabled', '1', 'boolean', NULL, 'mercado_pago', '2025-10-01 05:33:01', '2025-10-01 08:53:00'),
(20, 1, 'mercado_pago_sandbox', '0', 'boolean', NULL, 'mercado_pago', '2025-10-01 05:33:01', '2025-10-01 08:53:00'),
(21, 1, 'mercado_pago_webhook_secret', 'bf55a3b7e91b7901fafebda21ca523af52bc1a0f91a8798ca33ac2a49efa53bb', 'string', NULL, 'mercado_pago', '2025-10-01 05:33:01', '2025-10-01 08:53:00'),
(22, 1, 'seo_app_name', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(23, 1, 'seo_description', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(24, 1, 'seo_og_title', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(25, 1, 'seo_og_description', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(26, 1, 'seo_og_image', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(27, 1, 'seo_twitter_card', 'summary', 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(28, 1, 'seo_twitter_title', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(29, 1, 'seo_twitter_description', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(30, 1, 'seo_twitter_image', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(31, 1, 'seo_favicon_path', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(32, 1, 'seo_logo_path', NULL, 'string', NULL, 'seo', '2025-10-01 05:33:01', '2025-10-01 05:33:01'),
(33, 1, 'google_recaptcha_version', 'v2', 'string', NULL, 'google', '2025-10-16 10:29:31', '2025-10-16 10:29:31');

-- --------------------------------------------------------

--
-- Estrutura para tabela `teams`
--

CREATE TABLE `teams` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `document` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `logo_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `teams`
--

INSERT INTO `teams` (`id`, `name`, `slug`, `document`, `email`, `phone`, `address`, `logo_path`, `status`, `settings`, `trial_ends_at`, `created_at`, `updated_at`) VALUES
(1, 'CobraPLus Demo', 'cobraplus-demo', '12.345.678/0001-90', 'contato@cobraplus.com', '(11) 99999-9999', '{\"street\":\"Rua das Empresas, 123\",\"city\":\"S\\u00e3o Paulo\",\"state\":\"SP\",\"zipcode\":\"01234-567\",\"country\":\"Brasil\"}', NULL, 'active', '{\"theme\":\"light\",\"currency\":\"BRL\",\"timezone\":\"America\\/Sao_Paulo\",\"language\":\"pt-BR\"}', '2025-10-31 05:27:55', '2025-10-01 05:27:55', '2025-10-01 05:27:55');

-- --------------------------------------------------------

--
-- Estrutura para tabela `team_subscriptions`
--

CREATE TABLE `team_subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `plan_id` bigint(20) UNSIGNED NOT NULL,
  `starts_at` date NOT NULL,
  `ends_at` date NOT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'trial',
  `payment_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `team_subscriptions`
--

INSERT INTO `team_subscriptions` (`id`, `team_id`, `plan_id`, `starts_at`, `ends_at`, `status`, `payment_data`, `created_at`, `updated_at`) VALUES
(1, 1, 4, '2025-10-01', '2025-10-08', 'trial', NULL, '2025-10-01 05:27:56', '2025-10-01 05:27:56');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tutorials`
--

CREATE TABLE `tutorials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'upload',
  `video_url` varchar(255) DEFAULT NULL,
  `video_path` varchar(255) DEFAULT NULL,
  `thumbnail_path` varchar(255) DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `views_count` int(11) NOT NULL DEFAULT 0,
  `duration_seconds` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `tutorial_views`
--

CREATE TABLE `tutorial_views` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tutorial_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `completed` tinyint(1) NOT NULL DEFAULT 0,
  `watch_time_seconds` int(11) NOT NULL DEFAULT 0,
  `reaction` varchar(255) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `comment_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `last_watched_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `whatsapp_verified_at` timestamp NULL DEFAULT NULL,
  `verification_status` enum('unverified','whatsapp_pending','email_pending','verified') NOT NULL DEFAULT 'unverified',
  `password` varchar(255) NOT NULL,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `current_team_id` bigint(20) UNSIGNED DEFAULT NULL,
  `profile_photo_path` varchar(2048) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `last_login_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `whatsapp_verified_at`, `verification_status`, `password`, `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, `remember_token`, `current_team_id`, `profile_photo_path`, `created_at`, `updated_at`, `phone`, `status`, `last_login_at`) VALUES
(1, 'Diego', 'diego.haidmann@gmail.com', '2025-10-01 05:27:56', NULL, 'unverified', '$2y$12$YIadkVJp3MGhyBIBjoY6k.oSE0lQayEmwdGMuIZJAqgmaCQY.7HBG', NULL, NULL, NULL, 'QvEnC27SBDebJ6Y6fpZktKrUWijSQVYLKjjse07rlV8xGDxiODf4Pe2UZmke', 1, 'profile-photos/fmTmMHRr98ePmaLZOnw9Bpe7vmLDDpFSjD1J0gCf.png', '2025-10-01 05:27:56', '2025-10-17 01:05:58', '(11) 99999-9999', 'active', NULL),
(2, 'Vendedor Demo', 'vendedor@cobraplus.com', '2025-10-01 05:27:56', NULL, 'unverified', '$2y$12$skDzq1X4jMCi9UO8/gCWMO.jsrs8B5EgTaeHLqXSiKsXuL0vyeOSe', NULL, NULL, NULL, NULL, 1, NULL, '2025-10-01 05:27:56', '2025-10-01 05:27:56', '(11) 88888-8888', 'active', NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `user_notifications`
--

CREATE TABLE `user_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `notification_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `read` tinyint(1) NOT NULL DEFAULT 0,
  `dismissed_at` timestamp NULL DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `user_notifications`
--

INSERT INTO `user_notifications` (`id`, `user_id`, `team_id`, `notification_id`, `type`, `title`, `message`, `data`, `read`, `dismissed_at`, `read_at`, `created_at`, `updated_at`) VALUES
(9, 1, 1, 'due_today_164', 'warning', '📅 Vence hoje', 'LUCAS GARCIA TEIXEIRA - R$ 120.00', '{\"transaction_id\":164}', 1, '2025-10-10 14:52:31', '2025-10-10 00:47:38', '2025-10-10 00:47:24', '2025-10-10 14:52:31'),
(10, 1, 1, 'due_today_635', 'warning', '📅 Vence hoje', 'MANOEL LAURO DA VITORIA - R$ 120.00', '{\"transaction_id\":635}', 0, '2025-10-10 14:52:31', NULL, '2025-10-10 09:41:39', '2025-10-10 14:52:31'),
(11, 1, 1, 'due_today_665', 'warning', '📅 Vence hoje', 'IVONE GOMES DA SILVA FOGOS - R$ 130.00', '{\"transaction_id\":665}', 0, '2025-10-10 14:52:31', NULL, '2025-10-10 11:01:37', '2025-10-10 14:52:31'),
(12, 1, 1, 'due_soon_681', 'info', '📋 Vence em breve', 'RONIS OLIVEIRA DA SILVA PEDRA - R$ 120.00 (1 dias)', '{\"transaction_id\":681}', 0, '2025-10-10 14:52:31', NULL, '2025-10-10 11:24:39', '2025-10-10 14:52:31'),
(13, 1, 1, 'due_today_696', 'warning', '📅 Vence hoje', 'RAYANI GUEDES DE OLIVEIRA MARTINS - R$ 120.00', '{\"transaction_id\":696}', 0, '2025-10-10 14:52:31', NULL, '2025-10-10 11:31:13', '2025-10-10 14:52:31'),
(14, 1, 1, 'due_today_711', 'warning', '📅 Vence hoje', 'ULISSES BORGES CHALITA - R$ 120.00', '{\"transaction_id\":711}', 1, '2025-10-10 14:52:31', '2025-10-10 14:16:00', '2025-10-10 11:35:21', '2025-10-10 14:52:31'),
(15, 1, 1, 'due_today_681', 'warning', '📅 Vence hoje', 'RONIS OLIVEIRA DA SILVA PEDRA - R$ 120.00', '{\"transaction_id\":681}', 0, '2025-10-17 01:27:36', NULL, '2025-10-12 00:07:57', '2025-10-17 01:27:36'),
(16, 1, 1, 'due_soon_530', 'info', '📋 Vence em breve', 'WALLACE VAQUIMAX DOS SANTOS - R$ 120.00 (2 dias)', '{\"transaction_id\":530}', 0, '2025-10-17 01:27:36', NULL, '2025-10-12 00:07:57', '2025-10-17 01:27:36'),
(17, 1, 1, 'due_soon_590', 'info', '📋 Vence em breve', 'ERLAN DE JESUS SANTOS - R$ 120.00 (2 dias)', '{\"transaction_id\":590}', 0, '2025-10-17 01:27:36', NULL, '2025-10-12 00:07:57', '2025-10-17 01:27:36'),
(18, 1, 1, 'due_soon_861', 'info', '📋 Vence em breve', 'LEANDRO DE SOUZA CORDEIRO - R$ 120.00 (2 dias)', '{\"transaction_id\":861}', 0, '2025-10-17 01:27:36', NULL, '2025-10-12 20:48:19', '2025-10-17 01:27:36'),
(19, 1, 1, 'due_today_1011', 'warning', '📅 Vence hoje', 'MARCONDES DA SILVA PIMENTA - R$ 120.00', '{\"transaction_id\":1011}', 0, '2025-10-17 01:27:36', NULL, '2025-10-12 22:45:10', '2025-10-17 01:27:36'),
(20, 1, 1, 'due_today_1086', 'warning', '📅 Vence hoje', 'ANDRE BASTOS DA COSTA - R$ 120.00', '{\"transaction_id\":1086}', 0, '2025-10-17 01:27:36', NULL, '2025-10-12 23:07:06', '2025-10-17 01:27:36'),
(21, 1, 1, 'overdue_681', 'error', '⚠️ Cobrança em atraso', 'RONIS OLIVEIRA DA SILVA PEDRA - R$ 120.00 (-1 dias)', '{\"transaction_id\":681}', 0, '2025-10-17 01:27:36', NULL, '2025-10-13 00:19:39', '2025-10-17 01:27:36'),
(22, 1, 1, 'overdue_1011', 'error', '⚠️ Cobrança em atraso', 'MARCONDES DA SILVA PIMENTA - R$ 120.00 (-1 dias)', '{\"transaction_id\":1011}', 0, '2025-10-17 01:27:36', NULL, '2025-10-13 00:19:39', '2025-10-17 01:27:36'),
(23, 1, 1, 'overdue_1086', 'error', '⚠️ Cobrança em atraso', 'ANDRE BASTOS DA COSTA - R$ 120.00 (-1 dias)', '{\"transaction_id\":1086}', 0, '2025-10-17 01:27:36', NULL, '2025-10-13 00:19:39', '2025-10-17 01:27:36'),
(24, 1, 1, 'due_today_1026', 'warning', '📅 Vence hoje', 'WENDEL DE AGUIAR BASTOS - R$ 120.00', '{\"transaction_id\":1026}', 0, '2025-10-17 01:27:36', NULL, '2025-10-16 10:29:15', '2025-10-17 01:27:36'),
(25, 1, 1, 'due_today_106', 'warning', '📅 Vence hoje', 'BRUNO SALOMAO DUARTE - R$ 130.00', '{\"transaction_id\":106}', 0, '2025-10-17 01:27:36', NULL, '2025-10-16 10:29:15', '2025-10-17 01:27:36'),
(26, 1, 1, 'due_soon_620', 'info', '📋 Vence em breve', 'HELVECIO LYRA NETO - R$ 840.00 (0 dias)', '{\"transaction_id\":620}', 0, '2025-10-17 01:27:36', NULL, '2025-10-16 10:29:15', '2025-10-17 01:27:36'),
(27, 1, 1, 'due_soon_1041', 'info', '📋 Vence em breve', 'GENARIO DE OLIVEIRA - R$ 120.00 (0 dias)', '{\"transaction_id\":1041}', 0, '2025-10-17 01:27:36', NULL, '2025-10-16 10:29:15', '2025-10-17 01:27:36'),
(28, 1, 1, 'due_soon_1251', 'info', '📋 Vence em breve', 'LUIZ AUGUSTO FERNANDES JUNIOR - R$ 230.00 (0 dias)', '{\"transaction_id\":1251}', 0, '2025-10-17 01:27:36', NULL, '2025-10-16 10:29:15', '2025-10-17 01:27:36'),
(29, 1, 1, 'due_soon_1221', 'info', '📋 Vence em breve', 'Mariano - R$ 110.00 (1 dias)', '{\"transaction_id\":1221}', 0, '2025-10-17 01:27:36', NULL, '2025-10-17 00:55:40', '2025-10-17 01:27:36'),
(30, 1, 1, 'due_soon_1236', 'info', '📋 Vence em breve', 'THIAGO SOUZA DOS SANTOS - R$ 120.00 (1 dias)', '{\"transaction_id\":1236}', 0, '2025-10-17 01:27:36', NULL, '2025-10-17 01:27:33', '2025-10-17 01:27:36'),
(31, 1, 1, 'due_today_1251', 'warning', '📅 Vence hoje', 'LUIZ AUGUSTO FERNANDES JUNIOR - R$ 230.00', '{\"transaction_id\":1251}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-17 01:03:16', '2025-10-19 10:44:41'),
(32, 1, 1, 'due_today_620', 'warning', '📅 Vence hoje', 'HELVECIO LYRA NETO - R$ 840.00', '{\"transaction_id\":620}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-17 01:03:16', '2025-10-19 10:44:41'),
(33, 1, 1, 'due_soon_50', 'info', '📋 Vence em breve', 'JOAO MENDONCA FILHO - R$ 120.00 (2 dias)', '{\"transaction_id\":50}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-17 01:03:16', '2025-10-19 10:44:41'),
(34, 1, 1, 'due_soon_183', 'info', '📋 Vence em breve', 'JOSE CARLOS MERLO - R$ 120.00 (2 dias)', '{\"transaction_id\":183}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-17 01:03:16', '2025-10-19 10:44:41'),
(35, 1, 1, 'due_today_1296', 'warning', '📅 Vence hoje', 'Diego Alexandre Carvalho dos santos - R$ 120.00', '{\"transaction_id\":1296}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-17 17:20:38', '2025-10-19 10:44:41'),
(36, 1, 1, 'due_today_1236', 'warning', '📅 Vence hoje', 'THIAGO SOUZA DOS SANTOS - R$ 120.00', '{\"transaction_id\":1236}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-18 07:23:00', '2025-10-19 10:44:41'),
(37, 1, 1, 'due_soon_726', 'info', '📋 Vence em breve', 'IVONE GOMES DA SILVA FOGOS - R$ 130.00 (1 dias)', '{\"transaction_id\":726}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-18 07:23:00', '2025-10-19 10:44:41'),
(38, 1, 1, 'due_today_1297', 'warning', '📅 Vence hoje', 'Diego Alexandre Carvalho dos santos - R$ 130.00', '{\"transaction_id\":1297}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-18 10:59:51', '2025-10-19 10:44:41'),
(39, 1, 1, 'due_today_1298', 'warning', '📅 Vence hoje', 'Alessandra Dos Santos Reis - R$ 120.00', '{\"transaction_id\":1298}', 1, '2025-10-19 10:44:41', '2025-10-18 13:15:57', '2025-10-18 11:52:32', '2025-10-19 10:44:41'),
(40, 1, 1, 'due_today_1299', 'warning', '📅 Vence hoje', 'Alessandra Dos Santos Reis - R$ 120.00', '{\"transaction_id\":1299}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-18 19:50:06', '2025-10-19 10:44:41'),
(41, 1, 1, 'due_today_1300', 'warning', '📅 Vence hoje', 'Diego Alexandre Carvalho dos santos - R$ 120.00', '{\"transaction_id\":1300}', 1, '2025-10-19 10:44:41', '2025-10-19 10:44:24', '2025-10-18 19:50:22', '2025-10-19 10:44:41'),
(42, 1, 1, 'due_today_1301', 'warning', '📅 Vence hoje', 'Diego Alexandre Carvalho dos santos - R$ 125.00', '{\"transaction_id\":1301}', 0, NULL, NULL, '2025-10-19 11:06:46', '2025-10-19 11:06:46');

-- --------------------------------------------------------

--
-- Estrutura para tabela `user_role`
--

CREATE TABLE `user_role` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `team_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `user_role`
--

INSERT INTO `user_role` (`id`, `user_id`, `role_id`, `team_id`, `created_at`, `updated_at`) VALUES
(2, 2, 4, 1, '2025-10-01 05:27:56', '2025-10-01 05:27:56'),
(3, 1, 1, 1, '2025-10-03 04:09:05', '2025-10-03 04:09:05');

-- --------------------------------------------------------

--
-- Estrutura para tabela `verification_codes`
--

CREATE TABLE `verification_codes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `channel` enum('whatsapp','email') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `resend_counter` int(11) NOT NULL DEFAULT 0,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `consumed_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `webhook_events`
--

CREATE TABLE `webhook_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `x_request_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `event_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('processing','processed','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'processing',
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `headers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `accounts_payable`
--
ALTER TABLE `accounts_payable`
  ADD PRIMARY KEY (`id`),
  ADD KEY `accounts_payable_team_id_supplier_id_status_index` (`team_id`,`supplier_id`,`status`),
  ADD KEY `accounts_payable_team_id_due_date_index` (`team_id`,`due_date`),
  ADD KEY `accounts_payable_team_id_status_index` (`team_id`,`status`),
  ADD KEY `accounts_payable_supplier_id_status_index` (`supplier_id`,`status`),
  ADD KEY `accounts_payable_parent_payable_id_foreign` (`parent_payable_id`);

--
-- Índices de tabela `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Índices de tabela `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Índices de tabela `campaigns`
--
ALTER TABLE `campaigns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaigns_team_id_foreign` (`team_id`),
  ADD KEY `idx_campaigns_automation` (`team_id`,`is_active`,`status`),
  ADD KEY `idx_campaigns_trigger` (`team_id`,`trigger_type`,`is_active`);

--
-- Índices de tabela `campaign_contacts`
--
ALTER TABLE `campaign_contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaign_contacts_campaign_execution_id_foreign` (`campaign_execution_id`),
  ADD KEY `campaign_contacts_customer_id_foreign` (`customer_id`),
  ADD KEY `campaign_contacts_team_id_campaign_execution_id_index` (`team_id`,`campaign_execution_id`),
  ADD KEY `campaign_contacts_status_index` (`status`),
  ADD KEY `campaign_contacts_source_index` (`source`),
  ADD KEY `campaign_contacts_retry_count_index` (`retry_count`);

--
-- Índices de tabela `campaign_executions`
--
ALTER TABLE `campaign_executions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaign_executions_customer_id_foreign` (`customer_id`),
  ADD KEY `campaign_executions_financial_transaction_id_foreign` (`financial_transaction_id`),
  ADD KEY `campaign_executions_campaign_id_customer_id_index` (`campaign_id`,`customer_id`),
  ADD KEY `campaign_executions_user_id_index` (`user_id`),
  ADD KEY `campaign_executions_team_id_status_index` (`team_id`,`status`),
  ADD KEY `campaign_executions_team_id_execution_type_index` (`team_id`,`execution_type`),
  ADD KEY `idx_executions_scheduler` (`team_id`,`scheduled_at`,`status`),
  ADD KEY `idx_executions_attempts` (`campaign_id`,`attempt_number`);

--
-- Índices de tabela `campaign_messages`
--
ALTER TABLE `campaign_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaign_messages_campaign_execution_id_foreign` (`campaign_execution_id`),
  ADD KEY `campaign_messages_team_id_sent_at_index` (`team_id`,`sent_at`),
  ADD KEY `campaign_messages_customer_id_status_index` (`customer_id`,`status`);

--
-- Índices de tabela `campaign_templates`
--
ALTER TABLE `campaign_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaign_templates_team_id_foreign` (`team_id`),
  ADD KEY `campaign_templates_campaign_id_foreign` (`campaign_id`);

--
-- Índices de tabela `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `categories_team_id_name_unique` (`team_id`,`name`),
  ADD KEY `categories_team_id_is_active_index` (`team_id`,`is_active`),
  ADD KEY `categories_team_description_index` (`team_id`,`description`(191)),
  ADD KEY `categories_team_name_index` (`team_id`,`name`);

--
-- Índices de tabela `checkout_events`
--
ALTER TABLE `checkout_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `checkout_events_session_id_index` (`session_id`),
  ADD KEY `checkout_events_team_id_index` (`team_id`),
  ADD KEY `checkout_events_user_id_index` (`user_id`),
  ADD KEY `checkout_events_plan_id_index` (`plan_id`),
  ADD KEY `checkout_events_step_index` (`step`);

--
-- Índices de tabela `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customers_document_unique` (`document`),
  ADD KEY `customers_team_id_status_index` (`team_id`,`status`),
  ADD KEY `customers_team_id_name_index` (`team_id`,`name`),
  ADD KEY `customers_team_id_document_index` (`team_id`,`document`),
  ADD KEY `customers_team_name_index` (`team_id`,`name`),
  ADD KEY `customers_team_email_index` (`team_id`,`email`),
  ADD KEY `customers_team_document_index` (`team_id`,`document`),
  ADD KEY `customers_team_phone_index` (`team_id`,`phone`);

--
-- Índices de tabela `export_histories`
--
ALTER TABLE `export_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `export_histories_team_id_report_type_index` (`team_id`,`report_type`),
  ADD KEY `export_histories_user_id_exported_at_index` (`user_id`,`exported_at`);

--
-- Índices de tabela `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Índices de tabela `financial_transactions`
--
ALTER TABLE `financial_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `financial_transactions_product_id_foreign` (`product_id`),
  ADD KEY `financial_transactions_team_id_type_status_index` (`team_id`,`type`,`status`),
  ADD KEY `financial_transactions_team_id_due_date_index` (`team_id`,`due_date`),
  ADD KEY `financial_transactions_team_id_customer_id_index` (`team_id`,`customer_id`),
  ADD KEY `financial_transactions_parent_transaction_id_foreign` (`parent_transaction_id`),
  ADD KEY `financial_transactions_supplier_id_foreign` (`supplier_id`),
  ADD KEY `financial_transactions_customer_id_foreign` (`customer_id`),
  ADD KEY `financial_transactions_sale_id_index` (`sale_id`);

--
-- Índices de tabela `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Índices de tabela `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `notification_histories`
--
ALTER TABLE `notification_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notification_histories_customer_id_foreign` (`customer_id`),
  ADD KEY `notification_histories_team_id_customer_id_index` (`team_id`,`customer_id`),
  ADD KEY `notification_histories_notification_rule_id_sent_at_index` (`notification_rule_id`,`sent_at`),
  ADD KEY `notification_histories_financial_transaction_id_index` (`financial_transaction_id`),
  ADD KEY `idx_antispam_same_rule` (`notification_rule_id`,`customer_id`,`sent_at`),
  ADD KEY `idx_antispam_any_message` (`customer_id`,`team_id`,`sent_at`);

--
-- Índices de tabela `notification_rules`
--
ALTER TABLE `notification_rules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notification_rules_team_id_foreign` (`team_id`);

--
-- Índices de tabela `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Índices de tabela `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payments_external_reference_unique` (`external_reference`),
  ADD KEY `payments_team_subscription_id_foreign` (`team_subscription_id`),
  ADD KEY `payments_team_id_status_index` (`team_id`,`status`),
  ADD KEY `payments_external_reference_status_index` (`external_reference`,`status`),
  ADD KEY `payments_mp_payment_id_index` (`mp_payment_id`),
  ADD KEY `payments_status_index` (`status`),
  ADD KEY `payments_team_id_payment_method_status_index` (`team_id`,`payment_method`,`status`),
  ADD KEY `payments_mp_payment_id_status_index` (`mp_payment_id`,`status`);

--
-- Índices de tabela `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_slug_unique` (`slug`);

--
-- Índices de tabela `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`);

--
-- Índices de tabela `plan_usage_increments`
--
ALTER TABLE `plan_usage_increments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_usage_increment` (`team_id`,`period_month`,`resource`,`idempotency_key`),
  ADD UNIQUE KEY `plan_usage_increments_unique_idx` (`team_id`,`period_month`,`resource`,`idempotency_key`),
  ADD KEY `plan_usage_increments_team_id_period_month_index` (`team_id`,`period_month`);

--
-- Índices de tabela `plan_usage_monthlies`
--
ALTER TABLE `plan_usage_monthlies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `plan_usage_monthlies_team_id_period_month_unique` (`team_id`,`period_month`),
  ADD KEY `plan_usage_monthlies_team_id_index` (`team_id`);

--
-- Índices de tabela `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_team_id_sku_unique` (`team_id`,`sku`),
  ADD UNIQUE KEY `products_sku_unique` (`sku`),
  ADD KEY `products_category_id_foreign` (`category_id`),
  ADD KEY `products_team_id_category_id_is_active_index` (`team_id`,`category_id`,`is_active`),
  ADD KEY `products_team_id_sku_index` (`team_id`,`sku`),
  ADD KEY `products_team_description_index` (`team_id`,`description`(191)),
  ADD KEY `products_team_name_index` (`team_id`,`name`),
  ADD KEY `products_team_sku_index` (`team_id`,`sku`);

--
-- Índices de tabela `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_slug_unique` (`slug`);

--
-- Índices de tabela `role_permission`
--
ALTER TABLE `role_permission`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_permission_role_id_permission_id_unique` (`role_id`,`permission_id`),
  ADD KEY `role_permission_permission_id_foreign` (`permission_id`);

--
-- Índices de tabela `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sales_sale_number_unique` (`sale_number`),
  ADD KEY `sales_team_id_foreign` (`team_id`),
  ADD KEY `sales_customer_id_foreign` (`customer_id`),
  ADD KEY `sales_user_id_foreign` (`user_id`);

--
-- Índices de tabela `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_items_sale_id_foreign` (`sale_id`),
  ADD KEY `sale_items_product_id_foreign` (`product_id`);

--
-- Índices de tabela `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Índices de tabela `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_plans_plan_code_unique` (`plan_code`);

--
-- Índices de tabela `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `suppliers_team_id_status_index` (`team_id`,`status`),
  ADD KEY `suppliers_team_id_name_index` (`team_id`,`name`),
  ADD KEY `suppliers_team_id_document_index` (`team_id`,`document`);

--
-- Índices de tabela `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_tickets_category_id_foreign` (`category_id`),
  ADD KEY `support_tickets_team_id_status_index` (`team_id`,`status`),
  ADD KEY `support_tickets_team_id_priority_index` (`team_id`,`priority`),
  ADD KEY `support_tickets_assigned_to_user_id_index` (`assigned_to_user_id`),
  ADD KEY `support_tickets_opened_by_user_id_index` (`opened_by_user_id`),
  ADD KEY `support_tickets_last_activity_at_index` (`last_activity_at`),
  ADD KEY `support_tickets_status_priority_index` (`status`,`priority`),
  ADD KEY `support_tickets_requester_team_id_foreign` (`requester_team_id`);

--
-- Índices de tabela `support_ticket_attachments`
--
ALTER TABLE `support_ticket_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_attachments_support_ticket_message_id_index` (`support_ticket_message_id`),
  ADD KEY `support_ticket_attachments_team_id_index` (`team_id`);

--
-- Índices de tabela `support_ticket_audits`
--
ALTER TABLE `support_ticket_audits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_audits_support_ticket_id_created_at_index` (`support_ticket_id`,`created_at`),
  ADD KEY `support_ticket_audits_user_id_created_at_index` (`user_id`,`created_at`),
  ADD KEY `support_ticket_audits_team_id_created_at_index` (`team_id`,`created_at`),
  ADD KEY `support_ticket_audits_action_index` (`action`);

--
-- Índices de tabela `support_ticket_categories`
--
ALTER TABLE `support_ticket_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `support_ticket_categories_team_id_slug_unique` (`team_id`,`slug`),
  ADD KEY `support_ticket_categories_team_id_is_active_index` (`team_id`,`is_active`),
  ADD KEY `support_ticket_categories_is_system_index` (`is_system`);

--
-- Índices de tabela `support_ticket_messages`
--
ALTER TABLE `support_ticket_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_messages_team_id_foreign` (`team_id`),
  ADD KEY `support_ticket_messages_support_ticket_id_created_at_index` (`support_ticket_id`,`created_at`),
  ADD KEY `support_ticket_messages_user_id_created_at_index` (`user_id`,`created_at`),
  ADD KEY `support_ticket_messages_visibility_index` (`visibility`);

--
-- Índices de tabela `system_configurations`
--
ALTER TABLE `system_configurations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `system_configurations_team_id_key_unique` (`team_id`,`key`),
  ADD KEY `system_configurations_team_id_group_index` (`team_id`,`group`);

--
-- Índices de tabela `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `teams_slug_unique` (`slug`);

--
-- Índices de tabela `team_subscriptions`
--
ALTER TABLE `team_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `team_subscriptions_plan_id_foreign` (`plan_id`),
  ADD KEY `team_subscriptions_team_id_status_index` (`team_id`,`status`);

--
-- Índices de tabela `tutorials`
--
ALTER TABLE `tutorials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tutorials_status_sort_order_index` (`status`,`sort_order`),
  ADD KEY `tutorials_category_index` (`category`);

--
-- Índices de tabela `tutorial_views`
--
ALTER TABLE `tutorial_views`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tutorial_views_tutorial_id_user_id_unique` (`tutorial_id`,`user_id`),
  ADD KEY `tutorial_views_user_id_foreign` (`user_id`),
  ADD KEY `tutorial_views_team_id_tutorial_id_index` (`team_id`,`tutorial_id`);

--
-- Índices de tabela `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_current_team_id_foreign` (`current_team_id`);

--
-- Índices de tabela `user_notifications`
--
ALTER TABLE `user_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_notifications_user_id_team_id_notification_id_unique` (`user_id`,`team_id`,`notification_id`),
  ADD KEY `user_notifications_team_id_read_index` (`team_id`,`read`),
  ADD KEY `user_notifications_user_id_read_index` (`user_id`,`read`),
  ADD KEY `user_notifications_notification_id_index` (`notification_id`),
  ADD KEY `user_notifications_type_index` (`type`),
  ADD KEY `user_notifications_read_index` (`read`),
  ADD KEY `idx_user_team` (`user_id`,`team_id`),
  ADD KEY `idx_team_user_read` (`team_id`,`user_id`,`read`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_team_user_created` (`team_id`,`user_id`,`created_at`),
  ADD KEY `idx_user_team_dismissed` (`user_id`,`team_id`,`dismissed_at`);

--
-- Índices de tabela `user_role`
--
ALTER TABLE `user_role`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_role_user_id_role_id_team_id_unique` (`user_id`,`role_id`,`team_id`),
  ADD KEY `user_role_role_id_foreign` (`role_id`),
  ADD KEY `user_role_team_id_foreign` (`team_id`);

--
-- Índices de tabela `verification_codes`
--
ALTER TABLE `verification_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_active_verification_code_partial` (`user_id`,`channel`,`is_active`),
  ADD UNIQUE KEY `unique_active_code` (`user_id`,`channel`,`consumed_at`),
  ADD KEY `verification_codes_user_id_channel_index` (`user_id`,`channel`),
  ADD KEY `verification_codes_expires_at_index` (`expires_at`),
  ADD KEY `idx_verification_lookup` (`user_id`,`channel`,`is_active`,`expires_at`);

--
-- Índices de tabela `webhook_events`
--
ALTER TABLE `webhook_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `webhook_events_x_request_id_unique` (`x_request_id`),
  ADD UNIQUE KEY `webhook_events_payment_event_unique` (`payment_id`,`event_type`),
  ADD KEY `webhook_events_payment_id_status_index` (`payment_id`,`status`),
  ADD KEY `webhook_events_x_request_id_status_index` (`x_request_id`,`status`),
  ADD KEY `webhook_events_payment_id_index` (`payment_id`),
  ADD KEY `webhook_events_status_index` (`status`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `accounts_payable`
--
ALTER TABLE `accounts_payable`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `campaigns`
--
ALTER TABLE `campaigns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `campaign_contacts`
--
ALTER TABLE `campaign_contacts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT de tabela `campaign_executions`
--
ALTER TABLE `campaign_executions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT de tabela `campaign_messages`
--
ALTER TABLE `campaign_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `campaign_templates`
--
ALTER TABLE `campaign_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `checkout_events`
--
ALTER TABLE `checkout_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `customers`
--
ALTER TABLE `customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT de tabela `export_histories`
--
ALTER TABLE `export_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `financial_transactions`
--
ALTER TABLE `financial_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1302;

--
-- AUTO_INCREMENT de tabela `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1142;

--
-- AUTO_INCREMENT de tabela `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT de tabela `notification_histories`
--
ALTER TABLE `notification_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de tabela `notification_rules`
--
ALTER TABLE `notification_rules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT de tabela `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `plan_usage_increments`
--
ALTER TABLE `plan_usage_increments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1355;

--
-- AUTO_INCREMENT de tabela `plan_usage_monthlies`
--
ALTER TABLE `plan_usage_monthlies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `role_permission`
--
ALTER TABLE `role_permission`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=146;

--
-- AUTO_INCREMENT de tabela `sales`
--
ALTER TABLE `sales`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `support_ticket_attachments`
--
ALTER TABLE `support_ticket_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `support_ticket_audits`
--
ALTER TABLE `support_ticket_audits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `support_ticket_categories`
--
ALTER TABLE `support_ticket_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `support_ticket_messages`
--
ALTER TABLE `support_ticket_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `system_configurations`
--
ALTER TABLE `system_configurations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT de tabela `teams`
--
ALTER TABLE `teams`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `team_subscriptions`
--
ALTER TABLE `team_subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `tutorials`
--
ALTER TABLE `tutorials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `tutorial_views`
--
ALTER TABLE `tutorial_views`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `user_notifications`
--
ALTER TABLE `user_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT de tabela `user_role`
--
ALTER TABLE `user_role`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `verification_codes`
--
ALTER TABLE `verification_codes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `webhook_events`
--
ALTER TABLE `webhook_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `accounts_payable`
--
ALTER TABLE `accounts_payable`
  ADD CONSTRAINT `accounts_payable_parent_payable_id_foreign` FOREIGN KEY (`parent_payable_id`) REFERENCES `accounts_payable` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `accounts_payable_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `accounts_payable_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `campaigns`
--
ALTER TABLE `campaigns`
  ADD CONSTRAINT `campaigns_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `campaign_contacts`
--
ALTER TABLE `campaign_contacts`
  ADD CONSTRAINT `campaign_contacts_campaign_execution_id_foreign` FOREIGN KEY (`campaign_execution_id`) REFERENCES `campaign_executions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_contacts_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_contacts_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `campaign_executions`
--
ALTER TABLE `campaign_executions`
  ADD CONSTRAINT `campaign_executions_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_executions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_executions_financial_transaction_id_foreign` FOREIGN KEY (`financial_transaction_id`) REFERENCES `financial_transactions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_executions_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `campaign_messages`
--
ALTER TABLE `campaign_messages`
  ADD CONSTRAINT `campaign_messages_campaign_execution_id_foreign` FOREIGN KEY (`campaign_execution_id`) REFERENCES `campaign_executions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_messages_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_messages_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `campaign_templates`
--
ALTER TABLE `campaign_templates`
  ADD CONSTRAINT `campaign_templates_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_templates_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `customers_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `export_histories`
--
ALTER TABLE `export_histories`
  ADD CONSTRAINT `export_histories_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `export_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `financial_transactions`
--
ALTER TABLE `financial_transactions`
  ADD CONSTRAINT `financial_transactions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `financial_transactions_parent_transaction_id_foreign` FOREIGN KEY (`parent_transaction_id`) REFERENCES `financial_transactions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `financial_transactions_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `financial_transactions_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `financial_transactions_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `financial_transactions_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `notification_histories`
--
ALTER TABLE `notification_histories`
  ADD CONSTRAINT `notification_histories_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_histories_financial_transaction_id_foreign` FOREIGN KEY (`financial_transaction_id`) REFERENCES `financial_transactions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_histories_notification_rule_id_foreign` FOREIGN KEY (`notification_rule_id`) REFERENCES `notification_rules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_histories_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `notification_rules`
--
ALTER TABLE `notification_rules`
  ADD CONSTRAINT `notification_rules_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_team_subscription_id_foreign` FOREIGN KEY (`team_subscription_id`) REFERENCES `team_subscriptions` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `plan_usage_increments`
--
ALTER TABLE `plan_usage_increments`
  ADD CONSTRAINT `plan_usage_increments_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `plan_usage_monthlies`
--
ALTER TABLE `plan_usage_monthlies`
  ADD CONSTRAINT `plan_usage_monthlies_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `role_permission`
--
ALTER TABLE `role_permission`
  ADD CONSTRAINT `role_permission_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permission_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sales_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sales_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `sale_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `suppliers`
--
ALTER TABLE `suppliers`
  ADD CONSTRAINT `suppliers_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_assigned_to_user_id_foreign` FOREIGN KEY (`assigned_to_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_tickets_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `support_ticket_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_tickets_opened_by_user_id_foreign` FOREIGN KEY (`opened_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_tickets_requester_team_id_foreign` FOREIGN KEY (`requester_team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_tickets_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `support_ticket_attachments`
--
ALTER TABLE `support_ticket_attachments`
  ADD CONSTRAINT `support_ticket_attachments_support_ticket_message_id_foreign` FOREIGN KEY (`support_ticket_message_id`) REFERENCES `support_ticket_messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_attachments_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `support_ticket_audits`
--
ALTER TABLE `support_ticket_audits`
  ADD CONSTRAINT `support_ticket_audits_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_audits_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_audits_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `support_ticket_categories`
--
ALTER TABLE `support_ticket_categories`
  ADD CONSTRAINT `support_ticket_categories_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `support_ticket_messages`
--
ALTER TABLE `support_ticket_messages`
  ADD CONSTRAINT `support_ticket_messages_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_messages_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `support_ticket_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `system_configurations`
--
ALTER TABLE `system_configurations`
  ADD CONSTRAINT `system_configurations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `team_subscriptions`
--
ALTER TABLE `team_subscriptions`
  ADD CONSTRAINT `team_subscriptions_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`),
  ADD CONSTRAINT `team_subscriptions_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `tutorial_views`
--
ALTER TABLE `tutorial_views`
  ADD CONSTRAINT `tutorial_views_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tutorial_views_tutorial_id_foreign` FOREIGN KEY (`tutorial_id`) REFERENCES `tutorials` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tutorial_views_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_current_team_id_foreign` FOREIGN KEY (`current_team_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL;

--
-- Restrições para tabelas `user_notifications`
--
ALTER TABLE `user_notifications`
  ADD CONSTRAINT `user_notifications_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `user_role`
--
ALTER TABLE `user_role`
  ADD CONSTRAINT `user_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_role_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_role_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `verification_codes`
--
ALTER TABLE `verification_codes`
  ADD CONSTRAINT `verification_codes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
