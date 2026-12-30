/**
 * Scans src/, app/, public/, and markdown docs for hardcoded localhost URLs,
 * loopback IPs, hardcoded ports, old brand domains, and http:// platform links.
 * Exits non-zero if any violation is found.
 *
 * Allowed exceptions:
 * - .env.example (developer documentation template)
 * - Clearly marked "## Local development" section inside README.md
 */

import fs from 'node:fs';
import path from 'node:path';

interface Finding {
  file: string;
  line: number;
  rule: string;
  snippet: string;
}

const ROOT = process.cwd();
const SCAN_TARGETS = ['src', 'app', 'public'];
const DOC_FILES = fs.readdirSync(ROOT).filter((f) => f.endsWith('.md') && f !== 'BRAND_AUDIT.md');
const TEXT_EXTS = new Set(['.php', '.js', '.ts', '.tsx', '.jsx', '.css', '.html', '.json', '.xml', '.webmanifest', '.htaccess']);
const SKIP_DIRS = new Set(['node_modules', 'vendor', '.git', 'storage', 'data', 'uploads', 'fonts']);

const RULES: Array<{ name: string; regex: RegExp; ignore?: (line: string, file: string) => boolean }> = [
  {
    name: 'Hardcoded localhost URL/host',
    regex: /\blocalhost(?::\d+)?\b/i,
    ignore: (line) => /APP_URL|check_hardcoded_urls|process\.env/.test(line),
  },
  {
    name: 'Hardcoded loopback IP (127.0.0.1)',
    regex: /\b127\.0\.0\.1(?::\d+)?\b/,
    ignore: (line) => /PHP_HOST|process\.env/.test(line),
  },
  {
    name: 'Hardcoded bind-all IP (0.0.0.0)',
    regex: /\b0\.0\.0\.0(?::\d+)?\b/,
  },
  {
    name: 'Hardcoded dev port URL',
    regex: /https?:\/\/[^/\s'"]+:(?:3000|8000|8080|8088|5173)\b/i,
  },
  {
    name: 'Old brand domain reference',
    regex: new RegExp('\\b' + 'my' + 'page\\.ng\\b', 'i'),
  },
  {
    name: 'Hardcoded http:// platform link',
    regex: /http:\/\/zyvora\.com\.ng\b/i,
  },
];

function walkDir(dir: string): string[] {
  if (!fs.existsSync(dir)) return [];
  const results: string[] = [];
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    if (SKIP_DIRS.has(entry.name)) continue;
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) {
      results.push(...walkDir(full));
    } else if (TEXT_EXTS.has(path.extname(entry.name)) || entry.name === '.htaccess') {
      results.push(full);
    }
  }
  return results;
}

function scanReadme(filePath: string): Finding[] {
  const findings: Finding[] = [];
  const lines = fs.readFileSync(filePath, 'utf8').split(/\r?\n/);
  let inLocalDevSection = false;
  for (let i = 0; i < lines.length; i++) {
    const line = lines[i];
    if (/^##\s+/.test(line)) {
      inLocalDevSection = /^##\s+Local development\b/i.test(line);
      continue;
    }
    if (inLocalDevSection) continue;
    for (const rule of RULES) {
      if (rule.regex.test(line) && !rule.ignore?.(line, filePath)) {
        findings.push({
          file: path.relative(ROOT, filePath),
          line: i + 1,
          rule: rule.name,
          snippet: line.trim().slice(0, 140),
        });
      }
    }
  }
  return findings;
}

function scanFile(filePath: string): Finding[] {
  if (path.basename(filePath) === 'README.md') {
    return scanReadme(filePath);
  }
  const findings: Finding[] = [];
  const lines = fs.readFileSync(filePath, 'utf8').split(/\r?\n/);
  for (let i = 0; i < lines.length; i++) {
    const line = lines[i];
    for (const rule of RULES) {
      if (rule.regex.test(line) && !rule.ignore?.(line, filePath)) {
        findings.push({
          file: path.relative(ROOT, filePath),
          line: i + 1,
          rule: rule.name,
          snippet: line.trim().slice(0, 140),
        });
      }
    }
  }
  return findings;
}

const files: string[] = [];
for (const dir of SCAN_TARGETS) {
  files.push(...walkDir(path.join(ROOT, dir)));
}
for (const doc of DOC_FILES) {
  files.push(path.join(ROOT, doc));
}

const allFindings: Finding[] = [];
for (const file of files) {
  allFindings.push(...scanFile(file));
}

if (allFindings.length > 0) {
  console.error(`FAIL: Found ${allFindings.length} hardcoded URL/host issue(s):`);
  for (const f of allFindings) {
    console.error(`  ${f.file}:${f.line} [${f.rule}] ${f.snippet}`);
  }
  process.exit(1);
}

console.log(`PASS: Zero hardcoded URL/host issues across ${files.length} scanned file(s).`);
