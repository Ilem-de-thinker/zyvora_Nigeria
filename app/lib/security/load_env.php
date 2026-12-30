<?php
declare(strict_types=1);

/**
 * Purpose: Load environment variables from the project root .env file using phpdotenv.
 * Inputs: $basePath (string) project root directory path.
 * Outputs: None; populates $_ENV and $_SERVER when .env exists.
 * Security notes: Missing .env is allowed so production hosts can inject env vars directly; never logs secret values.
 * Uses: vendor/autoload.php (vlucas/phpdotenv).
 */

use Dotenv\Dotenv;

/**
 * Load .env into the PHP environment without throwing when the file is absent.
 *
 * @param string $basePath Absolute path to the project root directory.
 * @return void
 */
function load_env(string $basePath): void
{
    $envFile = rtrim($basePath, '/') . '/.env';

    // Skip silently if no .env file is present so server-level env vars still work.
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }

    // safeLoad avoids crashing when optional variables are not set yet.
    $dotenv = Dotenv::createImmutable(rtrim($basePath, '/'));
    $dotenv->safeLoad();
}
