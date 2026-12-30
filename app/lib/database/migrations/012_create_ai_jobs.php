<?php
declare(strict_types=1);

/**
 * Purpose: Create the ai_jobs table tracking server-side Groq AI assistant jobs per business.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates ai_jobs table and business_id index if absent.
 * Security notes: Never stores API keys or raw auth headers; scoped by business_id.
 * Uses: app/lib/database/run_migrations.php, businesses table.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS ai_jobs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            job_type TEXT NOT NULL,
            prompt_summary TEXT NOT NULL,
            result_text TEXT NULL,
            status TEXT NOT NULL DEFAULT 'queued' CHECK (status IN ('queued', 'running', 'completed', 'failed')),
            error_message TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_ai_jobs_business_id ON ai_jobs (business_id)');
};
