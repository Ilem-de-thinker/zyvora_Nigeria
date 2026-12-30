import {spawn, spawnSync, type ChildProcess} from 'node:child_process';
import fs from 'node:fs';
import http from 'node:http';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';

const PUBLIC_PORT = Number(process.env.PORT || 3000);
const PHP_HOST = '127.0.0.1';
const PHP_PORT = Number(process.env.PHP_PORT || 8088);
const PROJECT_ROOT = process.cwd();
const PUBLIC_DIR = path.join(PROJECT_ROOT, 'public');
const ROUTER_PATH = path.join(os.tmpdir(), 'zyvora_preview_router.php');

const HOP_BY_HOP_HEADERS = new Set([
  'connection',
  'keep-alive',
  'proxy-authenticate',
  'proxy-authorization',
  'te',
  'trailers',
  'transfer-encoding',
  'upgrade',
]);

const PHP_DOWNLOAD_VERSION = '8.3.32';

/**
 * Locate the PHP 8.3 CLI binary, bootstrapping static PHP into /tmp/php-tools/php
 * automatically if a fresh container wiped /tmp.
 */
function findPhpBinary(): string {
  const which = spawnSync('which', ['php'], {encoding: 'utf8'});
  const onPath = (which.stdout || '').trim().split('\n')[0];
  if (onPath && fs.existsSync(onPath)) {
    return onPath;
  }

  const localDir = '/tmp/php-tools';
  const localPhp = path.join(localDir, 'php');
  if (fs.existsSync(localPhp)) {
    return localPhp;
  }

  const archMap: Record<string, string> = {
    x64: 'x86_64',
    arm64: 'aarch64',
  };
  const dlArch = archMap[process.arch];
  if (!dlArch) {
    throw new Error(`Unsupported CPU architecture for automatic PHP bootstrap: ${process.arch}`);
  }

  const tarUrl = `https://dl.static-php.dev/static-php-cli/common/php-${PHP_DOWNLOAD_VERSION}-cli-linux-${dlArch}.tar.gz`;
  const tarPath = path.join(localDir, `php-${process.pid}.tar.gz`);

  console.log(`PHP binary not found; downloading static PHP ${PHP_DOWNLOAD_VERSION} (${dlArch}) for preview...`);
  fs.mkdirSync(localDir, {recursive: true});

  try {
    const dl = spawnSync('curl', ['-fsSL', '-m', '30', tarUrl, '-o', tarPath], {
      stdio: ['ignore', 'ignore', 'pipe'],
      encoding: 'utf8',
    });
    if (dl.status !== 0) {
      throw new Error(`Failed to download PHP ${PHP_DOWNLOAD_VERSION}: ${(dl.stderr || '').trim() || `exit ${dl.status}`}`);
    }

    const extract = spawnSync('tar', ['-xzf', tarPath, '-C', localDir], {
      stdio: ['ignore', 'ignore', 'pipe'],
      encoding: 'utf8',
    });
    if (extract.status !== 0 || !fs.existsSync(localPhp)) {
      throw new Error(`Failed to extract PHP ${PHP_DOWNLOAD_VERSION}: ${(extract.stderr || '').trim() || `exit ${extract.status}`}`);
    }

    fs.chmodSync(localPhp, 0o755);
    return localPhp;
  } finally {
    if (fs.existsSync(tarPath)) {
      fs.unlinkSync(tarPath);
    }
  }
}

/**
 * Write a router script matching public/.htaccess rules for PHP's built-in server.
 */
function writeRouterScript(): void {
  const routerCode = `<?php
declare(strict_types=1);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decoded = rawurldecode($uriPath);

// Block null bytes, directory traversal, dotfiles, and PHP scripts inside uploads/.
if (str_contains($decoded, "\\0") || str_contains($decoded, '..')) {
    http_response_code(400);
    exit('Bad Request');
}

foreach (explode('/', $decoded) as $segment) {
    if ($segment !== '' && str_starts_with($segment, '.')) {
        http_response_code(403);
        exit('Forbidden');
    }
}

if (preg_match('#^/uploads/.*\\.(php\\d?|phtml|phar)$#i', $decoded) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

$publicDir = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
if ($publicDir === false) {
    http_response_code(500);
    exit('Document root unavailable');
}

$candidate = $decoded !== '/' ? realpath($publicDir . $decoded) : false;
if (
    $candidate !== false
    && str_starts_with($candidate, $publicDir . DIRECTORY_SEPARATOR)
    && is_file($candidate)
) {
    // Never execute arbitrary PHP files requested directly (only index.php runs).
    if (strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) === 'php') {
        http_response_code(403);
        exit('Forbidden');
    }
    $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
    if ($ext === 'webmanifest') {
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        readfile($candidate);
        exit;
    }
    if ($decoded === '/sw.js') {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Service-Worker-Allowed: /');
        header('X-Content-Type-Options: nosniff');
        readfile($candidate);
        exit;
    }
    return false;
}

require $publicDir . DIRECTORY_SEPARATOR . 'index.php';
`;
  fs.writeFileSync(ROUTER_PATH, routerCode, {encoding: 'utf8', mode: 0o644});
}

/**
 * Poll the loopback PHP port until it accepts TCP connections.
 */
function waitForPhp(timeoutMs = 8000): Promise<void> {
  const deadline = Date.now() + timeoutMs;
  return new Promise((resolve, reject) => {
    const attempt = (): void => {
      const socket = net.connect(PHP_PORT, PHP_HOST);
      socket.once('connect', () => {
        socket.destroy();
        resolve();
      });
      socket.once('error', () => {
        socket.destroy();
        if (Date.now() > deadline) {
          reject(new Error(`PHP preview server did not start on ${PHP_HOST}:${PHP_PORT} in time.`));
          return;
        }
        setTimeout(attempt, 100);
      });
    };
    attempt();
  });
}

/**
 * Rewrite CSP/framing headers and cross-site iframe cookie attributes for preview only.
 */
function rewriteResponseHeaders(
  rawHeaders: http.IncomingHttpHeaders,
  isHttps: boolean,
): http.OutgoingHttpHeaders {
  const out: http.OutgoingHttpHeaders = {};

  for (const [key, value] of Object.entries(rawHeaders)) {
    if (value === undefined) {
      continue;
    }
    const lower = key.toLowerCase();
    if (HOP_BY_HOP_HEADERS.has(lower) || lower === 'x-frame-options') {
      continue;
    }

    if (lower === 'content-security-policy') {
      const cspValues = Array.isArray(value) ? value : [value];
      out[key] = cspValues.map((csp) =>
        csp
          .split(';')
          .map((d) => d.trim())
          .filter((d) => d !== '' && !/^frame-ancestors\b/i.test(d))
          .join('; '),
      );
      continue;
    }

    if (lower === 'location' && typeof value === 'string') {
      out[key] = value.replace(/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?/i, '');
      continue;
    }

    if (lower === 'set-cookie' && isHttps) {
      const cookies = Array.isArray(value) ? value : [value];
      out[key] = cookies.map((cookie) => {
        let updated = cookie.replace(/;\s*SameSite=(Lax|Strict)/i, '; SameSite=None');
        if (!/;\s*Secure\b/i.test(updated)) {
          updated += '; Secure';
        }
        return updated;
      });
      continue;
    }

    out[key] = value;
  }

  return out;
}

async function main(): Promise<void> {
  const phpBin = findPhpBinary();
  writeRouterScript();

  const phpChild: ChildProcess = spawn(
    phpBin,
    ['-S', `${PHP_HOST}:${PHP_PORT}`, '-t', PUBLIC_DIR, ROUTER_PATH],
    {
      cwd: PROJECT_ROOT,
      env: {
        ...process.env,
        APP_ENV: process.env.APP_ENV || 'development',
      },
      stdio: ['ignore', 'inherit', 'inherit'],
    },
  );

  const shutdown = (): void => {
    if (!phpChild.killed) {
      phpChild.kill('SIGTERM');
    }
    process.exit(0);
  };

  process.on('SIGINT', shutdown);
  process.on('SIGTERM', shutdown);
  process.on('exit', () => {
    if (!phpChild.killed) {
      phpChild.kill('SIGTERM');
    }
  });

  phpChild.once('exit', (code, signal) => {
    console.error(`PHP preview server exited (code=${code}, signal=${signal})`);
    process.exit(code ?? 1);
  });

  await waitForPhp();

  const server = http.createServer((req, res) => {
    const forwardedProtoHeader = req.headers['x-forwarded-proto'];
    const forwardedProto = Array.isArray(forwardedProtoHeader)
      ? forwardedProtoHeader[0]
      : forwardedProtoHeader;
    const isHttps = (forwardedProto || '').split(',')[0].trim().toLowerCase() === 'https';

    const headers: http.OutgoingHttpHeaders = {...req.headers};
    headers['x-forwarded-host'] = headers['x-forwarded-host'] || req.headers.host || `localhost:${PUBLIC_PORT}`;
    headers['x-forwarded-proto'] = forwardedProto || 'http';

    // Remove hop-by-hop headers before forwarding to PHP.
    for (const h of HOP_BY_HOP_HEADERS) {
      delete headers[h];
    }

    const proxyReq = http.request(
      {
        hostname: PHP_HOST,
        port: PHP_PORT,
        method: req.method,
        path: req.url || '/',
        headers,
      },
      (proxyRes) => {
        const resHeaders = rewriteResponseHeaders(proxyRes.headers, isHttps);
        res.writeHead(proxyRes.statusCode || 502, resHeaders);
        proxyRes.pipe(res);
      },
    );

    proxyReq.on('error', (err) => {
      console.error('Preview proxy error:', err.message);
      if (!res.headersSent) {
        res.writeHead(502, {'Content-Type': 'text/plain; charset=utf-8'});
      }
      res.end('Preview server could not reach the PHP app.');
    });

    req.pipe(proxyReq);
  });

  server.listen(PUBLIC_PORT, '0.0.0.0', () => {
    console.log(`Zyvora PHP preview proxy listening on port ${PUBLIC_PORT}`);
  });
}

main().catch((err) => {
  console.error(err instanceof Error ? err.message : String(err));
  process.exit(1);
});
