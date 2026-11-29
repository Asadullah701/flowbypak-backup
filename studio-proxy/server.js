'use strict';

const http = require('node:http');
const https = require('node:https');
const crypto = require('node:crypto');
const zlib = require('node:zlib');
const path = require('node:path');
const { execFile } = require('node:child_process');

const PORT = Number(process.env.STUDIO_PROXY_PORT || 3050);
const PUBLIC_HOST = (process.env.STUDIO_PUBLIC_HOST || 'studio.flowbypak.com').trim();
const PUBLIC_ORIGIN = 'https://' + PUBLIC_HOST;
const BRIDGE_PHP = path.join(__dirname, 'bridge.php');
const SESSION_SECRET = process.env.STUDIO_SESSION_SECRET || crypto.createHash('sha256').update(BRIDGE_PHP + ':pf-studio-beta-v1').digest('hex');

const PROXY_PREFIX_MAP = {
  aisandbox: 'https://aisandbox-pa.googleapis.com',
  labs: 'https://labs.google',
  ogs: 'https://ogs.google.com',
  clients6: 'https://clients6.google.com',
  flow: 'https://flow.google.com',
};

const REVERSE_HOST_TO_PREFIX = {
  'aisandbox-pa.googleapis.com': '/__pf_proxy/aisandbox',
  'labs.google': '/__pf_proxy/labs',
  'ogs.google.com': '/__pf_proxy/ogs',
  'clients6.google.com': '/__pf_proxy/clients6',
  'flow.google.com': '',
};

const slotCache = new Map(); // slotNum -> { ts, cookieHeader, cookieCount, slotNumber }

function runBridge(args, stdinStr = '') {
  return new Promise((resolve, reject) => {
    const child = execFile('php', [BRIDGE_PHP, ...args], { maxBuffer: 8 * 1024 * 1024, timeout: 15000 }, (err, stdout, stderr) => {
      if (err) return reject(new Error(stderr || err.message));
      try {
        resolve(JSON.parse(stdout || '{}'));
      } catch (e) {
        reject(new Error('Invalid bridge JSON: ' + stdout.slice(0, 200)));
      }
    });
    if (stdinStr) {
      child.stdin.write(stdinStr);
    }
    child.stdin.end();
  });
}

async function getSlotCookies(slotNum) {
  const num = Math.max(1, Math.min(10, Number(slotNum) || 1));
  const cached = slotCache.get(num);
  if (cached && (Date.now() - cached.ts) < 30000) {
    return cached;
  }
  const data = await runBridge(['slot', String(num)]);
  if (!data || !data.ok || !data.cookieHeader) {
    throw new Error('No active cookies available in Slot ' + num);
  }
  const entry = {
    ts: Date.now(),
    slotNumber: data.slotNumber || num,
    cookieCount: data.cookieCount || 0,
    cookieHeader: data.cookieHeader,
  };
  slotCache.set(num, entry);
  return entry;
}

function signSession(payloadObj) {
  const b64 = Buffer.from(JSON.stringify(payloadObj), 'utf8').toString('base64url');
  const sig = crypto.createHmac('sha256', SESSION_SECRET).update(b64).digest('base64url');
  return b64 + '.' + sig;
}

function verifySession(token) {
  if (!token || typeof token !== 'string' || !token.includes('.')) return null;
  const [b64, sig] = token.split('.');
  const expected = crypto.createHmac('sha256', SESSION_SECRET).update(b64).digest('base64url');
  if (sig.length !== expected.length || !crypto.timingSafeEqual(Buffer.from(sig), Buffer.from(expected))) {
    return null;
  }
  try {
    const obj = JSON.parse(Buffer.from(b64, 'base64url').toString('utf8'));
    if (!obj || (obj.exp && Date.now() > obj.exp)) return null;
    return obj;
  } catch {
    return null;
  }
}

function parseCookies(cookieHeader) {
  const out = {};
  if (!cookieHeader) return out;
  for (const part of String(cookieHeader).split(';')) {
    const idx = part.indexOf('=');
    if (idx === -1) continue;
    const k = part.slice(0, idx).trim();
    const v = part.slice(idx + 1).trim();
    if (k) out[k] = decodeURIComponent(v);
  }
  return out;
}

function readRequestBody(req, maxBytes = 25 * 1024 * 1024) {
  return new Promise((resolve, reject) => {
    const chunks = [];
    let total = 0;
    req.on('data', (chunk) => {
      total += chunk.length;
      if (total > maxBytes) {
        req.destroy();
        reject(new Error('Body too large'));
        return;
      }
      chunks.push(chunk);
    });
    req.on('end', () => resolve(Buffer.concat(chunks)));
    req.on('error', reject);
  });
}

function renderLoginPage(errorMsg = '') {
  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PakFlow Studio (Zero-Cookie Beta)</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    body { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: radial-gradient(circle at top, #1e0842 0%, #070712 65%); color: #f8fafc; padding: 20px; }
    .card { width: 100%; max-width: 410px; background: rgba(15, 16, 28, 0.94); border: 1px solid rgba(167, 139, 250, 0.28); border-radius: 18px; padding: 28px; box-shadow: 0 24px 64px rgba(0,0,0,0.6); }
    .badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.35); margin-bottom: 14px; }
    h1 { font-size: 22px; font-weight: 800; margin-bottom: 6px; }
    p { font-size: 13px; color: #94a3b8; margin-bottom: 20px; line-height: 1.5; }
    .err { background: rgba(244, 63, 94, 0.14); border: 1px solid rgba(244, 63, 94, 0.4); color: #fecdd3; font-size: 13px; padding: 10px 12px; border-radius: 10px; margin-bottom: 14px; }
    label { display: block; font-size: 12px; font-weight: 600; color: #cbd5e1; margin-bottom: 6px; }
    input { width: 100%; padding: 11px 13px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.12); background: #090a14; color: #fff; font-size: 14px; margin-bottom: 14px; outline: none; }
    input:focus { border-color: #8b5cf6; }
    button { width: 100%; padding: 12px; border-radius: 10px; border: 0; background: linear-gradient(135deg, #7c3aed, #9333ea); color: #fff; font-size: 14px; font-weight: 700; cursor: pointer; }
    button:hover { filter: brightness(1.08); }
    .foot { text-align: center; font-size: 11.5px; color: #64748b; margin-top: 16px; }
  </style>
</head>
<body>
  <div class="card">
    <div class="badge">&#128274; Zero-Cookie Server Proxy Beta</div>
    <h1>PakFlow Studio</h1>
    <p>Sign in with your <strong>flowbypak.com</strong> account to launch Google Flow directly &mdash; no Chrome extension needed, zero Google cookies exposed.</p>
    ${errorMsg ? `<div class="err">${errorMsg.replace(/</g, '&lt;')}</div>` : ''}
    <form method="POST" action="/pf-login">
      <label>Email Address</label>
      <input type="email" name="email" placeholder="you@example.com" required autocomplete="email" />
      <label>Password</label>
      <input type="password" name="password" placeholder="Your PakFlow password" required autocomplete="current-password" />
      <button type="submit">Launch PakFlow Studio &rarr;</button>
    </form>
    <div class="foot">Protected by PakFlow KVM2 Server-Side Session Isolation</div>
  </div>
</body>
</html>`;
}

function buildClientShim(sessionUser) {
  const safeEmail = String(sessionUser.email || '').replace(/[<>"'&]/g, '');
  const safePlan = String(sessionUser.plan || 'pro').toUpperCase();
  const safeSlot = Number(sessionUser.slotNumber || 1);
  return `<script>
(function(){
  var PUB_ORIGIN = ${JSON.stringify(PUBLIC_ORIGIN)};
  var HOST_MAP = ${JSON.stringify(REVERSE_HOST_TO_PREFIX)};
  function rewriteUrl(u) {
    if (!u || typeof u !== 'string') return u;
    if (u.indexOf('play.google.com/log') !== -1) return PUB_ORIGIN + '/__pf_noop';
    try {
      var parsed = new URL(u, window.location.href);
      var pref = HOST_MAP[parsed.hostname];
      if (typeof pref === 'string') {
        return PUB_ORIGIN + pref + parsed.pathname + parsed.search + parsed.hash;
      }
    } catch (_) {}
    return u;
  }
  var origFetch = window.fetch;
  if (origFetch) {
    window.fetch = function(input, init) {
      try {
        if (typeof input === 'string') {
          input = rewriteUrl(input);
        } else if (input && typeof input.url === 'string') {
          var nextUrl = rewriteUrl(input.url);
          if (nextUrl !== input.url) {
            input = new Request(nextUrl, input);
          }
        }
      } catch (_) {}
      return origFetch.call(this, input, init);
    };
  }
  var origOpen = XMLHttpRequest.prototype.open;
  XMLHttpRequest.prototype.open = function(method, url) {
    var args = Array.prototype.slice.call(arguments);
    if (typeof args[1] === 'string') {
      if (args[1].indexOf('play.google.com/log') !== -1) {
        args[1] = PUB_ORIGIN + '/__pf_noop';
      } else {
        args[1] = rewriteUrl(args[1]);
      }
    }
    return origOpen.apply(this, args);
  };
  function rewriteHistoryUrl(u) {
    if (u == null) return u;
    var s = String(u);
    if (s.indexOf('https://flow.google.com') === 0) return PUB_ORIGIN + s.slice('https://flow.google.com'.length);
    if (s.indexOf('http://flow.google.com') === 0) return PUB_ORIGIN + s.slice('http://flow.google.com'.length);
    if (s.indexOf('//flow.google.com') === 0) return PUB_ORIGIN + s.slice('//flow.google.com'.length);
    return s;
  }
  if (navigator.sendBeacon) {
    var origBeacon = navigator.sendBeacon.bind(navigator);
    navigator.sendBeacon = function(url, data) {
      if (typeof url === 'string' && url.indexOf('play.google.com/log') !== -1) return true;
      return origBeacon(rewriteUrl(url), data);
    };
  }
  var origPush = History.prototype.pushState;
  History.prototype.pushState = function(st, title, url) {
    return origPush.call(this, st, title, url !== undefined ? rewriteHistoryUrl(url) : undefined);
  };
  var origReplace = History.prototype.replaceState;
  History.prototype.replaceState = function(st, title, url) {
    return origReplace.call(this, st, title, url !== undefined ? rewriteHistoryUrl(url) : undefined);
  };
  document.addEventListener('DOMContentLoaded', function() {
    var bar = document.createElement('div');
    bar.style.cssText = 'position:fixed;bottom:12px;left:12px;z-index:2147483647;display:flex;align-items:center;gap:8px;padding:6px 12px;border-radius:999px;background:rgba(12,13,24,0.92);border:1px solid rgba(16,185,129,0.45);color:#e2e8f0;font:600 11.5px/1 -apple-system,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,0.45);backdrop-filter:blur(8px);';
    bar.innerHTML = '<span style="width:7px;height:7px;border-radius:50%;background:#10b981;display:inline-block;"></span><span>PakFlow Studio Beta &middot; ${safePlan} (S${safeSlot})</span><a href="/pf-logout" style="color:#fda4af;text-decoration:none;margin-left:4px;font-weight:700;">Logout</a>';
    document.body.appendChild(bar);
  });
})();
</script>`;
}

function resolveUpstream(reqUrl) {
  const match = reqUrl.match(/^\/__pf_proxy\/(aisandbox|labs|ogs|clients6|flow)(\/.*)?$/);
  if (match) {
    const base = PROXY_PREFIX_MAP[match[1]];
    const rest = match[2] || '/';
    return { targetUrl: base + rest, targetHost: new URL(base).host, isApiProxy: true };
  }
  return { targetUrl: 'https://flow.google.com' + reqUrl, targetHost: 'flow.google.com', isApiProxy: false };
}

function rewriteLocationHeader(loc) {
  if (!loc) return loc;
  try {
    const u = new URL(loc, 'https://flow.google.com');
    const pref = REVERSE_HOST_TO_PREFIX[u.hostname];
    if (typeof pref === 'string') {
      return PUBLIC_ORIGIN + pref + u.pathname + u.search + u.hash;
    }
  } catch (_) {}
  return loc;
}

const server = http.createServer(async (req, res) => {
  try {
    const urlObj = new URL(req.url || '/', PUBLIC_ORIGIN);
    const pathname = urlObj.pathname;

    if (pathname === '/__pf_noop') {
      res.writeHead(200, { 'Content-Type': 'application/json', 'Access-Control-Allow-Origin': PUBLIC_ORIGIN });
      res.end('["-1",null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null,null]');
      return;
    }

    if (pathname === '/__pf_health') {
      let slotStatus = 'unknown';
      try {
        const s = await getSlotCookies(1);
        slotStatus = `slot_${s.slotNumber} (${s.cookieCount} cookies)`;
      } catch (e) {
        slotStatus = 'err: ' + e.message;
      }
      res.writeHead(200, { 'Content-Type': 'application/json' });
      res.end(JSON.stringify({ ok: true, version: 'v3', service: 'pakflow-studio-proxy', publicHost: PUBLIC_HOST, slotStatus, uptimeSec: Math.round(process.uptime()) }));
      return;
    }

    if (pathname === '/pf-logout') {
      res.writeHead(302, {
        'Set-Cookie': 'pf_studio_sid=; Path=/; HttpOnly; Secure; SameSite=Lax; Max-Age=0',
        Location: '/pf-login',
      });
      res.end();
      return;
    }

    if (pathname === '/pf-login' && req.method === 'GET') {
      res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' });
      res.end(renderLoginPage());
      return;
    }

    if (pathname === '/pf-login' && req.method === 'POST') {
      const rawBody = (await readRequestBody(req, 64 * 1024)).toString('utf8');
      const params = new URLSearchParams(rawBody);
      const email = params.get('email') || '';
      const password = params.get('password') || '';
      const auth = await runBridge(['login'], JSON.stringify({ email, password }));
      if (!auth || !auth.ok || !auth.user) {
        res.writeHead(401, { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' });
        res.end(renderLoginPage((auth && auth.message) || 'Invalid credentials'));
        return;
      }
      const token = signSession({
        id: auth.user.id,
        email: auth.user.email,
        name: auth.user.name,
        plan: auth.user.plan,
        slotNumber: auth.user.slotNumber || 1,
        exp: Date.now() + 12 * 3600 * 1000,
      });
      res.writeHead(302, {
        'Set-Cookie': `pf_studio_sid=${encodeURIComponent(token)}; Path=/; HttpOnly; Secure; SameSite=Lax; Max-Age=43200`,
        Location: '/',
      });
      res.end();
      return;
    }

    // Verify PakFlow Studio session cookie (NEVER Google cookies!)
    const cookies = parseCookies(req.headers.cookie || '');
    const sessionUser = verifySession(cookies.pf_studio_sid || '');
    if (!sessionUser) {
      res.writeHead(302, { Location: '/pf-login' });
      res.end();
      return;
    }

    // Fetch server-side Google Slot cookies (NEVER sent to user browser!)
    const slot = await getSlotCookies(sessionUser.slotNumber || 1);
    const { targetUrl, targetHost } = resolveUpstream(req.url || '/');
    const upstreamUrl = new URL(targetUrl);

    const outHeaders = {};
    for (const [k, v] of Object.entries(req.headers)) {
      const kl = k.toLowerCase();
      if (['host', 'cookie', 'connection', 'content-length', 'accept-encoding', 'origin', 'referer', 'x-forwarded-for', 'x-forwarded-host', 'x-real-ip'].includes(kl)) {
        continue;
      }
      outHeaders[k] = v;
    }
    outHeaders['Host'] = targetHost;
    outHeaders['Cookie'] = slot.cookieHeader;
    outHeaders['Origin'] = 'https://flow.google.com';
    outHeaders['Referer'] = 'https://flow.google.com/';
    outHeaders['Accept-Encoding'] = 'gzip, deflate';
    if (!outHeaders['user-agent'] && !outHeaders['User-Agent']) {
      outHeaders['User-Agent'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
    }

    const reqBody = (req.method !== 'GET' && req.method !== 'HEAD') ? await readRequestBody(req) : null;
    if (reqBody && reqBody.length > 0) {
      outHeaders['Content-Length'] = String(reqBody.length);
    }

    const proxyReq = https.request(
      {
        hostname: upstreamUrl.hostname,
        port: 443,
        path: upstreamUrl.pathname + upstreamUrl.search,
        method: req.method,
        headers: outHeaders,
        timeout: 60000,
      },
      (upRes) => {
        const respHeaders = {};
        for (const [k, v] of Object.entries(upRes.headers)) {
          const kl = k.toLowerCase();
          // CRITICAL: Strip Set-Cookie so Google cookies NEVER reach the user's browser!
          if (['set-cookie', 'content-security-policy', 'content-security-policy-report-only', 'x-frame-options', 'strict-transport-security', 'transfer-encoding', 'content-length'].includes(kl)) {
            continue;
          }
          if (kl === 'location' && typeof v === 'string') {
            respHeaders[k] = rewriteLocationHeader(v);
            continue;
          }
          respHeaders[k] = v;
        }

        const ctype = String(upRes.headers['content-type'] || '').toLowerCase();
        const isHtml = ctype.includes('text/html');

        if (!isHtml) {
          res.writeHead(upRes.statusCode || 200, respHeaders);
          upRes.pipe(res);
          return;
        }

        // Buffer & rewrite HTML so Google API calls route through our server-side proxy
        const chunks = [];
        upRes.on('data', (c) => chunks.push(c));
        upRes.on('end', () => {
          let buf = Buffer.concat(chunks);
          const enc = String(upRes.headers['content-encoding'] || '').toLowerCase();
          try {
            if (enc === 'gzip') buf = zlib.gunzipSync(buf);
            else if (enc === 'deflate') buf = zlib.inflateSync(buf);
          } catch (_) {}
          delete respHeaders['content-encoding'];

          let html = buf.toString('utf8');
          // Rewrite ANY <base ...> tag + flow.google.com origin references (including protocol-relative //flow.google.com)
          html = html.replace(/<base\b[^>]*>/gi, `<base href="${PUBLIC_ORIGIN}/" />`);
          html = html.replace(/https?:\/\/flow\.google\.com/gi, PUBLIC_ORIGIN);
          html = html.replace(/\/\/flow\.google\.com/gi, '//' + PUBLIC_HOST);
          html = html.replace(/https?:\\\/\\\/flow\.google\.com/gi, PUBLIC_ORIGIN.replace(/\//g, '\\/'));
          html = html.replace(/\\\/\\\/flow\.google\.com/gi, '\\/\\/' + PUBLIC_HOST);
          html = html.replace(/https?:\\u002f\\u002fflow\.google\.com/gi, PUBLIC_ORIGIN.replace(/\//g, '\\u002f'));
          const shim = buildClientShim(sessionUser);
          if (html.includes('<head>')) {
            html = html.replace('<head>', '<head>' + shim);
          } else if (/<head\b[^>]*>/i.test(html)) {
            html = html.replace(/<head\b[^>]*>/i, (m) => m + shim);
          } else {
            html = shim + html;
          }
          const outBuf = Buffer.from(html, 'utf8');
          respHeaders['Content-Length'] = String(outBuf.length);
          respHeaders['X-PF-Proxy-Ver'] = '3';
          res.writeHead(upRes.statusCode || 200, respHeaders);
          res.end(outBuf);
        });
      }
    );

    proxyReq.on('error', (err) => {
      if (!res.headersSent) {
        res.writeHead(502, { 'Content-Type': 'text/plain' });
        res.end('Upstream proxy error: ' + err.message);
      }
    });

    if (reqBody && reqBody.length > 0) {
      proxyReq.write(reqBody);
    }
    proxyReq.end();
  } catch (err) {
    if (!res.headersSent) {
      res.writeHead(500, { 'Content-Type': 'text/plain' });
      res.end('Studio Proxy Error: ' + err.message);
    }
  }
});

server.listen(PORT, '127.0.0.1', () => {
  console.log(`[PakFlow Studio Proxy] Listening on http://127.0.0.1:${PORT} (public: ${PUBLIC_ORIGIN})`);
});
