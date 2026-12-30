<?php
declare(strict_types=1);

/**
 * Purpose: Front controller handling every HTTP request routed into public/.
 * Inputs: Incoming PHP HTTP request globals and .env / app/config/app_settings.php.
 * Outputs: Sends security headers, runs migrations, and dispatches one route action.
 * Security notes: Boots hardened sessions, CSP headers, and safe error handling before dispatch.
 * Uses: vendor/autoload.php, app/lib/http/load_helpers.php, app/config/app_settings.php.
 */

$basePath = dirname(__DIR__);

// Load Composer packages, core single-purpose helpers, and env-backed settings.
require_once $basePath . '/vendor/autoload.php';
require_once $basePath . '/app/lib/http/load_helpers.php';
require_once $basePath . '/app/config/app_settings.php';

load_helpers($basePath);
load_env($basePath);
$settings = load_app_settings($basePath);

// Register friendly error handling, session hardening, and HTTP security headers on every request.
handle_error($settings);
start_secure_session($settings);
send_security_headers((bool) $settings['is_production']);

// Open database (SQLite or MySQL per DB_DRIVER), apply pending migrations, seed default plans, and bootstrap first admin.
$pdo = connect_database($settings['db']);
run_migrations($pdo, (string) $settings['paths']['migrations']);
seed_plans_table($pdo, $basePath);
ensure_first_admin($pdo, $settings);

// Hand off to FastRoute using the single route table in app/config/routes.php.
dispatch_route($basePath, $settings, $pdo);
