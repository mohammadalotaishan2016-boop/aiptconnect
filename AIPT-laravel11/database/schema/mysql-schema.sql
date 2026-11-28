/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `acc_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attachable_type` varchar(255) NOT NULL,
  `attachable_id` bigint(20) unsigned NOT NULL,
  `filename` varchar(255) NOT NULL,
  `mime_type` varchar(255) DEFAULT NULL,
  `size` bigint(20) unsigned DEFAULT NULL,
  `path` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_attachments_attachable_type_attachable_id_index` (`attachable_type`,`attachable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `action` varchar(255) NOT NULL,
  `module` varchar(255) NOT NULL,
  `entity_type` varchar(255) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `description` text NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(255) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `method` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_audit_logs_action_module_index` (`action`,`module`),
  KEY `acc_audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `acc_audit_logs_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `acc_audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `acc_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_banks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_banks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `swift_code` varchar(255) DEFAULT NULL,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `notes` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_banks_country_id_foreign` (`country_id`),
  CONSTRAINT `acc_banks_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_budgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_budgets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `period_type` enum('monthly','quarterly','yearly') NOT NULL,
  `period_year` int(11) NOT NULL,
  `period_month` int(11) DEFAULT NULL COMMENT 'For monthly budgets',
  `period_quarter` int(11) DEFAULT NULL COMMENT 'For quarterly budgets',
  `total_budget` decimal(15,2) NOT NULL,
  `allocated_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `spent_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `branch_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `expense_category_id` bigint(20) unsigned DEFAULT NULL,
  `category_allocations` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'JSON of category-specific allocations' CHECK (json_valid(`category_allocations`)),
  `status` enum('draft','active','completed','cancelled') NOT NULL DEFAULT 'draft',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_budgets_branch_id_period_type_period_year_index` (`branch_id`,`period_type`,`period_year`),
  KEY `acc_budgets_status_period_type_index` (`status`,`period_type`),
  KEY `acc_budgets_expense_category_id_status_index` (`expense_category_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_client_credits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_client_credits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `currency` varchar(3) NOT NULL,
  `exchange_rate` decimal(10,8) NOT NULL DEFAULT 1.00000000,
  `credit_date` date NOT NULL,
  `description` text NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `status` enum('active','used','expired') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_client_credits_client_id_status_index` (`client_id`,`status`),
  KEY `acc_client_credits_credit_date_index` (`credit_date`),
  CONSTRAINT `acc_client_credits_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `acc_clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `billing_address` text DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `client_type` varchar(32) NOT NULL DEFAULT 'corporate' COMMENT 'corporate|individual|other - used for fee schedule lookup',
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `acc_clients_reference_unique` (`reference`),
  KEY `acc_clients_email_index` (`email`),
  KEY `acc_clients_country_id_index` (`country_id`),
  KEY `acc_clients_added_by_index` (`added_by`),
  CONSTRAINT `acc_clients_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `acc_clients_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_expense_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_expense_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL COMMENT 'Category code for reporting',
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT NULL COMMENT 'Hex color for UI display',
  `icon` varchar(255) DEFAULT NULL COMMENT 'FontAwesome icon class',
  `monthly_budget` decimal(15,2) DEFAULT NULL,
  `yearly_budget` decimal(15,2) DEFAULT NULL,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 0,
  `approval_threshold` decimal(15,2) DEFAULT NULL COMMENT 'Amount above which approval is required',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `parent_id` bigint(20) unsigned DEFAULT NULL COMMENT 'For sub-categories',
  `created_by` bigint(20) unsigned NOT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `acc_expense_categories_code_unique` (`code`),
  KEY `acc_expense_categories_is_active_sort_order_index` (`is_active`,`sort_order`),
  KEY `acc_expense_categories_parent_id_index` (`parent_id`),
  KEY `acc_expense_categories_code_index` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_expenses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `expense_number` varchar(255) NOT NULL COMMENT 'Auto-generated expense number',
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `exchange_rate` decimal(10,4) NOT NULL DEFAULT 1.0000,
  `amount_usd` decimal(15,2) NOT NULL COMMENT 'Amount converted to USD',
  `branch_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `expense_category_id` bigint(20) unsigned NOT NULL,
  `sub_category` varchar(255) DEFAULT NULL,
  `payment_method` enum('cash','bank_transfer','check','credit_card','other') NOT NULL DEFAULT 'bank_transfer',
  `payment_reference` varchar(255) DEFAULT NULL,
  `payment_date` date NOT NULL,
  `expense_date` date NOT NULL,
  `vendor_name` varchar(255) DEFAULT NULL,
  `vendor_contact` varchar(255) DEFAULT NULL,
  `vendor_email` varchar(255) DEFAULT NULL,
  `vendor_phone` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','paid','cancelled') NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_notes` text DEFAULT NULL,
  `is_recurring` tinyint(1) NOT NULL DEFAULT 0,
  `recurrence_type` enum('monthly','quarterly','yearly') DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `recurrence_count` int(11) DEFAULT NULL COMMENT 'Number of times to repeat',
  `recurrence_completed` int(11) NOT NULL DEFAULT 0,
  `budget_id` bigint(20) unsigned DEFAULT NULL,
  `budget_allocated` decimal(15,2) DEFAULT NULL,
  `budget_remaining` decimal(15,2) DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_expenses_branch_id_expense_date_index` (`branch_id`,`expense_date`),
  KEY `acc_expenses_expense_category_id_status_index` (`expense_category_id`,`status`),
  KEY `acc_expenses_payment_date_status_index` (`payment_date`,`status`),
  KEY `acc_expenses_created_by_status_index` (`created_by`,`status`),
  KEY `acc_expenses_expense_number_index` (`expense_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_invoice_adders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_invoice_adders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('charge','discount') NOT NULL DEFAULT 'charge',
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `percentage` decimal(5,2) DEFAULT NULL,
  `is_percentage` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_invoice_adders_invoice_id_sort_order_index` (`invoice_id`,`sort_order`),
  CONSTRAINT `acc_invoice_adders_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `acc_invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_invoice_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `acc_sections_id` bigint(20) unsigned DEFAULT NULL,
  `acc_services_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `from_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `from_currency` char(3) NOT NULL DEFAULT 'USD',
  `exchange_rate` decimal(16,8) NOT NULL,
  `to_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `to_currency` char(3) NOT NULL DEFAULT 'USD',
  `line_net` decimal(14,2) NOT NULL,
  `tax_percentage` decimal(14,2) NOT NULL,
  `tax_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `tax_value` decimal(14,2) NOT NULL,
  `line_gross` decimal(14,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_invoice_items_invoice_id_index` (`invoice_id`),
  KEY `acc_invoice_items_acc_sections_id_index` (`acc_sections_id`),
  KEY `acc_invoice_items_acc_services_id_index` (`acc_services_id`),
  CONSTRAINT `acc_invoice_items_acc_sections_id_foreign` FOREIGN KEY (`acc_sections_id`) REFERENCES `acc_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `acc_invoice_items_acc_services_id_foreign` FOREIGN KEY (`acc_services_id`) REFERENCES `acc_services` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `acc_invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `acc_invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_invoice_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_invoice_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bank_id` bigint(20) unsigned DEFAULT NULL,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `method` enum('bank_transfer','credit_card','cash','other') NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `currency` char(3) NOT NULL,
  `exchange_rate` decimal(16,8) NOT NULL,
  `paid_on` date NOT NULL,
  `transaction_ref` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_invoice_payments_invoice_id_paid_on_index` (`invoice_id`,`paid_on`),
  KEY `acc_invoice_payments_bank_id_foreign` (`bank_id`),
  CONSTRAINT `acc_invoice_payments_bank_id_foreign` FOREIGN KEY (`bank_id`) REFERENCES `acc_banks` (`id`) ON DELETE SET NULL,
  CONSTRAINT `acc_invoice_payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `acc_invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint(20) unsigned NOT NULL,
  `aipt_ref` varchar(255) DEFAULT NULL,
  `client_ref` varchar(255) DEFAULT NULL,
  `invoice_number` varchar(255) NOT NULL,
  `invoice_date` date NOT NULL,
  `status` enum('draft','issued','paid','cancelled','paid_partial','non_paid') NOT NULL DEFAULT 'draft',
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `gross_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `issuer_branch_id` bigint(20) unsigned DEFAULT NULL,
  `issuer_branch` varchar(255) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `accounting_memo` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `acc_invoices_invoice_number_unique` (`invoice_number`),
  KEY `acc_invoices_client_id_status_index` (`client_id`,`status`),
  KEY `acc_invoices_invoice_date_index` (`invoice_date`),
  KEY `acc_invoices_added_by_index` (`added_by`),
  CONSTRAINT `acc_invoices_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `acc_invoices_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `acc_clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_issuer_branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_issuer_branches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_official_fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_official_fees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `acc_services_id` bigint(20) unsigned NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Null = applies to all countries',
  `client_type` varchar(32) NOT NULL DEFAULT 'corporate' COMMENT 'corporate|individual|other',
  `fee` decimal(14,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `acc_official_fees_service_country_type_unique` (`acc_services_id`,`country_id`,`client_type`),
  KEY `acc_official_fees_country_id_foreign` (`country_id`),
  KEY `acc_official_fees_added_by_foreign` (`added_by`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `section_name` varchar(999) NOT NULL,
  `description` text DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_sections_added_by_index` (`added_by`),
  CONSTRAINT `acc_sections_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_service_fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_service_fees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `acc_services_id` bigint(20) unsigned NOT NULL,
  `client_id` bigint(20) unsigned DEFAULT NULL COMMENT 'When set, this fee applies only to this client',
  `country_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Null = applies to all countries (default/fallback)',
  `client_type` varchar(32) NOT NULL DEFAULT 'corporate' COMMENT 'corporate|individual|other',
  `attorney_fee` decimal(14,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Fallback when no country/client_type match',
  `notes` text DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `acc_service_fees_service_country_type_client_unique` (`acc_services_id`,`country_id`,`client_type`,`client_id`),
  KEY `acc_service_fees_country_id_foreign` (`country_id`),
  KEY `acc_service_fees_added_by_foreign` (`added_by`),
  KEY `acc_service_fees_client_id_foreign` (`client_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_name` varchar(999) NOT NULL,
  `section_name` varchar(999) NOT NULL,
  `description` text DEFAULT NULL,
  `acc_sections_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_services_acc_sections_id_index` (`acc_sections_id`),
  CONSTRAINT `acc_services_acc_sections_id_foreign` FOREIGN KEY (`acc_sections_id`) REFERENCES `acc_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_statement_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_statement_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `statement_id` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL COMMENT 'Date of invoice or transaction',
  `invoice_id` bigint(20) unsigned DEFAULT NULL,
  `particulars` varchar(255) NOT NULL COMMENT 'Description or particulars',
  `line_no` int(11) DEFAULT NULL COMMENT 'Sequence or document number',
  `filing_no` varchar(255) DEFAULT NULL COMMENT 'Filing number / reference',
  `official_fees` decimal(14,2) NOT NULL DEFAULT 0.00,
  `attorney_fees` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_fees` decimal(14,2) NOT NULL DEFAULT 0.00,
  `exchange_rate` decimal(16,8) NOT NULL COMMENT 'Rate used for USD ↔ SAR conversions',
  `debit_usd` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Amount debited in USD',
  `payment_sar` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Payment recorded in SAR',
  `credit_usd` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Credit in USD',
  `balance_sar` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Running balance in SAR',
  `balance_usd` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Running balance in USD',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_statement_lines_invoice_id_foreign` (`invoice_id`),
  KEY `acc_statement_lines_statement_id_date_index` (`statement_id`,`date`),
  CONSTRAINT `acc_statement_lines_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `acc_invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `acc_statement_lines_statement_id_foreign` FOREIGN KEY (`statement_id`) REFERENCES `acc_statements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_statements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_statements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint(20) unsigned NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `period_start` date NOT NULL COMMENT 'Start date for statement',
  `period_end` date DEFAULT NULL COMMENT 'End date (optional)',
  `opening_balance_usd` decimal(14,2) NOT NULL DEFAULT 0.00,
  `opening_balance_sar` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_statements_client_id_foreign` (`client_id`),
  KEY `acc_statements_country_id_index` (`country_id`),
  KEY `acc_statements_added_by_index` (`added_by`),
  CONSTRAINT `acc_statements_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `acc_clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `acc_statements_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `aiptref` varchar(255) DEFAULT NULL,
  `clientref` varchar(255) DEFAULT NULL,
  `type_transactions_id` bigint(20) unsigned NOT NULL,
  `status` varchar(255) DEFAULT NULL,
  `role_ranks` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`role_ranks`)),
  `department_id` bigint(20) unsigned NOT NULL,
  `country` varchar(255) NOT NULL,
  `deadline` date DEFAULT NULL,
  `bill_deadline` date DEFAULT NULL,
  `type` varchar(255) NOT NULL,
  `id_type` bigint(20) unsigned NOT NULL,
  `procedure` varchar(255) NOT NULL,
  `value` decimal(20,8) NOT NULL DEFAULT 1.00000000,
  `exchangeRate` varchar(255) NOT NULL,
  `currency` varchar(10) DEFAULT NULL,
  `currency_code` varchar(10) DEFAULT NULL,
  `value_usd` decimal(20,8) NOT NULL DEFAULT 1.00000000,
  `description` text DEFAULT NULL,
  `related_table` varchar(255) NOT NULL,
  `related_id` bigint(20) unsigned NOT NULL,
  `has_bills` tinyint(1) NOT NULL,
  `InvoiceNo` varchar(255) DEFAULT NULL,
  `accounting_memo` varchar(255) DEFAULT NULL,
  `bill_status` enum('paid','non_paid','paid_partially','') DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `transaction_date` datetime DEFAULT NULL,
  `is_paid` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_transactions_type_transactions_id_foreign` (`type_transactions_id`),
  KEY `acc_transactions_department_id_foreign` (`department_id`),
  KEY `acc_transactions_created_by_foreign` (`created_by`),
  CONSTRAINT `acc_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `acc_transactions_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `acc_transactions_type_transactions_id_foreign` FOREIGN KEY (`type_transactions_id`) REFERENCES `actions_type_transactions` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `acc_transactions_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `acc_transactions_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `comment` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `acc_transactions_comments_added_by_index` (`added_by`),
  KEY `acc_transactions_comments_related_tkt_index` (`related_TKT`),
  CONSTRAINT `acc_transactions_comments_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `acc_transactions_comments_related_tkt_foreign` FOREIGN KEY (`related_TKT`) REFERENCES `acc_transactions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `access_control_allowed_ips`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `access_control_allowed_ips` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ip_rule` varchar(64) NOT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `access_control_allowed_ips_ip_rule_unique` (`ip_rule`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `actions_type_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `actions_type_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `role_ranks` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`role_ranks`)),
  `department_id` bigint(20) unsigned NOT NULL,
  `has_bills` tinyint(1) NOT NULL,
  `draft` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `actions_type_transactions_name_unique` (`name`),
  KEY `actions_type_transactions_department_id_foreign` (`department_id`),
  CONSTRAINT `actions_type_transactions_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `api_integrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `api_integrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `api_key` varchar(64) NOT NULL,
  `public_key` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `rate_limit` int(10) unsigned NOT NULL DEFAULT 60,
  `allowed_ips` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_integrations_api_key_unique` (`api_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `applicants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `applicants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(32) DEFAULT NULL,
  `name_en` varchar(255) DEFAULT NULL,
  `name_ar` varchar(255) DEFAULT NULL,
  `address_en` text DEFAULT NULL,
  `address_ar` text DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `applicants_code_unique` (`code`),
  KEY `applicants_country_id_index` (`country_id`),
  KEY `applicants_added_by_index` (`added_by`),
  CONSTRAINT `applicants_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `applicants_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `associate_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `associate_clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `associate_clients_client_id_index` (`client_id`),
  KEY `associate_clients_associate_id_index` (`associate_id`),
  CONSTRAINT `associate_clients_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `associates` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `associate_clients_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `associates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `associates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `associate_name` varchar(255) NOT NULL,
  `code` varchar(32) DEFAULT NULL,
  `img_path` varchar(255) DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `associates_associate_name_unique` (`associate_name`),
  UNIQUE KEY `associates_code_unique` (`code`),
  KEY `associates_country_id_index` (`country_id`),
  KEY `associates_added_by_index` (`added_by`),
  CONSTRAINT `associates_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `associates_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attorney_fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attorney_fees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fee_type_id` bigint(20) unsigned NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `service_tier` varchar(255) DEFAULT NULL COMMENT 'Standard, Premium, Express, etc.',
  `pricing_model` enum('fixed','hourly','percentage','tiered','custom') NOT NULL DEFAULT 'fixed',
  `base_amount` decimal(14,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'SAR',
  `exchange_rate` decimal(16,8) NOT NULL DEFAULT 1.00000000,
  `amount_in_sar` decimal(14,2) GENERATED ALWAYS AS (`base_amount` * `exchange_rate`) STORED,
  `minimum_amount` decimal(14,2) DEFAULT NULL,
  `maximum_amount` decimal(14,2) DEFAULT NULL,
  `hourly_rate` decimal(14,2) DEFAULT NULL,
  `estimated_hours` int(11) DEFAULT NULL,
  `percentage_rate` decimal(5,2) DEFAULT NULL COMMENT 'For percentage-based pricing',
  `tiered_pricing` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'For tiered pricing structure' CHECK (json_valid(`tiered_pricing`)),
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('draft','active','archived','superseded') NOT NULL DEFAULT 'draft',
  `superseded_by` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `terms_and_conditions` text DEFAULT NULL,
  `requires_client_approval` tinyint(1) NOT NULL DEFAULT 0,
  `is_negotiable` tinyint(1) NOT NULL DEFAULT 0,
  `discounts` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Volume discounts or special offers' CHECK (json_valid(`discounts`)),
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attorney_fees_superseded_by_foreign` (`superseded_by`),
  KEY `attorney_fees_approved_by_foreign` (`approved_by`),
  KEY `attorney_fees_created_by_foreign` (`created_by`),
  KEY `attorney_fees_updated_by_foreign` (`updated_by`),
  KEY `attorney_fees_fee_type_id_status_effective_from_index` (`fee_type_id`,`status`,`effective_from`),
  KEY `attorney_fees_country_id_status_index` (`country_id`,`status`),
  KEY `attorney_fees_effective_from_effective_to_index` (`effective_from`,`effective_to`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `auditable_type` varchar(255) NOT NULL,
  `auditable_id` bigint(20) unsigned NOT NULL,
  `event` varchar(255) NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `changed_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`changed_fields`)),
  `user_type` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `method` varchar(10) DEFAULT NULL,
  `tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tags`)),
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  KEY `audit_logs_user_type_user_id_index` (`user_type`,`user_id`),
  KEY `audit_logs_event_index` (`event`),
  KEY `audit_logs_created_at_index` (`created_at`),
  KEY `audit_logs_auditable_type_event_index` (`auditable_type`,`event`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL COMMENT 'Branch code for identification',
  `description` text DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `postal_code` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `manager_name` varchar(255) DEFAULT NULL,
  `manager_email` varchar(255) DEFAULT NULL,
  `manager_phone` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `opening_date` date DEFAULT NULL,
  `timezone` varchar(255) NOT NULL DEFAULT 'UTC',
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `tax_id` varchar(255) DEFAULT NULL,
  `registration_number` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branches_code_unique` (`code`),
  KEY `branches_is_active_code_index` (`is_active`,`code`),
  KEY `branches_country_index` (`country`),
  KEY `branches_currency_index` (`currency`),
  KEY `branches_created_by_foreign` (`created_by`),
  KEY `branches_updated_by_foreign` (`updated_by`),
  CONSTRAINT `branches_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `branches_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(255) NOT NULL DEFAULT 'primary',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_name` varchar(255) NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `type_clients_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `img_path` varchar(255) DEFAULT NULL,
  `following` tinyint(1) DEFAULT NULL,
  `code` varchar(32) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clients_code_unique` (`code`),
  KEY `clients_country_id_index` (`country_id`),
  KEY `clients_type_clients_id_index` (`type_clients_id`),
  KEY `clients_added_by_index` (`added_by`),
  KEY `clients_associate_id_index` (`associate_id`),
  CONSTRAINT `clients_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `clients_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `associates` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `clients_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `clients_type_clients_id_foreign` FOREIGN KEY (`type_clients_id`) REFERENCES `type_clients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contacts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `resone` text NOT NULL,
  `solved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contacts_solved_by_index` (`solved_by`),
  CONSTRAINT `contacts_solved_by_foreign` FOREIGN KEY (`solved_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `countries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `continent` varchar(50) DEFAULT NULL,
  `languages` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `88` varchar(50) DEFAULT NULL,
  `72` varchar(50) NOT NULL,
  `82` varchar(50) NOT NULL,
  `85` varchar(50) NOT NULL,
  `76` varchar(50) NOT NULL,
  `208` varchar(50) NOT NULL,
  `83` varchar(50) NOT NULL,
  `106` varchar(50) NOT NULL,
  `75` varchar(50) NOT NULL,
  `81` varchar(50) NOT NULL,
  `78` varchar(50) NOT NULL,
  `192` varchar(50) NOT NULL,
  `80` varchar(50) NOT NULL,
  `209` varchar(50) NOT NULL,
  `5` varchar(50) NOT NULL,
  `113` varchar(50) NOT NULL,
  `8` varchar(50) NOT NULL,
  `117` varchar(50) NOT NULL,
  `1327` varchar(50) NOT NULL,
  `86` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `deadline_dates_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deadline_dates_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `predate` date NOT NULL,
  `date` date NOT NULL,
  `action_date` date DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `completed_by` bigint(20) unsigned DEFAULT NULL,
  `current_status` int(11) DEFAULT NULL,
  `noti_to` bigint(20) unsigned DEFAULT 1,
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `applicant_id` bigint(20) unsigned DEFAULT NULL,
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `deadline_dates_messages_noti_to_index` (`noti_to`),
  KEY `deadline_dates_messages_client_id_index` (`client_id`),
  KEY `deadline_dates_messages_associate_id_index` (`associate_id`),
  KEY `deadline_dates_messages_methode_id_index` (`methode_id`),
  KEY `deadline_dates_messages_country_id_index` (`country_id`),
  KEY `deadline_dates_messages_applicant_id_index` (`applicant_id`),
  KEY `deadline_dates_messages_related_tkt_index` (`related_TKT`),
  KEY `deadline_dates_messages_added_by_index` (`added_by`),
  KEY `deadline_dates_messages_completed_by_foreign` (`completed_by`),
  CONSTRAINT `deadline_dates_messages_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `deadline_dates_messages_applicant_id_foreign` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `deadline_dates_messages_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `associates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `deadline_dates_messages_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `deadline_dates_messages_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `deadline_dates_messages_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `deadline_dates_messages_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `methodes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `deadline_dates_messages_noti_to_foreign` FOREIGN KEY (`noti_to`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `deadline_dates_messages_related_tkt_foreign` FOREIGN KEY (`related_TKT`) REFERENCES `trade_mark_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `device_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `device_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_number` varchar(32) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `device_fingerprint` varchar(128) NOT NULL,
  `device_name` varchar(255) DEFAULT NULL,
  `browser` varchar(255) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `country` varchar(64) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_requests_request_number_unique` (`request_number`),
  KEY `device_requests_approved_by_foreign` (`approved_by`),
  KEY `device_requests_device_fingerprint_status_index` (`device_fingerprint`,`status`),
  KEY `device_requests_user_id_index` (`user_id`),
  CONSTRAINT `device_requests_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `device_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `excel_import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `excel_import_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `batch_id` varchar(100) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_size` int(10) unsigned DEFAULT NULL,
  `file_hash` varchar(64) DEFAULT NULL,
  `total_rows` int(11) NOT NULL DEFAULT 0,
  `processed_rows` int(11) NOT NULL DEFAULT 0,
  `successful_rows` int(11) NOT NULL DEFAULT 0,
  `failed_rows` int(11) NOT NULL DEFAULT 0,
  `skipped_rows` int(11) NOT NULL DEFAULT 0,
  `default_country_id` bigint(20) unsigned DEFAULT NULL,
  `default_class` int(11) DEFAULT NULL,
  `start_row` int(11) DEFAULT NULL,
  `end_row` int(11) DEFAULT NULL,
  `has_header_row` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('pending','processing','review','confirmed','completed','failed','cancelled') NOT NULL DEFAULT 'pending',
  `error_message` text DEFAULT NULL,
  `validation_errors` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`validation_errors`)),
  `user_id` bigint(20) unsigned NOT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `excel_import_batches_batch_id_unique` (`batch_id`),
  KEY `excel_import_batches_batch_id_index` (`batch_id`),
  KEY `excel_import_batches_user_id_index` (`user_id`),
  KEY `excel_import_batches_status_index` (`status`),
  KEY `excel_import_batches_created_at_index` (`created_at`),
  KEY `excel_import_batches_user_id_status_index` (`user_id`,`status`),
  KEY `excel_import_batches_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `excel_import_batches_default_country_id_foreign` (`default_country_id`),
  CONSTRAINT `excel_import_batches_default_country_id_foreign` FOREIGN KEY (`default_country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `excel_import_batches_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `related_type` varchar(255) NOT NULL COMMENT 'Invoice, Transaction, Ticket, etc.',
  `related_id` bigint(20) unsigned NOT NULL,
  `official_fee_id` bigint(20) unsigned DEFAULT NULL,
  `attorney_fee_id` bigint(20) unsigned DEFAULT NULL,
  `schedule_id` bigint(20) unsigned DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(14,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'SAR',
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `tax_percentage` decimal(5,2) NOT NULL DEFAULT 15.00,
  `tax_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(14,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','applied','invoiced','paid','cancelled') NOT NULL DEFAULT 'pending',
  `applied_at` timestamp NULL DEFAULT NULL,
  `applied_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_applications_official_fee_id_foreign` (`official_fee_id`),
  KEY `fee_applications_attorney_fee_id_foreign` (`attorney_fee_id`),
  KEY `fee_applications_schedule_id_foreign` (`schedule_id`),
  KEY `fee_applications_applied_by_foreign` (`applied_by`),
  KEY `fee_applications_related_type_related_id_index` (`related_type`,`related_id`),
  KEY `fee_applications_status_index` (`status`),
  KEY `fee_applications_applied_at_index` (`applied_at`),
  CONSTRAINT `fee_applications_applied_by_foreign` FOREIGN KEY (`applied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_applications_attorney_fee_id_foreign` FOREIGN KEY (`attorney_fee_id`) REFERENCES `attorney_fees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_applications_official_fee_id_foreign` FOREIGN KEY (`official_fee_id`) REFERENCES `official_fees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_applications_schedule_id_foreign` FOREIGN KEY (`schedule_id`) REFERENCES `fee_schedules` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('official','attorney','both') NOT NULL DEFAULT 'both',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_categories_code_unique` (`code`),
  UNIQUE KEY `fee_categories_name_unique` (`name`) USING HASH,
  KEY `fee_categories_created_by_foreign` (`created_by`),
  KEY `fee_categories_updated_by_foreign` (`updated_by`),
  KEY `fee_categories_type_is_active_index` (`type`,`is_active`),
  KEY `fee_categories_code_index` (`code`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `model_type` varchar(255) NOT NULL COMMENT 'OfficialFee or AttorneyFee',
  `model_id` bigint(20) unsigned NOT NULL,
  `action` varchar(255) NOT NULL COMMENT 'created, updated, activated, deactivated, superseded',
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `reason` text DEFAULT NULL,
  `performed_by` bigint(20) unsigned NOT NULL,
  `performed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_histories_model_type_model_id_index` (`model_type`,`model_id`),
  KEY `fee_histories_performed_at_index` (`performed_at`),
  KEY `fee_histories_performed_by_index` (`performed_by`),
  CONSTRAINT `fee_histories_performed_by_foreign` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_schedule_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_schedule_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `schedule_id` bigint(20) unsigned NOT NULL,
  `official_fee_id` bigint(20) unsigned DEFAULT NULL,
  `attorney_fee_id` bigint(20) unsigned DEFAULT NULL,
  `override_amount` decimal(14,2) DEFAULT NULL COMMENT 'Override the base fee amount',
  `discount_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `markup_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `markup_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_schedule_items_schedule_id_index` (`schedule_id`),
  KEY `fee_schedule_items_official_fee_id_index` (`official_fee_id`),
  KEY `fee_schedule_items_attorney_fee_id_index` (`attorney_fee_id`),
  CONSTRAINT `fee_schedule_items_attorney_fee_id_foreign` FOREIGN KEY (`attorney_fee_id`) REFERENCES `attorney_fees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fee_schedule_items_official_fee_id_foreign` FOREIGN KEY (`official_fee_id`) REFERENCES `official_fees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fee_schedule_items_schedule_id_foreign` FOREIGN KEY (`schedule_id`) REFERENCES `fee_schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `schedule_type` enum('standard','promotional','custom','contract') NOT NULL DEFAULT 'standard',
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `valid_from` date NOT NULL,
  `valid_to` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `priority` int(11) NOT NULL DEFAULT 0 COMMENT 'Higher priority schedules take precedence',
  `conditions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Auto-apply conditions' CHECK (json_valid(`conditions`)),
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_schedules_code_unique` (`code`),
  KEY `fee_schedules_category_id_foreign` (`category_id`),
  KEY `fee_schedules_approved_by_foreign` (`approved_by`),
  KEY `fee_schedules_created_by_foreign` (`created_by`),
  KEY `fee_schedules_updated_by_foreign` (`updated_by`),
  KEY `fee_schedules_schedule_type_is_active_index` (`schedule_type`,`is_active`),
  KEY `fee_schedules_valid_from_valid_to_index` (`valid_from`,`valid_to`),
  KEY `fee_schedules_client_id_index` (`client_id`),
  CONSTRAINT `fee_schedules_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_schedules_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `fee_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_schedules_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `acc_clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_schedules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_schedules_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `classification` enum('official','attorney') NOT NULL DEFAULT 'official',
  `is_recurring` tinyint(1) NOT NULL DEFAULT 0,
  `recurring_period_months` int(11) DEFAULT NULL,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 0,
  `is_taxable` tinyint(1) NOT NULL DEFAULT 1,
  `tax_percentage` decimal(5,2) NOT NULL DEFAULT 15.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Additional configuration and custom fields' CHECK (json_valid(`metadata`)),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_types_category_id_code_unique` (`category_id`,`code`),
  KEY `fee_types_created_by_foreign` (`created_by`),
  KEY `fee_types_updated_by_foreign` (`updated_by`),
  KEY `fee_types_classification_is_active_index` (`classification`,`is_active`),
  KEY `fee_types_code_index` (`code`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `follow_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `follow_clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `followed_by` bigint(20) unsigned DEFAULT NULL,
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `follow_clients_followed_by_index` (`followed_by`),
  KEY `follow_clients_client_id_index` (`client_id`),
  CONSTRAINT `follow_clients_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `follow_clients_followed_by_foreign` FOREIGN KEY (`followed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_attendances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL,
  `check_in_time` time DEFAULT NULL,
  `check_out_time` time DEFAULT NULL,
  `break_start_time` time DEFAULT NULL,
  `break_end_time` time DEFAULT NULL,
  `total_working_hours` int(11) DEFAULT NULL,
  `break_duration` int(11) DEFAULT NULL,
  `overtime_hours` int(11) DEFAULT NULL,
  `status` enum('present','absent','late','early_departure','half_day','work_from_home','business_trip','sick_leave','vacation') NOT NULL DEFAULT 'present',
  `notes` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `ip_address` varchar(255) DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `check_in_method` enum('manual','biometric','card_swipe','mobile_app','web') NOT NULL DEFAULT 'manual',
  `check_out_method` enum('manual','biometric','card_swipe','mobile_app','web') NOT NULL DEFAULT 'manual',
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_notes` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_attendances_employee_id_date_unique` (`employee_id`,`date`),
  KEY `hr_attendances_approved_by_foreign` (`approved_by`),
  KEY `hr_attendances_date_status_index` (`date`,`status`),
  KEY `hr_attendances_employee_id_date_index` (`employee_id`,`date`),
  KEY `hr_attendances_status_is_approved_index` (`status`,`is_approved`),
  CONSTRAINT `hr_attendances_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_attendances_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_benefit_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_benefit_enrollments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `benefit_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `enrollment_date` date NOT NULL,
  `effective_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `status` enum('pending','active','inactive','rejected','cancelled','expired') NOT NULL DEFAULT 'pending',
  `employer_contribution` decimal(10,2) NOT NULL,
  `employee_contribution` decimal(10,2) NOT NULL,
  `coverage_amount` decimal(15,2) DEFAULT NULL,
  `deductible_amount` decimal(10,2) DEFAULT NULL,
  `co_pay_amount` decimal(10,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejected_by` bigint(20) unsigned DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_benefit_enrollments_benefit_id_employee_id_unique` (`benefit_id`,`employee_id`),
  KEY `hr_benefit_enrollments_approved_by_foreign` (`approved_by`),
  KEY `hr_benefit_enrollments_rejected_by_foreign` (`rejected_by`),
  KEY `hr_benefit_enrollments_created_by_foreign` (`created_by`),
  KEY `hr_benefit_enrollments_updated_by_foreign` (`updated_by`),
  KEY `hr_benefit_enrollments_employee_id_status_index` (`employee_id`,`status`),
  KEY `hr_benefit_enrollments_benefit_id_status_index` (`benefit_id`,`status`),
  KEY `hr_benefit_enrollments_status_effective_date_index` (`status`,`effective_date`),
  KEY `hr_benefit_enrollments_status_expiry_date_index` (`status`,`expiry_date`),
  CONSTRAINT `hr_benefit_enrollments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_benefit_enrollments_benefit_id_foreign` FOREIGN KEY (`benefit_id`) REFERENCES `hr_benefits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_benefit_enrollments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_benefit_enrollments_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_benefit_enrollments_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_benefit_enrollments_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_benefits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_benefits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('health_insurance','dental_insurance','vision_insurance','life_insurance','retirement_plan','paid_time_off','tuition_reimbursement','transportation','meal_allowance','other') NOT NULL DEFAULT 'other',
  `category` enum('mandatory','optional','voluntary') NOT NULL DEFAULT 'optional',
  `cost_type` enum('fixed','percentage','variable') NOT NULL DEFAULT 'fixed',
  `cost_value` decimal(10,2) DEFAULT NULL,
  `currency` varchar(255) NOT NULL DEFAULT 'USD',
  `frequency` enum('monthly','quarterly','annually','one_time') NOT NULL DEFAULT 'monthly',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `effective_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `eligibility_criteria` text DEFAULT NULL,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_benefits_type_is_active_index` (`type`,`is_active`),
  KEY `hr_benefits_category_cost_type_index` (`category`,`cost_type`),
  KEY `hr_benefits_effective_date_expiry_date_index` (`effective_date`,`expiry_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_branches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `manager_name` varchar(255) DEFAULT NULL,
  `manager_email` varchar(255) DEFAULT NULL,
  `manager_phone` varchar(20) DEFAULT NULL,
  `opening_time` time DEFAULT NULL,
  `closing_time` time DEFAULT NULL,
  `working_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`working_days`)),
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_head_office` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_branches_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_compensations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_compensations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `type` enum('salary','bonus','commission','allowance','overtime','incentive','stock_option','other') NOT NULL DEFAULT 'salary',
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(255) NOT NULL DEFAULT 'USD',
  `frequency` enum('hourly','daily','weekly','monthly','quarterly','annually','one_time') NOT NULL DEFAULT 'monthly',
  `effective_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','inactive','pending','approved','rejected') NOT NULL DEFAULT 'active',
  `approval_notes` text DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `is_taxable` tinyint(1) NOT NULL DEFAULT 1,
  `tax_rate` decimal(5,2) DEFAULT NULL,
  `benefits` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`benefits`)),
  `conditions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`conditions`)),
  `document_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_compensations_approved_by_foreign` (`approved_by`),
  KEY `hr_compensations_employee_id_status_index` (`employee_id`,`status`),
  KEY `hr_compensations_type_status_index` (`type`,`status`),
  KEY `hr_compensations_effective_date_end_date_index` (`effective_date`,`end_date`),
  KEY `hr_compensations_status_approved_by_index` (`status`,`approved_by`),
  KEY `hr_compensations_amount_index` (`amount`),
  CONSTRAINT `hr_compensations_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_compensations_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_contracts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_number` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('employment','consultancy','service','partnership','nda','other') NOT NULL DEFAULT 'employment',
  `status` enum('draft','active','expired','terminated','renewed','cancelled') NOT NULL DEFAULT 'draft',
  `priority` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `employee_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `position_id` bigint(20) unsigned DEFAULT NULL,
  `external_party_name` varchar(255) DEFAULT NULL,
  `external_party_type` varchar(255) DEFAULT NULL,
  `external_party_contact` varchar(255) DEFAULT NULL,
  `external_party_email` varchar(255) DEFAULT NULL,
  `external_party_phone` varchar(255) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `probation_end_date` date DEFAULT NULL,
  `notice_period_days` int(11) NOT NULL DEFAULT 30,
  `is_renewable` tinyint(1) NOT NULL DEFAULT 0,
  `renewal_term_months` int(11) DEFAULT NULL,
  `max_renewals` int(11) DEFAULT NULL,
  `base_salary` decimal(12,2) DEFAULT NULL,
  `salary_currency` varchar(3) NOT NULL DEFAULT 'USD',
  `salary_frequency` enum('hourly','daily','weekly','monthly','annually') NOT NULL DEFAULT 'monthly',
  `bonus_amount` decimal(12,2) DEFAULT NULL,
  `bonus_type` varchar(255) DEFAULT NULL,
  `allowance_amount` decimal(12,2) DEFAULT NULL,
  `allowance_type` varchar(255) DEFAULT NULL,
  `working_hours_per_week` int(11) DEFAULT NULL,
  `work_location` varchar(255) DEFAULT NULL,
  `remote_work_allowed` tinyint(1) NOT NULL DEFAULT 0,
  `remote_work_days_per_week` int(11) DEFAULT NULL,
  `work_schedule` text DEFAULT NULL,
  `job_responsibilities` text DEFAULT NULL,
  `performance_expectations` text DEFAULT NULL,
  `benefits_included` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`benefits_included`)),
  `additional_perks` text DEFAULT NULL,
  `health_insurance` tinyint(1) NOT NULL DEFAULT 0,
  `dental_insurance` tinyint(1) NOT NULL DEFAULT 0,
  `vision_insurance` tinyint(1) NOT NULL DEFAULT 0,
  `life_insurance` tinyint(1) NOT NULL DEFAULT 0,
  `retirement_plan` tinyint(1) NOT NULL DEFAULT 0,
  `paid_time_off` tinyint(1) NOT NULL DEFAULT 0,
  `pto_days_per_year` int(11) DEFAULT NULL,
  `legal_requirements` text DEFAULT NULL,
  `compliance_notes` text DEFAULT NULL,
  `governing_law` varchar(255) DEFAULT NULL,
  `jurisdiction` varchar(255) DEFAULT NULL,
  `confidentiality_terms` text DEFAULT NULL,
  `non_compete_terms` text DEFAULT NULL,
  `intellectual_property_terms` text DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `manager_id` bigint(20) unsigned DEFAULT NULL,
  `approval_notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `renewal_date` date DEFAULT NULL,
  `termination_date` date DEFAULT NULL,
  `termination_reason` varchar(255) DEFAULT NULL,
  `termination_type` enum('voluntary','involuntary','mutual','expiration') DEFAULT NULL,
  `termination_notes` text DEFAULT NULL,
  `severance_pay` decimal(12,2) DEFAULT NULL,
  `contract_file_path` varchar(255) DEFAULT NULL,
  `contract_file_name` varchar(255) DEFAULT NULL,
  `contract_file_type` varchar(255) DEFAULT NULL,
  `contract_file_size` int(11) DEFAULT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
  `change_history` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `internal_notes` text DEFAULT NULL,
  `requires_review` tinyint(1) NOT NULL DEFAULT 0,
  `next_review_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_contracts_contract_number_unique` (`contract_number`),
  KEY `hr_contracts_contract_number_index` (`contract_number`),
  KEY `hr_contracts_type_status_index` (`type`,`status`),
  KEY `hr_contracts_employee_id_index` (`employee_id`),
  KEY `hr_contracts_department_id_index` (`department_id`),
  KEY `hr_contracts_start_date_end_date_index` (`start_date`,`end_date`),
  KEY `hr_contracts_status_end_date_index` (`status`,`end_date`),
  KEY `hr_contracts_created_by_index` (`created_by`),
  KEY `hr_contracts_approved_by_index` (`approved_by`),
  KEY `hr_contracts_manager_id_index` (`manager_id`),
  KEY `hr_contracts_position_id_foreign` (`position_id`),
  CONSTRAINT `hr_contracts_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_contracts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_contracts_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `hr_departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_contracts_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_contracts_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_contracts_position_id_foreign` FOREIGN KEY (`position_id`) REFERENCES `hr_positions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `contact_email` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(255) DEFAULT NULL,
  `manager_id` bigint(20) unsigned DEFAULT NULL,
  `parent_department_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `established_date` date DEFAULT NULL,
  `budget` int(11) DEFAULT NULL,
  `headcount` int(11) NOT NULL DEFAULT 0,
  `founded_date` date DEFAULT NULL,
  `mission` text DEFAULT NULL,
  `vision` text DEFAULT NULL,
  `contact_info` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`contact_info`)),
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `color_code` varchar(255) DEFAULT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `branch_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_departments_code_unique` (`code`),
  KEY `hr_departments_status_manager_id_index` (`status`,`manager_id`),
  KEY `hr_departments_parent_department_id_index` (`parent_department_id`),
  KEY `hr_departments_code_index` (`code`),
  KEY `hr_departments_status_name_index` (`status`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_type` varchar(255) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `category` enum('contract','policy','procedure','form','template','report','certificate','id_card','other') NOT NULL DEFAULT 'other',
  `status` enum('draft','active','archived','expired') NOT NULL DEFAULT 'draft',
  `access_level` enum('public','hr_only','managers_only','employees_only','restricted') NOT NULL DEFAULT 'hr_only',
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `documentable_id` bigint(20) unsigned DEFAULT NULL,
  `documentable_type` varchar(255) DEFAULT NULL,
  `effective_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `version` varchar(255) DEFAULT NULL,
  `tags` text DEFAULT NULL,
  `requires_acknowledgment` tinyint(1) NOT NULL DEFAULT 0,
  `is_confidential` tinyint(1) NOT NULL DEFAULT 0,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_documents_category_status_index` (`category`,`status`),
  KEY `hr_documents_access_level_status_index` (`access_level`,`status`),
  KEY `hr_documents_effective_date_expiry_date_index` (`effective_date`,`expiry_date`),
  KEY `hr_documents_documentable_type_documentable_id_index` (`documentable_type`,`documentable_id`),
  KEY `hr_documents_uploaded_by_index` (`uploaded_by`),
  CONSTRAINT `hr_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `employee_id` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `middle_name` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `emergency_contact` varchar(255) DEFAULT NULL,
  `emergency_phone` varchar(255) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other','prefer_not_to_say') DEFAULT NULL,
  `nationality` varchar(255) DEFAULT NULL,
  `passport_number` varchar(255) DEFAULT NULL,
  `passport_expiry` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `postal_code` varchar(255) DEFAULT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `position_id` bigint(20) unsigned NOT NULL,
  `manager_id` bigint(20) unsigned DEFAULT NULL,
  `hr_role` enum('hr_team','manager','employee') NOT NULL DEFAULT 'employee',
  `employment_status` enum('active','inactive','terminated','resigned','retired','suspended') NOT NULL DEFAULT 'active',
  `employment_type` enum('full_time','part_time','contract','internship','freelance') NOT NULL DEFAULT 'full_time',
  `hire_date` date NOT NULL,
  `probation_end_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `termination_date` date DEFAULT NULL,
  `termination_reason` text DEFAULT NULL,
  `base_salary` decimal(10,2) NOT NULL,
  `currency` varchar(255) NOT NULL DEFAULT 'USD',
  `hourly_rate` decimal(8,2) DEFAULT NULL,
  `working_hours_per_week` int(11) NOT NULL DEFAULT 40,
  `pay_frequency` varchar(255) NOT NULL DEFAULT 'monthly',
  `bank_name` varchar(255) DEFAULT NULL,
  `bank_account_number` varchar(255) DEFAULT NULL,
  `bank_routing_number` varchar(255) DEFAULT NULL,
  `tax_id` varchar(255) DEFAULT NULL,
  `social_security_number` varchar(255) DEFAULT NULL,
  `marital_status` enum('single','married','divorced','widowed') DEFAULT NULL,
  `spouse_name` varchar(255) DEFAULT NULL,
  `dependents_count` int(11) NOT NULL DEFAULT 0,
  `skills` text DEFAULT NULL,
  `certifications` text DEFAULT NULL,
  `languages` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `branch_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_employees_employee_id_unique` (`employee_id`),
  UNIQUE KEY `hr_employees_email_unique` (`email`),
  UNIQUE KEY `hr_employees_user_id_unique` (`user_id`),
  KEY `hr_employees_department_id_foreign` (`department_id`),
  KEY `hr_employees_position_id_foreign` (`position_id`),
  KEY `hr_employees_employment_status_department_id_index` (`employment_status`,`department_id`),
  KEY `hr_employees_hr_role_employment_status_index` (`hr_role`,`employment_status`),
  KEY `hr_employees_manager_id_employment_status_index` (`manager_id`,`employment_status`),
  KEY `hr_employees_employee_id_index` (`employee_id`),
  KEY `hr_employees_hire_date_index` (`hire_date`),
  CONSTRAINT `hr_employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `hr_departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_employees_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_employees_position_id_foreign` FOREIGN KEY (`position_id`) REFERENCES `hr_positions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_excuses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_excuses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `duration_hours` int(11) NOT NULL,
  `type` enum('late_arrival','early_departure','absence','other') NOT NULL DEFAULT 'other',
  `reason` text NOT NULL,
  `manager_id` bigint(20) unsigned DEFAULT NULL,
  `hr_approver_id` bigint(20) unsigned DEFAULT NULL,
  `manager_notes` text DEFAULT NULL,
  `hr_notes` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejected_by` bigint(20) unsigned DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `is_emergency` tinyint(1) NOT NULL DEFAULT 0,
  `priority` enum('low','normal','high') NOT NULL DEFAULT 'normal',
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_excuses_rejected_by_foreign` (`rejected_by`),
  KEY `hr_excuses_employee_id_date_index` (`employee_id`,`date`),
  KEY `hr_excuses_status_type_index` (`status`,`type`),
  KEY `hr_excuses_date_status_index` (`date`,`status`),
  KEY `hr_excuses_approved_by_index` (`approved_by`),
  KEY `hr_excuses_manager_id_status_index` (`manager_id`,`status`),
  KEY `hr_excuses_hr_approver_id_foreign` (`hr_approver_id`),
  CONSTRAINT `hr_excuses_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_excuses_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_excuses_hr_approver_id_foreign` FOREIGN KEY (`hr_approver_id`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_excuses_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_excuses_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_leave_balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_leave_balances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `year` int(11) NOT NULL,
  `leave_type` enum('vacation','sick_leave','personal_leave','maternity_leave','paternity_leave','bereavement_leave','jury_duty','military_leave','unpaid_leave') NOT NULL DEFAULT 'vacation',
  `total_days` int(11) NOT NULL,
  `used_days` int(11) NOT NULL DEFAULT 0,
  `remaining_days` int(11) NOT NULL,
  `carried_over_days` int(11) NOT NULL DEFAULT 0,
  `reset_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_leave_balances_employee_id_year_leave_type_unique` (`employee_id`,`year`,`leave_type`),
  KEY `hr_leave_balances_employee_id_leave_type_index` (`employee_id`,`leave_type`),
  KEY `hr_leave_balances_year_leave_type_index` (`year`,`leave_type`),
  KEY `hr_leave_balances_reset_date_index` (`reset_date`),
  CONSTRAINT `hr_leave_balances_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_leaves`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_leaves` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `leave_type` enum('vacation','sick_leave','personal_leave','maternity_leave','paternity_leave','bereavement_leave','jury_duty','military_leave','unpaid_leave','other') NOT NULL DEFAULT 'vacation',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` decimal(5,2) NOT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `reason` text NOT NULL,
  `description` text DEFAULT NULL,
  `emergency_contact` text DEFAULT NULL,
  `destination` varchar(255) DEFAULT NULL,
  `manager_id` bigint(20) unsigned DEFAULT NULL,
  `hr_approver_id` bigint(20) unsigned DEFAULT NULL,
  `approval_notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejected_by` bigint(20) unsigned DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `is_emergency` tinyint(1) NOT NULL DEFAULT 0,
  `is_compensatory` tinyint(1) NOT NULL DEFAULT 0,
  `compensatory_date` date DEFAULT NULL,
  `half_day` tinyint(1) NOT NULL DEFAULT 0,
  `half_day_type` enum('morning','afternoon') DEFAULT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
  `priority` enum('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_by` bigint(20) unsigned NOT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `deleted_by` bigint(20) unsigned DEFAULT NULL,
  `restored_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_leaves_hr_approver_id_foreign` (`hr_approver_id`),
  KEY `hr_leaves_approved_by_foreign` (`approved_by`),
  KEY `hr_leaves_rejected_by_foreign` (`rejected_by`),
  KEY `hr_leaves_updated_by_foreign` (`updated_by`),
  KEY `hr_leaves_deleted_by_foreign` (`deleted_by`),
  KEY `hr_leaves_restored_by_foreign` (`restored_by`),
  KEY `hr_leaves_employee_id_status_index` (`employee_id`,`status`),
  KEY `hr_leaves_leave_type_status_index` (`leave_type`,`status`),
  KEY `hr_leaves_start_date_end_date_index` (`start_date`,`end_date`),
  KEY `hr_leaves_status_approved_by_index` (`status`,`approved_by`),
  KEY `hr_leaves_total_days_index` (`total_days`),
  KEY `hr_leaves_manager_id_status_index` (`manager_id`,`status`),
  KEY `hr_leaves_created_by_created_at_index` (`created_by`,`created_at`),
  CONSTRAINT `hr_leaves_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_leaves_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_leaves_deleted_by_foreign` FOREIGN KEY (`deleted_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_leaves_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_leaves_hr_approver_id_foreign` FOREIGN KEY (`hr_approver_id`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_leaves_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_leaves_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_leaves_restored_by_foreign` FOREIGN KEY (`restored_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_leaves_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_onboardings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_onboardings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `recruitment_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('planned','in_progress','completed','cancelled') NOT NULL DEFAULT 'planned',
  `start_date` date NOT NULL,
  `completion_date` date DEFAULT NULL,
  `target_completion_date` date NOT NULL,
  `onboarding_manager_id` bigint(20) unsigned NOT NULL,
  `buddy_id` bigint(20) unsigned DEFAULT NULL,
  `welcome_message` text DEFAULT NULL,
  `checklist_items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`checklist_items`)),
  `completed_items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`completed_items`)),
  `notes` text DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `satisfaction_score` decimal(3,1) DEFAULT NULL,
  `is_remote_onboarding` tinyint(1) NOT NULL DEFAULT 0,
  `equipment_provided` varchar(255) DEFAULT NULL,
  `access_granted` varchar(255) DEFAULT NULL,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_onboardings_recruitment_id_foreign` (`recruitment_id`),
  KEY `hr_onboardings_buddy_id_foreign` (`buddy_id`),
  KEY `hr_onboardings_employee_id_status_index` (`employee_id`,`status`),
  KEY `hr_onboardings_status_start_date_index` (`status`,`start_date`),
  KEY `hr_onboardings_onboarding_manager_id_index` (`onboarding_manager_id`),
  KEY `hr_onboardings_target_completion_date_index` (`target_completion_date`),
  CONSTRAINT `hr_onboardings_buddy_id_foreign` FOREIGN KEY (`buddy_id`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_onboardings_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_onboardings_onboarding_manager_id_foreign` FOREIGN KEY (`onboarding_manager_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_onboardings_recruitment_id_foreign` FOREIGN KEY (`recruitment_id`) REFERENCES `hr_recruitments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_payrolls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_payrolls` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payroll_number` varchar(255) NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `month_year` varchar(255) NOT NULL,
  `pay_date` date NOT NULL,
  `basic_salary` decimal(12,2) NOT NULL,
  `gross_salary` decimal(12,2) NOT NULL,
  `net_salary` decimal(12,2) NOT NULL,
  `currency` varchar(255) NOT NULL DEFAULT 'USD',
  `allowances` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`allowances`)),
  `deductions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`deductions`)),
  `overtime` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`overtime`)),
  `bonuses` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`bonuses`)),
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `insurance_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','processed','paid','cancelled') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_payrolls_employee_id_month_year_unique` (`employee_id`,`month_year`),
  UNIQUE KEY `hr_payrolls_payroll_number_unique` (`payroll_number`),
  KEY `hr_payrolls_processed_by_foreign` (`processed_by`),
  KEY `hr_payrolls_month_year_status_index` (`month_year`,`status`),
  KEY `hr_payrolls_pay_date_status_index` (`pay_date`,`status`),
  KEY `hr_payrolls_payroll_number_index` (`payroll_number`),
  CONSTRAINT `hr_payrolls_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_payrolls_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_performances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_performances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `reviewer_id` bigint(20) unsigned NOT NULL,
  `review_type` enum('self_assessment','peer_review','manager_review','hr_review','360_degree') NOT NULL DEFAULT 'manager_review',
  `review_period` enum('monthly','quarterly','semi_annual','annual') NOT NULL DEFAULT 'annual',
  `review_date` date NOT NULL,
  `next_review_date` date NOT NULL,
  `overall_rating` enum('excellent','very_good','good','satisfactory','needs_improvement','unsatisfactory') NOT NULL DEFAULT 'good',
  `overall_score` decimal(3,1) DEFAULT NULL,
  `strengths` text DEFAULT NULL,
  `areas_for_improvement` text DEFAULT NULL,
  `goals` text DEFAULT NULL,
  `achievements` text DEFAULT NULL,
  `challenges` text DEFAULT NULL,
  `support_needed` text DEFAULT NULL,
  `career_aspirations` text DEFAULT NULL,
  `reviewer_comments` text DEFAULT NULL,
  `employee_comments` text DEFAULT NULL,
  `hr_comments` text DEFAULT NULL,
  `status` enum('draft','submitted','in_review','completed','archived') NOT NULL DEFAULT 'draft',
  `is_acknowledged` tinyint(1) NOT NULL DEFAULT 0,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `kpi_scores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`kpi_scores`)),
  `competency_scores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`competency_scores`)),
  `document_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_performances_employee_id_review_period_index` (`employee_id`,`review_period`),
  KEY `hr_performances_reviewer_id_status_index` (`reviewer_id`,`status`),
  KEY `hr_performances_review_date_next_review_date_index` (`review_date`,`next_review_date`),
  KEY `hr_performances_overall_rating_status_index` (`overall_rating`,`status`),
  KEY `hr_performances_overall_score_index` (`overall_score`),
  CONSTRAINT `hr_performances_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_performances_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_positions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `description` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `responsibilities` text DEFAULT NULL,
  `level` enum('entry','junior','mid','senior','lead','manager','director','executive') NOT NULL DEFAULT 'mid',
  `type` enum('full_time','part_time','contract','internship','freelance') NOT NULL DEFAULT 'full_time',
  `status` enum('active','inactive','filled','closed') NOT NULL DEFAULT 'active',
  `min_salary` int(11) DEFAULT NULL,
  `max_salary` int(11) DEFAULT NULL,
  `currency` varchar(255) NOT NULL DEFAULT 'USD',
  `headcount` int(11) NOT NULL DEFAULT 1,
  `filled_count` int(11) NOT NULL DEFAULT 0,
  `open_date` date DEFAULT NULL,
  `close_date` date DEFAULT NULL,
  `benefits` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`benefits`)),
  `skills_required` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`skills_required`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_positions_code_unique` (`code`),
  KEY `hr_positions_department_id_foreign` (`department_id`),
  KEY `hr_positions_status_department_id_index` (`status`,`department_id`),
  KEY `hr_positions_level_type_index` (`level`,`type`),
  KEY `hr_positions_code_index` (`code`),
  CONSTRAINT `hr_positions_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `hr_departments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_recruitments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_recruitments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `position_title` varchar(255) NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `position_id` bigint(20) unsigned NOT NULL,
  `job_description` text NOT NULL,
  `requirements` text DEFAULT NULL,
  `responsibilities` text DEFAULT NULL,
  `status` enum('draft','open','in_progress','closed','cancelled') NOT NULL DEFAULT 'draft',
  `priority` enum('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  `headcount` int(11) NOT NULL,
  `filled_count` int(11) NOT NULL DEFAULT 0,
  `open_date` date NOT NULL,
  `close_date` date DEFAULT NULL,
  `target_start_date` date DEFAULT NULL,
  `min_salary` decimal(10,2) DEFAULT NULL,
  `max_salary` decimal(10,2) DEFAULT NULL,
  `currency` varchar(255) NOT NULL DEFAULT 'USD',
  `employment_type` enum('full_time','part_time','contract','internship','freelance') NOT NULL DEFAULT 'full_time',
  `location` varchar(255) DEFAULT NULL,
  `is_remote` tinyint(1) NOT NULL DEFAULT 0,
  `benefits` text DEFAULT NULL,
  `hiring_manager_id` bigint(20) unsigned NOT NULL,
  `recruiter_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_recruitments_department_id_foreign` (`department_id`),
  KEY `hr_recruitments_position_id_foreign` (`position_id`),
  KEY `hr_recruitments_recruiter_id_foreign` (`recruiter_id`),
  KEY `hr_recruitments_status_department_id_index` (`status`,`department_id`),
  KEY `hr_recruitments_priority_status_index` (`priority`,`status`),
  KEY `hr_recruitments_open_date_close_date_index` (`open_date`,`close_date`),
  KEY `hr_recruitments_hiring_manager_id_index` (`hiring_manager_id`),
  CONSTRAINT `hr_recruitments_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `hr_departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_recruitments_hiring_manager_id_foreign` FOREIGN KEY (`hiring_manager_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_recruitments_position_id_foreign` FOREIGN KEY (`position_id`) REFERENCES `hr_positions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_recruitments_recruiter_id_foreign` FOREIGN KEY (`recruiter_id`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_salary_confirmations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_salary_confirmations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `month_year` varchar(255) NOT NULL,
  `salary_amount` decimal(12,2) NOT NULL,
  `currency` varchar(255) NOT NULL DEFAULT 'USD',
  `status` enum('pending','confirmed','disputed') NOT NULL DEFAULT 'pending',
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `disputed_at` timestamp NULL DEFAULT NULL,
  `dispute_reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `bank_transaction_id` varchar(255) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `payment_method` enum('bank_transfer','check','cash','other') NOT NULL DEFAULT 'bank_transfer',
  `salary_breakdown` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`salary_breakdown`)),
  `deductions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`deductions`)),
  `bonuses` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`bonuses`)),
  `is_processed` tinyint(1) NOT NULL DEFAULT 0,
  `processed_at` timestamp NULL DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_salary_confirmations_employee_id_month_year_unique` (`employee_id`,`month_year`),
  KEY `hr_salary_confirmations_processed_by_foreign` (`processed_by`),
  KEY `hr_salary_confirmations_month_year_status_index` (`month_year`,`status`),
  KEY `hr_salary_confirmations_employee_id_status_index` (`employee_id`,`status`),
  KEY `hr_salary_confirmations_payment_date_index` (`payment_date`),
  CONSTRAINT `hr_salary_confirmations_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_salary_confirmations_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_training_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_training_enrollments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `training_id` bigint(20) unsigned NOT NULL,
  `status` enum('enrolled','in_progress','completed','dropped','failed') NOT NULL DEFAULT 'enrolled',
  `enrollment_date` date NOT NULL,
  `completion_date` date DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `grade` enum('A','B','C','D','F','Pass','Fail') DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `is_certified` tinyint(1) NOT NULL DEFAULT 0,
  `certificate_path` varchar(255) DEFAULT NULL,
  `certificate_expiry` date DEFAULT NULL,
  `enrolled_by` bigint(20) unsigned DEFAULT NULL,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_training_enrollments_employee_id_training_id_unique` (`employee_id`,`training_id`),
  KEY `hr_training_enrollments_enrolled_by_foreign` (`enrolled_by`),
  KEY `hr_training_enrollments_employee_id_status_index` (`employee_id`,`status`),
  KEY `hr_training_enrollments_training_id_status_index` (`training_id`,`status`),
  KEY `hr_training_enrollments_status_completion_date_index` (`status`,`completion_date`),
  CONSTRAINT `hr_training_enrollments_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_training_enrollments_enrolled_by_foreign` FOREIGN KEY (`enrolled_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_training_enrollments_training_id_foreign` FOREIGN KEY (`training_id`) REFERENCES `hr_trainings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_trainings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_trainings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `type` enum('internal','external','online','workshop','seminar','conference','certification','degree_program','other') NOT NULL DEFAULT 'internal',
  `category` enum('technical','soft_skills','leadership','compliance','safety','product_knowledge','other') NOT NULL DEFAULT 'technical',
  `level` enum('beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'intermediate',
  `status` enum('planned','in_progress','completed','cancelled','postponed') NOT NULL DEFAULT 'planned',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `duration_hours` int(11) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `instructor` varchar(255) DEFAULT NULL,
  `instructor_id` bigint(20) unsigned DEFAULT NULL,
  `provider` varchar(255) DEFAULT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `currency` varchar(255) NOT NULL DEFAULT 'USD',
  `max_participants` int(11) DEFAULT NULL,
  `current_participants` int(11) NOT NULL DEFAULT 0,
  `prerequisites` text DEFAULT NULL,
  `objectives` text DEFAULT NULL,
  `materials` text DEFAULT NULL,
  `materials_provided` text DEFAULT NULL,
  `certificate_template` varchar(255) DEFAULT NULL,
  `provides_certificate` tinyint(1) NOT NULL DEFAULT 0,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `format` varchar(255) DEFAULT NULL,
  `certification_available` tinyint(1) NOT NULL DEFAULT 0,
  `ce_credits` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_trainings_code_unique` (`code`),
  KEY `hr_trainings_type_status_index` (`type`,`status`),
  KEY `hr_trainings_category_level_index` (`category`,`level`),
  KEY `hr_trainings_start_date_end_date_index` (`start_date`,`end_date`),
  KEY `hr_trainings_status_current_participants_index` (`status`,`current_participants`),
  KEY `hr_trainings_duration_hours_index` (`duration_hours`),
  KEY `hr_trainings_department_id_foreign` (`department_id`),
  KEY `hr_trainings_instructor_id_foreign` (`instructor_id`),
  CONSTRAINT `hr_trainings_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `hr_departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_trainings_instructor_id_foreign` FOREIGN KEY (`instructor_id`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hr_work_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_work_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('fixed','flexible','rotating','shift') NOT NULL DEFAULT 'fixed',
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `total_hours` int(11) NOT NULL,
  `break_times` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`break_times`)),
  `working_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`working_days`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_work_schedules_created_by_foreign` (`created_by`),
  KEY `hr_work_schedules_type_is_active_index` (`type`,`is_active`),
  KEY `hr_work_schedules_total_hours_index` (`total_hours`),
  CONSTRAINT `hr_work_schedules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `hr_employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `legal_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `legal_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_associates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_associates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `associate_name` varchar(255) NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `li_associates_associate_name_unique` (`associate_name`) USING HASH,
  KEY `li_associates_country_id_index` (`country_id`),
  KEY `li_associates_added_by_index` (`added_by`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_case_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_case_audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `action` varchar(255) NOT NULL,
  `field_name` varchar(255) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `changes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`changes`)),
  `ip_address` varchar(255) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_case_audit_logs_case_id_created_at_index` (`case_id`,`created_at`),
  KEY `li_case_audit_logs_action_created_at_index` (`action`,`created_at`),
  KEY `li_case_audit_logs_user_id_index` (`user_id`),
  KEY `li_case_audit_logs_case_id_index` (`case_id`),
  CONSTRAINT `li_case_audit_logs_case_id_foreign` FOREIGN KEY (`case_id`) REFERENCES `li_cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_case_audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_case_note`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_case_note` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint(20) unsigned DEFAULT NULL,
  `attorney_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `note` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_case_note_case_id_index` (`case_id`),
  KEY `li_case_note_attorney_id_index` (`attorney_id`),
  KEY `li_case_note_added_by_index` (`added_by`),
  KEY `li_case_note_deleted_by_foreign` (`deleted_by`),
  CONSTRAINT `li_case_note_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_case_note_attorney_id_foreign` FOREIGN KEY (`attorney_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_case_note_case_id_foreign` FOREIGN KEY (`case_id`) REFERENCES `li_cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_case_note_deleted_by_foreign` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_cases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_cases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `aiptref` varchar(255) DEFAULT NULL,
  `department` int(11) DEFAULT NULL,
  `case_number` varchar(255) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `attorney_id` bigint(20) unsigned DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `case_type` varchar(255) DEFAULT NULL,
  `status` enum('Open','Closed','Pending','Appeal') NOT NULL DEFAULT 'Open',
  `filing_date` date DEFAULT NULL,
  `closing_date` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `next_procedure_date` datetime NOT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `img_path` varchar(255) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `transrelated` tinyint(4) NOT NULL DEFAULT 0 COMMENT '0: No trademark, 1: Our office, 2: Opponent',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_cases_client_id_index` (`client_id`),
  KEY `li_cases_attorney_id_index` (`attorney_id`),
  KEY `li_cases_country_id_index` (`country_id`),
  KEY `li_cases_methode_id_index` (`methode_id`),
  KEY `li_cases_added_by_index` (`added_by`),
  KEY `li_cases_procedure_id_index` (`procedure_id`),
  CONSTRAINT `li_cases_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_cases_attorney_id_foreign` FOREIGN KEY (`attorney_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_cases_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `li_clients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_cases_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `li_countries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_cases_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `li_methodes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_cases_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `li_procedures` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_cases_ids`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_cases_ids` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint(20) unsigned DEFAULT NULL,
  `id_tkt` bigint(20) DEFAULT NULL,
  `type` bigint(20) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_cases_ids_case_id_index` (`case_id`),
  KEY `li_cases_ids_added_by_index` (`added_by`),
  CONSTRAINT `li_cases_ids_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_cases_ids_case_id_foreign` FOREIGN KEY (`case_id`) REFERENCES `li_cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_client_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_client_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type_client_name` varchar(255) NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_client_types_added_by_index` (`added_by`),
  CONSTRAINT `li_client_types_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `type_clients_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `li_clients_email_unique` (`email`),
  KEY `li_clients_country_id_index` (`country_id`),
  KEY `li_clients_type_clients_id_index` (`type_clients_id`),
  KEY `li_clients_added_by_index` (`added_by`),
  CONSTRAINT `li_clients_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_clients_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `li_countries` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_clients_type_clients_id_foreign` FOREIGN KEY (`type_clients_id`) REFERENCES `li_client_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_countries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_court_hearings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_court_hearings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint(20) unsigned DEFAULT NULL,
  `hearing_date` datetime NOT NULL,
  `court_name` varchar(255) DEFAULT NULL,
  `judge_name` varchar(255) DEFAULT NULL,
  `status` enum('Scheduled','Completed','Rescheduled','Cancelled') NOT NULL DEFAULT 'Scheduled',
  `notes` text DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `completed_by` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_court_hearings_case_id_index` (`case_id`),
  KEY `li_court_hearings_added_by_index` (`added_by`),
  KEY `li_court_hearings_completed_by_foreign` (`completed_by`),
  CONSTRAINT `li_court_hearings_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_court_hearings_case_id_foreign` FOREIGN KEY (`case_id`) REFERENCES `li_cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_court_hearings_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attorney_id` bigint(20) unsigned DEFAULT NULL,
  `case_id` bigint(20) unsigned DEFAULT NULL,
  `document_name` varchar(255) NOT NULL,
  `document_type` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_documents_attorney_id_index` (`attorney_id`),
  KEY `li_documents_case_id_index` (`case_id`),
  KEY `li_documents_added_by_index` (`added_by`),
  KEY `li_documents_deleted_by_foreign` (`deleted_by`),
  CONSTRAINT `li_documents_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_documents_attorney_id_foreign` FOREIGN KEY (`attorney_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_documents_case_id_foreign` FOREIGN KEY (`case_id`) REFERENCES `li_cases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_documents_deleted_by_foreign` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_methodes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_methodes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `_methode_name` varchar(255) NOT NULL,
  `color` varchar(255) NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_methodes_added_by_index` (`added_by`),
  CONSTRAINT `li_methodes_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_opponent_trademark_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_opponent_trademark_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `opponent_trademark_id` bigint(20) unsigned NOT NULL,
  `type` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_opponent_trademark_histories_opponent_trademark_id_index` (`opponent_trademark_id`),
  KEY `li_opponent_trademark_histories_added_by_index` (`added_by`),
  CONSTRAINT `li_opponent_trademark_histories_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `li_opponent_trademark_histories_opponent_trademark_id_foreign` FOREIGN KEY (`opponent_trademark_id`) REFERENCES `li_opponent_trademarks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_opponent_trademarks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_opponent_trademarks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) DEFAULT NULL,
  `opponent_name` varchar(255) NOT NULL,
  `opponent_representative` varchar(255) DEFAULT NULL,
  `case_id` bigint(20) unsigned DEFAULT NULL,
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `class` varchar(255) DEFAULT NULL,
  `filing_no` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `next_hearing_date` date DEFAULT NULL,
  `renewal_date` date DEFAULT NULL,
  `status_note` varchar(255) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `folder_path` varchar(255) DEFAULT NULL,
  `document_link` varchar(255) DEFAULT NULL,
  `related_trademark_id` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `client_comments` text DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_opponent_trademarks_case_id_foreign` (`case_id`),
  KEY `li_opponent_trademarks_client_id_foreign` (`client_id`),
  CONSTRAINT `li_opponent_trademarks_case_id_foreign` FOREIGN KEY (`case_id`) REFERENCES `li_cases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `li_opponent_trademarks_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `li_clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_procedures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_procedures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `procedure_name` varchar(255) NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_procedures_added_by_index` (`added_by`),
  CONSTRAINT `li_procedures_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_request_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_request_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned NOT NULL,
  `linked_request_id` bigint(20) unsigned NOT NULL,
  `notes` text DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_request_links_request_id_index` (`request_id`),
  KEY `li_request_links_linked_request_id_index` (`linked_request_id`),
  KEY `li_request_links_added_by_index` (`added_by`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_request_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_request_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned NOT NULL,
  `sender_type` enum('client','staff') NOT NULL,
  `sender_id` bigint(20) unsigned DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_request_messages_request_id_index` (`request_id`),
  KEY `li_request_messages_sender_id_index` (`sender_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL,
  `answred` tinyint(1) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `response` text NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `handeled_by` bigint(20) unsigned DEFAULT NULL,
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_requests_related_tkt_foreign` (`related_TKT`),
  KEY `li_requests_added_by_index` (`added_by`),
  KEY `li_requests_handeled_by_index` (`handeled_by`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `li_requirments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `li_requirments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `Requirements` longtext NOT NULL,
  `approval_status` enum('pending','approved','disapproved') NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `disapproval_reason` text DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `li_requirments_country_id_index` (`country_id`),
  KEY `li_requirments_procedure_id_index` (`procedure_id`),
  KEY `li_requirments_added_by_index` (`added_by`),
  KEY `li_requirments_approved_by_foreign` (`approved_by`),
  CONSTRAINT `li_requirments_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `li_requirments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `li_requirments_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `li_countries` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `li_requirments_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `li_procedures` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `meetings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `meetings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `from` varchar(255) NOT NULL,
  `to` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `discription` varchar(255) NOT NULL,
  `invited` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`invited`)),
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `meetings_added_by_index` (`added_by`),
  CONSTRAINT `meetings_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` bigint(20) NOT NULL,
  `message` text NOT NULL,
  `date` date NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `status` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_department_id_index` (`department_id`),
  CONSTRAINT `messages_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `methodes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `methodes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `_methode_name` varchar(255) NOT NULL,
  `color` varchar(255) NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `methodes_department_id_index` (`department_id`),
  KEY `methodes_added_by_index` (`added_by`),
  CONSTRAINT `methodes_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `methodes_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nice_classifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nice_classifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint(20) unsigned DEFAULT NULL COMMENT 'NULL = International/Default',
  `class_number` int(11) NOT NULL COMMENT 'Nice Class 1-45',
  `language` varchar(10) NOT NULL DEFAULT 'en' COMMENT 'en, ar, etc.',
  `title` varchar(255) NOT NULL COMMENT 'Class title',
  `description` text NOT NULL COMMENT 'Class description',
  `examples` longtext DEFAULT NULL COMMENT 'Comma-separated product examples',
  `icon` varchar(50) NOT NULL DEFAULT 'fa-cube' COMMENT 'FontAwesome icon',
  `color` varchar(20) NOT NULL DEFAULT '#007bff' COMMENT 'Display color',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL COMMENT 'Country-specific notes',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_country_class_lang` (`country_id`,`class_number`,`language`),
  KEY `idx_country_class_lang` (`country_id`,`class_number`,`language`),
  KEY `nice_classifications_class_number_index` (`class_number`),
  KEY `nice_classifications_country_id_index` (`country_id`),
  CONSTRAINT `nice_classifications_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `official_fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `official_fees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fee_type_id` bigint(20) unsigned NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `jurisdiction` varchar(255) DEFAULT NULL COMMENT 'State/Province if applicable',
  `official_body` varchar(255) DEFAULT NULL COMMENT 'Name of the official organization',
  `base_amount` decimal(14,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'SAR',
  `exchange_rate` decimal(16,8) NOT NULL DEFAULT 1.00000000,
  `amount_in_sar` decimal(14,2) GENERATED ALWAYS AS (`base_amount` * `exchange_rate`) STORED,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('draft','active','archived','superseded') NOT NULL DEFAULT 'draft',
  `superseded_by` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `conditions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Special conditions or discounts' CHECK (json_valid(`conditions`)),
  `reference_number` varchar(255) DEFAULT NULL COMMENT 'Official reference or gazette number',
  `source_url` varchar(255) DEFAULT NULL COMMENT 'Link to official source',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `official_fees_superseded_by_foreign` (`superseded_by`),
  KEY `official_fees_approved_by_foreign` (`approved_by`),
  KEY `official_fees_created_by_foreign` (`created_by`),
  KEY `official_fees_updated_by_foreign` (`updated_by`),
  KEY `official_fees_fee_type_id_status_effective_from_index` (`fee_type_id`,`status`,`effective_from`),
  KEY `official_fees_country_id_status_index` (`country_id`,`status`),
  KEY `official_fees_effective_from_effective_to_index` (`effective_from`,`effective_to`),
  KEY `official_fees_currency_index` (`currency`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `other_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `other_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `discription` text NOT NULL,
  `resone` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `solved_by` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `related_TKT_trademark` bigint(20) unsigned DEFAULT NULL,
  `related_TKT_patent` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `other_tickets_solved_by_index` (`solved_by`),
  KEY `other_tickets_assigned_to_index` (`assigned_to`),
  KEY `other_tickets_added_by_index` (`added_by`),
  KEY `other_tickets_related_tkt_trademark_index` (`related_TKT_trademark`),
  KEY `other_tickets_related_tkt_patent_index` (`related_TKT_patent`),
  CONSTRAINT `other_tickets_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `other_tickets_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `other_tickets_related_tkt_patent_foreign` FOREIGN KEY (`related_TKT_patent`) REFERENCES `patent_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `other_tickets_related_tkt_trademark_foreign` FOREIGN KEY (`related_TKT_trademark`) REFERENCES `patent_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `other_tickets_solved_by_foreign` FOREIGN KEY (`solved_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `patent_ticket_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patent_ticket_details` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `patent_tickets_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(255) NOT NULL,
  `detail` varchar(255) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `patent_ticket_details_patent_tickets_id_index` (`patent_tickets_id`),
  KEY `patent_ticket_details_added_by_index` (`added_by`),
  KEY `patent_ticket_details_related_tkt_index` (`related_TKT`),
  CONSTRAINT `patent_ticket_details_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `patent_ticket_details_patent_tickets_id_foreign` FOREIGN KEY (`patent_tickets_id`) REFERENCES `patent_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `patent_ticket_details_related_tkt_foreign` FOREIGN KEY (`related_TKT`) REFERENCES `patent_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `patent_ticket_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patent_ticket_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `comment` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `patent_ticket_histories_added_by_index` (`added_by`),
  KEY `patent_ticket_histories_related_tkt_index` (`related_TKT`),
  CONSTRAINT `patent_ticket_histories_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `patent_ticket_histories_related_tkt_foreign` FOREIGN KEY (`related_TKT`) REFERENCES `patent_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `patent_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patent_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `class_id` bigint(20) unsigned DEFAULT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `aiptref` varchar(255) NOT NULL,
  `clientref` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `pct_date` date DEFAULT NULL,
  `pct_no` varchar(255) DEFAULT NULL,
  `regular_date` date DEFAULT NULL,
  `regular_no` varchar(255) DEFAULT NULL,
  `filingno` varchar(255) DEFAULT NULL,
  `filingdate` varchar(255) DEFAULT NULL,
  `requesteddate` date DEFAULT NULL,
  `annuity` varchar(255) NOT NULL,
  `annual_office_fee` varchar(255) NOT NULL,
  `annual_deadline` date DEFAULT NULL,
  `deadline_Status` varchar(255) NOT NULL,
  `deadline_date` date NOT NULL,
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `patent_tickets_client_id_index` (`client_id`),
  KEY `patent_tickets_added_by_index` (`added_by`),
  KEY `patent_tickets_associate_id_index` (`associate_id`),
  KEY `patent_tickets_methode_id_index` (`methode_id`),
  KEY `patent_tickets_assigned_to_index` (`assigned_to`),
  KEY `patent_tickets_class_id_index` (`class_id`),
  KEY `patent_tickets_procedure_id_index` (`procedure_id`),
  KEY `patent_tickets_country_id_index` (`country_id`),
  KEY `patent_tickets_related_tkt_index` (`related_TKT`),
  CONSTRAINT `patent_tickets_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patent_tickets_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patent_tickets_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `associates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patent_tickets_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `trademark_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patent_tickets_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patent_tickets_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patent_tickets_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `methodes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patent_tickets_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `procedures` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patent_tickets_related_tkt_foreign` FOREIGN KEY (`related_TKT`) REFERENCES `patent_tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_action_subject_matter`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_action_subject_matter` (
  `action_id` bigint(20) unsigned NOT NULL,
  `subject_matter_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`action_id`,`subject_matter_id`),
  KEY `poa_action_subject_matter_subject_matter_id_foreign` (`subject_matter_id`),
  CONSTRAINT `poa_action_subject_matter_action_id_foreign` FOREIGN KEY (`action_id`) REFERENCES `poa_actions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poa_action_subject_matter_subject_matter_id_foreign` FOREIGN KEY (`subject_matter_id`) REFERENCES `poa_subject_matters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(80) NOT NULL,
  `label_en` varchar(255) NOT NULL,
  `label_ar` varchar(255) DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `poa_actions_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_agents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_agents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` int(11) NOT NULL,
  `name_en` varchar(255) NOT NULL,
  `name_ar` varchar(255) DEFAULT NULL,
  `company_type_en` varchar(255) DEFAULT NULL,
  `company_type_ar` varchar(255) DEFAULT NULL,
  `address_en` text NOT NULL,
  `address_ar` text DEFAULT NULL,
  `civil_record_no` varchar(255) DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `poa_agents_country_id_foreign` (`country_id`),
  KEY `poa_agents_is_active_index` (`is_active`),
  CONSTRAINT `poa_agents_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_clauses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_clauses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clause_key` varchar(80) NOT NULL,
  `type_id` bigint(20) unsigned DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `content_en` longtext NOT NULL,
  `content_ar` longtext DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `poa_clauses_type_id_foreign` (`type_id`),
  KEY `poa_clauses_country_id_foreign` (`country_id`),
  KEY `poa_clauses_clause_key_type_id_country_id_index` (`clause_key`,`type_id`,`country_id`),
  CONSTRAINT `poa_clauses_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `poa_clauses_type_id_foreign` FOREIGN KEY (`type_id`) REFERENCES `poa_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_document_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_document_actions` (
  `document_id` bigint(20) unsigned NOT NULL,
  `action_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`document_id`,`action_id`),
  KEY `poa_document_actions_action_id_foreign` (`action_id`),
  CONSTRAINT `poa_document_actions_action_id_foreign` FOREIGN KEY (`action_id`) REFERENCES `poa_actions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poa_document_actions_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `poa_documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_document_agents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_document_agents` (
  `document_id` bigint(20) unsigned NOT NULL,
  `agent_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`document_id`,`agent_id`),
  KEY `poa_document_agents_agent_id_foreign` (`agent_id`),
  CONSTRAINT `poa_document_agents_agent_id_foreign` FOREIGN KEY (`agent_id`) REFERENCES `poa_agents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poa_document_agents_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `poa_documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_document_countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_document_countries` (
  `document_id` bigint(20) unsigned NOT NULL,
  `country_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`document_id`,`country_id`),
  KEY `poa_document_countries_country_id_foreign` (`country_id`),
  CONSTRAINT `poa_document_countries_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poa_document_countries_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `poa_documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_document_legal_powers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_document_legal_powers` (
  `document_id` bigint(20) unsigned NOT NULL,
  `legal_power_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`document_id`,`legal_power_id`),
  KEY `poa_document_legal_powers_legal_power_id_foreign` (`legal_power_id`),
  CONSTRAINT `poa_document_legal_powers_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `poa_documents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poa_document_legal_powers_legal_power_id_foreign` FOREIGN KEY (`legal_power_id`) REFERENCES `poa_legal_powers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_document_subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_document_subjects` (
  `document_id` bigint(20) unsigned NOT NULL,
  `subject_matter_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`document_id`,`subject_matter_id`),
  KEY `poa_document_subjects_subject_matter_id_foreign` (`subject_matter_id`),
  CONSTRAINT `poa_document_subjects_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `poa_documents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poa_document_subjects_subject_matter_id_foreign` FOREIGN KEY (`subject_matter_id`) REFERENCES `poa_subject_matters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) NOT NULL,
  `type_id` bigint(20) unsigned NOT NULL,
  `template_id` bigint(20) unsigned DEFAULT NULL,
  `applicant_name` varchar(255) NOT NULL,
  `applicant_name_ar` varchar(255) DEFAULT NULL,
  `applicant_address` text NOT NULL,
  `applicant_address_ar` varchar(255) NOT NULL,
  `jointly_or_separately` enum('jointly','separately') DEFAULT NULL,
  `duration_type_id` bigint(20) unsigned NOT NULL,
  `duration_years` smallint(5) unsigned DEFAULT NULL,
  `rendered_content_en` longtext DEFAULT NULL,
  `rendered_content_ar` longtext DEFAULT NULL,
  `rendered_html_snapshot` longtext DEFAULT NULL,
  `status` enum('draft','generated','signed','cancelled') NOT NULL DEFAULT 'draft',
  `source_module` varchar(50) DEFAULT NULL,
  `linkable_type` varchar(255) DEFAULT NULL,
  `rendered_payload` text NOT NULL,
  `linkable_id` bigint(20) unsigned DEFAULT NULL,
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `applicant_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `signed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `poa_documents_reference_unique` (`reference`),
  KEY `poa_documents_linkable_type_linkable_id_index` (`linkable_type`,`linkable_id`),
  KEY `poa_documents_type_id_foreign` (`type_id`),
  KEY `poa_documents_template_id_foreign` (`template_id`),
  KEY `poa_documents_duration_type_id_foreign` (`duration_type_id`),
  KEY `poa_documents_created_by_foreign` (`created_by`),
  KEY `poa_documents_status_index` (`status`),
  KEY `poa_documents_created_at_index` (`created_at`),
  CONSTRAINT `poa_documents_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `poa_documents_duration_type_id_foreign` FOREIGN KEY (`duration_type_id`) REFERENCES `poa_duration_types` (`id`),
  CONSTRAINT `poa_documents_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `poa_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `poa_documents_type_id_foreign` FOREIGN KEY (`type_id`) REFERENCES `poa_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_duration_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_duration_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `label_en` varchar(255) NOT NULL,
  `label_ar` varchar(255) DEFAULT NULL,
  `text_en` text NOT NULL,
  `text_ar` text DEFAULT NULL,
  `requires_years` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `poa_duration_types_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_legal_powers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_legal_powers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(80) NOT NULL,
  `label_en` varchar(1000) NOT NULL,
  `label_ar` varchar(1000) DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `poa_legal_powers_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_signatures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_signatures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `poa_template_id` bigint(20) unsigned NOT NULL,
  `poa_document_id` bigint(20) unsigned DEFAULT NULL,
  `document_reference` varchar(255) NOT NULL,
  `variables_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`variables_data`)),
  `signature_data` longtext NOT NULL,
  `signer_name` varchar(255) NOT NULL,
  `signer_email` varchar(255) DEFAULT NULL,
  `signer_ip` varchar(255) NOT NULL,
  `signer_user_agent` varchar(255) DEFAULT NULL,
  `signed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `signed_by` bigint(20) unsigned DEFAULT NULL,
  `signature_notes` text DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verification_code` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `poa_signatures_document_reference_unique` (`document_reference`),
  KEY `poa_signatures_signed_by_foreign` (`signed_by`),
  KEY `poa_signatures_document_reference_index` (`document_reference`(250)),
  KEY `poa_signatures_signed_at_index` (`signed_at`),
  KEY `poa_signatures_poa_template_id_index` (`poa_template_id`),
  KEY `poa_signatures_poa_document_id_foreign` (`poa_document_id`),
  CONSTRAINT `poa_signatures_poa_document_id_foreign` FOREIGN KEY (`poa_document_id`) REFERENCES `poa_documents` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_subject_matters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_subject_matters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(80) NOT NULL,
  `label_en` varchar(255) NOT NULL,
  `label_ar` varchar(255) DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `poa_subject_matters_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_template_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_template_actions` (
  `template_id` bigint(20) unsigned NOT NULL,
  `action_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`template_id`,`action_id`),
  KEY `poa_template_actions_action_id_foreign` (`action_id`),
  CONSTRAINT `poa_template_actions_action_id_foreign` FOREIGN KEY (`action_id`) REFERENCES `poa_actions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poa_template_actions_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `poa_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_template_clauses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_template_clauses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `template_id` bigint(20) unsigned NOT NULL,
  `clause_id` bigint(20) unsigned NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `poa_template_clauses_template_id_clause_id_unique` (`template_id`,`clause_id`),
  KEY `poa_template_clauses_clause_id_foreign` (`clause_id`),
  CONSTRAINT `poa_template_clauses_clause_id_foreign` FOREIGN KEY (`clause_id`) REFERENCES `poa_clauses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poa_template_clauses_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `poa_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_template_subject_matters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_template_subject_matters` (
  `template_id` bigint(20) unsigned NOT NULL,
  `subject_matter_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`template_id`,`subject_matter_id`),
  KEY `poa_template_subject_matters_subject_matter_id_foreign` (`subject_matter_id`),
  CONSTRAINT `poa_template_subject_matters_subject_matter_id_foreign` FOREIGN KEY (`subject_matter_id`) REFERENCES `poa_subject_matters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poa_template_subject_matters_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `poa_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `template_name` varchar(255) NOT NULL,
  `type_id` bigint(20) unsigned DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `layout` varchar(50) NOT NULL DEFAULT 'single_column',
  `header_en` varchar(255) DEFAULT NULL,
  `header_ar` varchar(255) DEFAULT NULL,
  `css_styles` text DEFAULT NULL,
  `template_content` longtext NOT NULL,
  `available_variables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`available_variables`)),
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `requires_signature` tinyint(1) NOT NULL DEFAULT 0,
  `signature_field_label` varchar(255) DEFAULT NULL,
  `signature_instructions` text DEFAULT NULL,
  `added_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `poa_templates_added_by_foreign` (`added_by`),
  KEY `poa_templates_country_id_index` (`country_id`),
  KEY `poa_templates_is_active_index` (`is_active`),
  KEY `poa_templates_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `poa_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poa_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name_en` varchar(255) NOT NULL,
  `name_ar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `poa_types_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `portal_activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portal_activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `portal_client_id` bigint(20) unsigned NOT NULL,
  `action` varchar(255) NOT NULL COMMENT 'login, logout, view_trademark, download_document, etc.',
  `description` text DEFAULT NULL,
  `related_type` enum('trademark','patent','litigation_case','request','note','profile','general') DEFAULT NULL,
  `related_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(255) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Additional context data' CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `portal_activity_logs_portal_client_id_index` (`portal_client_id`),
  KEY `portal_activity_logs_action_index` (`action`),
  KEY `portal_activity_logs_created_at_index` (`created_at`),
  KEY `portal_activity_logs_related_type_related_id_index` (`related_type`,`related_id`),
  CONSTRAINT `portal_activity_logs_portal_client_id_foreign` FOREIGN KEY (`portal_client_id`) REFERENCES `portal_clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `portal_client_access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portal_client_access` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `portal_client_id` bigint(20) unsigned NOT NULL,
  `department` enum('trademark','patent','litigation','accounting') NOT NULL COMMENT 'Which department this access is for',
  `department_client_id` bigint(20) unsigned NOT NULL COMMENT 'ID in the department-specific client table',
  `has_access` tinyint(1) NOT NULL DEFAULT 1,
  `access_notes` text DEFAULT NULL,
  `access_granted_at` timestamp NULL DEFAULT NULL,
  `access_revoked_at` timestamp NULL DEFAULT NULL,
  `granted_by` bigint(20) unsigned DEFAULT NULL COMMENT 'User who granted access',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_client_department_access` (`portal_client_id`,`department`,`department_client_id`),
  KEY `portal_client_access_granted_by_foreign` (`granted_by`),
  KEY `portal_client_access_portal_client_id_index` (`portal_client_id`),
  KEY `portal_client_access_department_index` (`department`),
  KEY `portal_client_access_has_access_index` (`has_access`),
  CONSTRAINT `portal_client_access_granted_by_foreign` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `portal_client_access_portal_client_id_foreign` FOREIGN KEY (`portal_client_id`) REFERENCES `portal_clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `portal_client_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portal_client_notes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `portal_client_id` bigint(20) unsigned NOT NULL,
  `related_type` enum('trademark','patent','litigation_case','request','general') NOT NULL COMMENT 'Type of item this note is attached to',
  `related_id` bigint(20) unsigned DEFAULT NULL COMMENT 'ID of the related item (nullable for general notes)',
  `note` text NOT NULL,
  `visibility` enum('client','staff','both') NOT NULL DEFAULT 'both' COMMENT 'Who can see this note',
  `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_by_type` enum('client','staff') NOT NULL DEFAULT 'client',
  `created_by` bigint(20) unsigned DEFAULT NULL COMMENT 'ID of user (staff) or portal_client who created',
  `resolved_by` bigint(20) unsigned DEFAULT NULL COMMENT 'Staff user who resolved',
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'File attachments' CHECK (json_valid(`attachments`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `portal_client_notes_resolved_by_foreign` (`resolved_by`),
  KEY `portal_client_notes_portal_client_id_index` (`portal_client_id`),
  KEY `portal_client_notes_related_type_related_id_index` (`related_type`,`related_id`),
  KEY `portal_client_notes_is_resolved_index` (`is_resolved`),
  KEY `portal_client_notes_created_at_index` (`created_at`),
  CONSTRAINT `portal_client_notes_portal_client_id_foreign` FOREIGN KEY (`portal_client_id`) REFERENCES `portal_clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `portal_client_notes_resolved_by_foreign` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `portal_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portal_clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `whatsapp_number` varchar(255) DEFAULT NULL,
  `whatsapp_url` varchar(255) DEFAULT NULL COMMENT 'Custom WhatsApp chat link',
  `whatsapp_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `company_name` varchar(255) DEFAULT NULL,
  `company_logo` varchar(255) DEFAULT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `language` varchar(255) NOT NULL DEFAULT 'en',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `email_verification_token` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `portal_clients_username_unique` (`username`),
  UNIQUE KEY `portal_clients_email_unique` (`email`),
  KEY `portal_clients_email_index` (`email`),
  KEY `portal_clients_username_index` (`username`),
  KEY `portal_clients_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `priorities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `priorities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(255) NOT NULL DEFAULT 'secondary',
  `response_time_hours` int(11) NOT NULL DEFAULT 24,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `priorities_is_active_sort_order_index` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `procedures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `procedures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `procedure_name` varchar(255) NOT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `procedures_methode_id_index` (`methode_id`),
  KEY `procedures_added_by_index` (`added_by`),
  CONSTRAINT `procedures_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `procedures_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `methodes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `product_search_selections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_search_selections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `search_term` varchar(500) NOT NULL,
  `search_language` enum('en','ar') NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `class` int(11) DEFAULT NULL,
  `selected_product_id` bigint(20) unsigned DEFAULT NULL,
  `match_type` enum('exact','like','synonym','none') NOT NULL,
  `confidence_score` decimal(5,2) DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `session_id` varchar(100) DEFAULT NULL,
  `import_batch_id` varchar(100) DEFAULT NULL,
  `excel_row_number` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_search_selections_search_term_index` (`search_term`),
  KEY `product_search_selections_user_id_index` (`user_id`),
  KEY `product_search_selections_import_batch_id_index` (`import_batch_id`),
  KEY `product_search_selections_selected_product_id_index` (`selected_product_id`),
  KEY `product_search_selections_created_at_index` (`created_at`),
  KEY `product_search_selections_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `product_search_selections_country_id_foreign` (`country_id`),
  CONSTRAINT `product_search_selections_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `product_search_selections_selected_product_id_foreign` FOREIGN KEY (`selected_product_id`) REFERENCES `products_recognisers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_search_selections_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `products_recognisers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products_recognisers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `class` bigint(20) DEFAULT NULL,
  `en_name` text DEFAULT NULL,
  `ar_name` text DEFAULT NULL,
  `product_number` bigint(20) DEFAULT NULL,
  `product_number_local` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `products_recognisers_country_id_index` (`country_id`),
  FULLTEXT KEY `index_name` (`en_name`),
  FULLTEXT KEY `en_name` (`en_name`),
  FULLTEXT KEY `ar_name` (`ar_name`),
  FULLTEXT KEY `en_name_2` (`en_name`,`ar_name`),
  CONSTRAINT `products_recognisers_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_annual_fee_client_communications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_annual_fee_client_communications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deadline_id` bigint(20) unsigned NOT NULL,
  `patent_id` bigint(20) unsigned NOT NULL,
  `communication_type` enum('confirmation_request','reminder','payment_notice','overdue_notice','grace_period_notice','final_notice','payment_confirmation','renewal_complete','decline_acknowledgment') NOT NULL,
  `sent_to_email` varchar(255) DEFAULT NULL,
  `sent_to_name` varchar(255) DEFAULT NULL,
  `cc_emails` varchar(500) DEFAULT NULL,
  `subject` varchar(500) NOT NULL,
  `body` longtext NOT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
  `status` enum('pending','sent','delivered','opened','responded','failed') NOT NULL DEFAULT 'pending',
  `sent_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `opened_at` datetime DEFAULT NULL,
  `responded_at` datetime DEFAULT NULL,
  `response_content` text DEFAULT NULL,
  `response_by` varchar(255) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `sent_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_afcc_deadline_type` (`deadline_id`,`communication_type`),
  KEY `idx_afcc_patent_created` (`patent_id`,`created_at`),
  KEY `idx_afcc_status_sent` (`status`,`sent_at`),
  KEY `pt_annual_fee_client_communications_sent_by_foreign` (`sent_by`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_annual_fee_country_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_annual_fee_country_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint(20) unsigned NOT NULL,
  `patent_type` enum('patent','utility_model','design') NOT NULL DEFAULT 'patent',
  `year_number` int(11) NOT NULL COMMENT 'Annuity year (1, 2, 3... 20)',
  `official_fee` decimal(15,2) NOT NULL COMMENT 'Official government fee',
  `fee_currency` varchar(3) NOT NULL DEFAULT 'USD',
  `due_date_basis` enum('filing_date','grant_date','priority_date') NOT NULL DEFAULT 'filing_date',
  `due_month_offset` int(11) NOT NULL DEFAULT 12 COMMENT 'Months from basis date',
  `due_day` int(11) DEFAULT NULL COMMENT 'Specific day of month if required',
  `grace_period_days` int(11) NOT NULL DEFAULT 0,
  `grace_period_surcharge_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `grace_period_surcharge_fixed` decimal(15,2) NOT NULL DEFAULT 0.00,
  `late_payment_days` int(11) NOT NULL DEFAULT 0,
  `late_payment_surcharge_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `late_payment_surcharge_fixed` decimal(15,2) NOT NULL DEFAULT 0.00,
  `small_entity_discount` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Percentage discount',
  `micro_entity_discount` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Percentage discount',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `effective_from` date DEFAULT NULL,
  `effective_until` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_country_type_year` (`country_id`,`patent_type`,`year_number`,`effective_from`),
  KEY `pt_annual_fee_country_rules_country_id_is_active_index` (`country_id`,`is_active`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_annual_fee_deadlines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_annual_fee_deadlines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `patent_id` bigint(20) unsigned NOT NULL,
  `country_id` bigint(20) unsigned NOT NULL,
  `fee_year` int(11) NOT NULL,
  `grace_period_end` date DEFAULT NULL,
  `due_date` date NOT NULL,
  `fee_amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `paid_date` date DEFAULT NULL,
  `paid_amount` decimal(10,2) DEFAULT NULL,
  `late_fees` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount_due` decimal(10,2) NOT NULL,
  `invoice_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `client_confirmation_status` varchar(255) NOT NULL DEFAULT 'pending',
  `client_confirmation_date` timestamp NULL DEFAULT NULL,
  `client_confirmation_notes` text DEFAULT NULL,
  `reminder_sent_count` int(11) NOT NULL DEFAULT 0,
  `last_reminder_sent` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `official_fee` varchar(255) DEFAULT NULL,
  `agent_fee` varchar(255) DEFAULT NULL,
  `service_fee` varchar(255) DEFAULT NULL,
  `created_by` varchar(255) DEFAULT NULL,
  `filing_no` varchar(50) DEFAULT NULL,
  `filing_date` datetime DEFAULT NULL,
  `client_confirmation_sent_at` datetime DEFAULT NULL,
  `client_confirmation_responded_at` datetime DEFAULT NULL,
  `client_confirmation_by` varchar(255) DEFAULT NULL,
  `client_instructions` text DEFAULT NULL,
  `client_decline_reason` text DEFAULT NULL,
  `surcharge` decimal(15,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `discount_reason` varchar(255) DEFAULT NULL,
  `local_currency` varchar(3) NOT NULL DEFAULT 'USD',
  `local_amount` decimal(15,2) DEFAULT NULL,
  `exchange_rate_date` date DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `agent_reference` varchar(100) DEFAULT NULL,
  `agent_due_date` date DEFAULT NULL,
  `agent_paid_date` date DEFAULT NULL,
  `transaction_id` bigint(20) unsigned DEFAULT NULL,
  `billing_status` varchar(20) NOT NULL DEFAULT 'not_billed',
  `final_deadline` date DEFAULT NULL,
  `reinstatement_deadline` date DEFAULT NULL,
  `grant_date` date DEFAULT NULL,
  `grant_no` varchar(100) DEFAULT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'medium',
  `reminder_90_days` tinyint(1) NOT NULL DEFAULT 0,
  `reminder_60_days` tinyint(1) NOT NULL DEFAULT 0,
  `reminder_30_days` tinyint(1) NOT NULL DEFAULT 0,
  `reminder_14_days` tinyint(1) NOT NULL DEFAULT 0,
  `reminder_7_days` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `last_action` varchar(100) DEFAULT NULL,
  `last_action_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_client_confirmation` (`client_confirmation_status`,`due_date`),
  KEY `idx_billing_status` (`billing_status`,`due_date`),
  KEY `idx_priority_due` (`priority`,`due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_annual_fee_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_annual_fee_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deadline_id` bigint(20) unsigned NOT NULL,
  `action` varchar(100) NOT NULL,
  `field_changed` varchar(100) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `performed_by` bigint(20) unsigned NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_afh_deadline_created` (`deadline_id`,`created_at`),
  KEY `idx_afh_performer_created` (`performed_by`,`created_at`),
  KEY `idx_afh_action_created` (`action`,`created_at`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_annual_fee_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_annual_fee_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deadline_id` bigint(20) unsigned NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `currency` varchar(3) NOT NULL,
  `exchange_rate` decimal(8,4) NOT NULL DEFAULT 1.0000,
  `amount_usd` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `transaction_reference` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorded_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_applicants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_applicants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `name_en` varchar(255) DEFAULT NULL,
  `name_ar` varchar(255) DEFAULT NULL,
  `address_en` text DEFAULT NULL,
  `address_ar` text DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `type` enum('individual','company') DEFAULT NULL,
  `beneficiary_number` varchar(255) DEFAULT NULL,
  `registry_number` varchar(255) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_applicants_country_id_foreign` (`country_id`),
  KEY `pt_applicants_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_applicants_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_applicants_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `pt_countries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_applicants_fks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_applicants_fks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` bigint(20) unsigned NOT NULL,
  `table_type` varchar(255) NOT NULL,
  `pt_applicant_id` bigint(20) unsigned NOT NULL,
  `added_by` int(11) NOT NULL,
  `created_at` date NOT NULL DEFAULT current_timestamp(),
  `updated_at` date NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `pt_applicants_fks_pt_applicant_id_foreign` (`pt_applicant_id`),
  KEY `idx_applicants_fk_table` (`table_type`,`table_id`),
  CONSTRAINT `pt_applicants_fks_pt_applicant_id_foreign` FOREIGN KEY (`pt_applicant_id`) REFERENCES `pt_applicants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_application_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_application_changes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `application_type` varchar(255) NOT NULL DEFAULT 'pt_patent_tkts',
  `change_type` varchar(255) NOT NULL,
  `field_name` varchar(255) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `section` varchar(255) DEFAULT NULL,
  `severity` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `description` text DEFAULT NULL,
  `is_system_change` tinyint(1) NOT NULL DEFAULT 0,
  `ip_address` varchar(255) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_assigneds_fks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_assigneds_fks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` bigint(20) unsigned NOT NULL,
  `table_type` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_assigneds_fks_user_id_foreign` (`user_id`),
  KEY `pt_assigneds_fks_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_assigneds_fks_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_assigneds_fks_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_associates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_associates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `associate_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_associates_country_id_foreign` (`country_id`),
  KEY `pt_associates_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_associates_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_associates_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `pt_countries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_associates_fks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_associates_fks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `associate_id` bigint(20) unsigned NOT NULL,
  `table_id` bigint(20) unsigned NOT NULL,
  `table_type` varchar(255) NOT NULL DEFAULT 'pt_patent_tkts',
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_associates_fks_associate_id_foreign` (`associate_id`),
  KEY `pt_associates_fks_added_by_foreign` (`added_by`),
  KEY `idx_associates_fk_table` (`table_type`,`table_id`),
  CONSTRAINT `pt_associates_fks_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_associates_fks_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `pt_associates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `table_name` varchar(255) DEFAULT NULL,
  `record_id` bigint(20) unsigned DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_client_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_client_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type_client_name` varchar(255) NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_client_types_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_client_types_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `type_clients_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_clients_country_id_foreign` (`country_id`),
  KEY `pt_clients_type_clients_id_foreign` (`type_clients_id`),
  KEY `pt_clients_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_clients_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_clients_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `pt_countries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_clients_type_clients_id_foreign` FOREIGN KEY (`type_clients_id`) REFERENCES `pt_client_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_clients_fks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_clients_fks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` bigint(20) unsigned NOT NULL,
  `table_type` varchar(255) NOT NULL DEFAULT 'pt_patent_tkts',
  `pt_client_id` bigint(20) unsigned NOT NULL,
  `added_by` int(11) NOT NULL,
  `created_at` date NOT NULL DEFAULT current_timestamp(),
  `updated_at` date NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `pt_clients_fks_pt_client_id_foreign` (`pt_client_id`),
  KEY `idx_clients_fk_table` (`table_type`,`table_id`),
  CONSTRAINT `pt_clients_fks_pt_client_id_foreign` FOREIGN KEY (`pt_client_id`) REFERENCES `pt_clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_copyright_tkts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_copyright_tkts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `work_title` varchar(255) NOT NULL,
  `work_type` enum('software','literature','music') NOT NULL,
  `client_ref` varchar(255) DEFAULT NULL,
  `aipt_ref` varchar(255) DEFAULT NULL,
  `filing_no` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `registration_no` varchar(255) DEFAULT NULL,
  `registration_date` date DEFAULT NULL,
  `activity_status` enum('open','in_progress','closed') NOT NULL,
  `service_type_id` bigint(20) unsigned DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_copyright_tkts_service_type_id_foreign` (`service_type_id`),
  KEY `pt_copyright_tkts_associate_id_foreign` (`associate_id`),
  KEY `pt_copyright_tkts_procedure_id_foreign` (`procedure_id`),
  KEY `pt_copyright_tkts_methode_id_foreign` (`methode_id`),
  KEY `pt_copyright_tkts_assigned_to_foreign` (`assigned_to`),
  KEY `pt_copyright_tkts_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_copyright_tkts_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_copyright_tkts_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_copyright_tkts_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `pt_associates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_copyright_tkts_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `pt_methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_copyright_tkts_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `pt_procedures` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_copyright_tkts_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `pt_service_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_countries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `continent` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_country_deadlines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_country_deadlines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint(20) unsigned NOT NULL,
  `methode_id` bigint(20) unsigned NOT NULL,
  `deadline_value` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_country_deadlines_country_id_foreign` (`country_id`),
  KEY `pt_country_deadlines_methode_id_foreign` (`methode_id`),
  CONSTRAINT `pt_country_deadlines_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `pt_countries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_country_deadlines_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `pt_methodes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_country_details_tkts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_country_details_tkts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` bigint(20) unsigned NOT NULL,
  `table_type` varchar(255) NOT NULL,
  `route` enum('Validation','PCT','Regular','Local','Other') DEFAULT NULL,
  `application_status` enum('Active','Under filing','Closed','Transferred','Rejected','Inactive','Abandon','Inquiry','*****') DEFAULT NULL,
  `client_ref` varchar(255) NOT NULL,
  `pct_no` varchar(255) DEFAULT NULL,
  `pct_date` date DEFAULT NULL,
  `aipt_ref` varchar(255) NOT NULL,
  `filing_no` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `priority_no` varchar(255) DEFAULT NULL,
  `priority_date` date DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `verify` tinyint(1) NOT NULL DEFAULT 0,
  `verify_by` bigint(20) unsigned DEFAULT NULL,
  `verify_at` timestamp NULL DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `other_country` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `attachment` varchar(255) DEFAULT '{"poa":0,"doa":0,"correct_Translation":0,"priority_Document":0}',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `priority_extra` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `procedure_id` int(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_country_details_tkts_associate_id_foreign` (`associate_id`),
  KEY `pt_country_details_tkts_methode_id_foreign` (`methode_id`),
  KEY `pt_country_details_tkts_assigned_to_foreign` (`assigned_to`),
  KEY `pt_country_details_tkts_added_by_foreign` (`added_by`),
  KEY `pt_country_details_tkts_country_id_foreign` (`country_id`),
  KEY `idx_country_details_fk_table` (`table_type`,`table_id`),
  KEY `pt_country_details_tkts_verify_by_foreign` (`verify_by`),
  CONSTRAINT `pt_country_details_tkts_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_country_details_tkts_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_country_details_tkts_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `pt_associates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_country_details_tkts_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `pt_countries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_country_details_tkts_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `pt_methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_country_details_tkts_verify_by_foreign` FOREIGN KEY (`verify_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_country_fks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_country_fks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` bigint(20) unsigned NOT NULL,
  `table_type` varchar(255) NOT NULL,
  `country_id` bigint(20) unsigned NOT NULL,
  `added_by` int(11) DEFAULT NULL,
  `created_at` date NOT NULL DEFAULT current_timestamp(),
  `updated_at` date NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `pt_country_fks_country_id_foreign` (`country_id`),
  KEY `idx_country_fk_table` (`table_type`,`table_id`),
  CONSTRAINT `pt_country_fks_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `pt_countries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_design_tkts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_design_tkts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_type_id` bigint(20) unsigned DEFAULT NULL,
  `application_status` enum('Active','Under filing','Closed','Transferred','Rejected','Inactive','Abandon','Inquiry','*****') DEFAULT NULL,
  `client_ref` varchar(255) DEFAULT NULL,
  `aipt_ref` varchar(255) DEFAULT NULL,
  `design_title` varchar(255) NOT NULL,
  `filing_no` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `registration_no` varchar(255) DEFAULT NULL,
  `registration_date` date DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_design_tkts_service_type_id_foreign` (`service_type_id`),
  KEY `pt_design_tkts_associate_id_foreign` (`associate_id`),
  KEY `pt_design_tkts_procedure_id_foreign` (`procedure_id`),
  KEY `pt_design_tkts_methode_id_foreign` (`methode_id`),
  KEY `pt_design_tkts_assigned_to_foreign` (`assigned_to`),
  KEY `pt_design_tkts_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_design_tkts_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_design_tkts_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_design_tkts_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `pt_associates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_design_tkts_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `pt_methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_design_tkts_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `pt_procedures` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_design_tkts_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `pt_service_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_fee_installments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_fee_installments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deadline_id` bigint(20) unsigned NOT NULL,
  `installment_number` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `due_date` date NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `paid_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL,
  `comment` longtext DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `table_id` bigint(20) unsigned DEFAULT NULL,
  `table_type` varchar(255) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_histories_table` (`table_type`,`table_id`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` bigint(20) NOT NULL,
  `table_type` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `date` date NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `status` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_department_id_index` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_method_deadline_fks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_method_deadline_fks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `method_id` bigint(20) unsigned NOT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `table_type` varchar(255) NOT NULL,
  `table_id` bigint(20) unsigned NOT NULL,
  `date_type` varchar(255) NOT NULL,
  `date` date DEFAULT NULL,
  `deadline_add` date DEFAULT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  `done_by` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_method_deadline_fks_method_id_foreign` (`method_id`),
  KEY `pt_method_deadline_fks_country_id_foreign` (`country_id`),
  KEY `pt_method_deadline_fks_added_by_foreign` (`added_by`),
  KEY `pt_method_deadline_fks_done_by_foreign` (`done_by`),
  KEY `pt_method_deadline_fks_table_type_table_id_index` (`table_type`,`table_id`),
  KEY `idx_method_deadline_fk_table` (`table_type`,`table_id`),
  CONSTRAINT `pt_method_deadline_fks_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_method_deadline_fks_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `pt_countries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_method_deadline_fks_done_by_foreign` FOREIGN KEY (`done_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_method_deadline_fks_method_id_foreign` FOREIGN KEY (`method_id`) REFERENCES `pt_methodes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_methodes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_methodes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `methode_name` varchar(255) NOT NULL,
  `color` varchar(255) DEFAULT NULL,
  `has_deadline` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = has deadline',
  `table_type` varchar(255) NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_methodes_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_methodes_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_official_fee_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_official_fee_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint(20) unsigned NOT NULL,
  `applicant_type` enum('corporate','individual') NOT NULL DEFAULT 'corporate' COMMENT 'Type of applicant: corporate or individual',
  `fee_year` int(11) NOT NULL COMMENT 'Fee year (1-20)',
  `due_date_month` int(11) NOT NULL COMMENT 'Month (1-12) when the fee is due',
  `official_fee` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Official fee amount',
  `currency` varchar(3) NOT NULL DEFAULT 'USD' COMMENT 'Currency code',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active' COMMENT 'Rule status',
  `notes` text DEFAULT NULL COMMENT 'Additional notes',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_country_type_year` (`country_id`,`applicant_type`,`fee_year`),
  KEY `pt_official_fee_rules_created_by_foreign` (`created_by`),
  KEY `pt_official_fee_rules_updated_by_foreign` (`updated_by`),
  KEY `pt_official_fee_rules_country_id_applicant_type_fee_year_index` (`country_id`,`applicant_type`,`fee_year`),
  KEY `pt_official_fee_rules_status_index` (`status`),
  CONSTRAINT `pt_official_fee_rules_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `pt_countries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_official_fee_rules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_official_fee_rules_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_patent_notification_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_patent_notification_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(50) NOT NULL,
  `application_id` bigint(20) unsigned DEFAULT NULL,
  `application_type` varchar(255) NOT NULL DEFAULT 'pt_patent_tkts',
  `deadline_fk_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `actor_name` varchar(255) DEFAULT NULL,
  `actor_role` varchar(255) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `deadline_date` date DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_patent_notification_events_type_deadline_fk_id_index` (`type`,`deadline_fk_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_patent_notification_reads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_patent_notification_reads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `user_name` varchar(255) NOT NULL,
  `user_role` varchar(255) DEFAULT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pt_patent_notification_reads_event_id_user_id_unique` (`event_id`,`user_id`),
  KEY `pt_patent_notification_reads_user_role_index` (`user_role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_patent_tkts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_patent_tkts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `route` enum('PCT','Paris','National','UtilityModel') NOT NULL,
  `application_status` enum('Active','Under filing','Closed','Transferred','Rejected','Inactive','Abandon','Inquiry','*****') NOT NULL,
  `service_type_id` bigint(20) unsigned DEFAULT NULL,
  `client_ref` varchar(255) DEFAULT NULL,
  `aipt_ref` varchar(255) DEFAULT NULL,
  `prosecution_aipt` varchar(255) DEFAULT NULL,
  `application_title` varchar(255) NOT NULL,
  `pct_no` varchar(255) DEFAULT NULL,
  `pct_date` date DEFAULT NULL,
  `priority_no` varchar(255) DEFAULT NULL,
  `priority_date` varchar(255) DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `attachment` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT '{"poa":0,"doa":0,"correct_Translation":0,"priority_Document":0}' CHECK (json_valid(`attachment`)),
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_marked_done` tinyint(1) NOT NULL DEFAULT 0,
  `marked_done_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_patent_tkts_service_type_id_foreign` (`service_type_id`),
  KEY `pt_patent_tkts_associate_id_foreign` (`associate_id`),
  KEY `pt_patent_tkts_procedure_id_foreign` (`procedure_id`),
  KEY `pt_patent_tkts_methode_id_foreign` (`methode_id`),
  KEY `pt_patent_tkts_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_patent_tkts_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_patent_tkts_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `pt_associates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_patent_tkts_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `pt_methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_patent_tkts_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `pt_procedures` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_patent_tkts_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `pt_service_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_procedure_method_fks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_procedure_method_fks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `procedure_id` bigint(20) unsigned NOT NULL,
  `method_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_procedure_method_fks_procedure_id_foreign` (`procedure_id`),
  KEY `pt_procedure_method_fks_method_id_foreign` (`method_id`),
  CONSTRAINT `pt_procedure_method_fks_method_id_foreign` FOREIGN KEY (`method_id`) REFERENCES `pt_methodes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_procedure_method_fks_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `pt_procedures` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_procedures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_procedures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `procedure_name` varchar(255) NOT NULL,
  `method_id` int(11) NOT NULL,
  `table_type` varchar(255) NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_procedures_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_procedures_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL,
  `answred` tinyint(1) NOT NULL DEFAULT 0,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `response` text DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `handeled_by` bigint(20) unsigned DEFAULT NULL,
  `table_type` varchar(255) DEFAULT NULL,
  `table_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_requirments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_requirments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `Requirements` longtext NOT NULL,
  `approval_status` enum('pending','approved','disapproved') NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `disapproval_reason` text DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_requirments_approved_by_foreign` (`approved_by`),
  CONSTRAINT `pt_requirments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_service_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_service_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `table_type` varchar(255) NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_service_types_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_service_types_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_service_types_fks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_service_types_fks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` bigint(20) unsigned NOT NULL,
  `table_type` varchar(255) NOT NULL,
  `pt_service_type_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_service_types_fks_pt_service_type_id_foreign` (`pt_service_type_id`),
  CONSTRAINT `pt_service_types_fks_pt_service_type_id_foreign` FOREIGN KEY (`pt_service_type_id`) REFERENCES `pt_service_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_step_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_step_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_detail_id` bigint(20) unsigned NOT NULL,
  `old_methode_id` bigint(20) unsigned DEFAULT NULL,
  `new_methode_id` bigint(20) unsigned DEFAULT NULL,
  `old_procedure_id` bigint(20) unsigned DEFAULT NULL,
  `new_procedure_id` bigint(20) unsigned DEFAULT NULL,
  `changed_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_step_logs_country_detail_id_foreign` (`country_detail_id`),
  KEY `pt_step_logs_old_methode_id_foreign` (`old_methode_id`),
  KEY `pt_step_logs_new_methode_id_foreign` (`new_methode_id`),
  KEY `pt_step_logs_old_procedure_id_foreign` (`old_procedure_id`),
  KEY `pt_step_logs_new_procedure_id_foreign` (`new_procedure_id`),
  KEY `pt_step_logs_changed_by_foreign` (`changed_by`),
  CONSTRAINT `pt_step_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_step_logs_country_detail_id_foreign` FOREIGN KEY (`country_detail_id`) REFERENCES `pt_country_details_tkts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_step_logs_new_methode_id_foreign` FOREIGN KEY (`new_methode_id`) REFERENCES `pt_methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_step_logs_new_procedure_id_foreign` FOREIGN KEY (`new_procedure_id`) REFERENCES `pt_procedures` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_step_logs_old_methode_id_foreign` FOREIGN KEY (`old_methode_id`) REFERENCES `pt_methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_step_logs_old_procedure_id_foreign` FOREIGN KEY (`old_procedure_id`) REFERENCES `pt_procedures` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_team_filters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_team_filters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint(20) unsigned NOT NULL,
  `method_id` bigint(20) unsigned DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_team_filters_team_id_foreign` (`team_id`),
  KEY `pt_team_filters_method_id_foreign` (`method_id`),
  KEY `pt_team_filters_country_id_foreign` (`country_id`),
  CONSTRAINT `pt_team_filters_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `pt_countries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_team_filters_method_id_foreign` FOREIGN KEY (`method_id`) REFERENCES `pt_methodes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_team_filters_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `pt_teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_team_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_team_users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_team_users_team_id_foreign` (`team_id`),
  KEY `pt_team_users_user_id_foreign` (`user_id`),
  CONSTRAINT `pt_team_users_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `pt_teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_team_users_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_teams` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `table_type` varchar(255) NOT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_transaction_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_transaction_audits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint(20) unsigned NOT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `action` varchar(255) NOT NULL COMMENT 'update, create, delete',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_transaction_audits_transaction_id_index` (`transaction_id`),
  KEY `pt_transaction_audits_changed_by_index` (`changed_by`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_transaction_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_transaction_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint(20) unsigned NOT NULL,
  `comment` text NOT NULL,
  `status` enum('public','private') NOT NULL DEFAULT 'public',
  `file_path` varchar(255) DEFAULT NULL,
  `added_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_transaction_comments_transaction_id_foreign` (`transaction_id`),
  KEY `pt_transaction_comments_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_transaction_comments_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_transaction_comments_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `pt_transactions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `target_type` enum('clients','associates') DEFAULT 'clients',
  `target_id` bigint(20) unsigned DEFAULT NULL,
  `reference_no` varchar(255) NOT NULL,
  `patent_id` bigint(20) unsigned NOT NULL,
  `country_detail_id` bigint(20) unsigned DEFAULT NULL,
  `transaction_type_id` bigint(20) unsigned NOT NULL,
  `aipt_ref` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `amount_usd` decimal(15,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `exchange_rate` decimal(10,4) NOT NULL DEFAULT 1.0000,
  `transaction_date` date DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `bill_deadline` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `transaction_reference` varchar(255) DEFAULT NULL,
  `invoice_no` varchar(255) DEFAULT NULL,
  `pto_invoice_no` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','paid','cancelled') NOT NULL DEFAULT 'pending',
  `bill_status` enum('not_billed','billed','paid') NOT NULL DEFAULT 'not_billed',
  `has_bills` tinyint(1) NOT NULL DEFAULT 0,
  `stages` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`stages`)),
  `role_ranks` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`role_ranks`)),
  `created_by` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `acc_approved_by` bigint(20) unsigned DEFAULT NULL,
  `acc_approved_at` timestamp NULL DEFAULT NULL,
  `acc_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`id`),
  UNIQUE KEY `pt_transactions_reference_no_unique` (`reference_no`),
  KEY `pt_transactions_transaction_type_id_foreign` (`transaction_type_id`),
  KEY `pt_transactions_created_by_foreign` (`created_by`),
  KEY `pt_transactions_approved_by_foreign` (`approved_by`),
  KEY `pt_transactions_patent_id_status_index` (`patent_id`,`status`),
  KEY `pt_transactions_transaction_date_index` (`transaction_date`),
  KEY `pt_transactions_deadline_index` (`deadline`),
  KEY `pt_transactions_country_index` (`country`),
  KEY `idx_transaction_country_detail` (`country_detail_id`),
  KEY `pt_transactions_acc_approved_by_foreign` (`acc_approved_by`),
  KEY `pt_transactions_acc_status_index` (`acc_status`),
  CONSTRAINT `pt_transactions_acc_approved_by_foreign` FOREIGN KEY (`acc_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_transactions_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_transactions_country_detail_id_foreign` FOREIGN KEY (`country_detail_id`) REFERENCES `pt_country_details_tkts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `pt_transactions_patent_id_foreign` FOREIGN KEY (`patent_id`) REFERENCES `pt_patent_tkts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pt_transactions_transaction_type_id_foreign` FOREIGN KEY (`transaction_type_id`) REFERENCES `actions_type_transactions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pt_utility_model_tkts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pt_utility_model_tkts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_type` enum('national','international') NOT NULL,
  `route` enum('direct','convention') NOT NULL,
  `service_type_id` bigint(20) unsigned DEFAULT NULL,
  `activity_status` enum('open','in_progress','closed') NOT NULL,
  `client_ref` varchar(255) DEFAULT NULL,
  `aipt_ref` varchar(255) DEFAULT NULL,
  `application_title` varchar(255) NOT NULL,
  `filing_no` varchar(255) DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `registration_no` varchar(255) DEFAULT NULL,
  `registration_date` date DEFAULT NULL,
  `annual_fees` decimal(10,2) DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_utility_model_tkts_service_type_id_foreign` (`service_type_id`),
  KEY `pt_utility_model_tkts_associate_id_foreign` (`associate_id`),
  KEY `pt_utility_model_tkts_procedure_id_foreign` (`procedure_id`),
  KEY `pt_utility_model_tkts_methode_id_foreign` (`methode_id`),
  KEY `pt_utility_model_tkts_assigned_to_foreign` (`assigned_to`),
  KEY `pt_utility_model_tkts_added_by_foreign` (`added_by`),
  CONSTRAINT `pt_utility_model_tkts_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_utility_model_tkts_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_utility_model_tkts_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `pt_associates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_utility_model_tkts_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `pt_methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_utility_model_tkts_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `pt_procedures` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_utility_model_tkts_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `pt_service_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `requirments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `requirments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `Requirements` longtext NOT NULL,
  `approval_status` enum('pending','approved','disapproved') NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `disapproval_reason` text DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `requirments_country_id_index` (`country_id`),
  KEY `requirments_procedure_id_index` (`procedure_id`),
  KEY `requirments_approved_by_foreign` (`approved_by`),
  CONSTRAINT `requirments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `requirments_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `requirments_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `procedures` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sec_ticket_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sec_ticket_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `action` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `performed_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sec_ticket_activities_ticket_id_index` (`ticket_id`),
  KEY `sec_ticket_activities_performed_by_index` (`performed_by`),
  CONSTRAINT `sec_ticket_activities_performed_by_foreign` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sec_ticket_activities_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `sec_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sec_ticket_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sec_ticket_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `comment` text NOT NULL,
  `type` enum('comment','status_change','assignment','resolution','internal_note') NOT NULL DEFAULT 'comment',
  `is_internal` tinyint(1) NOT NULL DEFAULT 0,
  `is_visible_to_client` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned NOT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sec_ticket_comments_ticket_id_index` (`ticket_id`),
  KEY `sec_ticket_comments_created_by_index` (`created_by`),
  CONSTRAINT `sec_ticket_comments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sec_ticket_comments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `sec_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sec_ticket_user_access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sec_ticket_user_access` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `granted_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sec_ticket_user_access_ticket_id_user_id_unique` (`ticket_id`,`user_id`),
  KEY `sec_ticket_user_access_ticket_id_index` (`ticket_id`),
  KEY `sec_ticket_user_access_user_id_index` (`user_id`),
  KEY `sec_ticket_user_access_granted_by_index` (`granted_by`),
  CONSTRAINT `sec_ticket_user_access_granted_by_foreign` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sec_ticket_user_access_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `sec_tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sec_ticket_user_access_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sec_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sec_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_number` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `status` enum('open','in_progress','pending','resolved','closed','cancelled') NOT NULL DEFAULT 'open',
  `category` enum('general','technical','billing','support','complaint','suggestion') NOT NULL DEFAULT 'general',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `related_trademark_id` bigint(20) unsigned DEFAULT NULL,
  `related_litigation_id` bigint(20) unsigned DEFAULT NULL,
  `related_patent_id` bigint(20) unsigned DEFAULT NULL,
  `related_patent_country_detail_id` bigint(20) unsigned DEFAULT NULL,
  `due_date` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `resolution_notes` text DEFAULT NULL,
  `atty_instructions` text DEFAULT NULL,
  `estimated_hours` int(11) DEFAULT NULL,
  `actual_hours` int(11) DEFAULT NULL,
  `estimated_cost` decimal(10,2) DEFAULT NULL,
  `actual_cost` decimal(10,2) DEFAULT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
  `secretary_data_preparation` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`secretary_data_preparation`)),
  `secretary_prep_team` varchar(16) DEFAULT NULL,
  `last_updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sec_tickets_ticket_number_unique` (`ticket_number`),
  KEY `sec_tickets_status_priority_index` (`status`,`priority`),
  KEY `sec_tickets_created_by_status_index` (`created_by`,`status`),
  KEY `sec_tickets_assigned_to_status_index` (`assigned_to`,`status`),
  KEY `sec_tickets_due_date_index` (`due_date`),
  KEY `sec_tickets_created_by_index` (`created_by`),
  KEY `sec_tickets_assigned_to_index` (`assigned_to`),
  KEY `sec_tickets_department_id_index` (`department_id`),
  KEY `sec_tickets_related_trademark_id_index` (`related_trademark_id`),
  KEY `sec_tickets_related_litigation_id_index` (`related_litigation_id`),
  KEY `sec_tickets_related_patent_id_index` (`related_patent_id`),
  KEY `sec_tickets_last_updated_by_index` (`last_updated_by`),
  KEY `sec_tickets_related_patent_country_detail_id_index` (`related_patent_country_detail_id`),
  KEY `sec_tickets_secretary_prep_team_index` (`secretary_prep_team`),
  CONSTRAINT `sec_tickets_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sec_tickets_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sec_tickets_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sec_tickets_last_updated_by_foreign` FOREIGN KEY (`last_updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sec_tickets_related_litigation_id_foreign` FOREIGN KEY (`related_litigation_id`) REFERENCES `li_cases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sec_tickets_related_patent_country_detail_id_foreign` FOREIGN KEY (`related_patent_country_detail_id`) REFERENCES `pt_country_details_tkts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sec_tickets_related_patent_id_foreign` FOREIGN KEY (`related_patent_id`) REFERENCES `pt_patent_tkts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sec_tickets_related_trademark_id_foreign` FOREIGN KEY (`related_trademark_id`) REFERENCES `trade_mark_tickets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_chat_message_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_chat_message_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `message_id` bigint(20) unsigned NOT NULL,
  `disk` varchar(32) NOT NULL DEFAULT 'public',
  `path` varchar(512) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `mime_type` varchar(128) DEFAULT NULL,
  `size_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `is_voice` tinyint(1) NOT NULL DEFAULT 0,
  `duration_ms` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_chat_message_attachments_message_id_index` (`message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_chat_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_chat_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `thread_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `body` text DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_chat_messages_thread_id_created_at_index` (`thread_id`,`created_at`),
  KEY `tasks_chat_messages_user_id_index` (`user_id`),
  KEY `tasks_chat_thread_id_idx` (`thread_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_chat_thread_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_chat_thread_participants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `thread_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `role` enum('admin','member') NOT NULL DEFAULT 'member',
  `last_read_at` timestamp NULL DEFAULT NULL,
  `last_read_message_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_chat_thread_participants_thread_id_user_id_unique` (`thread_id`,`user_id`),
  KEY `tasks_chat_thread_participants_user_id_index` (`user_id`),
  KEY `tasks_chat_part_read_idx` (`thread_id`,`user_id`,`last_read_message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_chat_threads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_chat_threads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `scope` enum('workspace','task','dm') NOT NULL DEFAULT 'task',
  `scope_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `title` varchar(200) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_chat_scope_idx` (`scope`,`scope_id`),
  KEY `tasks_chat_threads_last_message_at_index` (`last_message_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_notification_prefs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_notification_prefs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `event_type` varchar(96) NOT NULL,
  `database_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `beams_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `email_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_notification_prefs_user_id_event_type_unique` (`user_id`,`event_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_saved_views`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_saved_views` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `view_type` enum('board','list','calendar','gantt','timeline') NOT NULL DEFAULT 'board',
  `filters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`filters`)),
  `sort` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`sort`)),
  `group_by` varchar(64) DEFAULT NULL,
  `is_shared` tinyint(1) NOT NULL DEFAULT 0,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_saved_views_workspace_id_user_id_index` (`workspace_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_status_columns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_status_columns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` bigint(20) unsigned NOT NULL,
  `key` varchar(64) NOT NULL,
  `label` varchar(96) NOT NULL,
  `color` varchar(12) NOT NULL DEFAULT '#6c757d',
  `category` enum('backlog','active','done') NOT NULL DEFAULT 'backlog',
  `position` smallint(5) unsigned NOT NULL DEFAULT 0,
  `wip_limit` smallint(5) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_status_columns_workspace_id_key_unique` (`workspace_id`,`key`),
  KEY `tasks_status_columns_workspace_id_position_index` (`workspace_id`,`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_sync_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_sync_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `target_module` varchar(32) NOT NULL,
  `action` enum('spawn','update','unspawn','link','unlink') NOT NULL DEFAULT 'spawn',
  `status` enum('success','failed') NOT NULL DEFAULT 'success',
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload`)),
  `response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response`)),
  `error` text DEFAULT NULL,
  `duration_ms` int(10) unsigned NOT NULL DEFAULT 0,
  `attempted_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tasks_sync_logs_task_id_created_at_index` (`task_id`,`created_at`),
  KEY `tasks_sync_logs_target_module_status_index` (`target_module`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_tags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` bigint(20) unsigned NOT NULL,
  `name` varchar(64) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `color` varchar(12) NOT NULL DEFAULT '#6c757d',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_tags_workspace_id_slug_unique` (`workspace_id`,`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_assignees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_assignees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_task_assignees_task_id_user_id_unique` (`task_id`,`user_id`),
  KEY `tasks_task_assignees_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `disk` varchar(32) NOT NULL DEFAULT 'public',
  `path` varchar(512) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `mime_type` varchar(128) DEFAULT NULL,
  `size_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_task_attachments_task_id_created_at_index` (`task_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_checklist_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_checklist_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `checklist_id` bigint(20) unsigned NOT NULL,
  `label` varchar(500) NOT NULL,
  `position` smallint(5) unsigned NOT NULL DEFAULT 0,
  `done_at` timestamp NULL DEFAULT NULL,
  `done_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_task_checklist_items_checklist_id_position_index` (`checklist_id`,`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_checklists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_checklists` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `position` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_task_checklists_task_id_position_index` (`task_id`,`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_comment_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_comment_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `comment_id` bigint(20) unsigned NOT NULL,
  `disk` varchar(32) NOT NULL DEFAULT 'public',
  `path` varchar(512) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `mime_type` varchar(128) DEFAULT NULL,
  `size_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `is_voice` tinyint(1) NOT NULL DEFAULT 0,
  `duration_ms` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_task_comment_attachments_comment_id_index` (`comment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `body` text DEFAULT NULL,
  `mentioned_user_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`mentioned_user_ids`)),
  `edited_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_task_comments_task_id_created_at_index` (`task_id`,`created_at`),
  KEY `tasks_task_comments_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_department_flow_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_department_flow_approvals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `from_step_id` bigint(20) unsigned DEFAULT NULL,
  `to_step_id` bigint(20) unsigned DEFAULT NULL,
  `approved_by` bigint(20) unsigned NOT NULL,
  `approved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_task_flow_appr_task_idx` (`task_id`,`id`),
  KEY `tasks_task_flow_appr_by_idx` (`approved_by`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_task_departments_task_id_department_id_unique` (`task_id`,`department_id`),
  KEY `tasks_task_departments_department_id_index` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_dependencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_dependencies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `depends_on_task_id` bigint(20) unsigned NOT NULL,
  `type` enum('blocks','blocked_by','relates_to','duplicates') NOT NULL DEFAULT 'blocks',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_dep_unique` (`task_id`,`depends_on_task_id`,`type`),
  KEY `tasks_task_dependencies_depends_on_task_id_index` (`depends_on_task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(48) NOT NULL,
  `field` varchar(64) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta`)),
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tasks_history_task_time_idx` (`task_id`,`created_at`),
  KEY `tasks_task_history_actor_id_created_at_index` (`actor_id`,`created_at`),
  KEY `tasks_task_history_action_index` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `target_module` varchar(32) NOT NULL,
  `target_type` varchar(191) NOT NULL,
  `target_id` bigint(20) unsigned NOT NULL,
  `target_label` varchar(255) DEFAULT NULL,
  `was_spawned` tinyint(1) NOT NULL DEFAULT 0,
  `spawn_meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`spawn_meta`)),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_links_target_unique` (`task_id`,`target_type`,`target_id`),
  KEY `tasks_task_links_target_module_index` (`target_module`),
  KEY `tasks_task_links_target_type_target_id_index` (`target_type`,`target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_tag` (
  `task_id` bigint(20) unsigned NOT NULL,
  `tag_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`task_id`,`tag_id`),
  KEY `tasks_task_tag_tag_id_index` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Null = available in every workspace',
  `name` varchar(160) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `definition` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`definition`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_task_templates_workspace_id_slug_unique` (`workspace_id`,`slug`),
  KEY `tasks_task_templates_workspace_id_sort_order_index` (`workspace_id`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_time_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_time_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL,
  `duration_seconds` int(10) unsigned NOT NULL DEFAULT 0,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_task_time_entries_task_id_user_id_index` (`task_id`,`user_id`),
  KEY `tasks_task_time_entries_user_id_ended_at_index` (`user_id`,`ended_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_watchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_watchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `watching_since` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_task_watchers_task_id_user_id_unique` (`task_id`,`user_id`),
  KEY `tasks_task_watchers_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_task_workspaces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_task_workspaces` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `workspace_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_task_workspaces_task_id_workspace_id_unique` (`task_id`,`workspace_id`),
  KEY `tasks_task_workspaces_workspace_id_index` (`workspace_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_tasks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` bigint(20) unsigned NOT NULL,
  `parent_task_id` bigint(20) unsigned DEFAULT NULL,
  `reference` varchar(32) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` longtext DEFAULT NULL,
  `status_key` varchar(64) NOT NULL DEFAULT 'backlog',
  `priority` enum('low','normal','high','urgent','critical') NOT NULL DEFAULT 'normal',
  `primary_assignee_id` bigint(20) unsigned DEFAULT NULL,
  `department_flow_step_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `story_points` smallint(5) unsigned DEFAULT NULL,
  `estimate_minutes` int(10) unsigned DEFAULT NULL,
  `spent_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `start_date` date DEFAULT NULL,
  `due_at` datetime DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `position` int(10) unsigned NOT NULL DEFAULT 0,
  `color` varchar(12) DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_tasks_reference_unique` (`reference`),
  KEY `tasks_ws_status_pos_idx` (`workspace_id`,`status_key`,`position`),
  KEY `tasks_ws_assignee_status_idx` (`workspace_id`,`primary_assignee_id`,`status_key`),
  KEY `tasks_tasks_workspace_id_due_at_index` (`workspace_id`,`due_at`),
  KEY `tasks_tasks_parent_task_id_index` (`parent_task_id`),
  KEY `tasks_tasks_priority_index` (`priority`),
  KEY `tasks_ws_dept_step_idx` (`workspace_id`,`department_flow_step_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_workspace_department_flow_step_approvers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_workspace_department_flow_step_approvers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `step_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_ws_dept_flow_appr_unique` (`step_id`,`user_id`),
  KEY `tasks_workspace_department_flow_step_approvers_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_workspace_department_flow_steps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_workspace_department_flow_steps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `position` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_ws_dept_flow_unique` (`workspace_id`,`department_id`),
  KEY `tasks_ws_dept_flow_pos_idx` (`workspace_id`,`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_workspace_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_workspace_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `role` enum('owner','admin','member','viewer') NOT NULL DEFAULT 'member',
  `joined_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_workspace_members_workspace_id_user_id_unique` (`workspace_id`,`user_id`),
  KEY `tasks_workspace_members_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks_workspaces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tasks_workspaces` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(12) NOT NULL DEFAULT '#0d6efd',
  `icon` varchar(64) DEFAULT NULL,
  `owner_id` bigint(20) unsigned NOT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `archived_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_workspaces_slug_unique` (`slug`),
  KEY `tasks_workspaces_owner_id_archived_at_index` (`owner_id`,`archived_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `telescope_entries` (
  `sequence` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `batch_id` char(36) NOT NULL,
  `family_hash` varchar(255) DEFAULT NULL,
  `should_display_on_index` tinyint(1) NOT NULL DEFAULT 1,
  `type` varchar(20) NOT NULL,
  `content` longtext NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`sequence`),
  UNIQUE KEY `telescope_entries_uuid_unique` (`uuid`),
  KEY `telescope_entries_batch_id_index` (`batch_id`),
  KEY `telescope_entries_family_hash_index` (`family_hash`),
  KEY `telescope_entries_created_at_index` (`created_at`),
  KEY `telescope_entries_type_should_display_on_index_index` (`type`,`should_display_on_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `telescope_entries_tags` (
  `entry_uuid` char(36) NOT NULL,
  `tag` varchar(255) NOT NULL,
  PRIMARY KEY (`entry_uuid`,`tag`),
  KEY `telescope_entries_tags_tag_index` (`tag`),
  CONSTRAINT `telescope_entries_tags_entry_uuid_foreign` FOREIGN KEY (`entry_uuid`) REFERENCES `telescope_entries` (`uuid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_monitoring`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `telescope_monitoring` (
  `tag` varchar(255) NOT NULL,
  PRIMARY KEY (`tag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tmw_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tmw_drafts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `status` enum('created','assigned','rejected','sent to cleint','client responded','closed','sent to ligitation') NOT NULL DEFAULT 'created',
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `publication_date` date DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `filing_no` varchar(255) DEFAULT NULL,
  `class` bigint(20) NOT NULL,
  `country_id_similar` bigint(20) unsigned DEFAULT NULL,
  `img_paths` varchar(255) DEFAULT NULL,
  `Applicant` varchar(255) DEFAULT NULL,
  `opposition_date` date DEFAULT NULL,
  `opposition_deadline` bigint(20) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tmw_drafts_related_tkt_index` (`related_TKT`),
  KEY `tmw_drafts_country_id_similar_index` (`country_id_similar`),
  KEY `tmw_drafts_added_by_index` (`added_by`),
  KEY `tmw_drafts_assigned_to_index` (`assigned_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tmw_drafts_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tmw_drafts_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL,
  `comment` varchar(255) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tmw_drafts_histories_related_tkt_index` (`related_TKT`),
  KEY `tmw_drafts_histories_added_by_index` (`added_by`),
  CONSTRAINT `tmw_drafts_histories_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `tmw_drafts_histories_related_tkt_foreign` FOREIGN KEY (`related_TKT`) REFERENCES `tmw_drafts` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `trade_mark_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trade_mark_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `TKT_Type` varchar(255) NOT NULL,
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `associate_id` bigint(20) unsigned DEFAULT NULL,
  `methode_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT 1,
  `procedure_id` bigint(20) unsigned DEFAULT NULL,
  `country_id` bigint(20) unsigned DEFAULT NULL,
  `applicant_id` bigint(20) unsigned DEFAULT NULL,
  `clientref` varchar(255) DEFAULT 'n/a',
  `aiptref` text DEFAULT NULL,
  `filing_date` date DEFAULT NULL,
  `filing_no` varchar(255) DEFAULT NULL,
  `imageexport` varchar(255) DEFAULT NULL,
  `class` varchar(255) DEFAULT NULL,
  `register_no` varchar(255) DEFAULT NULL,
  `trademark_name` varchar(255) NOT NULL DEFAULT 'no trade mark',
  `renewal_date` date DEFAULT NULL,
  `img_paths` varchar(255) DEFAULT NULL,
  `folder_path` varchar(255) DEFAULT NULL,
  `client_comments` text DEFAULT NULL,
  `approval_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `renewal_status` varchar(255) DEFAULT 'pending',
  `renewal_marked_done_at` timestamp NULL DEFAULT NULL,
  `renewal_marked_done_by` bigint(20) unsigned DEFAULT NULL,
  `received_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `trade_mark_tickets_client_id_index` (`client_id`),
  KEY `trade_mark_tickets_added_by_index` (`added_by`),
  KEY `trade_mark_tickets_associate_id_index` (`associate_id`),
  KEY `trade_mark_tickets_methode_id_index` (`methode_id`),
  KEY `trade_mark_tickets_assigned_to_index` (`assigned_to`),
  KEY `trade_mark_tickets_procedure_id_index` (`procedure_id`),
  KEY `trade_mark_tickets_country_id_index` (`country_id`),
  KEY `trade_mark_tickets_applicant_id_index` (`applicant_id`),
  KEY `trade_mark_tickets_related_tkt_index` (`related_TKT`),
  KEY `trade_mark_tickets_renewal_marked_done_by_foreign` (`renewal_marked_done_by`),
  KEY `idx_country_id` (`country_id`),
  KEY `idx_associate_id` (`associate_id`),
  KEY `idx_client_id` (`client_id`),
  KEY `idx_assigned_to` (`assigned_to`),
  KEY `idx_methode_id` (`methode_id`),
  KEY `idx_procedure_id` (`procedure_id`),
  KEY `idx_applicant_id` (`applicant_id`),
  KEY `idx_id_methode_client` (`id`,`methode_id`,`client_id`),
  KEY `trade_mark_tickets_approved_by_foreign` (`approved_by`),
  KEY `trade_mark_tickets_approval_status_index` (`approval_status`),
  CONSTRAINT `trade_mark_tickets_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trade_mark_tickets_applicant_id_foreign` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trade_mark_tickets_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trade_mark_tickets_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trade_mark_tickets_associate_id_foreign` FOREIGN KEY (`associate_id`) REFERENCES `associates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trade_mark_tickets_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trade_mark_tickets_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trade_mark_tickets_methode_id_foreign` FOREIGN KEY (`methode_id`) REFERENCES `methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trade_mark_tickets_procedure_id_foreign` FOREIGN KEY (`procedure_id`) REFERENCES `procedures` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trade_mark_tickets_related_tkt_foreign` FOREIGN KEY (`related_TKT`) REFERENCES `trade_mark_tickets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `trade_mark_tickets_renewal_marked_done_by_foreign` FOREIGN KEY (`renewal_marked_done_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `trademark_change_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trademark_change_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `trademark_id` bigint(20) unsigned NOT NULL,
  `field_name` varchar(255) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `old_values_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Complete old record as JSON' CHECK (json_valid(`old_values_json`)),
  `new_values_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Complete new record as JSON' CHECK (json_valid(`new_values_json`)),
  `changed_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Array of changed field names' CHECK (json_valid(`changed_fields`)),
  `action` varchar(255) NOT NULL DEFAULT 'updated' COMMENT 'created, updated, deleted, restored',
  `effective_at` datetime DEFAULT NULL,
  `old_methode_id` bigint(20) unsigned DEFAULT NULL,
  `new_methode_id` bigint(20) unsigned DEFAULT NULL,
  `old_procedure_id` bigint(20) unsigned DEFAULT NULL,
  `new_procedure_id` bigint(20) unsigned DEFAULT NULL,
  `change_reason` text DEFAULT NULL,
  `changed_by` bigint(20) unsigned NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `trademark_change_logs_old_methode_id_foreign` (`old_methode_id`),
  KEY `trademark_change_logs_new_methode_id_foreign` (`new_methode_id`),
  KEY `trademark_change_logs_old_procedure_id_foreign` (`old_procedure_id`),
  KEY `trademark_change_logs_new_procedure_id_foreign` (`new_procedure_id`),
  KEY `trademark_change_logs_changed_by_foreign` (`changed_by`),
  KEY `trademark_change_logs_trademark_id_index` (`trademark_id`),
  KEY `trademark_change_logs_created_at_index` (`created_at`),
  KEY `trademark_change_logs_field_name_index` (`field_name`),
  KEY `trademark_change_logs_action_index` (`action`),
  KEY `trademark_change_logs_ip_address_index` (`ip_address`),
  KEY `trademark_change_logs_effective_at_index` (`effective_at`),
  CONSTRAINT `trademark_change_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `trademark_change_logs_new_methode_id_foreign` FOREIGN KEY (`new_methode_id`) REFERENCES `methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trademark_change_logs_new_procedure_id_foreign` FOREIGN KEY (`new_procedure_id`) REFERENCES `procedures` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trademark_change_logs_old_methode_id_foreign` FOREIGN KEY (`old_methode_id`) REFERENCES `methodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trademark_change_logs_old_procedure_id_foreign` FOREIGN KEY (`old_procedure_id`) REFERENCES `procedures` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trademark_change_logs_trademark_id_foreign` FOREIGN KEY (`trademark_id`) REFERENCES `trade_mark_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `trademark_classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trademark_classes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `trademark_class_name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `trademark_ticket_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trademark_ticket_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `trademark_id` bigint(20) unsigned NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_path` varchar(255) NOT NULL,
  `mime_type` varchar(255) DEFAULT NULL,
  `size_bytes` bigint(20) unsigned DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `trademark_ticket_files_trademark_id_created_at_index` (`trademark_id`,`created_at`),
  KEY `trademark_ticket_files_uploaded_by_created_at_index` (`uploaded_by`,`created_at`),
  CONSTRAINT `trademark_ticket_files_trademark_id_foreign` FOREIGN KEY (`trademark_id`) REFERENCES `trade_mark_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `trademark_ticket_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trademark_ticket_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL,
  `comment` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `related_TKT` bigint(20) unsigned DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `trademark_ticket_histories_related_tkt_index` (`related_TKT`),
  KEY `trademark_ticket_histories_added_by_index` (`added_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `trusted_devices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trusted_devices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `device_fingerprint` varchar(128) NOT NULL,
  `device_name` varchar(255) DEFAULT NULL,
  `browser` varchar(255) DEFAULT NULL,
  `last_ip` varchar(45) DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `device_request_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trusted_devices_device_fingerprint_unique` (`device_fingerprint`),
  UNIQUE KEY `trusted_devices_device_request_id_unique` (`device_request_id`),
  KEY `trusted_devices_approved_by_foreign` (`approved_by`),
  KEY `trusted_devices_user_id_index` (`user_id`),
  CONSTRAINT `trusted_devices_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trusted_devices_device_request_id_foreign` FOREIGN KEY (`device_request_id`) REFERENCES `device_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trusted_devices_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `type_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `type_clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type_client_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_action_type_transaction`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_action_type_transaction` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `actions_type_transaction_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_action_type_unique` (`user_id`,`actions_type_transaction_id`),
  KEY `user_action_type_fk` (`actions_type_transaction_id`),
  CONSTRAINT `user_action_type_fk` FOREIGN KEY (`actions_type_transaction_id`) REFERENCES `actions_type_transactions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_action_type_transaction_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `gender` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `manger_id` bigint(20) unsigned DEFAULT NULL,
  `role_id` bigint(20) unsigned DEFAULT NULL,
  `img_path` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL,
  `login_status` tinyint(1) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_department_id_index` (`department_id`),
  KEY `users_manger_id_index` (`manger_id`),
  KEY `users_role_id_index` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2014_05_12_074614_create_permission_tables',1);
INSERT INTO `migrations` VALUES (2,'2014_10_11_141806_create_departments_table',1);
INSERT INTO `migrations` VALUES (3,'2014_10_12_000000_create_users_table',1);
INSERT INTO `migrations` VALUES (4,'2014_10_12_100000_create_password_resets_table',1);
INSERT INTO `migrations` VALUES (5,'2018_08_08_100000_create_telescope_entries_table',1);
INSERT INTO `migrations` VALUES (6,'2019_08_19_000000_create_failed_jobs_table',1);
INSERT INTO `migrations` VALUES (7,'2019_12_14_000001_create_personal_access_tokens_table',1);
INSERT INTO `migrations` VALUES (8,'2023_12_16_071854_create_countries_table',1);
INSERT INTO `migrations` VALUES (9,'2023_12_17_060057_create_applicants_table',1);
INSERT INTO `migrations` VALUES (10,'2023_12_17_065757_create_categories_table',1);
INSERT INTO `migrations` VALUES (11,'2023_12_17_070328_create_associates_table',1);
INSERT INTO `migrations` VALUES (12,'2023_12_17_070531_create_methodes_table',1);
INSERT INTO `migrations` VALUES (13,'2023_12_17_072330_create_type_clients_table',1);
INSERT INTO `migrations` VALUES (14,'2023_12_17_072332_create_clients_table',1);
INSERT INTO `migrations` VALUES (15,'2023_12_17_074132_create_associate_clients_table',1);
INSERT INTO `migrations` VALUES (16,'2023_12_17_074829_create_contacts_table',1);
INSERT INTO `migrations` VALUES (17,'2023_12_17_075808_create_procedures_table',1);
INSERT INTO `migrations` VALUES (18,'2023_12_17_075808_create_trademark_classes_table',1);
INSERT INTO `migrations` VALUES (19,'2023_12_17_075809_create_trade_mark_tickets_table',1);
INSERT INTO `migrations` VALUES (20,'2023_12_17_075836_create_patent_tickets_table',1);
INSERT INTO `migrations` VALUES (21,'2023_12_17_075958_create_patent_ticket_histories_table',1);
INSERT INTO `migrations` VALUES (22,'2023_12_17_080027_create_trademark_ticket_histories_table',1);
INSERT INTO `migrations` VALUES (23,'2023_12_21_075852_create_patent_ticket_details_table',1);
INSERT INTO `migrations` VALUES (24,'2023_12_21_082453_create_other_tickets_table',1);
INSERT INTO `migrations` VALUES (25,'2023_12_21_090959_create_follow_clients_table',1);
INSERT INTO `migrations` VALUES (26,'2023_12_21_115352_create_meetings_table',1);
INSERT INTO `migrations` VALUES (27,'2023_12_25_205848_create_notifications_table',1);
INSERT INTO `migrations` VALUES (28,'2023_12_25_211049_create_messages_table',1);
INSERT INTO `migrations` VALUES (29,'2024_06_10_071007_create_legal_tickets_table',2);
INSERT INTO `migrations` VALUES (30,'2024_08_03_090159_create_li_associates_table',3);
INSERT INTO `migrations` VALUES (31,'2025_06_14_093726_create_add_img_to_case_table',4);
INSERT INTO `migrations` VALUES (32,'2024_09_01_111401_create_li_requests_table',5);
INSERT INTO `migrations` VALUES (33,'2025_07_09_095141_add_attachment_to_pt_patent_tkts_table',6);
INSERT INTO `migrations` VALUES (34,'2025_07_20_055144_create_next_procedure_dates_table',7);
INSERT INTO `migrations` VALUES (35,'2025_09_11_090934_add_draft_to_actions_type_transactions_table',8);
INSERT INTO `migrations` VALUES (36,'2025_10_16_065119_add_code_column_to_hr_trainings_table',9);
INSERT INTO `migrations` VALUES (37,'2025_10_16_065545_add_missing_columns_to_hr_trainings_table',10);
INSERT INTO `migrations` VALUES (38,'2025_10_15_121939_add_renewal_status_to_trade_mark_tickets_table',11);
INSERT INTO `migrations` VALUES (39,'2025_11_01_120000_create_li_request_messages_table',12);
INSERT INTO `migrations` VALUES (40,'2025_11_02_120000_create_li_request_links_table',13);
INSERT INTO `migrations` VALUES (41,'2025_11_05_100001_create_poa_templates_table',14);
INSERT INTO `migrations` VALUES (42,'2025_11_05_100002_add_signature_fields_to_poa_templates',15);
INSERT INTO `migrations` VALUES (43,'2025_11_05_100003_create_poa_signatures_table',16);
INSERT INTO `migrations` VALUES (44,'2025_11_05_063426_add_all_fields_to_trademark_change_logs_table',17);
INSERT INTO `migrations` VALUES (45,'2025_11_05_065729_add_indexes_to_trade_mark_tickets_for_performance',18);
INSERT INTO `migrations` VALUES (46,'2025_01_22_000001_add_country_detail_id_to_transactions',19);
INSERT INTO `migrations` VALUES (47,'2025_11_26_000001_enhance_annual_fees_for_production',20);
INSERT INTO `migrations` VALUES (48,'2025_01_20_100000_add_approval_fields_to_trade_mark_tickets_table',21);
INSERT INTO `migrations` VALUES (49,'2026_02_1_000000_create_pt_transactions_table_approved',22);
INSERT INTO `migrations` VALUES (50,'2026_02_09_095726_create_patent_transaction_audits_table',23);
INSERT INTO `migrations` VALUES (51,'2026_02_09_114557_add_transrelated_to_li_cases_table',24);
INSERT INTO `migrations` VALUES (52,'2026_02_16_160000_add_approval_date_to_acc_transactions_table',25);
INSERT INTO `migrations` VALUES (53,'2026_02_17_000000_add_aipt_ref_to_acc_invoices',26);
INSERT INTO `migrations` VALUES (54,'2026_02_17_100000_add_client_type_to_acc_clients',27);
INSERT INTO `migrations` VALUES (55,'2026_02_17_100001_create_acc_service_fees_table',28);
INSERT INTO `migrations` VALUES (56,'2026_02_17_200000_drop_official_fee_from_acc_service_fees',29);
INSERT INTO `migrations` VALUES (57,'2026_02_17_300000_create_acc_official_fees_table',30);
INSERT INTO `migrations` VALUES (58,'2026_02_17_400000_add_client_id_to_acc_service_fees',31);
INSERT INTO `migrations` VALUES (59,'2026_02_17_500000_add_issuer_branch_to_acc_invoices',32);
INSERT INTO `migrations` VALUES (60,'2026_02_17_600000_create_acc_issuer_branches_table',33);
INSERT INTO `migrations` VALUES (61,'2026_02_17_400001_include_client_id_in_acc_service_fees_unique',34);
INSERT INTO `migrations` VALUES (62,'2026_02_22_100000_add_soft_deletes_to_accounting_related_tables',35);
INSERT INTO `migrations` VALUES (63,'2026_02_26_100000_add_filing_no_to_acc_statement_lines',36);
INSERT INTO `migrations` VALUES (64,'2026_03_24_121350_create_acc_banks_table',37);
INSERT INTO `migrations` VALUES (65,'2026_03_24_122917_add_bank_id_to_acc_invoice_payments_table',38);
INSERT INTO `migrations` VALUES (66,'2026_04_07_100004_create_trademark_ticket_files_table',39);
INSERT INTO `migrations` VALUES (72,'2025_01_27_100000_create_sec_tickets_table',40);
INSERT INTO `migrations` VALUES (73,'2025_01_27_100001_create_sec_ticket_comments_table',40);
INSERT INTO `migrations` VALUES (74,'2025_01_27_100002_create_sec_ticket_activities_table',40);
INSERT INTO `migrations` VALUES (75,'2025_09_23_090614_create_priorities_table',40);
INSERT INTO `migrations` VALUES (76,'2025_09_23_091823_create_categories_table',40);
INSERT INTO `migrations` VALUES (77,'2026_03_24_120000_add_atty_instructions_to_sec_tickets_table',40);
INSERT INTO `migrations` VALUES (78,'2026_03_28_120000_add_related_patent_country_detail_id_to_sec_tickets_table',40);
INSERT INTO `migrations` VALUES (79,'2026_03_28_150000_add_secretary_data_preparation_to_sec_tickets_table',40);
INSERT INTO `migrations` VALUES (80,'2026_03_28_200000_add_secretary_prep_team_to_sec_tickets_table',40);
INSERT INTO `migrations` VALUES (81,'2026_04_21_120000_create_sec_ticket_user_access_table',40);
INSERT INTO `migrations` VALUES (82,'2026_05_07_100000_create_tasks_workspaces_tables',41);
INSERT INTO `migrations` VALUES (83,'2026_05_07_100100_create_tasks_tables',41);
INSERT INTO `migrations` VALUES (84,'2026_05_07_100200_create_tasks_history_links_sync_tables',41);
INSERT INTO `migrations` VALUES (85,'2026_05_07_100300_create_tasks_comments_attachments_time_tables',41);
INSERT INTO `migrations` VALUES (86,'2026_05_07_100400_create_tasks_chat_tables',41);
INSERT INTO `migrations` VALUES (88,'2026_06_02_105100_create_access_control_allowed_ips_table',42);
INSERT INTO `migrations` VALUES (89,'2026_06_11_071840_create_pt_step_logs_table',43);
INSERT INTO `migrations` VALUES (90,'2026_06_14_075828_add_approval_to_requirements_tables',44);
INSERT INTO `migrations` VALUES (92,'2026_06_17_100000_create_device_authorization_tables',45);
INSERT INTO `migrations` VALUES (93,'2026_06_24_063319_create_pt_procedure_method_fks_table',46);
INSERT INTO `migrations` VALUES (94,'2026_05_11_100000_alter_tasks_chat_read_and_indexes',47);
INSERT INTO `migrations` VALUES (95,'2026_05_11_120000_create_tasks_task_templates_table',47);
INSERT INTO `migrations` VALUES (96,'2026_05_11_140000_add_is_active_to_tasks_task_templates',47);
INSERT INTO `migrations` VALUES (97,'2026_05_11_160000_add_department_approval_flow',47);
INSERT INTO `migrations` VALUES (98,'2026_05_16_100000_create_tasks_task_workspaces_table',47);
INSERT INTO `migrations` VALUES (99,'2026_05_16_120000_fix_tasks_status_columns_orphans',47);
INSERT INTO `migrations` VALUES (100,'2026_07_07_103000_add_is_marked_done_to_pt_patent_tkts_table',48);
INSERT INTO `migrations` VALUES (101,'2026_07_07_082931_add_verify_columns_to_pt_country_details_tkts_table',49);
INSERT INTO `migrations` VALUES (102,'2026_08_19_000001_create_pt_patent_notification_events_table',50);
INSERT INTO `migrations` VALUES (103,'2026_08_31_100001_create_poa_master_tables',51);
INSERT INTO `migrations` VALUES (104,'2026_08_31_100002_create_poa_documents_tables',51);
INSERT INTO `migrations` VALUES (105,'2026_08_31_120000_make_poa_templates_country_id_nullable',51);
INSERT INTO `migrations` VALUES (106,'2026_08_31_130000_create_poa_action_subject_and_template_pivots',51);
INSERT INTO `migrations` VALUES (107,'2026_09_05_120000_create_poa_legal_powers_tables',52);
INSERT INTO `migrations` VALUES (108,'2026_09_19_120000_add_bilingual_fields_to_applicants_table',53);
INSERT INTO `migrations` VALUES (109,'2026_09_19_120000_add_bilingual_fields_to_pt_applicants_table',54);
INSERT INTO `migrations` VALUES (110,'2026_08_23_120000_add_identity_codes_to_applicants_associates_clients',55);
INSERT INTO `migrations` VALUES (112,'2026_09_23_092938_create_api_integrations_table',56);
INSERT INTO `migrations` VALUES (113,'2026_08_22_120000_create_user_action_type_transaction_table',57);
INSERT INTO `migrations` VALUES (114,'2026_09_15_160000_add_code_to_poa_agents_table',58);
INSERT INTO `migrations` VALUES (115,'2026_09_23_100000_freeze_poa_document_payload',59);
INSERT INTO `migrations` VALUES (116,'2026_03_17_000001_add_effective_at_to_trademark_change_logs_table',60);
INSERT INTO `migrations` VALUES (117,'2026_10_12_000001_add_status_deadline_tracking_to_deadline_dates_messages',61);
INSERT INTO `migrations` VALUES (118,'2026_10_20_120000_add_lifecycle_columns_to_li_notes_documents_hearings',62);
INSERT INTO `migrations` VALUES (119,'2026_10_20_120100_insert_litigation_restore_permissions',63);
INSERT INTO `migrations` VALUES (120,'2026_10_20_120200_insert_litigation_deleted_list_permissions',64);
INSERT INTO `migrations` VALUES (121,'2026_10_20_120300_grant_litigation_attorney_notes_delete_permissions',65);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

