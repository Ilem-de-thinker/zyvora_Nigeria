<?php
declare(strict_types=1);

/**
 * Purpose: Migration 032 — Create unified 3-channel support system tables, dispute cases,
 *          merchant strikes, help centre (seeded with 15 articles), canned replies, and support settings.
 * Inputs: $pdo (PDO) SQLite database connection.
 * Outputs: Creates 9 tables with indexes and idempotent seed rows.
 * Security notes: Safe inside outer migration transactions; enforces strict foreign keys and status allowlists.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS support_threads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reference TEXT NOT NULL UNIQUE,
            channel TEXT NOT NULL CHECK (channel IN ('merchant_support', 'customer_merchant', 'store_report', 'dispute')),
            business_id INTEGER NULL,
            user_id INTEGER NULL,
            order_id INTEGER NULL,
            product_id INTEGER NULL,
            service_id INTEGER NULL,
            assigned_admin_id INTEGER NULL,
            category TEXT NOT NULL DEFAULT 'other',
            priority TEXT NOT NULL DEFAULT 'normal' CHECK (priority IN ('low', 'normal', 'high', 'urgent')),
            subject TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'waiting_on_customer', 'waiting_on_support', 'resolved', 'closed')),
            requester_name TEXT NULL,
            requester_email TEXT NULL,
            requester_phone TEXT NULL,
            access_token TEXT NOT NULL UNIQUE,
            is_escalated INTEGER NOT NULL DEFAULT 0,
            is_public_qa INTEGER NOT NULL DEFAULT 0,
            merged_into_id INTEGER NULL,
            plan_tier TEXT NULL,
            unread_for_staff INTEGER NOT NULL DEFAULT 0,
            unread_for_merchant INTEGER NOT NULL DEFAULT 0,
            unread_for_customer INTEGER NOT NULL DEFAULT 0,
            first_response_at TEXT NULL,
            resolved_at TEXT NULL,
            last_message_at TEXT NOT NULL,
            last_reminded_at TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE SET NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_support_threads_channel ON support_threads(channel, status)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_support_threads_biz ON support_threads(business_id, channel)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_support_threads_token ON support_threads(access_token)');

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS support_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            thread_id INTEGER NOT NULL,
            sender_role TEXT NOT NULL CHECK (sender_role IN ('customer', 'merchant', 'admin', 'system')),
            sender_user_id INTEGER NULL,
            sender_name TEXT NOT NULL,
            body TEXT NOT NULL,
            is_internal_note INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            FOREIGN KEY (thread_id) REFERENCES support_threads(id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_support_messages_thread ON support_messages(thread_id, id)');

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS support_attachments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            thread_id INTEGER NOT NULL,
            message_id INTEGER NULL,
            stored_filename TEXT NOT NULL,
            original_name TEXT NOT NULL,
            mime_type TEXT NOT NULL,
            file_size INTEGER NOT NULL,
            uploaded_by_role TEXT NOT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (thread_id) REFERENCES support_threads(id) ON DELETE CASCADE,
            FOREIGN KEY (message_id) REFERENCES support_messages(id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_support_attachments_thread ON support_attachments(thread_id)');

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS support_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            thread_id INTEGER NOT NULL,
            actor_role TEXT NOT NULL,
            actor_user_id INTEGER NULL,
            event_type TEXT NOT NULL,
            meta_json TEXT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (thread_id) REFERENCES support_threads(id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_support_events_thread ON support_events(thread_id, id)');

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS help_articles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            category TEXT NOT NULL,
            title TEXT NOT NULL,
            summary TEXT NOT NULL,
            body TEXT NOT NULL,
            is_published INTEGER NOT NULL DEFAULT 1,
            helpful_yes INTEGER NOT NULL DEFAULT 0,
            helpful_no INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS help_article_votes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            article_id INTEGER NOT NULL,
            voter_key TEXT NOT NULL,
            is_helpful INTEGER NOT NULL,
            created_at TEXT NOT NULL,
            UNIQUE (article_id, voter_key),
            FOREIGN KEY (article_id) REFERENCES help_articles(id) ON DELETE CASCADE
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS canned_replies (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            scope TEXT NOT NULL CHECK (scope IN ('admin', 'merchant')),
            business_id INTEGER NULL,
            title TEXT NOT NULL,
            body TEXT NOT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS dispute_cases (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            thread_id INTEGER NOT NULL UNIQUE,
            business_id INTEGER NOT NULL,
            order_id INTEGER NULL,
            reason TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'awaiting_merchant', 'under_review', 'more_info_needed', 'resolved', 'closed')),
            outcome TEXT NULL CHECK (outcome IS NULL OR outcome IN ('dismissed', 'resolved_between_parties', 'refund_buyer', 'replacement_required', 'merchant_warned', 'merchant_restricted')),
            merchant_deadline_at TEXT NULL,
            refund_status TEXT NOT NULL DEFAULT 'none' CHECK (refund_status IN ('none', 'pending', 'refunded_paystack', 'manual_required', 'manual_completed', 'failed')),
            refund_reference TEXT NULL,
            refund_amount_kobo INTEGER NULL,
            admin_note TEXT NULL,
            resolved_by_admin_id INTEGER NULL,
            resolved_at TEXT NULL,
            retaliation_blocked INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (thread_id) REFERENCES support_threads(id) ON DELETE CASCADE,
            FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_dispute_cases_biz ON dispute_cases(business_id, status)');

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS merchant_strikes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            dispute_id INTEGER NULL,
            action_type TEXT NOT NULL CHECK (action_type IN ('warning', 'hide_products', 'disable_payments', 'suspend_store')),
            reason TEXT NOT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_by_admin_id INTEGER NULL,
            reversed_at TEXT NULL,
            reversed_by_admin_id INTEGER NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
        )"
    );

    // Seed default support settings in platform_settings if missing.
    $defaults = [
        'support_email' => 'support@zyvora.com.ng',
        'support_whatsapp' => '',
        'support_hours' => 'Mon–Sat, 9:00am–6:00pm WAT',
        'sla_first_response_hours' => '4',
        'sla_resolution_hours' => '48',
        'escalation_after_hours' => '72',
        'dispute_window_hours' => '72',
    ];
    $now = gmdate('c');
    $setStmt = $pdo->prepare(
        'INSERT OR IGNORE INTO platform_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :now)'
    );
    foreach ($defaults as $k => $v) {
        $setStmt->execute([':k' => $k, ':v' => $v, ':now' => $now]);
    }

    // Seed 15 useful Nigerian merchant & buyer Help Centre articles.
    $articleCount = (int) $pdo->query('SELECT COUNT(*) FROM help_articles')->fetchColumn();
    if ($articleCount === 0) {
        $articles = [
            ['getting-started-free-plan', 'store_setup', 'How the free Starter plan works', 'Your Starter store stays live forever with zero monthly cost.', 'Create your business account, add your products or services, and share your link right away. Starter never pauses for non-payment—paid plans simply unlock larger catalogues, extra themes, and priority support.'],
            ['adding-your-first-products', 'store_setup', 'How to add products and clear photos', 'Upload bright photos, Naira prices, and stock counts in minutes.', 'Open Products in your dashboard, tap Add product, upload clear JPEG, PNG, or WebP images, enter your price in Naira, and choose a category so buyers can scan your store effortlessly.'],
            ['customising-your-page-editor', 'store_setup', 'Styling your brand in Page editor', 'Pick colours, fonts, presets, and section order with live preview.', 'Go to Page editor to choose a preset or set your own brand colour, headline font, hero slides, and section layout. Draft changes save automatically and only appear publicly when you publish.'],
            ['connecting-whatsapp-number', 'store_setup', 'Setting up your Nigerian 234 WhatsApp number', 'Ensure buyers can reach you in one tap with prefilled messages.', 'Enter your active Nigerian mobile number (for example 0803... or 234803...) in Settings. We format it automatically so every product, order, and enquiry opens WhatsApp smoothly.'],
            ['kyc-verification-requirements', 'kyc', 'What you need for KYC verification', 'Verify your identity once to enable online card and transfer checkout.', 'Open Verification in your dashboard and submit your 11-digit NIN, a clear photo of your NIN slip or card, and a matching selfie. CAC certificate is optional for registered businesses. Documents are encrypted and stored privately.'],
            ['why-kyc-is-encrypted', 'kyc', 'How Zyvora protects your NIN and documents', 'AES-256 encryption, private storage, and retention cleanup.', 'Your NIN is encrypted at rest and only the last 3 digits appear in normal views. Uploaded IDs live outside the public web folder and are automatically purged after the retention period once rejected, revoked, or abandoned.'],
            ['setting-up-paystack-payouts', 'payments', 'Connecting your bank account for payouts', 'Receive direct Naira settlements after KYC approval.', 'Once KYC is approved, visit Payouts, choose your Nigerian bank, verify your account name, and enable online checkout. Paid orders split cleanly according to the published platform fee schedule.'],
            ['understanding-payment-fees', 'payments', 'How transaction and platform fees work', 'Clear Naira fees shown before every online order.', 'WhatsApp-only orders incur zero Zyvora fee. Online Paystack checkout orders show the applicable platform fee transparently in your Payouts dashboard and transaction history.'],
            ['managing-customer-orders', 'payments', 'Processing, shipping, and updating order statuses', 'Keep buyers informed from payment to delivery.', 'Open Orders to view paid orders, copy delivery details, and update statuses (Processing, Shipped, Delivered). Buyers receive automatic email updates with their order status link.'],
            ['handling-customer-messages', 'other', 'Replying fast in Customer Support Inbox', 'Faster replies earn a response-time badge on your storefront.', 'Every customer question, order issue, and service enquiry arrives in Customer Support. Use saved canned replies for common answers and watch your storefront show how quickly you typically respond.'],
            ['how-disputes-work', 'payments', 'How buyer disputes and escalations work', 'A fair 72-hour response process for both buyers and sellers.', 'If a buyer escalates an order issue to Zyvora, you have 72 hours (configurable by admin) to share tracking proof or offer a solution. Unanswered or upheld disputes can lead to refunds or store restrictions.'],
            ['billing-and-plan-upgrades', 'billing', 'Upgrading, renewing, or moving back to Starter', 'Flexible monthly and yearly Naira billing with no surprises.', 'Upgrade anytime under Billing using Paystack. If a paid subscription lapses after its grace period, your store automatically returns to the Starter plan instead of going offline.'],
            ['troubleshooting-login-google', 'technical', 'Signing in with Google and adding a password', 'Link your Google account safely in Settings.', 'Click Continue with Google to create or access your account with a verified email. Google-only accounts can add a backup password in Settings before unlinking Google.'],
            ['reporting-scams-or-abuse', 'report_abuse', 'How to report fraud, counterfeit items, or abuse', 'Help keep Nigerian online shopping safe.', 'Use Report this store on any storefront footer or submit a Report Abuse ticket from your dashboard with screenshots or receipts. Our moderation team reviews every report promptly.'],
            ['exporting-your-store-data', 'technical', 'Downloading your store backup and CSV exports', 'Your business data stays portable anytime.', 'Download your products, orders, and enquiries as CSV files from their respective pages, or export a full JSON archive under Settings → Download my data.'],
        ];
        $artStmt = $pdo->prepare(
            'INSERT INTO help_articles (slug, category, title, summary, body, is_published, created_at, updated_at)
             VALUES (:slug, :cat, :title, :summary, :body, 1, :created_at, :updated_at)'
        );
        foreach ($articles as [$slug, $cat, $title, $summary, $body]) {
            $artStmt->execute([
                ':slug' => $slug,
                ':cat' => $cat,
                ':title' => $title,
                ':summary' => $summary,
                ':body' => $body,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }
    }

    // Seed starter canned replies for admins and global merchant defaults.
    $cannedCount = (int) $pdo->query('SELECT COUNT(*) FROM canned_replies')->fetchColumn();
    if ($cannedCount === 0) {
        $canned = [
            ['admin', 'Acknowledge ticket', 'Hello {{name}}, thank you for contacting Zyvora NG Support. We have received ticket {{ref}} for {{store}} and our team is reviewing it now.'],
            ['admin', 'Request KYC re-upload', 'Hello {{name}}, please upload a clearer, uncropped photo of your NIN slip/card and a bright selfie so we can complete verification for {{store}}.'],
            ['admin', 'Dispute merchant notice', 'Hello {{name}}, a buyer has escalated order {{order_ref}} to Zyvora. Please reply within 72 hours with delivery proof or a proposed resolution.'],
            ['merchant', 'Order dispatched', 'Hello {{name}}, your order {{order_ref}} has been dispatched! Please reply here if you need tracking details.'],
            ['merchant', 'Item in stock', 'Hello {{name}}, thanks for asking! This item is currently in stock and ready for pickup or delivery.'],
            ['merchant', 'Refund acknowledged', 'Hello {{name}}, we have received your refund request for {{order_ref}} and are confirming details right away.'],
        ];
        $cStmt = $pdo->prepare(
            'INSERT INTO canned_replies (scope, business_id, title, body, created_at, updated_at)
             VALUES (:scope, NULL, :title, :body, :created_at, :updated_at)'
        );
        foreach ($canned as [$scope, $title, $body]) {
            $cStmt->execute([':scope' => $scope, ':title' => $title, ':body' => $body, ':created_at' => $now, ':updated_at' => $now]);
        }
    }
};
