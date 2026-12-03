'use strict';

/**
 * PakFlow Web Studio — Standalone No-Extension AI Video & Image Studio Server
 * 100% isolated inside studio-proxy/ (does NOT touch live flowbypak.com files!)
 *
 * Users NEVER receive Google cookies or install any Chrome extension.
 * All generations run through server-side real Chrome workers on genuine flow.google.com.
 */

const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const { execFile } = require('node:child_process');

const PORT = Number(process.env.STUDIO_PROXY_PORT || 3050);
const HOST = process.env.STUDIO_PROXY_HOST || '0.0.0.0';
const BRIDGE_PHP = path.join(__dirname, 'bridge.php');
const PUBLIC_DIR = path.join(__dirname, 'public');
const STORAGE_DIR = path.join(__dirname, 'storage');
const MEDIA_DIR = path.join(STORAGE_DIR, 'media');
const INPUTS_DIR = path.join(STORAGE_DIR, 'inputs');
const JOBS_FILE = path.join(STORAGE_DIR, 'jobs.json');
const WORKER_KEY_FILE = path.join(STORAGE_DIR, 'worker_key.txt');

fs.mkdirSync(PUBLIC_DIR, { recursive: true });
fs.mkdirSync(MEDIA_DIR, { recursive: true });
fs.mkdirSync(INPUTS_DIR, { recursive: true });

function resolvePhpBin() {
  if (process.env.PHP_BIN && fs.existsSync(process.env.PHP_BIN)) return process.env.PHP_BIN;
  if (process.platform === 'win32' && fs.existsSync('C:\\xampp\\php\\php.exe')) return 'C:\\xampp\\php\\php.exe';
  return 'php';
}
const PHP_BIN = resolvePhpBin();

function loadOrCreateWorkerKey() {
  if (process.env.STUDIO_WORKER_KEY && process.env.STUDIO_WORKER_KEY.trim().length >= 16) {
    return process.env.STUDIO_WORKER_KEY.trim();
  }
  try {
    if (fs.existsSync(WORKER_KEY_FILE)) {
      const existing = fs.readFileSync(WORKER_KEY_FILE, 'utf8').trim();
      if (existing.length >= 16) return existing;
    }
  } catch (_) {}
  const generated = 'pfw_' + crypto.randomBytes(24).toString('hex');
  try {
    fs.writeFileSync(WORKER_KEY_FILE, generated + '\n', 'utf8');
  } catch (_) {}
  return generated;
}

const WORKER_KEY = loadOrCreateWorkerKey();
const SESSION_SECRET = process.env.STUDIO_SESSION_SECRET ||
  crypto.createHash('sha256').update(WORKER_KEY + ':pf-web-studio-v2').digest('hex');

const MODEL_CATALOG = {
  'veo-3.1-fast': {
    id: 'veo-3.1-fast',
    label: 'Veo 3.1 - Fast',
    flowLabel: 'Veo 3.1 - Fast',
    type: 'video',
    credits: 20,
    badge: 'Popular',
    desc: 'Fast cinematic 8s video with native audio',
  },
  'veo-3.1-lite': {
    id: 'veo-3.1-lite',
    label: 'Veo 3.1 - Lite',
    flowLabel: 'Veo 3.1 - Lite',
    type: 'video',
    credits: 5,
    badge: 'Saver',
    desc: 'Ultra-low credit fast draft video',
  },
  'veo-3.1-quality': {
    id: 'veo-3.1-quality',
    label: 'Veo 3.1 - Quality',
    flowLabel: 'Veo 3.1 - Quality',
    type: 'video',
    credits: 100,
    badge: 'Cinema',
    desc: 'Maximum detail & motion fidelity',
  },
  'omni-1.1-flash': {
    id: 'omni-1.1-flash',
    label: 'Omni 1.1 Flash',
    flowLabel: 'Omni 1.1 Flash',
    type: 'video',
    credits: 12,
    badge: 'Fast',
    desc: 'Quick creative clips & references',
  },
  'omni-1.2-flash': {
    id: 'omni-1.2-flash',
    label: 'Omni 1.2 Flash',
    flowLabel: 'Omni 1.2 Flash',
    type: 'video',
    credits: 60,
    badge: 'Pro',
    desc: 'High-consistency Omni video model',
  },
  'nano-banana-pro': {
    id: 'nano-banana-pro',
    label: 'Nano Banana Pro',
    flowLabel: 'Nano Banana Pro',
    type: 'image',
    credits: 10,
    badge: 'Image',
    desc: 'Photorealistic AI image generation',
  },
};

// ── In-memory + JSON-persisted Job Queue & Worker Registry ──
let jobs = [];
const workers = new Map(); // workerId -> { workerId, hostname, slotsReady, activeJobs, proxyCount, lastSeen }

function loadJobs() {
  try {
    if (fs.existsSync(JOBS_FILE)) {
      const parsed = JSON.parse(fs.readFileSync(JOBS_FILE, 'utf8'));
      if (Array.isArray(parsed)) jobs = parsed;
    }
  } catch (_) {
    jobs = [];
  }
}

function saveJobs() {
  try {
    const tmp = JOBS_FILE + '.tmp';
    fs.writeFileSync(tmp, JSON.stringify(jobs.slice(0, 600), null, 2), 'utf8');
    fs.renameSync(tmp, JOBS_FILE);
  } catch (_) {}
}
loadJobs();

function getOnlineWorkers() {
  const cutoff = Date.now() - 45000;
  const list = [];
  for (const [id, w] of workers.entries()) {
    if (w.lastSeen >= cutoff) {
      list.push(w);
    } else {
      workers.delete(id);
    }
  }
  return list;
}

function runBridge(args, stdinObj = null) {
  return new Promise((resolve, reject) => {
    const child = execFile(PHP_BIN, [BRIDGE_PHP, ...args], { maxBuffer: 12 * 1024 * 1024, timeout: 20000 }, (err, stdout, stderr) => {
      if (err) return reject(new Error(stderr || err.message));
      try {
        resolve(JSON.parse((stdout || '{}').trim()));
      } catch (e) {
        reject(new Error('Invalid bridge JSON: ' + String(stdout || '').slice(0, 200)));
      }
    });
    if (stdinObj !== null) {
      child.stdin.write(typeof stdinObj === 'string' ? stdinObj : JSON.stringify(stdinObj));
    }
    child.stdin.end();
  });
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
    if (idx <= 0) continue;
    const k = part.slice(0, idx).trim();
    const v = part.slice(idx + 1).trim();
    if (k) out[k] = v;
  }
  return out;
}

function getSessionFromReq(req) {
  const c = parseCookies(req.headers.cookie || '');
  return verifySession(c.pf_studio_sess || '');
}

function isWorkerAuthorized(req) {
  const k = String(req.headers['x-studio-worker-key'] || '').trim();
  if (!k || k.length !== WORKER_KEY.length) return false;
  return crypto.timingSafeEqual(Buffer.from(k), Buffer.from(WORKER_KEY));
}

function sendJson(res, obj, status = 200, extraHeaders = {}) {
  const body = JSON.stringify(obj);
  res.writeHead(status, Object.assign({
    'Content-Type': 'application/json; charset=utf-8',
    'Cache-Control': 'no-store',
    'X-Content-Type-Options': 'nosniff',
  }, extraHeaders));
  res.end(body);
}

function readBodyBuffer(req, maxBytes = 64 * 1024 * 1024) {
  return new Promise((resolve, reject) => {
    const chunks = [];
    let total = 0;
    req.on('data', (ch) => {
      total += ch.length;
      if (total > maxBytes) {
        req.destroy();
        return reject(new Error('Request payload too large'));
      }
      chunks.push(ch);
    });
    req.on('end', () => resolve(Buffer.concat(chunks)));
    req.on('error', reject);
  });
}

async function readJsonBody(req, maxBytes = 16 * 1024 * 1024) {
  const buf = await readBodyBuffer(req, maxBytes);
  if (!buf.length) return {};
  try {
    return JSON.parse(buf.toString('utf8'));
  } catch {
    return {};
  }
}

function saveBase64InputImage(dataUrl, prefix) {
  if (!dataUrl || typeof dataUrl !== 'string') return '';
  const m = dataUrl.match(/^data:image\/(png|jpeg|jpg|webp);base64,([A-Za-z0-9+/=\s]+)$/i);
  if (!m) return '';
  const ext = m[1].toLowerCase() === 'jpeg' ? 'jpg' : m[1].toLowerCase();
  const buf = Buffer.from(m[2].replace(/\s+/g, ''), 'base64');
  if (!buf.length || buf.length > 10 * 1024 * 1024) return '';
  const fname = `${prefix}_${Date.now()}_${crypto.randomBytes(4).toString('hex')}.${ext}`;
  fs.writeFileSync(path.join(INPUTS_DIR, fname), buf);
  return '/inputs/' + fname;
}

function serveMediaFile(req, res, dir, rawName, forceDownload = false) {
  const safe = path.basename(String(rawName || '')).replace(/[^a-zA-Z0-9._-]/g, '');
  if (!safe) return sendJson(res, { ok: false, error: 'Not found' }, 404);
  const full = path.join(dir, safe);
  if (!fs.existsSync(full)) return sendJson(res, { ok: false, error: 'File not found' }, 404);

  const stat = fs.statSync(full);
  const ext = path.extname(safe).toLowerCase();
  const mimeMap = {
    '.mp4': 'video/mp4',
    '.webm': 'video/webm',
    '.png': 'image/png',
    '.jpg': 'image/jpeg',
    '.jpeg': 'image/jpeg',
    '.webp': 'image/webp',
  };
  const mime = mimeMap[ext] || 'application/octet-stream';
  const baseHeaders = {
    'Content-Type': mime,
    'Accept-Ranges': 'bytes',
    'Cache-Control': 'public, max-age=86400',
  };
  if (forceDownload) {
    baseHeaders['Content-Disposition'] = `attachment; filename="${safe}"`;
  }

  const range = req.headers.range;
  if (range && /^bytes=\d+-\d*$/.test(range)) {
    const parts = range.replace(/bytes=/, '').split('-');
    const start = parseInt(parts[0], 10);
    const end = parts[1] ? Math.min(stat.size - 1, parseInt(parts[1], 10)) : (stat.size - 1);
    if (start >= stat.size || start > end) {
      res.writeHead(416, { 'Content-Range': `bytes */${stat.size}` });
      return res.end();
    }
    res.writeHead(206, Object.assign(baseHeaders, {
      'Content-Range': `bytes ${start}-${end}/${stat.size}`,
      'Content-Length': (end - start) + 1,
    }));
    fs.createReadStream(full, { start, end }).pipe(res);
    return;
  }

  res.writeHead(200, Object.assign(baseHeaders, { 'Content-Length': stat.size }));
  fs.createReadStream(full).pipe(res);
}

// Reclaim jobs stuck in processing > 6 minutes (worker crash protection)
setInterval(() => {
  const now = Date.now();
  let changed = false;
  for (const j of jobs) {
    if (j.status === 'processing' && j.claimedAt && (now - j.claimedAt) > 6 * 60 * 1000) {
      if ((j.attempts || 1) < 2) {
        j.status = 'queued';
        j.stageText = 'Worker timed out — retrying on another slot...';
        j.workerId = '';
        j.claimedAt = 0;
        j.updatedAt = now;
      } else {
        j.status = 'failed';
        j.error = 'Generation timed out. Credits refunded.';
        j.updatedAt = now;
        if (!j.refunded && j.userId > 0 && j.creditsCost > 0) {
          j.refunded = true;
          runBridge(['refund', String(j.userId), String(j.creditsCost)]).catch(() => {});
        }
      }
      changed = true;
    }
  }
  if (changed) saveJobs();
}, 30000);

const server = http.createServer(async (req, res) => {
  try {
    const parsedUrl = new URL(req.url || '/', `http://${req.headers.host || 'localhost'}`);
    const pathname = parsedUrl.pathname;
    const method = (req.method || 'GET').toUpperCase();

    // ── Health Check ──
    if (method === 'GET' && pathname === '/health') {
      const online = getOnlineWorkers();
      return sendJson(res, {
        ok: true,
        service: 'pakflow-web-studio',
        workersOnline: online.length,
        queuedJobs: jobs.filter((j) => j.status === 'queued').length,
        processingJobs: jobs.filter((j) => j.status === 'processing').length,
      });
    }

    // ── Main Web Studio HTML ──
    if (method === 'GET' && (pathname === '/' || pathname === '/studio' || pathname === '/index.html')) {
      const htmlPath = path.join(PUBLIC_DIR, 'studio.html');
      if (!fs.existsSync(htmlPath)) {
        res.writeHead(500, { 'Content-Type': 'text/plain' });
        return res.end('studio.html missing');
      }
      res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' });
      return fs.createReadStream(htmlPath).pipe(res);
    }

    // ── Static Media & Uploaded Reference Frames ──
    if (method === 'GET' && pathname.startsWith('/media/')) {
      const dl = parsedUrl.searchParams.get('download') === '1';
      return serveMediaFile(req, res, MEDIA_DIR, pathname.slice('/media/'.length), dl);
    }
    if (method === 'GET' && pathname.startsWith('/inputs/')) {
      return serveMediaFile(req, res, INPUTS_DIR, pathname.slice('/inputs/'.length), false);
    }

    // ── User Auth API ──
    if (method === 'POST' && pathname === '/api/login') {
      const body = await readJsonBody(req);
      const r = await runBridge(['login'], { email: body.email || '', password: body.password || '' });
      if (!r || !r.ok || !r.user) {
        return sendJson(res, { ok: false, message: (r && r.message) || 'Login failed' }, 401);
      }
      const sessPayload = {
        uid: Number(r.user.id || 0),
        email: String(r.user.email || ''),
        name: String(r.user.name || ''),
        plan: String(r.user.plan || 'pro'),
        isAdmin: Boolean(r.user.isAdmin),
        exp: Date.now() + 7 * 24 * 3600 * 1000,
      };
      const tok = signSession(sessPayload);
      const isHttps = req.headers['x-forwarded-proto'] === 'https';
      const cookie = `pf_studio_sess=${tok}; Path=/; HttpOnly; SameSite=Lax; Max-Age=${7 * 24 * 3600}${isHttps ? '; Secure' : ''}`;
      return sendJson(res, { ok: true, user: r.user }, 200, { 'Set-Cookie': cookie });
    }

    if (method === 'POST' && pathname === '/api/logout') {
      return sendJson(res, { ok: true }, 200, {
        'Set-Cookie': 'pf_studio_sess=; Path=/; HttpOnly; SameSite=Lax; Max-Age=0',
      });
    }

    if (method === 'GET' && pathname === '/api/me') {
      const sess = getSessionFromReq(req);
      if (!sess) return sendJson(res, { ok: false, authenticated: false }, 401);
      const uRes = await runBridge(['user', String(sess.uid)]).catch(() => ({ ok: false }));
      if (!uRes || !uRes.ok || !uRes.user) {
        return sendJson(res, { ok: false, authenticated: false, message: uRes?.message || 'Session ended' }, 401);
      }
      const online = getOnlineWorkers();
      const slotsRes = await runBridge(['slots']).catch(() => ({ ok: false, slots: [] }));
      const activeSlots = Array.isArray(slotsRes?.slots) ? slotsRes.slots : [];
      return sendJson(res, {
        ok: true,
        authenticated: true,
        user: uRes.user,
        models: Object.values(MODEL_CATALOG),
        engine: {
          workersOnline: online.length,
          slotsReady: online.reduce((sum, w) => sum + Number(w.slotsReady || 0), 0),
          activeServerSlots: activeSlots.length,
          queuedJobs: jobs.filter((j) => j.status === 'queued').length,
          processingJobs: jobs.filter((j) => j.status === 'processing').length,
        },
      });
    }

    // ── User Generation & Permanent History API ──
    if (method === 'POST' && pathname === '/api/generate') {
      const sess = getSessionFromReq(req);
      if (!sess) return sendJson(res, { ok: false, message: 'Please sign in first.' }, 401);

      const uRes = await runBridge(['user', String(sess.uid)]).catch(() => ({ ok: false }));
      if (!uRes || !uRes.ok || !uRes.user) {
        return sendJson(res, { ok: false, message: uRes?.message || 'Account not active.' }, 403);
      }

      const body = await readJsonBody(req, 20 * 1024 * 1024);
      const prompt = String(body.prompt || '').trim();
      if (prompt.length < 2) {
        return sendJson(res, { ok: false, message: 'Please enter a prompt to generate.' }, 400);
      }
      if (prompt.length > 2000) {
        return sendJson(res, { ok: false, message: 'Prompt is too long (max 2000 characters).' }, 400);
      }

      const modelId = MODEL_CATALOG[body.model] ? body.model : 'veo-3.1-fast';
      const model = MODEL_CATALOG[modelId];
      const modeRaw = String(body.mode || (model.type === 'image' ? 'text-to-image' : 'text-to-video'));
      const mode = ['text-to-video', 'frames-to-video', 'text-to-image'].includes(modeRaw)
        ? modeRaw
        : (model.type === 'image' ? 'text-to-image' : 'text-to-video');
      const aspectRatio = ['16:9', '9:16', '1:1'].includes(String(body.aspectRatio || ''))
        ? String(body.aspectRatio)
        : '16:9';

      // Limit concurrent active jobs per normal user to 3 so nobody floods the queue
      const userActive = jobs.filter((j) => j.userId === sess.uid && (j.status === 'queued' || j.status === 'processing')).length;
      if (!sess.isAdmin && userActive >= 3) {
        return sendJson(res, { ok: false, message: 'You already have 3 generations running. Wait for one to finish first.' }, 429);
      }

      // Server-side atomic credit deduction BEFORE queueing (100% unbypassable!)
      const ded = await runBridge(['deduct', String(sess.uid), String(model.credits)]);
      if (!ded || !ded.ok) {
        return sendJson(res, { ok: false, message: ded?.message || 'Insufficient credits.' }, 402);
      }

      const startImageUrl = saveBase64InputImage(body.startImageDataUrl, 'start');
      const endImageUrl = saveBase64InputImage(body.endImageDataUrl, 'end');
      const now = Date.now();
      const job = {
        id: 'job_' + now.toString(36) + '_' + crypto.randomBytes(4).toString('hex'),
        userId: Number(sess.uid),
        userEmail: String(uRes.user.email || sess.email || ''),
        prompt,
        modelId: model.id,
        modelLabel: model.label,
        flowModelLabel: model.flowLabel,
        mediaType: model.type,
        mode,
        aspectRatio,
        creditsCost: model.credits,
        startImageUrl,
        endImageUrl,
        status: 'queued',
        progress: 5,
        stageText: getOnlineWorkers().length > 0 ? 'Queued for next available Flow Ultra slot...' : 'Queued (waiting for Flow Worker to come online)...',
        slotNumber: 0,
        workerId: '',
        attempts: 0,
        failedSlots: [],
        outputUrl: '',
        error: '',
        refunded: false,
        createdAt: now,
        updatedAt: now,
        claimedAt: 0,
        completedAt: 0,
      };
      jobs.unshift(job);
      saveJobs();

      return sendJson(res, {
        ok: true,
        job,
        credits: ded.credits,
        creditsTotal: ded.creditsTotal,
      });
    }

    if (method === 'GET' && pathname === '/api/jobs') {
      const sess = getSessionFromReq(req);
      if (!sess) return sendJson(res, { ok: false, message: 'Unauthorized' }, 401);
      const mine = jobs
        .filter((j) => j.userId === Number(sess.uid) || (sess.isAdmin && parsedUrl.searchParams.get('all') === '1'))
        .slice(0, 80);
      return sendJson(res, {
        ok: true,
        jobs: mine,
        workersOnline: getOnlineWorkers().length,
      });
    }

    if (method === 'DELETE' && pathname.startsWith('/api/jobs/')) {
      const sess = getSessionFromReq(req);
      if (!sess) return sendJson(res, { ok: false, message: 'Unauthorized' }, 401);
      const jid = pathname.slice('/api/jobs/'.length);
      const idx = jobs.findIndex((j) => j.id === jid && (j.userId === Number(sess.uid) || sess.isAdmin));
      if (idx === -1) return sendJson(res, { ok: false, message: 'Job not found' }, 404);
      const j = jobs[idx];
      let refunded = false;
      if (j.status === 'queued' && !j.refunded && j.userId > 0 && j.creditsCost > 0) {
        j.refunded = true;
        refunded = true;
        await runBridge(['refund', String(j.userId), String(j.creditsCost)]).catch(() => {});
      }
      jobs.splice(idx, 1);
      saveJobs();
      return sendJson(res, { ok: true, refunded });
    }

    // ── Worker API (Strictly Protected by X-Studio-Worker-Key!) ──
    if (pathname.startsWith('/api/worker/')) {
      if (!isWorkerAuthorized(req)) {
        return sendJson(res, { ok: false, error: 'Invalid worker key' }, 401);
      }

      if (method === 'POST' && pathname === '/api/worker/heartbeat') {
        const b = await readJsonBody(req);
        const wid = String(b.workerId || 'worker-1').slice(0, 64);
        workers.set(wid, {
          workerId: wid,
          hostname: String(b.hostname || ''),
          slotsReady: Number(b.slotsReady || 0),
          activeJobs: Number(b.activeJobs || 0),
          proxyCount: Number(b.proxyCount || 0),
          lastSeen: Date.now(),
        });
        return sendJson(res, { ok: true, queuedCount: jobs.filter((j) => j.status === 'queued').length });
      }

      if (method === 'GET' && pathname === '/api/worker/slots') {
        const listRes = await runBridge(['slots']);
        const slots = Array.isArray(listRes?.slots) ? listRes.slots : [];
        const full = [];
        for (const s of slots) {
          const raw = await runBridge(['slot_raw', String(s.slotNumber)]).catch(() => null);
          if (raw && raw.ok && Array.isArray(raw.cookies) && raw.cookies.length > 0) {
            full.push({
              slotNumber: raw.slotNumber,
              name: s.name,
              mode: s.mode,
              cookieCount: raw.cookieCount,
              updatedAt: raw.updatedAt,
              cookies: raw.cookies,
            });
          }
        }
        return sendJson(res, { ok: true, slots: full });
      }

      if (method === 'POST' && pathname === '/api/worker/claim') {
        const b = await readJsonBody(req);
        const wid = String(b.workerId || 'worker-1');
        const readySlots = Array.isArray(b.readySlots) ? b.readySlots.map(Number).filter((n) => n > 0) : [];
        // Oldest queued job first (FIFO)
        const queued = jobs.filter((j) => j.status === 'queued').reverse();
        const nextJob = queued[0];
        if (!nextJob) return sendJson(res, { ok: true, job: null });

        // Pick a ready slot not in failedSlots
        const failedSet = new Set(Array.isArray(nextJob.failedSlots) ? nextJob.failedSlots : []);
        const candidates = readySlots.filter((n) => !failedSet.has(n));
        const chosenSlot = candidates.length > 0
          ? candidates[Math.floor(Math.random() * candidates.length)]
          : (readySlots[0] || 1);

        nextJob.status = 'processing';
        nextJob.workerId = wid;
        nextJob.slotNumber = chosenSlot;
        nextJob.attempts = Number(nextJob.attempts || 0) + 1;
        nextJob.claimedAt = Date.now();
        nextJob.updatedAt = Date.now();
        nextJob.progress = 12;
        nextJob.stageText = `Running on Flow Ultra Slot #${chosenSlot}...`;
        saveJobs();

        return sendJson(res, { ok: true, job: nextJob, slotNumber: chosenSlot });
      }

      if (method === 'POST' && pathname === '/api/worker/progress') {
        const b = await readJsonBody(req);
        const j = jobs.find((x) => x.id === b.jobId);
        if (!j) return sendJson(res, { ok: false, error: 'Job not found' }, 404);
        if (typeof b.progress === 'number') j.progress = Math.max(1, Math.min(99, Math.round(b.progress)));
        if (typeof b.stageText === 'string' && b.stageText.trim()) j.stageText = b.stageText.trim().slice(0, 140);
        if (b.slotNumber) j.slotNumber = Number(b.slotNumber);
        j.updatedAt = Date.now();
        saveJobs();
        return sendJson(res, { ok: true });
      }

      if (method === 'POST' && pathname === '/api/worker/upload-media') {
        const jobId = String(req.headers['x-job-id'] || '').replace(/[^a-zA-Z0-9_-]/g, '');
        const rawExt = String(req.headers['x-file-ext'] || 'mp4').toLowerCase().replace(/[^a-z0-9]/g, '');
        const ext = ['mp4', 'webm', 'png', 'jpg', 'jpeg', 'webp'].includes(rawExt) ? rawExt : 'mp4';
        if (!jobId) return sendJson(res, { ok: false, error: 'Missing X-Job-Id' }, 400);
        const buf = await readBodyBuffer(req, 120 * 1024 * 1024);
        if (!buf.length) return sendJson(res, { ok: false, error: 'Empty media body' }, 400);
        const fname = `${jobId}.${ext}`;
        fs.writeFileSync(path.join(MEDIA_DIR, fname), buf);
        return sendJson(res, { ok: true, outputUrl: '/media/' + fname, sizeBytes: buf.length });
      }

      if (method === 'POST' && pathname === '/api/worker/complete') {
        const b = await readJsonBody(req);
        const j = jobs.find((x) => x.id === b.jobId);
        if (!j) return sendJson(res, { ok: false, error: 'Job not found' }, 404);
        j.status = 'completed';
        j.progress = 100;
        j.stageText = 'Completed';
        j.outputUrl = String(b.outputUrl || '');
        j.error = '';
        j.completedAt = Date.now();
        j.updatedAt = Date.now();
        saveJobs();
        return sendJson(res, { ok: true });
      }

      if (method === 'POST' && pathname === '/api/worker/fail') {
        const b = await readJsonBody(req);
        const j = jobs.find((x) => x.id === b.jobId);
        if (!j) return sendJson(res, { ok: false, error: 'Job not found' }, 404);
        const retryable = Boolean(b.retryable);
        const errMsg = String(b.error || 'Generation failed on Google Flow.').slice(0, 220);
        if (j.slotNumber) {
          j.failedSlots = Array.from(new Set([...(j.failedSlots || []), j.slotNumber]));
        }
        if (retryable && (j.attempts || 1) < 2) {
          j.status = 'queued';
          j.progress = 10;
          j.workerId = '';
          j.claimedAt = 0;
          j.stageText = `Slot #${j.slotNumber} busy — auto-retrying on another slot...`;
          j.updatedAt = Date.now();
          saveJobs();
          return sendJson(res, { ok: true, retried: true });
        }
        j.status = 'failed';
        j.progress = 0;
        j.error = errMsg;
        j.stageText = 'Failed (credits refunded)';
        j.updatedAt = Date.now();
        if (!j.refunded && j.userId > 0 && j.creditsCost > 0) {
          j.refunded = true;
          await runBridge(['refund', String(j.userId), String(j.creditsCost)]).catch(() => {});
        }
        saveJobs();
        return sendJson(res, { ok: true, refunded: j.refunded });
      }
    }

    return sendJson(res, { ok: false, error: 'Not found' }, 404);
  } catch (err) {
    return sendJson(res, { ok: false, error: err && err.message ? err.message : 'Server error' }, 500);
  }
});

server.listen(PORT, HOST, () => {
  console.log(`[PakFlow Web Studio] Running on http://${HOST}:${PORT}`);
  console.log(`[PakFlow Web Studio] PHP Bridge: ${PHP_BIN}`);
  console.log(`[PakFlow Web Studio] Worker Key: ${WORKER_KEY}`);
});
