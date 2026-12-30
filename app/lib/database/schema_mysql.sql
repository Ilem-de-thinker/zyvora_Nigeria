-- Zyvora NG MySQL Schema (InnoDB, utf8mb4)
-- Generated automatically from storage/database.sqlite via scripts/generate_mysql_schema.php
-- Safe to re-run: uses CREATE TABLE IF NOT EXISTS.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `ai_drafts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `job_id` BIGINT NULL,
    `item_type` TEXT NOT NULL,
    `name` TEXT NOT NULL,
    `description` LONGTEXT NOT NULL,
    `suggested_price_kobo` BIGINT NOT NULL DEFAULT 0,
    `price_range_label` TEXT NOT NULL,
    `category_name` TEXT NOT NULL,
    `images_json` LONGTEXT NOT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'pending',
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_ai_drafts_7621b6f3a0` (`business_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `job_type` TEXT NOT NULL,
    `prompt_summary` TEXT NOT NULL,
    `result_text` TEXT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'queued',
    `error_message` TEXT NULL,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `payload_json` LONGTEXT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_ai_jobs_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_log` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NULL,
    `user_id` BIGINT NULL,
    `action` TEXT NOT NULL,
    `entity_type` TEXT NULL,
    `entity_id` BIGINT NULL,
    `details_json` LONGTEXT NULL,
    `ip_address` TEXT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_audit_log_e8701ad48b` (`user_id`),
    KEY `idx_audit_log_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `businesses` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT NOT NULL,
    `type` VARCHAR(191) NOT NULL,
    `slug` VARCHAR(191) NOT NULL,
    `name` TEXT NOT NULL,
    `whatsapp_number` TEXT NOT NULL,
    `brand_color` TEXT NOT NULL,
    `font_choice` TEXT NOT NULL,
    `logo_path` TEXT NULL,
    `cover_path` TEXT NULL,
    `about_text` LONGTEXT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'active',
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `category` TEXT NULL,
    `bg_tone` TEXT NOT NULL,
    `announcement_text` TEXT NULL,
    `tagline` TEXT NULL,
    `delivery_note` TEXT NULL,
    `payment_note` TEXT NULL,
    `contact_email` TEXT NULL,
    `address_text` TEXT NULL,
    `instagram_url` TEXT NULL,
    `tiktok_url` TEXT NULL,
    `facebook_url` TEXT NULL,
    `whatsapp_clicks` INT NOT NULL DEFAULT 0,
    `hero_headline` TEXT NULL,
    `how_i_work_json` LONGTEXT NULL,
    `testimonials_json` LONGTEXT NULL,
    `sections_json` LONGTEXT NULL,
    `footer_note` TEXT NULL,
    `online_payments_enabled` INT NOT NULL DEFAULT 0,
    `admin_payments_disabled` INT NOT NULL DEFAULT 0,
    `paystack_subaccount_code` TEXT NULL,
    `payout_bank_code` TEXT NULL,
    `payout_bank_name` TEXT NULL,
    `payout_account_last4` TEXT NULL,
    `payout_account_name` TEXT NULL,
    `pickup_enabled` INT NOT NULL DEFAULT 1,
    `delivery_mode` TEXT NOT NULL,
    `delivery_flat_fee_kobo` BIGINT NOT NULL DEFAULT 0,
    `delivery_areas_json` LONGTEXT NULL,
    `refund_note` TEXT NULL,
    `hidden_reason` TEXT NULL,
    `hours_text` TEXT NULL,
    `map_url` TEXT NULL,
    `phone_display` TEXT NULL,
    `stats_json` LONGTEXT NULL,
    `faqs_json` LONGTEXT NULL,
    `why_choose_json` LONGTEXT NULL,
    `values_json` LONGTEXT NULL,
    `timeline_json` LONGTEXT NULL,
    `languages_json` LONGTEXT NULL,
    `help_me_buy_tone` TEXT NULL,
    `help_me_buy_greeting` TEXT NULL,
    `gift_wrap_fee_kobo` BIGINT NOT NULL DEFAULT 0,
    `free_delivery_threshold_kobo` BIGINT NOT NULL DEFAULT 0,
    `promo_tiles_json` LONGTEXT NULL,
    `returns_policy_text` TEXT NULL,
    `plan` TEXT NOT NULL,
    `account_status` TEXT NOT NULL,
    `kyc_status` TEXT NOT NULL,
    `storefront_content_json` LONGTEXT NULL,
    `wording_json` LONGTEXT NULL,
    `show_powered_by` INT NOT NULL DEFAULT 1,
    `currency_symbol` TEXT NOT NULL,
    `default_language` TEXT NOT NULL,
    `is_online_only` INT NOT NULL DEFAULT 0,
    `locations_json` LONGTEXT NOT NULL,
    `service_areas_text` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_businesses_2dbcba41b9` (`slug`),
    KEY `idx_businesses_6b705ac68d` (`type`, `status`),
    KEY `idx_businesses_e8701ad48b` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `canned_replies` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `scope` TEXT NOT NULL,
    `business_id` BIGINT NULL,
    `title` TEXT NOT NULL,
    `body` LONGTEXT NOT NULL,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `name` TEXT NOT NULL,
    `slug` VARCHAR(191) NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `parent_id` BIGINT NULL,
    `description` LONGTEXT NULL,
    `image_path` TEXT NULL,
    `banner_path` TEXT NULL,
    `is_featured` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_568a3d1c72` (`business_id`, `slug`),
    KEY `idx_categories_967a2b1987` (`business_id`, `parent_id`, `sort_order`),
    KEY `idx_categories_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` TEXT NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `phone` TEXT NULL,
    `subject` TEXT NOT NULL,
    `message` TEXT NOT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'new',
    `ip_address` TEXT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_contact_messages_9acb44549b` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_analytics` (
    `business_id` BIGINT NOT NULL,
    `stat_date` VARCHAR(191) NOT NULL,
    `page_views` INT NOT NULL DEFAULT 0,
    `product_views` INT NOT NULL DEFAULT 0,
    `whatsapp_clicks` INT NOT NULL DEFAULT 0,
    `checkout_starts` INT NOT NULL DEFAULT 0,
    `paid_orders` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`business_id`, `stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `discount_codes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `code` VARCHAR(191) NOT NULL,
    `discount_type` TEXT NOT NULL,
    `discount_value` INT NOT NULL DEFAULT 10,
    `min_order_kobo` BIGINT NOT NULL DEFAULT 0,
    `max_uses` INT NULL,
    `uses_count` INT NOT NULL DEFAULT 0,
    `allow_ai` INT NOT NULL DEFAULT 0,
    `is_active` INT NOT NULL DEFAULT 1,
    `ends_at` TEXT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_discount_codes_8416f6edf2` (`business_id`, `code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dispute_cases` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `thread_id` BIGINT NOT NULL,
    `business_id` BIGINT NOT NULL,
    `order_id` BIGINT NULL,
    `reason` TEXT NOT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'open',
    `outcome` TEXT NULL,
    `merchant_deadline_at` TEXT NULL,
    `refund_status` TEXT NOT NULL,
    `refund_reference` TEXT NULL,
    `refund_amount_kobo` BIGINT NULL,
    `admin_note` TEXT NULL,
    `resolved_by_admin_id` BIGINT NULL,
    `resolved_at` TEXT NULL,
    `retaliation_blocked` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_dispute_cases_e3464c971b` (`thread_id`),
    KEY `idx_dispute_cases_7621b6f3a0` (`business_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_verifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT NOT NULL,
    `token_hash` VARCHAR(191) NOT NULL,
    `expires_at` TEXT NOT NULL,
    `used_at` TEXT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_email_verifications_1d8559b306` (`token_hash`),
    KEY `idx_email_verifications_18624dd36f` (`user_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `enquiries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `customer_name` TEXT NOT NULL,
    `phone` TEXT NOT NULL,
    `message` TEXT NOT NULL,
    `source` TEXT NOT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'new',
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_enquiries_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `flash_sales` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `title` TEXT NOT NULL,
    `subtitle` TEXT NULL,
    `starts_at` TEXT NULL,
    `ends_at` TEXT NOT NULL,
    `is_active` INT NOT NULL DEFAULT 1,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `help_article_votes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `article_id` BIGINT NOT NULL,
    `voter_key` VARCHAR(191) NOT NULL,
    `is_helpful` INT NOT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_help_article_votes_ca341cd15c` (`article_id`, `voter_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `help_articles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(191) NOT NULL,
    `category` TEXT NOT NULL,
    `title` TEXT NOT NULL,
    `summary` TEXT NOT NULL,
    `body` LONGTEXT NOT NULL,
    `is_published` INT NOT NULL DEFAULT 1,
    `helpful_yes` INT NOT NULL DEFAULT 0,
    `helpful_no` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_help_articles_2dbcba41b9` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kyc_submissions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `document_type` TEXT NOT NULL,
    `document_path` TEXT NOT NULL,
    `id_number` TEXT NULL,
    `nin_ciphertext` TEXT NULL,
    `nin_iv` TEXT NULL,
    `nin_tag` TEXT NULL,
    `nin_hmac` VARCHAR(191) NULL,
    `nin_last3` TEXT NULL,
    `full_name` TEXT NULL,
    `dob` TEXT NULL,
    `phone` TEXT NULL,
    `residential_address` TEXT NULL,
    `business_type` TEXT NOT NULL,
    `business_name` TEXT NULL,
    `cac_number` TEXT NULL,
    `business_address` TEXT NULL,
    `nin_doc_path` TEXT NULL,
    `selfie_doc_path` TEXT NULL,
    `cac_doc_path` TEXT NULL,
    `payout_bank_code` TEXT NULL,
    `payout_bank_name` TEXT NULL,
    `payout_account_last4` TEXT NULL,
    `payout_account_name` TEXT NULL,
    `current_step` INT NOT NULL DEFAULT 1,
    `consent_at` TEXT NULL,
    `resubmit_count` INT NOT NULL DEFAULT 0,
    `status` VARCHAR(191) NOT NULL DEFAULT 'in_progress',
    `reviewer_note` TEXT NULL,
    `decision_message` TEXT NULL,
    `admin_checklist_json` LONGTEXT NULL,
    `reviewed_by` INT NULL,
    `reviewed_at` TEXT NULL,
    `submitted_at` TEXT NULL,
    `created_at` VARCHAR(191) NOT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_kyc_submissions_c481f1f0db` (`nin_hmac`),
    KEY `idx_kyc_submissions_f73cd60e04` (`status`, `created_at`),
    KEY `idx_kyc_submissions_40a6a1deb0` (`business_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legal_pages` (
    `slug` VARCHAR(191) NULL,
    `title` TEXT NOT NULL,
    `content` LONGTEXT NOT NULL,
    `updated_by` INT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `merchant_strikes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `dispute_id` BIGINT NULL,
    `action_type` TEXT NOT NULL,
    `reason` TEXT NOT NULL,
    `is_active` INT NOT NULL DEFAULT 1,
    `created_by_admin_id` BIGINT NULL,
    `reversed_at` TEXT NULL,
    `reversed_by_admin_id` BIGINT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `migrations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(191) NOT NULL,
    `ran_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_migrations_b068931cc4` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT NOT NULL,
    `business_id` BIGINT NOT NULL,
    `product_id` BIGINT NULL,
    `product_name` TEXT NOT NULL,
    `variant_text` TEXT NULL,
    `unit_price_kobo` BIGINT NOT NULL,
    `quantity` INT NOT NULL,
    `line_total_kobo` BIGINT NOT NULL,
    `variant_id` BIGINT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_2f4e4ac403` (`business_id`),
    KEY `idx_order_items_69dfcb0723` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `order_number` VARCHAR(191) NOT NULL,
    `status_token` VARCHAR(191) NOT NULL,
    `paystack_reference` VARCHAR(191) NOT NULL,
    `buyer_name` TEXT NOT NULL,
    `buyer_phone` TEXT NOT NULL,
    `buyer_email` TEXT NOT NULL,
    `delivery_address` TEXT NOT NULL,
    `delivery_city` TEXT NOT NULL,
    `delivery_state` TEXT NOT NULL,
    `delivery_note` TEXT NULL,
    `subtotal_kobo` BIGINT NOT NULL,
    `platform_fee_kobo` BIGINT NOT NULL,
    `merchant_share_kobo` BIGINT NOT NULL,
    `total_kobo` BIGINT NOT NULL,
    `fee_bps_applied` INT NOT NULL DEFAULT 0,
    `subaccount_code` TEXT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'pending',
    `paid_at` TEXT NULL,
    `stock_reduced` INT NOT NULL DEFAULT 0,
    `dispute_note` TEXT NULL,
    `refund_note` TEXT NULL,
    `admin_note` TEXT NULL,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `delivery_method` TEXT NOT NULL,
    `delivery_area` TEXT NULL,
    `delivery_fee_kobo` BIGINT NOT NULL DEFAULT 0,
    `discount_code` TEXT NULL,
    `discount_kobo` BIGINT NOT NULL DEFAULT 0,
    `is_gift` INT NOT NULL DEFAULT 0,
    `gift_wrap_fee_kobo` BIGINT NOT NULL DEFAULT 0,
    `gift_note` TEXT NULL,
    `gift_recipient_name` TEXT NULL,
    `gift_recipient_phone` TEXT NULL,
    `gift_recipient_address` TEXT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_00518b1548` (`status_token`),
    UNIQUE KEY `uq_orders_5f730b6e30` (`paystack_reference`),
    UNIQUE KEY `uq_orders_a89db12782` (`order_number`),
    KEY `idx_orders_9acb44549b` (`status`),
    KEY `idx_orders_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `page_settings` (
    `business_id` BIGINT NULL,
    `draft_json` LONGTEXT NOT NULL,
    `published_json` LONGTEXT NOT NULL,
    `revision` INT NOT NULL DEFAULT 1,
    `updated_at` TEXT NOT NULL,
    `published_at` TEXT NOT NULL,
    PRIMARY KEY (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `page_versions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `version_number` INT NOT NULL,
    `snapshot_json` LONGTEXT NOT NULL,
    `created_by` INT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_page_versions_40a6a1deb0` (`business_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_logos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `name` TEXT NOT NULL,
    `url` TEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT NOT NULL,
    `token_hash` VARCHAR(191) NOT NULL,
    `expires_at` VARCHAR(191) NOT NULL,
    `used_at` TEXT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_password_resets_1d8559b306` (`token_hash`),
    KEY `idx_password_resets_81aefa792b` (`expires_at`),
    KEY `idx_password_resets_e8701ad48b` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paystack_events` (
    `reference` VARCHAR(191) NULL,
    `event_type` TEXT NOT NULL,
    `status` VARCHAR(191) NOT NULL,
    `processed_at` TEXT NOT NULL,
    PRIMARY KEY (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `plans` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(191) NOT NULL,
    `name` TEXT NOT NULL,
    `monthly_kobo` BIGINT NOT NULL DEFAULT 0,
    `yearly_kobo` BIGINT NOT NULL DEFAULT 0,
    `max_items` INT NOT NULL DEFAULT 10,
    `allow_custom_color` INT NOT NULL DEFAULT 0,
    `allow_ai_tools` INT NOT NULL DEFAULT 0,
    `is_active` INT NOT NULL DEFAULT 1,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `max_images` INT NOT NULL DEFAULT 6,
    `allow_remove_branding` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_plans_c13367945d` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `platform_settings` (
    `setting_key` VARCHAR(191) NULL,
    `setting_value` TEXT NOT NULL,
    `updated_by` INT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `portfolio_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `title` TEXT NOT NULL,
    `description` LONGTEXT NULL,
    `image_path` TEXT NOT NULL,
    `client_name` TEXT NULL,
    `completed_on` TEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `category` TEXT NULL,
    `is_featured` INT NOT NULL DEFAULT 0,
    `slug` VARCHAR(191) NULL,
    `challenge` TEXT NULL,
    `outcome` TEXT NULL,
    `gallery_json` LONGTEXT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_portfolio_items_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_daily_views` (
    `business_id` BIGINT NOT NULL,
    `product_id` BIGINT NOT NULL,
    `stat_date` VARCHAR(191) NOT NULL,
    `views` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`business_id`, `product_id`, `stat_date`),
    KEY `idx_product_daily_views_a0c1680108` (`business_id`, `stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_images` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `product_id` BIGINT NOT NULL,
    `image_path` TEXT NOT NULL,
    `alt_text` TEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    `src_480` TEXT NULL,
    `src_960` TEXT NULL,
    `src_1600` TEXT NULL,
    `blur_data` LONGTEXT NULL,
    `focal_x` INT NOT NULL DEFAULT 50,
    `focal_y` INT NOT NULL DEFAULT 50,
    `variant_value` TEXT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_product_images_9bea82def8` (`product_id`),
    KEY `idx_product_images_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_option_groups` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `product_id` BIGINT NOT NULL,
    `name` TEXT NOT NULL,
    `display_type` TEXT NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_product_option_groups_41955e2c53` (`business_id`, `product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_option_values` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `product_id` BIGINT NOT NULL,
    `group_id` BIGINT NOT NULL,
    `value` TEXT NOT NULL,
    `swatch_hex` TEXT NULL,
    `swatch_image` TEXT NULL,
    `images_json` LONGTEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_product_option_values_575a672fda` (`business_id`, `group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_questions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `product_id` BIGINT NOT NULL,
    `author_name` TEXT NOT NULL,
    `question` TEXT NOT NULL,
    `answer` TEXT NULL,
    `is_approved` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_product_questions_09db7b1a6f` (`business_id`, `product_id`, `is_approved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_reviews` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `product_id` BIGINT NULL,
    `service_id` BIGINT NULL,
    `author_name` TEXT NOT NULL,
    `rating` INT NOT NULL,
    `title` TEXT NULL,
    `body` LONGTEXT NOT NULL,
    `photo_path` TEXT NULL,
    `is_verified_buyer` INT NOT NULL DEFAULT 0,
    `is_sample` INT NOT NULL DEFAULT 0,
    `is_approved` INT NOT NULL DEFAULT 0,
    `merchant_reply` TEXT NULL,
    `helpful_count` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_product_reviews_09db7b1a6f` (`business_id`, `product_id`, `is_approved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_variants` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `product_id` BIGINT NOT NULL,
    `name` TEXT NOT NULL,
    `price_delta_kobo` BIGINT NOT NULL DEFAULT 0,
    `stock_qty` INT NULL,
    `is_active` INT NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `sku` TEXT NULL,
    `compare_at_kobo` BIGINT NULL,
    `image_path` TEXT NULL,
    `src_480` TEXT NULL,
    `src_960` TEXT NULL,
    `blur_data` LONGTEXT NULL,
    `is_default` INT NOT NULL DEFAULT 0,
    `option_values_json` LONGTEXT NULL,
    `swatch_hex` TEXT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_product_variants_69b5be1eb5` (`business_id`, `product_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `category_id` BIGINT NULL,
    `name` TEXT NOT NULL,
    `slug` VARCHAR(191) NOT NULL,
    `description` LONGTEXT NULL,
    `price_kobo` BIGINT NOT NULL DEFAULT 0,
    `compare_at_kobo` BIGINT NULL,
    `is_available` INT NOT NULL DEFAULT 1,
    `is_featured` INT NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `variants_text` TEXT NULL,
    `seo_description` TEXT NULL,
    `stock_qty` INT NULL,
    `brand` TEXT NULL,
    `short_description` TEXT NULL,
    `highlights_json` LONGTEXT NULL,
    `specs_json` LONGTEXT NULL,
    `materials_care` TEXT NULL,
    `size_guide` TEXT NULL,
    `tags` TEXT NULL,
    `video_url` TEXT NULL,
    `weight_grams` INT NULL,
    `delivery_note` TEXT NULL,
    `free_delivery` INT NOT NULL DEFAULT 0,
    `gift_wrap_allowed` INT NOT NULL DEFAULT 1,
    `cost_kobo` BIGINT NULL,
    `sku` TEXT NULL,
    `low_stock_alert` INT NOT NULL DEFAULT 3,
    `status` VARCHAR(191) NOT NULL DEFAULT 'published',
    `is_new` INT NOT NULL DEFAULT 0,
    `is_best_seller` INT NOT NULL DEFAULT 0,
    `sale_starts_at` TEXT NULL,
    `sale_ends_at` TEXT NULL,
    `sale_claimed_qty` INT NOT NULL DEFAULT 0,
    `sale_stock_cap` INT NOT NULL DEFAULT 0,
    `rating_avg` DOUBLE NOT NULL DEFAULT 0,
    `rating_count` INT NOT NULL DEFAULT 0,
    `seo_title` TEXT NULL,
    `sold_count` INT NOT NULL DEFAULT 0,
    `hidden_by_plan` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_568a3d1c72` (`business_id`, `slug`),
    KEY `idx_products_568a3d1c72` (`business_id`, `slug`),
    KEY `idx_products_5877bb7b8e` (`business_id`, `is_available`, `is_featured`),
    KEY `idx_products_22b0e8abbf` (`business_id`, `category_id`, `price_kobo`),
    KEY `idx_products_b583a6293f` (`category_id`),
    KEY `idx_products_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rate_limits` (
    `bucket_key` VARCHAR(191) NULL,
    `scope` TEXT NOT NULL,
    `attempts` INT NOT NULL DEFAULT 0,
    `reset_at` INT NOT NULL,
    `updated_at` INT NOT NULL,
    PRIMARY KEY (`bucket_key`),
    KEY `idx_rate_limits_21fab099d3` (`reset_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_variants` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `service_id` BIGINT NOT NULL,
    `name` TEXT NOT NULL,
    `price_delta_kobo` BIGINT NOT NULL DEFAULT 0,
    `duration_label` TEXT NULL,
    `is_active` INT NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `image_path` TEXT NULL,
    `description` LONGTEXT NULL,
    `included_json` LONGTEXT NULL,
    `is_recommended` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_service_variants_84280198bc` (`business_id`, `service_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `services` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `category_id` BIGINT NULL,
    `name` TEXT NOT NULL,
    `slug` VARCHAR(191) NOT NULL,
    `description` LONGTEXT NULL,
    `price_kobo` BIGINT NULL,
    `price_label` TEXT NULL,
    `duration_label` TEXT NULL,
    `is_active` INT NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `image_path` TEXT NULL,
    `is_featured` INT NOT NULL DEFAULT 0,
    `category` TEXT NULL,
    `short_description` TEXT NULL,
    `gallery_json` LONGTEXT NULL,
    `addons_json` LONGTEXT NULL,
    `included_json` LONGTEXT NULL,
    `process_json` LONGTEXT NULL,
    `faqs_json` LONGTEXT NULL,
    `booking_deposit_kobo` BIGINT NOT NULL DEFAULT 0,
    `booking_note` TEXT NULL,
    `seo_title` TEXT NULL,
    `seo_description` TEXT NULL,
    `hidden_by_plan` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_services_568a3d1c72` (`business_id`, `slug`),
    KEY `idx_services_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_alerts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `product_id` BIGINT NOT NULL,
    `variant_id` BIGINT NULL,
    `contact_value` TEXT NOT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_reports` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `reporter_name` TEXT NOT NULL,
    `reporter_email` TEXT NULL,
    `reason` TEXT NOT NULL,
    `details` LONGTEXT NOT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'open',
    `admin_note` TEXT NULL,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_store_reports_dc91ed4b34` (`status`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subscription_reminders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `subscription_id` BIGINT NOT NULL,
    `reminder_type` VARCHAR(191) NOT NULL,
    `sent_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_subscription_reminders_77c1f28b1a` (`subscription_id`, `reminder_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subscriptions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `plan_id` BIGINT NOT NULL,
    `billing_cycle` VARCHAR(191) NOT NULL,
    `amount_kobo` BIGINT NOT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'pending',
    `paystack_reference` VARCHAR(191) NULL,
    `paystack_subscription_code` TEXT NULL,
    `starts_at` TEXT NULL,
    `ends_at` TEXT NULL,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_subscriptions_5f730b6e30` (`paystack_reference`),
    KEY `idx_subscriptions_9acb44549b` (`status`),
    KEY `idx_subscriptions_2f4e4ac403` (`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_attachments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `thread_id` BIGINT NOT NULL,
    `message_id` BIGINT NULL,
    `stored_filename` TEXT NOT NULL,
    `original_name` TEXT NOT NULL,
    `mime_type` TEXT NOT NULL,
    `file_size` INT NOT NULL,
    `uploaded_by_role` TEXT NOT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_support_attachments_e3464c971b` (`thread_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_events` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `thread_id` BIGINT NOT NULL,
    `actor_role` TEXT NOT NULL,
    `actor_user_id` BIGINT NULL,
    `event_type` TEXT NOT NULL,
    `meta_json` LONGTEXT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_support_events_0a46ea3d99` (`thread_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `thread_id` BIGINT NOT NULL,
    `sender_role` TEXT NOT NULL,
    `sender_user_id` BIGINT NULL,
    `sender_name` TEXT NOT NULL,
    `body` LONGTEXT NOT NULL,
    `is_internal_note` INT NOT NULL DEFAULT 0,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_support_messages_0a46ea3d99` (`thread_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_threads` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reference` VARCHAR(191) NOT NULL,
    `channel` VARCHAR(191) NOT NULL,
    `business_id` BIGINT NULL,
    `user_id` BIGINT NULL,
    `order_id` BIGINT NULL,
    `product_id` BIGINT NULL,
    `service_id` BIGINT NULL,
    `assigned_admin_id` BIGINT NULL,
    `category` TEXT NOT NULL,
    `priority` VARCHAR(191) NOT NULL DEFAULT 'normal',
    `subject` TEXT NOT NULL,
    `status` VARCHAR(191) NOT NULL DEFAULT 'open',
    `requester_name` TEXT NULL,
    `requester_email` TEXT NULL,
    `requester_phone` TEXT NULL,
    `access_token` VARCHAR(191) NOT NULL,
    `is_escalated` INT NOT NULL DEFAULT 0,
    `is_public_qa` INT NOT NULL DEFAULT 0,
    `merged_into_id` BIGINT NULL,
    `plan_tier` TEXT NULL,
    `unread_for_staff` INT NOT NULL DEFAULT 0,
    `unread_for_merchant` INT NOT NULL DEFAULT 0,
    `unread_for_customer` INT NOT NULL DEFAULT 0,
    `first_response_at` TEXT NULL,
    `resolved_at` TEXT NULL,
    `last_message_at` TEXT NOT NULL,
    `last_reminded_at` TEXT NULL,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_support_threads_d86c828583` (`access_token`),
    UNIQUE KEY `uq_support_threads_b8af13ea9c` (`reference`),
    KEY `idx_support_threads_d86c828583` (`access_token`),
    KEY `idx_support_threads_a4f620f254` (`business_id`, `channel`),
    KEY `idx_support_threads_e174ff599c` (`channel`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `team_members` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `name` TEXT NOT NULL,
    `role` VARCHAR(191) NOT NULL,
    `bio` TEXT NULL,
    `image_path` TEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_identities` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT NOT NULL,
    `provider` VARCHAR(191) NOT NULL,
    `provider_sub` VARCHAR(191) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `created_at` TEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_identities_44aa39d5d3` (`provider`, `provider_sub`),
    KEY `idx_user_identities_e8701ad48b` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` TEXT NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `password_hash` TEXT NOT NULL,
    `role` VARCHAR(191) NOT NULL DEFAULT 'merchant',
    `status` VARCHAR(191) NOT NULL DEFAULT 'active',
    `email_verified_at` TEXT NULL,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `terms_accepted_at` TEXT NULL,
    `totp_secret` TEXT NULL,
    `totp_enabled` INT NOT NULL DEFAULT 0,
    `deletion_requested_at` TEXT NULL,
    `deletion_scheduled_at` TEXT NULL,
    `has_password` INT NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_0c83f57c78` (`email`),
    KEY `idx_users_5c6e5344ec` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
