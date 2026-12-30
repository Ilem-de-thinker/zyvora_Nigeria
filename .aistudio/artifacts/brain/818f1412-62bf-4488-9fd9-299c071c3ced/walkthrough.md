# Security Summary

**Reviewed Files**: 14
**Issues Resolved**: 9

### Issues Resolved
| Area | File | Line | What Was Happening | Impact | Status | How It Was Fixed |
|---|---|---|---|---|---|---|
| Broken error logging | `app/actions/auth/verify_email.php`, `app/actions/page_editor/publish_page.php` | 53, 107 | `write_log()` was called without the `$logDir` first argument, writing logs outside `storage/logs/app.log`. | Medium | Fixed | Passed `$settings['paths']['logs']` explicitly with uppercase severity `ERROR`. |
| Shallow log scrubbing & symlink risk | `app/lib/security/write_log.php` | 21–131 | Only top-level context keys were redacted, inline tokens/CR/LF were kept, and symlink targets were not rejected. | High | Fixed | Added recursive secret/PII redaction, token pattern masking, CR/LF stripping, severity allowlisting, symlink rejection, and `0640` permissions. |
| Outbound alert SSRF & DNS rebinding | `app/lib/security/send_error_alert.php` | 177–399 | Webhook checks did not cover IPv6, IPv4-mapped IPv6, embedded userinfo, trailing dots, or blocked internal ports, and DNS was resolved twice; alert cooldown state was unlocked. | High | Fixed | Blocked private/loopback/link-local/ULA IPv4 & IPv6 literals and mapped addresses, userinfo, trailing dots, and sensitive ports; pinned the validated IP via `CURLOPT_RESOLVE`; enforced TLS verification and disabled redirects; added `flock(LOCK_EX)` cooldown locking. |
| Overlapping cron monitoring | `scripts/monitor_logs.php` | 35–43 | Concurrent cron invocations could rotate/alert simultaneously. | Low | Fixed | Added symlink checks and a non-blocking exclusive lock file (`storage/logs/.monitor.lock`). |
| Database path traversal & silent driver fallback | `app/config/app_settings.php` | 51–80 | Invalid `DB_DRIVER` silently fell back to SQLite, and `DB_SQLITE_PATH` allowed paths outside `storage/` or `..` traversal. | High | Fixed | Failed loudly on unsupported `DB_DRIVER`, confined `DB_SQLITE_PATH` inside `storage/` via `realpath`, synced `paths.database`, and restricted `DB_CHARSET` to `utf8mb4`/`utf8mb3`. |
| Database connection hardening | `app/lib/database/connect_database.php` | 36–89 | Missing host/database character validation, no MySQL connection timeout, no SQLite symlink check, and raw PDO exceptions could include DSN details. | Medium | Fixed | Added host/DB regex validation, `PDO::ATTR_TIMEOUT => 5`, SQLite symlink refusal, and credential-safe connection errors. |
| Dynamic SQL builder validation | `app/lib/database/db_helpers.php` | 172–212 | `db_upsert_sql()` trusted caller-supplied table, column, and placeholder strings without validation. | Medium | Fixed | Validated every identifier and placeholder against strict patterns and added `db_database_bytes()` for accurate MySQL sizing on `/admin/health`. |
| Concurrent MySQL bootstrap & fragile SQL split | `app/lib/database/run_migrations.php`, `scripts/migrate_sqlite_to_mysql.php` | 19–223, 35–138 | Naive `;` splitting risked breaking quoted strings/comments, concurrent requests could race schema setup, and migrations loaded full tables into memory. | Medium | Fixed | Added a quote/comment-aware SQL splitter, MySQL `GET_LOCK` advisory locking with guaranteed `FOREIGN_KEY_CHECKS = 1` restoration, streaming batched copy, `--dry-run`, and source/target row-count verification. |
| Partial save data loss & `/health` exposure | `app/actions/dashboard/save_content.php`, `app/lib/text/get_storefront_content.php`, `app/actions/system/show_health.php` | 19–99, 145, 111–160 | Saving Content rebuilt JSON from scratch (clearing unsubmitted keys like opposite-type theme labels or `seo_share_image`) and `/health` HTML showed full details even when `HEALTH_TOKEN` was set. | Medium | Fixed | Merged submitted keys into existing allowed JSON while stripping ASCII control chars and validating `flash_ends_at`; added `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, safe log counting, and `HEALTH_TOKEN` gating on both JSON and HTML details. |

### Safeguards Verified
| Area | File | How It's Protected |
|---|---|---|
| Credentials & Secrets | `.env.example`, `app/config/app_settings.php` | Database credentials, alert targets, and `HEALTH_TOKEN` are read strictly from server environment variables and never exposed in browser code. |
| Parameterized Queries | `app/lib/database/*.php`, `scripts/migrate_sqlite_to_mysql.php` | All runtime queries and SQLite-to-MySQL data inserts use prepared statements with validated identifiers. |
| Output Escaping | `app/views/storefront/themes/*.php`, `app/views/business/themes/*.php` | Every editable theme button and section label is rendered through `escape_html()`. |
| Access Control & Headers | `app/actions/system/show_health.php`, `app/actions/admin/show_platform_health.php` | Admin health requires `require_admin()`; public `/health` hides detailed checks when `HEALTH_TOKEN` is set and returns `nosniff`, `no-referrer`, and `no-store`. |

## PoC Verification

### Outbound Alert Webhook SSRF & IPv6 Bypass
#### Summary
| Field | Value |
|---|---|
| Issue Type | Server-Side Request Forgery (SSRF) / DNS Rebinding |
| Impact | High |
| Affected File | `app/lib/security/send_error_alert.php:177` |
| Test Scenario | `http://[::1]/hook`, `http://[::ffff:127.0.0.1]/hook`, `http://169.254.169.254/latest/meta-data`, `https://user:pass@example.com/hook`, `https://example.com:3306/hook` |

#### How It Was Fixed
Validates scheme, rejects userinfo/trailing-dot/single-label/`.local`/`.internal` hosts and sensitive ports, checks both IPv4 (`A`) and IPv6 (`AAAA`) records including IPv4-mapped IPv6 unwrapping, and pins the resolved public IP via `CURLOPT_RESOLVE`.

#### Step-by-Step Trace
| Step | What Happens in the Code | Outcome |
|---|---|---|
| 1 | Candidate URL enters `resolve_safe_alert_webhook()` | Parsed and checked for control chars, userinfo, scheme, and port |
| 2 | Host/IP checked by `is_public_routable_ip()` | Loopback, RFC1918, link-local, ULA, and IPv4-mapped IPv6 rejected |
| 3 | Request executes with `CURLOPT_RESOLVE` and `CURLOPT_FOLLOWLOCATION => false` | **Blocked / Pinned Safely** |

#### Conclusion
**Fix Verified** - All 20 blocked SSRF test inputs were rejected (`HARDENING_TESTS_DONE FAILS=0`).

### SQLite Path Traversal & Unsupported Driver Config
#### Summary
| Field | Value |
|---|---|
| Issue Type | Path Traversal / Misconfiguration Fail-Open |
| Impact | High |
| Affected File | `app/config/app_settings.php:51` |
| Test Scenario | `DB_SQLITE_PATH=../etc/passwd`, `DB_SQLITE_PATH=/etc/passwd`, `DB_DRIVER=postgres` |

#### How It Was Fixed
Enforces strict allowlist validation on `DB_DRIVER` (throwing loudly on invalid values) and confines `DB_SQLITE_PATH` inside `storage/` using traversal rejection and `realpath` prefix checks.

#### Step-by-Step Trace
| Step | What Happens in the Code | Outcome |
|---|---|---|
| 1 | Environment variables loaded in `load_app_settings()` | Driver and path read |
| 2 | Allowlist and `storage/` boundary checks execute | Throws `RuntimeException` before any PDO connection is opened |
| 3 | Final result | **Handled Safely** |

#### Conclusion
**Fix Verified** - Traversal, outside-directory, and invalid-driver inputs all throw safely before touching the filesystem or database.

### Log Injection, Nested Secret Leak & Symlink Redirection
#### Summary
| Field | Value |
|---|---|
| Issue Type | Secret Leakage / Log Forging / Symlink Write |
| Impact | High |
| Affected File | `app/lib/security/write_log.php:21` |
| Test Scenario | Log line with `\r\n`, `Bearer sk_live_...`, nested `api_key`/`nin`, inline `password=...`, and symlinked `app.log` |

#### How It Was Fixed
Added recursive context key redaction, inline credential masking, CR/LF stripping, severity allowlisting, `0640` file permissions, and symlink refusal on both writes and rotations.

#### Step-by-Step Trace
| Step | What Happens in the Code | Outcome |
|---|---|---|
| 1 | Entry passed to `write_log()` | Level normalized; message scrubbed of CR/LF and token patterns |
| 2 | Context passed to `redact_log_context()` | Nested `api_key`, `nin`, and inline passwords replaced with `[REDACTED]` |
| 3 | Symlink check runs before append/rotate | Symlink target remains untouched (`SAFE`) |

#### Conclusion
**Fix Verified** - Confirmed live in isolated temp directory test (`HARDENING_TESTS_DONE FAILS=0`).
