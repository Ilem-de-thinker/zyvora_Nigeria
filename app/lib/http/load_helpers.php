<?php
declare(strict_types=1);

/**
 * Purpose: Load all core plain-function helper files under app/lib/ once per request.
 * Inputs: $basePath (string) project root directory path.
 * Outputs: None; requires each single-purpose helper file.
 * Security notes: Loads only hard-coded static paths inside app/lib/.
 * Uses: app/lib/{security,database,http,text,mail,files}/*.php.
 */

/**
 * Load all approved application helper files from static paths.
 *
 * @param string $basePath Absolute path to the project root directory.
 * @return void
 */
function load_helpers(string $basePath): void
{
    $root = rtrim($basePath, '/');
    $files = [
        '/app/lib/security/load_env.php',
        '/app/lib/security/escape_html.php',
        '/app/lib/security/write_log.php',
        '/app/lib/security/send_error_alert.php',
        '/app/lib/security/start_secure_session.php',
        '/app/lib/security/send_security_headers.php',
        '/app/lib/security/handle_error.php',
        '/app/lib/security/generate_csrf_token.php',
        '/app/lib/security/verify_csrf_token.php',
        '/app/lib/security/verify_post_csrf.php',
        '/app/lib/security/check_rate_limit.php',
        '/app/lib/security/require_login.php',
        '/app/lib/security/require_admin.php',
        '/app/lib/security/write_audit_log.php',
        '/app/lib/security/totp.php',
        '/app/lib/security/kyc_crypto.php',
        '/app/lib/security/verify_nin_with_provider.php',
        '/app/lib/security/google_oauth.php',
        '/app/lib/database/db_helpers.php',
        '/app/lib/database/connect_database.php',
        '/app/lib/database/run_migrations.php',
        '/app/lib/database/seed_plans_table.php',
        '/app/lib/database/ensure_first_admin.php',
        '/app/lib/database/get_user_business.php',
        '/app/lib/database/require_merchant.php',
        '/app/lib/database/check_subscription_status.php',
        '/app/lib/database/activate_subscription.php',
        '/app/lib/database/get_merchant_plan.php',
        '/app/lib/database/enforce_plan_limits.php',
        '/app/lib/database/check_plan_limit.php',
        '/app/lib/database/get_storefront_business.php',
        '/app/lib/database/get_storefront_products.php',
        '/app/lib/database/get_product_variants.php',
        '/app/lib/database/get_service_variants.php',
        '/app/lib/database/get_public_business.php',
        '/app/lib/database/get_business_page_data.php',
        '/app/lib/database/get_legal_page.php',
        '/app/lib/database/get_platform_fee_config.php',
        '/app/lib/database/require_payments_allowed.php',
        '/app/lib/database/is_store_payment_eligible.php',
        '/app/lib/database/complete_order_payment.php',
        '/app/lib/database/load_page_settings.php',
        '/app/lib/database/track_daily_stat.php',
        '/app/lib/database/get_analytics_summary.php',
        '/app/lib/database/sync_products_fts.php',
        '/app/lib/database/search_products_catalog.php',
        '/app/lib/database/support_engine.php',
        '/app/lib/http/redirect_to.php',
        '/app/lib/http/render_view.php',
        '/app/lib/http/render_section.php',
        '/app/lib/http/set_flash_message.php',
        '/app/lib/http/get_flash_message.php',
        '/app/lib/http/json_response.php',
        '/app/lib/http/validate_input.php',
        '/app/lib/http/validate_page_slides.php',
        '/app/lib/http/validate_page_settings.php',
        '/app/lib/http/http_request.php',
        '/app/lib/http/call_api.php',
        '/app/lib/http/get_nigerian_banks.php',
        '/app/lib/http/dispatch_route.php',
        '/app/lib/text/make_slug.php',
        '/app/lib/text/safe_slug.php',
        '/app/lib/text/format_naira.php',
        '/app/lib/text/parse_naira_to_kobo.php',
        '/app/lib/text/calculate_platform_fee.php',
        '/app/lib/text/get_delivery_options.php',
        '/app/lib/text/get_business_locations.php',
        '/app/lib/text/make_whatsapp_link.php',
        '/app/lib/text/normalize_ng_phone.php',
        '/app/lib/text/prepare_plans_view.php',
        '/app/lib/text/get_storefront_theme.php',
        '/app/lib/text/get_storefront_i18n.php',
        '/app/lib/text/get_storefront_content.php',
        '/app/lib/text/pick_readable_text_color.php',
        '/app/lib/text/get_page_defaults.php',
        '/app/lib/text/get_page_presets.php',
        '/app/lib/text/build_theme_css.php',
        '/app/lib/text/render_analytics_svg.php',
        '/app/lib/text/generate_qr_svg.php',
        '/app/lib/text/sanitize_csv_cell.php',
        '/app/lib/text/kyc_name_similarity.php',
        '/app/lib/mail/send_mail.php',
        '/app/lib/mail/send_email.php',
        '/app/lib/mail/send_order_receipt_email.php',
        '/app/lib/mail/send_merchant_order_email.php',
        '/app/lib/mail/send_order_status_email.php',
        '/app/lib/mail/send_expiry_reminder_email.php',
        '/app/lib/files/resize_image.php',
        '/app/lib/files/create_image_variants.php',
        '/app/lib/files/cache_page_css.php',
        '/app/lib/files/parse_products_csv.php',
        '/app/lib/files/kyc_store_document.php',
        '/app/lib/files/support_store_attachment.php',
        '/app/lib/ai/scrub_ai_pii.php',
        '/app/lib/ai/validate_ai_schema.php',
        '/app/lib/ai/is_ai_enabled.php',
        '/app/lib/ai/check_ai_limit.php',
        '/app/lib/ai/call_groq_json.php',
        '/app/lib/ai/transcribe_groq_audio.php',
        '/app/lib/ai/draft_item_from_ai.php',
        '/app/lib/ai/suggest_categories_ai.php',
        '/app/lib/ai/write_description_ai.php',
        '/app/lib/ai/parse_explore_query_ai.php',
        '/app/lib/ai/help_me_buy_ai.php',
    ];

    foreach ($files as $relativePath) {
        require_once $root . $relativePath;
    }
}
