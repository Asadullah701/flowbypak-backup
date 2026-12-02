#!/usr/bin/env node
/**
 * PakFlow Unified Chrome Web Store Build Script
 * Single source of truth: ./extension-next/
 * Outputs clean Web-Store-ready folder + ZIP (default version: 2.1):
 *   ./dist-webstore/PakFlow_v2.1_WebStore.zip
 *
 * Usage:
 *   node scripts/build-webstore-zip.mjs            # builds v2.1
 *   node scripts/build-webstore-zip.mjs 2.2        # builds custom version
 */
import fs from 'node:fs';
import path from 'node:path';
import cp from 'node:child_process';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT = path.resolve(__dirname, '..');
const SRC_DIR = path.join(ROOT, 'extension-next');
const OUT_ROOT = path.join(ROOT, 'dist-webstore');

const rawArgVer = String(process.argv[2] || '2.1').replace(/^v/i, '').trim();
if (!/^\d+(?:\.\d+){1,3}$/.test(rawArgVer)) {
  console.error('Invalid version argument:', rawArgVer);
  process.exit(1);
}

const STAGE_NAME = `PakFlow_v${rawArgVer}_WebStore`;
const STAGE_DIR = path.join(OUT_ROOT, STAGE_NAME);
const ZIP_PATH = path.join(OUT_ROOT, `${STAGE_NAME}.zip`);

if (!fs.existsSync(SRC_DIR)) {
  console.error('Source folder not found:', SRC_DIR);
  process.exit(1);
}

// 1. Validate EVERY .js file in extension-next before packaging
const allEntries = fs.readdirSync(SRC_DIR);
let jsCount = 0;
for (const entry of allEntries) {
  if (!entry.endsWith('.js')) continue;
  const full = path.join(SRC_DIR, entry);
  const res = cp.spawnSync(process.execPath, ['--check', full], { encoding: 'utf8' });
  if (res.status !== 0) {
    console.error(`Syntax check FAILED for ${entry}:\n${res.stderr}`);
    process.exit(1);
  }
  jsCount++;
}
console.log(`[OK] Syntax verified: ${jsCount} JS files passed with 0 errors.`);

// 2. Clean staging & output
fs.mkdirSync(OUT_ROOT, { recursive: true });
fs.rmSync(STAGE_DIR, { recursive: true, force: true });
fs.rmSync(ZIP_PATH, { force: true });
fs.mkdirSync(STAGE_DIR, { recursive: true });

const SKIP_RE = /^(?:\.DS_Store|Thumbs\.db|desktop\.ini|.*\.bak|.*\.tmp|.*\.map|.*\.log)$/i;
function copyRecursive(src, dst) {
  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    if (entry.name.startsWith('.') || SKIP_RE.test(entry.name)) continue;
    const s = path.join(src, entry.name);
    const d = path.join(dst, entry.name);
    if (entry.isDirectory()) {
      fs.mkdirSync(d, { recursive: true });
      copyRecursive(s, d);
    } else if (entry.isFile()) {
      fs.copyFileSync(s, d);
    }
  }
}
copyRecursive(SRC_DIR, STAGE_DIR);

// 3. Patch manifest.json for Chrome Web Store (set version 2.1 + strip localhost/127.0.0.1)
const mfPath = path.join(STAGE_DIR, 'manifest.json');
const mf = JSON.parse(fs.readFileSync(mfPath, 'utf8'));
mf.version = rawArgVer;
mf.version_name = `v${rawArgVer}`;

const isLocalhostPattern = (p) => /^https?:\/\/(?:localhost|127\.0\.0\.1)(?::\d+)?\//i.test(String(p || ''));
if (Array.isArray(mf.host_permissions)) {
  mf.host_permissions = mf.host_permissions.filter((p) => !isLocalhostPattern(p));
}
if (Array.isArray(mf.content_scripts)) {
  mf.content_scripts = mf.content_scripts.map((cs) => {
    if (Array.isArray(cs.matches)) {
      return { ...cs, matches: cs.matches.filter((p) => !isLocalhostPattern(p)) };
    }
    return cs;
  });
}

// Verify all manifest-referenced files exist inside staging dir
const refFiles = new Set();
if (mf.background?.service_worker) refFiles.add(mf.background.service_worker);
if (mf.action?.default_popup) refFiles.add(mf.action.default_popup);
for (const v of Object.values(mf.icons || {})) refFiles.add(v);
for (const v of Object.values(mf.action?.default_icon || {})) refFiles.add(v);
for (const cs of mf.content_scripts || []) {
  for (const f of cs.js || []) refFiles.add(f);
  for (const f of cs.css || []) refFiles.add(f);
}
for (const war of mf.web_accessible_resources || []) {
  for (const f of war.resources || []) refFiles.add(f);
}
for (const rf of refFiles) {
  if (!fs.existsSync(path.join(STAGE_DIR, rf))) {
    console.error('Manifest references missing file:', rf);
    process.exit(1);
  }
}

fs.writeFileSync(mfPath, JSON.stringify(mf, null, 2) + '\n', 'utf8');
console.log(`[OK] Manifest patched for Chrome Web Store: v${rawArgVer} (localhost stripped, ${refFiles.size} referenced files verified).`);

// 4. Build ZIP archive
if (process.platform === 'win32') {
  const psCmd = `Compress-Archive -Path "${STAGE_DIR}\\*" -DestinationPath "${ZIP_PATH}" -Force`;
  const zipRes = cp.spawnSync('powershell', ['-NoProfile', '-Command', psCmd], { encoding: 'utf8' });
  if (zipRes.status !== 0) {
    console.error('PowerShell Compress-Archive failed:', zipRes.stderr || zipRes.stdout);
    process.exit(1);
  }
} else {
  const zipRes = cp.spawnSync('zip', ['-rq', ZIP_PATH, '.'], { cwd: STAGE_DIR, encoding: 'utf8' });
  if (zipRes.status !== 0) {
    console.error('zip failed:', zipRes.stderr || zipRes.stdout);
    process.exit(1);
  }
}

const stat = fs.statSync(ZIP_PATH);
console.log(`[OK] Chrome Web Store ZIP created: ${ZIP_PATH} (${(stat.size / 1024).toFixed(1)} KB)`);
