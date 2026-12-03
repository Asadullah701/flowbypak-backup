'use strict';

/**
 * PakFlow Web Studio — Real Chrome Flow Ultra Worker Engine
 * 100% isolated inside studio-proxy/
 *
 * Runs genuine Google Chrome contexts per PakFlow cookie slot on https://flow.google.com/
 * (plus optional per-slot residential proxies) so reCAPTCHA Enterprise passes natively
 * and end users NEVER receive Google cookies or install any browser extension.
 */

const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

let chromium;
try {
  ({ chromium } = require('playwright-core'));
} catch (e) {
  console.error('[Worker] Missing dependency "playwright-core". Run: cd studio-proxy && npm install');
  process.exit(1);
}

const STUDIO_URL = String(process.env.STUDIO_URL || 'http://127.0.0.1:3050').replace(/\/+$/, '');
const STORAGE_DIR = path.join(__dirname, 'storage');
const PROFILES_DIR = path.join(STORAGE_DIR, 'profiles');
const TMP_DIR = path.join(STORAGE_DIR, 'tmp');
const WORKER_KEY_FILE = path.join(STORAGE_DIR, 'worker_key.txt');

fs.mkdirSync(PROFILES_DIR, { recursive: true });
fs.mkdirSync(TMP_DIR, { recursive: true });

function loadWorkerKey() {
  if (process.env.STUDIO_WORKER_KEY && process.env.STUDIO_WORKER_KEY.trim()) {
    return process.env.STUDIO_WORKER_KEY.trim();
  }
  if (fs.existsSync(WORKER_KEY_FILE)) {
    const k = fs.readFileSync(WORKER_KEY_FILE, 'utf8').trim();
    if (k.length >= 16) return k;
  }
  console.error('[Worker] STUDIO_WORKER_KEY not set and storage/worker_key.txt not found.');
  console.error('[Worker] Start server.js first or pass STUDIO_WORKER_KEY=pfw_...');
  process.exit(1);
}

const WORKER_KEY = loadWorkerKey();
const WORKER_ID = process.env.WORKER_ID || `worker-${os.hostname()}-${process.pid}`.replace(/[^a-zA-Z0-9._-]/g, '').slice(0, 60);
const HEADLESS = String(process.env.HEADLESS || 'true').toLowerCase() !== 'false';
const MAX_CONCURRENCY = Math.max(1, Math.min(8, Number(process.env.MAX_CONCURRENCY || 2)));
const SLOT_FILTER = String(process.env.SLOT_FILTER || '')
  .split(',')
  .map((s) => Number(s.trim()))
  .filter((n) => n > 0);
const PROXY_LIST = String(process.env.PROXIES || '')
  .split(',')
  .map((s) => s.trim())
  .filter(Boolean);

function detectChromeExecutable() {
  if (process.env.CHROME_PATH && fs.existsSync(process.env.CHROME_PATH)) {
    return process.env.CHROME_PATH;
  }
  const candidates = process.platform === 'win32'
    ? [
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        path.join(os.homedir(), 'AppData\\Local\\Google\\Chrome\\Application\\chrome.exe'),
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
      ]
    : process.platform === 'darwin'
    ? [
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        '/Applications/Chromium.app/Contents/MacOS/Chromium',
      ]
    : [
        '/usr/bin/google-chrome',
        '/usr/bin/google-chrome-stable',
        '/usr/bin/chromium',
        '/usr/bin/chromium-browser',
        '/snap/bin/chromium',
      ];
  for (const p of candidates) {
    if (p && fs.existsSync(p)) return p;
  }
  return '';
}

const CHROME_EXECUTABLE = detectChromeExecutable();
if (!CHROME_EXECUTABLE) {
  console.error('[Worker] Google Chrome / Chromium not found! Set CHROME_PATH=/path/to/chrome');
  process.exit(1);
}

function parseProxyUrl(raw) {
  if (!raw) return undefined;
  try {
    const u = new URL(raw.includes('://') ? raw : 'http://' + raw);
    const out = { server: `${u.protocol}//${u.hostname}${u.port ? ':' + u.port : ''}` };
    if (u.username) out.username = decodeURIComponent(u.username);
    if (u.password) out.password = decodeURIComponent(u.password);
    return out;
  } catch {
    return undefined;
  }
}

async function studioApi(endpoint, opts = {}) {
  const headers = Object.assign({
    'X-Studio-Worker-Key': WORKER_KEY,
  }, opts.headers || {});
  const res = await fetch(`${STUDIO_URL}${endpoint}`, {
    method: opts.method || 'GET',
    headers,
    body: opts.body,
  });
  const text = await res.text();
  try {
    return { status: res.status, ok: res.ok, data: JSON.parse(text) };
  } catch {
    return { status: res.status, ok: res.ok, data: { raw: text.slice(0, 300) } };
  }
}

function normalizeCookiesForPlaywright(rawCookies) {
  const out = [];
  if (!Array.isArray(rawCookies)) return out;
  for (const c of rawCookies) {
    if (!c || !c.name || c.value === undefined || c.value === null) continue;
    const name = String(c.name);
    const value = String(c.value);
    let domain = String(c.domain || '.google.com').trim();
    if (!domain) domain = '.google.com';
    const pathVal = String(c.path || '/');
    let sameSite = 'Lax';
    const ss = String(c.sameSite || '').toLowerCase();
    if (ss === 'no_restriction' || ss === 'none') sameSite = 'None';
    else if (ss === 'strict') sameSite = 'Strict';
    const secure = Boolean(c.secure) || sameSite === 'None' || name.startsWith('__Secure-') || name.startsWith('__Host-');
    const cookie = {
      name,
      value,
      domain,
      path: pathVal,
      httpOnly: Boolean(c.httpOnly),
      secure,
      sameSite,
    };
    const exp = Number(c.expirationDate || c.expires || 0);
    if (exp > 1000000000) cookie.expires = Math.floor(exp);
    // __Host- cookies must not specify a leading-dot domain
    if (name.startsWith('__Host-')) {
      delete cookie.domain;
      cookie.url = `https://${domain.replace(/^\./, '')}/`;
      cookie.path = '/';
      cookie.secure = true;
    }
    out.push(cookie);
  }
  return out;
}

// Active slot pool: slotNumber -> { slotNumber, updatedAt, cookies, context, page, busy, projectUrl, proxyStr, healthy }
const slotPool = new Map();
let activeJobCount = 0;
let shuttingDown = false;

async function openOrRefreshSlotContext(slotInfo) {
  const sn = Number(slotInfo.slotNumber);
  const existing = slotPool.get(sn);
  if (existing && existing.context && existing.updatedAt === slotInfo.updatedAt && existing.healthy) {
    return existing;
  }
  if (existing && existing.busy) {
    return existing; // Wait until current job finishes before refreshing cookies
  }
  if (existing && existing.context) {
    await existing.context.close().catch(() => {});
  }

  const profileDir = path.join(PROFILES_DIR, `slot_${sn}`);
  fs.mkdirSync(profileDir, { recursive: true });

  const proxyStr = PROXY_LIST.length > 0 ? PROXY_LIST[(sn - 1) % PROXY_LIST.length] : '';
  const proxyOpt = parseProxyUrl(proxyStr);

  const context = await chromium.launchPersistentContext(profileDir, {
    executablePath: CHROME_EXECUTABLE,
    headless: HEADLESS,
    proxy: proxyOpt,
    viewport: { width: 1440, height: 900 },
    userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36',
    locale: 'en-US',
    ignoreDefaultArgs: ['--enable-automation'],
    args: [
      '--disable-blink-features=AutomationControlled',
      '--no-first-run',
      '--no-default-browser-check',
      '--disable-infobars',
      '--disable-dev-shm-usage',
      '--window-size=1440,900',
    ],
  });

  await context.addInitScript(() => {
    Object.defineProperty(navigator, 'webdriver', { get: () => undefined });
    if (!window.chrome) window.chrome = { runtime: {} };
  });

  const pwCookies = normalizeCookiesForPlaywright(slotInfo.cookies);
  if (pwCookies.length > 0) {
    // Add in small batches so one malformed cookie never drops the rest
    for (const ck of pwCookies) {
      await context.addCookies([ck]).catch(() => {});
    }
  }

  const page = context.pages()[0] || await context.newPage();
  page.setDefaultTimeout(30000);

  let healthy = false;
  let projectUrl = '';
  try {
    await page.goto('https://flow.google.com/', { waitUntil: 'domcontentloaded', timeout: 45000 });
    await page.waitForTimeout(3000);
    const curUrl = page.url();
    if (/accounts\.google\.com/i.test(curUrl)) {
      console.warn(`[Worker] Slot #${sn} redirected to Google login (${curUrl.slice(0, 70)}). Cookies may be expired.`);
      healthy = false;
    } else {
      healthy = true;
      if (/\/project\//i.test(curUrl)) projectUrl = curUrl;
      console.log(`[Worker] Slot #${sn} READY on ${curUrl}${proxyStr ? ' (via residential proxy)' : ''}`);
    }
  } catch (err) {
    console.warn(`[Worker] Slot #${sn} warmup warning: ${err.message}`);
  }

  const entry = {
    slotNumber: sn,
    updatedAt: slotInfo.updatedAt || '',
    context,
    page,
    busy: false,
    projectUrl,
    proxyStr,
    healthy,
  };
  slotPool.set(sn, entry);
  return entry;
}

async function syncSlotsFromServer() {
  try {
    const r = await studioApi('/api/worker/slots');
    if (!r.ok || !r.data || !Array.isArray(r.data.slots)) {
      console.warn('[Worker] Failed to fetch slots from server:', r.status);
      return;
    }
    let slots = r.data.slots.filter((s) => s.mode === 'google_flow' || s.slotNumber <= 10);
    if (SLOT_FILTER.length > 0) {
      slots = slots.filter((s) => SLOT_FILTER.includes(Number(s.slotNumber)));
    }
    if (!slots.length) {
      console.warn('[Worker] No active Google Flow cookie slots available in PakFlow DB.');
      return;
    }
    // Cap opened browser profiles to MAX_CONCURRENCY + 2 so RAM stays lean
    const targetSlots = slots.slice(0, Math.max(MAX_CONCURRENCY + 2, 3));
    for (const s of targetSlots) {
      if (shuttingDown) break;
      await openOrRefreshSlotContext(s).catch((e) => {
        console.error(`[Worker] Slot #${s.slotNumber} init error:`, e.message);
      });
    }
  } catch (err) {
    console.error('[Worker] syncSlotsFromServer error:', err.message);
  }
}

async function reportProgress(jobId, progress, stageText, slotNumber) {
  await studioApi('/api/worker/progress', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ jobId, progress, stageText, slotNumber }),
  }).catch(() => {});
}

function extractMediaUrlsFromJson(obj, bucket) {
  if (!obj || typeof obj !== 'object') return;
  if (Array.isArray(obj)) {
    for (const item of obj) extractMediaUrlsFromJson(item, bucket);
    return;
  }
  for (const [k, v] of Object.entries(obj)) {
    if (typeof v === 'string' && /^https?:\/\//i.test(v)) {
      const kl = k.toLowerCase();
      if (
        /\.mp4(\?|$)/i.test(v) ||
        /video/i.test(kl) ||
        /fifeurl/i.test(kl) ||
        /signedurl/i.test(kl) ||
        /storage\.googleapis\.com/i.test(v) ||
        /lh3\.googleusercontent\.com/i.test(v)
      ) {
        bucket.add(v);
      }
    } else if (v && typeof v === 'object') {
      extractMediaUrlsFromJson(v, bucket);
    }
  }
}

async function ensureProjectWorkspace(entry) {
  const page = entry.page;
  const cur = page.url();
  if (/accounts\.google\.com/i.test(cur)) {
    throw new Error('SLOT_AUTH_EXPIRED: Google Flow slot cookies expired.');
  }
  if (!/flow\.google\.com|labs\.google/i.test(cur)) {
    await page.goto(entry.projectUrl || 'https://flow.google.com/', { waitUntil: 'domcontentloaded', timeout: 45000 });
    await page.waitForTimeout(2500);
  }
  if (/\/project\//i.test(page.url())) {
    entry.projectUrl = page.url();
    return;
  }
  // Click "+ New project" if on dashboard
  const newBtnSelectors = [
    'button:has-text("New project")',
    'a:has-text("New project")',
    'button:has-text("Create with Flow")',
    '[aria-label*="New project" i]',
  ];
  for (const sel of newBtnSelectors) {
    const loc = page.locator(sel).first();
    if (await loc.isVisible().catch(() => false)) {
      await loc.click().catch(() => {});
      await page.waitForURL(/\/project\//i, { timeout: 20000 }).catch(() => {});
      await page.waitForTimeout(2000);
      break;
    }
  }
  if (/\/project\//i.test(page.url())) {
    entry.projectUrl = page.url();
  }
}

async function trySelectOption(page, triggerSelectors, targetTexts) {
  for (const trig of triggerSelectors) {
    const btn = page.locator(trig).first();
    if (await btn.isVisible().catch(() => false)) {
      await btn.click().catch(() => {});
      await page.waitForTimeout(500);
      for (const txt of targetTexts) {
        const opt = page.locator(`[role="menuitem"]:has-text("${txt}"), [role="option"]:has-text("${txt}"), button:has-text("${txt}"), li:has-text("${txt}")`).first();
        if (await opt.isVisible().catch(() => false)) {
          await opt.click().catch(() => {});
          await page.waitForTimeout(400);
          return true;
        }
      }
      await page.keyboard.press('Escape').catch(() => {});
    }
  }
  return false;
}

async function downloadInputImageToTmp(relUrl, prefix) {
  if (!relUrl) return '';
  const res = await fetch(`${STUDIO_URL}${relUrl}`);
  if (!res.ok) return '';
  const buf = Buffer.from(await res.arrayBuffer());
  const ext = path.extname(relUrl) || '.png';
  const filePath = path.join(TMP_DIR, `${prefix}_${Date.now()}${ext}`);
  fs.writeFileSync(filePath, buf);
  return filePath;
}

async function collectVisibleMediaUrls(page) {
  return page.evaluate(() => {
    const videos = [];
    const images = [];
    document.querySelectorAll('video').forEach((v) => {
      const s = v.currentSrc || v.src || (v.querySelector('source') && v.querySelector('source').src) || '';
      if (s && (s.startsWith('http') || s.startsWith('blob:'))) videos.push(s);
    });
    document.querySelectorAll('img').forEach((img) => {
      const s = img.currentSrc || img.src || '';
      const rect = img.getBoundingClientRect();
      if (s && rect.width >= 180 && rect.height >= 120 && !/avatar|profile|logo|icon/i.test(s)) {
        images.push(s);
      }
    });
    return { videos, images };
  }).catch(() => ({ videos: [], images: [] }));
}

async function downloadMediaBytes(page, mediaUrl) {
  if (mediaUrl.startsWith('blob:')) {
    const b64 = await page.evaluate(async (u) => {
      const r = await fetch(u);
      const blob = await r.blob();
      return await new Promise((resolve) => {
        const fr = new FileReader();
        fr.onloadend = () => resolve(String(fr.result || ''));
        fr.readAsDataURL(blob);
      });
    }, mediaUrl);
    const comma = b64.indexOf(',');
    if (comma === -1) throw new Error('Failed to read blob media');
    return Buffer.from(b64.slice(comma + 1), 'base64');
  }

  const apiRes = await page.context().request.get(mediaUrl, { timeout: 60000 });
  if (!apiRes.ok()) {
    throw new Error(`Media download failed (HTTP ${apiRes.status()})`);
  }
  return await apiRes.body();
}

async function runJobOnSlot(entry, job) {
  const page = entry.page;
  const sn = entry.slotNumber;
  const isImage = job.mediaType === 'image';
  const tmpFiles = [];
  const capturedUrls = new Set();
  let capturedError = '';

  const onResponse = async (resp) => {
    try {
      const url = resp.url();
      if (!/aisandbox-pa\.googleapis\.com|labs\.google|flow\.google\.com|storage\.googleapis\.com|googleusercontent\.com/i.test(url)) {
        return;
      }
      const ct = String(resp.headers()['content-type'] || '').toLowerCase();
      if (ct.includes('video/mp4') || /\.mp4(\?|$)/i.test(url)) {
        capturedUrls.add(url);
        return;
      }
      if (isImage && (ct.includes('image/png') || ct.includes('image/jpeg') || ct.includes('image/webp')) && /lh3\.googleusercontent\.com|storage\.googleapis\.com/i.test(url)) {
        capturedUrls.add(url);
        return;
      }
      if (ct.includes('application/json') && /aisandbox-pa\.googleapis\.com|labs\.google|flow\.google\.com/i.test(url)) {
        const text = await resp.text().catch(() => '');
        if (!text) return;
        if (/high demand|unusual activity|recaptcha|too many requests|quota/i.test(text)) {
          capturedError = text.slice(0, 200);
        }
        try {
          extractMediaUrlsFromJson(JSON.parse(text), capturedUrls);
        } catch (_) {}
      }
    } catch (_) {}
  };

  page.on('response', onResponse);

  try {
    await reportProgress(job.id, 18, `Opening Flow Ultra workspace on Slot #${sn}...`, sn);
    await ensureProjectWorkspace(entry);

    // Baseline existing media so we strictly capture ONLY the newly generated asset
    const baseline = await collectVisibleMediaUrls(page);
    const baselineVideos = new Set(baseline.videos);
    const baselineImages = new Set(baseline.images);
    capturedUrls.clear();

    // Select mode / model / aspect ratio if controls are visible
    await reportProgress(job.id, 26, `Configuring ${job.modelLabel} (${job.aspectRatio})...`, sn);

    if (job.mode === 'frames-to-video') {
      await trySelectOption(
        page,
        ['button:has-text("Text to Video")', 'button:has-text("Frames to Video")', 'button:has-text("Images")'],
        ['Frames to Video', 'Frames']
      );
    } else if (isImage) {
      await trySelectOption(
        page,
        ['button:has-text("Text to Video")', 'button:has-text("Frames to Video")', 'button:has-text("Video")'],
        ['Images', 'Create Image', 'Nano Banana']
      );
    }

    await trySelectOption(
      page,
      ['button:has-text("Veo")', 'button:has-text("Omni")', 'button:has-text("Nano Banana")', '[aria-label*="model" i]'],
      [job.flowModelLabel, job.modelLabel]
    );

    const ratioLabels = job.aspectRatio === '9:16'
      ? ['9:16', 'Portrait']
      : (job.aspectRatio === '1:1' ? ['1:1', 'Square'] : ['16:9', 'Landscape']);
    await trySelectOption(
      page,
      ['button:has-text("16:9")', 'button:has-text("9:16")', 'button:has-text("1:1")', 'button:has-text("Landscape")', 'button:has-text("Portrait")', '[aria-label*="aspect" i]', '[aria-label*="settings" i]'],
      ratioLabels
    );

    // Upload Start / End frames if Frames-to-Video
    if (job.mode === 'frames-to-video' && job.startImageUrl) {
      const startPath = await downloadInputImageToTmp(job.startImageUrl, `start_${job.id}`);
      if (startPath) {
        tmpFiles.push(startPath);
        const fileInputs = page.locator('input[type="file"]');
        const cnt = await fileInputs.count().catch(() => 0);
        if (cnt > 0) {
          await fileInputs.nth(0).setInputFiles(startPath).catch(() => {});
          await page.waitForTimeout(1500);
          if (job.endImageUrl && cnt > 1) {
            const endPath = await downloadInputImageToTmp(job.endImageUrl, `end_${job.id}`);
            if (endPath) {
              tmpFiles.push(endPath);
              await fileInputs.nth(1).setInputFiles(endPath).catch(() => {});
              await page.waitForTimeout(1500);
            }
          }
        }
      }
    }

    // Locate prompt composer input
    const promptSelectors = [
      'textarea[placeholder*="create" i]',
      'textarea[placeholder*="prompt" i]',
      'textarea[placeholder*="describe" i]',
      'textarea',
      '[contenteditable="true"][role="textbox"]',
      '[contenteditable="true"]',
    ];
    let promptEl = null;
    for (const sel of promptSelectors) {
      const loc = page.locator(sel).last();
      if (await loc.isVisible().catch(() => false)) {
        promptEl = loc;
        break;
      }
    }
    if (!promptEl) {
      throw new Error('Could not find Google Flow prompt input box on Slot #' + sn);
    }

    await promptEl.click();
    await page.keyboard.press(process.platform === 'darwin' ? 'Meta+A' : 'Control+A').catch(() => {});
    await page.keyboard.press('Backspace').catch(() => {});
    await promptEl.fill(job.prompt).catch(async () => {
      await page.keyboard.type(job.prompt, { delay: 12 });
    });
    await page.waitForTimeout(500);

    // Trigger generate button
    await reportProgress(job.id, 34, `Submitting prompt to Google Flow Ultra (Slot #${sn})...`, sn);
    const submitSelectors = [
      'button[aria-label*="Create" i]',
      'button[aria-label*="Generate" i]',
      'button[aria-label*="Submit" i]',
      'button[aria-label*="Send" i]',
      'button:has-text("Generate")',
      'button:has-text("Create")',
      'button:has(svg):near(textarea)',
    ];
    let submitted = false;
    for (const sel of submitSelectors) {
      const btn = page.locator(sel).last();
      if (await btn.isVisible().catch(() => false) && await btn.isEnabled().catch(() => false)) {
        await btn.click().catch(() => {});
        submitted = true;
        break;
      }
    }
    if (!submitted) {
      await page.keyboard.press('Enter');
    }

    // Wait for completion (max 4.5 min for video, 100s for image)
    const maxWaitMs = isImage ? 100000 : 270000;
    const started = Date.now();
    let finalMediaUrl = '';
    let lastProgAt = 0;

    while ((Date.now() - started) < maxWaitMs) {
      await page.waitForTimeout(3000);
      const elapsed = Date.now() - started;

      // Check for Flow error states (High demand / Unusual activity / Policy)
      const pageErrorText = await page.evaluate(() => {
        const txt = document.body ? document.body.innerText : '';
        const patterns = [
          /Flow is experiencing high demand[^\n]*/i,
          /unusual activity[^\n]*/i,
          /violat(es|ed) our[^\n]*policy[^\n]*/i,
          /couldn.?t generate[^\n]*/i,
          /try again later[^\n]*/i,
        ];
        for (const re of patterns) {
          const m = txt.match(re);
          if (m) return m[0];
        }
        return '';
      }).catch(() => '');

      const errCombined = pageErrorText || capturedError;
      if (errCombined) {
        const isRetryable = /high demand|unusual activity|try again later|recaptcha|too many requests|quota/i.test(errCombined);
        const e = new Error(errCombined.slice(0, 180));
        e.retryable = isRetryable;
        throw e;
      }

      // Check DOM for new video / image
      const nowMedia = await collectVisibleMediaUrls(page);
      if (!isImage) {
        const newVid = nowMedia.videos.find((u) => !baselineVideos.has(u));
        if (newVid) {
          finalMediaUrl = newVid;
          break;
        }
        for (const u of capturedUrls) {
          if (/\.mp4(\?|$)|video/i.test(u) && !baselineVideos.has(u)) {
            finalMediaUrl = u;
            break;
          }
        }
        if (finalMediaUrl) break;
      } else {
        const newImg = nowMedia.images.find((u) => !baselineImages.has(u));
        if (newImg) {
          finalMediaUrl = newImg;
          break;
        }
        for (const u of capturedUrls) {
          if (!baselineImages.has(u)) {
            finalMediaUrl = u;
            break;
          }
        }
        if (finalMediaUrl) break;
      }

      if (elapsed - lastProgAt >= 7000) {
        lastProgAt = elapsed;
        const pct = Math.min(89, Math.round(36 + (elapsed / maxWaitMs) * 52));
        await reportProgress(job.id, pct, `Rendering on Flow Ultra Slot #${sn}...`, sn);
      }
    }

    if (!finalMediaUrl) {
      const err = new Error('Google Flow generation timed out without output.');
      err.retryable = true;
      throw err;
    }

    await reportProgress(job.id, 93, 'Downloading rendered HD media to PakFlow server...', sn);
    const bytes = await downloadMediaBytes(page, finalMediaUrl);
    if (!bytes || bytes.length < 2048) {
      throw new Error('Downloaded media file was empty or corrupted.');
    }

    const ext = isImage
      ? (/\.webp/i.test(finalMediaUrl) ? 'webp' : (/\.jpe?g/i.test(finalMediaUrl) ? 'jpg' : 'png'))
      : 'mp4';

    const up = await studioApi('/api/worker/upload-media', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/octet-stream',
        'X-Job-Id': job.id,
        'X-File-Ext': ext,
      },
      body: bytes,
    });
    if (!up.ok || !up.data || !up.data.outputUrl) {
      throw new Error('Failed to upload finished media to Studio server');
    }

    await studioApi('/api/worker/complete', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ jobId: job.id, outputUrl: up.data.outputUrl }),
    });
    console.log(`[Worker] COMPLETED job ${job.id} on Slot #${sn} -> ${up.data.outputUrl} (${Math.round(bytes.length / 1024)} KB)`);
  } catch (err) {
    const msg = String(err && err.message ? err.message : err);
    const retryable = Boolean(err && err.retryable) || /SLOT_AUTH_EXPIRED|timeout|high demand|unusual activity/i.test(msg);
    if (/SLOT_AUTH_EXPIRED/i.test(msg)) entry.healthy = false;
    console.error(`[Worker] FAILED job ${job.id} on Slot #${sn} (retryable=${retryable}): ${msg}`);
    await studioApi('/api/worker/fail', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ jobId: job.id, retryable, error: msg }),
    }).catch(() => {});
  } finally {
    page.off('response', onResponse);
    for (const f of tmpFiles) {
      try { fs.unlinkSync(f); } catch (_) {}
    }
  }
}

async function sendHeartbeat() {
  const ready = Array.from(slotPool.values()).filter((e) => e.healthy).length;
  await studioApi('/api/worker/heartbeat', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      workerId: WORKER_ID,
      hostname: os.hostname(),
      slotsReady: ready,
      activeJobs: activeJobCount,
      proxyCount: PROXY_LIST.length,
    }),
  }).catch(() => {});
}

async function pollAndDispatch() {
  if (shuttingDown) return;
  if (activeJobCount >= MAX_CONCURRENCY) return;

  const freeSlots = Array.from(slotPool.values())
    .filter((e) => e.healthy && !e.busy)
    .map((e) => e.slotNumber);

  if (!freeSlots.length) return;

  const claim = await studioApi('/api/worker/claim', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ workerId: WORKER_ID, readySlots: freeSlots }),
  }).catch(() => null);

  if (!claim || !claim.ok || !claim.data || !claim.data.job) return;

  const job = claim.data.job;
  const chosen = Number(claim.data.slotNumber || freeSlots[0]);
  const entry = slotPool.get(chosen) || slotPool.get(freeSlots[0]);
  if (!entry) return;

  entry.busy = true;
  activeJobCount++;
  console.log(`[Worker] Claimed job ${job.id} (${job.modelLabel}) -> Slot #${entry.slotNumber}`);

  runJobOnSlot(entry, job)
    .finally(() => {
      entry.busy = false;
      activeJobCount = Math.max(0, activeJobCount - 1);
    });
}

async function shutdown() {
  if (shuttingDown) return;
  shuttingDown = true;
  console.log('\n[Worker] Shutting down Chrome slot contexts...');
  for (const entry of slotPool.values()) {
    if (entry.context) await entry.context.close().catch(() => {});
  }
  process.exit(0);
}

process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);

async function main() {
  console.log(`[Worker] PakFlow Chrome Flow Ultra Worker starting...`);
  console.log(`[Worker] Studio URL : ${STUDIO_URL}`);
  console.log(`[Worker] Chrome     : ${CHROME_EXECUTABLE} (headless=${HEADLESS})`);
  console.log(`[Worker] Concurrency: ${MAX_CONCURRENCY} | Proxies: ${PROXY_LIST.length}`);

  await syncSlotsFromServer();
  await sendHeartbeat();

  setInterval(sendHeartbeat, 15000);
  setInterval(syncSlotsFromServer, 5 * 60 * 1000);
  setInterval(pollAndDispatch, 2500);
}

main().catch((err) => {
  console.error('[Worker] Fatal startup error:', err);
  process.exit(1);
});
