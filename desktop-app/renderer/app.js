'use strict';

const api = window.pakflowDesktop;
const $ = (id) => document.getElementById(id);

let appState = null;
let toastTimer = null;

function esc(v) {
  return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function showToast(text, type = 'info') {
  const el = $('toast');
  if (!el) return;
  el.textContent = text;
  el.className = 'toast ' + (type === 'error' ? 'error' : type === 'success' ? 'success' : '');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.add('hidden'), 3800);
}

function renderState(st) {
  if (!st) return;
  appState = st;
  if ($('appVerTag') && st.appVersion) $('appVerTag').textContent = 'v' + formatVerDisplay(st.appVersion);
  renderVerBadge(st.updateState, st.appVersion);

  if (!st.authenticated) {
    lastAutoPopupUpdateKey = '';
    $('topBar').classList.add('hidden');
    $('flowLoadingPane').classList.add('hidden');
    $('loginView').classList.remove('hidden');
    if ($('updateModal') && !$('updateModal').classList.contains('hidden')) {
      closeUpdateModal();
    }
    if ($('zoomResetBtn') && Number.isFinite(Number(st.zoomFactor))) {
      $('zoomResetBtn').textContent = Math.round(Number(st.zoomFactor) * 100) + '%';
    }
    // Keep Login screen clean — never trigger update download or popup while on login page
    renderVerBadge({ status: 'idle' }, st.appVersion);
    return;
  }

  $('loginView').classList.add('hidden');
  $('topBar').classList.remove('hidden');
  $('flowLoadingPane').classList.remove('hidden');

  const u = st.user || {};
  $('planPill').textContent = String(u.plan || 'PRO').toUpperCase();
  $('creditsVal').textContent = Number(u.credits ?? 0).toLocaleString() + ' Cr';
  $('daysVal').textContent = Number(u.daysRemaining ?? 0) + 'd';

  $('modeFlowBtn').classList.toggle('active', st.activeMode !== 'nano_banana');
  $('modeNanoBtn').classList.toggle('active', st.activeMode === 'nano_banana');

  const sel = $('slotSelect');
  const slots = Array.isArray(st.slots) ? st.slots : [];
  if (slots.length) {
    sel.innerHTML = slots
      .map((s) => {
        const disabled = !s.isActive || !s.hasCookies ? ' disabled' : '';
        const selected = Number(s.slotNumber) === Number(st.activeSlot) ? ' selected' : '';
        const statusTag = s.isActive && s.hasCookies ? '' : ' (Empty)';
        return `<option value="${s.slotNumber}"${selected}${disabled}>Server ${s.slotNumber}${statusTag}</option>`;
      })
      .join('');
  } else if (sel && !sel.options.length) {
    const curSlot = Number(st.activeSlot || 1);
    sel.innerHTML = `<option value="${curSlot}" selected>Server ${curSlot}</option>`;
  }

  // Hide Mod UI badge completely for normal users; show ONLY in debug (--pakflow-dev) mode
  if ($('modUiPill') && !st.isDev) {
    $('modUiPill').style.display = 'none';
  }
  if ($('autoUpdateToggle')) {
    $('autoUpdateToggle').checked = st.autoUpdate !== false;
  }
  if ($('updCurVer') && st.appVersion) {
    $('updCurVer').textContent = 'v' + st.appVersion + (st.hotPatchVersion ? (' · Patch ' + st.hotPatchVersion) : '');
  }

  const px = st.proxy || {};
  const proxyBtn = $('proxyBtn');
  const proxyDot = $('proxyDot');
  const proxyLbl = $('proxyBtnLabel');
  if (px.enabled) {
    proxyBtn.classList.add('proxy-active');
    proxyDot.className = 'dot dot-on';
    const label = px.selectedAdminName || px.lastTestedCountry || px.host || 'Active';
    proxyLbl.textContent = 'Proxy: ' + label;
  } else {
    proxyBtn.classList.remove('proxy-active');
    proxyDot.className = 'dot dot-off';
    proxyLbl.textContent = 'Proxy: OFF';
  }

  if ($('zoomResetBtn') && Number.isFinite(Number(st.zoomFactor))) {
    $('zoomResetBtn').textContent = Math.round(Number(st.zoomFactor) * 100) + '%';
  }
  renderUpdatePill(st.updateState);
  if (!$('proxyModal').classList.contains('hidden')) {
    renderProxyModalList();
  }
}

let lastAutoPopupUpdateKey = '';

function openUpdateModal() {
  if (!$('updateModal')) return;
  closeProxyModal();
  $('updateModal').classList.remove('hidden');
  api.setModalOpen(true);
  renderUpdateModalContent(appState?.updateState || { status: 'idle' });
}

function closeUpdateModal() {
  if (!$('updateModal')) return;
  $('updateModal').classList.add('hidden');
  const proxyStillOpen = $('proxyModal') && !$('proxyModal').classList.contains('hidden');
  api.setModalOpen(Boolean(proxyStillOpen));
}

function renderUpdateModalContent(upd) {
  if (!$('updateModal')) return;
  const st = upd || { status: 'idle' };
  const curVer = appState?.appVersion ? ('v' + appState.appVersion) : '';
  if ($('updCurVer')) {
    $('updCurVer').textContent = curVer + (appState?.hotPatchVersion ? (' · Patch ' + appState.hotPatchVersion) : '');
  }
  if ($('autoUpdateToggle')) {
    $('autoUpdateToggle').checked = appState?.autoUpdate !== false;
  }
  const heading = $('updStatusHeading');
  const pill = $('updStatusPill');
  const msg = $('updStatusMsg');
  const progWrap = $('updProgressWrap');
  const progBar = $('updProgressBar');
  const dlBtn = $('updDownloadBtn');
  const restartBtn = $('updRestartBtn');

  dlBtn?.classList.add('hidden');
  restartBtn?.classList.add('hidden');
  progWrap?.classList.add('hidden');

  if (st.status === 'downloaded') {
    if (heading) heading.textContent = `Update v${st.version || ''} Ready!`;
    if (pill) pill.textContent = `v${st.version || ''} Ready`;
    if (msg) msg.textContent = st.message || 'Restart PakFlow to apply the update cleanly in 3 seconds (no uninstall needed).';
    if (progWrap && progBar) { progWrap.classList.remove('hidden'); progBar.style.width = '100%'; }
    restartBtn?.classList.remove('hidden');
  } else if (st.status === 'downloading') {
    const pct = Math.max(0, Math.min(100, Number(st.percent || 0)));
    if (heading) heading.textContent = `Downloading Update v${st.version || ''}...`;
    if (pill) pill.textContent = `${pct}%`;
    if (msg) msg.textContent = st.message || 'Downloading delta patch in background. You can keep working while it finishes.';
    if (progWrap && progBar) { progWrap.classList.remove('hidden'); progBar.style.width = pct + '%'; }
  } else if (st.status === 'available') {
    if (heading) heading.textContent = `New Version v${st.version || ''} Available`;
    if (pill) pill.textContent = `v${st.version || ''}`;
    if (msg) msg.textContent = st.message || 'Auto-Update is OFF. Click Download Update whenever you are ready.';
    dlBtn?.classList.remove('hidden');
  } else if (st.status === 'checking') {
    if (heading) heading.textContent = 'Checking for updates...';
    if (pill) pill.textContent = curVer || 'Checking';
    if (msg) msg.textContent = 'Checking PakFlow server for instant hot-patches & new releases...';
  } else {
    if (heading) heading.textContent = 'You are up to date';
    if (pill) pill.textContent = curVer || 'Latest';
    if (msg) msg.textContent = 'PakFlow checks automatically for fast in-app hot-patches & delta updates (no uninstall needed).';
  }
}

function formatVerDisplay(v) {
  const raw = String(v || '').trim().replace(/^v/i, '');
  return raw.replace(/^(\d+\.\d+)\.0$/, '$1');
}

function renderVerBadge(upd, appVer) {
  const verBtn = $('verCheckBtn');
  const loginTag = $('appVerTag');
  const curVer = formatVerDisplay(appVer || appState?.appVersion || '2.0');
  const st = upd || { status: 'idle' };
  const updVer = formatVerDisplay(st.version || '');

  if (verBtn) {
    verBtn.classList.remove('ver-update-launched', 'ver-update-downloading', 'ver-update-ready');
    if (st.status === 'downloaded' && updVer) {
      verBtn.textContent = `🚀 v${updVer} Ready · Restart`;
      verBtn.title = `Update v${updVer} is downloaded — click to restart & apply now`;
      verBtn.classList.add('ver-update-ready');
    } else if (st.status === 'downloading' && updVer) {
      const pct = Math.max(0, Math.min(100, Number(st.percent || 0)));
      verBtn.textContent = `⬇ Updating v${updVer} · ${pct}%`;
      verBtn.title = `Silently auto-downloading v${updVer} (${pct}%) — click for details`;
      verBtn.classList.add('ver-update-downloading');
    } else if (st.status === 'available' && updVer) {
      verBtn.textContent = `✨ v${updVer} · Update`;
      verBtn.title = `New version v${updVer} launched! Click to update now`;
      verBtn.classList.add('ver-update-launched');
    } else if (st.status === 'checking') {
      verBtn.textContent = `⟳ v${curVer} · Checking...`;
      verBtn.title = 'Checking for updates...';
    } else {
      verBtn.textContent = `v${curVer} · Check Update`;
      verBtn.title = 'Click to check for updates & Auto-Update settings';
    }
  }

  if (loginTag) {
    // Keep Login screen clean — update popups & auto-download only run after user logs in
    loginTag.textContent = 'v' + curVer;
    loginTag.style.color = '';
    loginTag.style.fontWeight = '';
    loginTag.style.cursor = '';
    loginTag.onclick = null;
  }
}

function renderUpdatePill(upd) {
  const btn = $('updateReadyBtn');
  if (!appState?.authenticated) {
    renderVerBadge({ status: 'idle' }, appState?.appVersion);
    return;
  }
  renderVerBadge(upd, appState?.appVersion);
  if (!upd) return;
  if (btn) {
    // Version pill itself handles Ready/Update cleanly — never show a duplicate button in topbar!
    btn.classList.add('hidden');
  }
  renderUpdateModalContent(upd);

  // Auto-open update popup automatically once user enters Studio whenever a new update is found, downloading, or ready!
  if ((upd.status === 'available' || upd.status === 'downloading' || upd.status === 'downloaded') && upd.version) {
    const stageKey = upd.status === 'downloaded' ? 'downloaded' : 'notify';
    const popupKey = `${stageKey}:${upd.version}`;
    if (popupKey !== lastAutoPopupUpdateKey) {
      lastAutoPopupUpdateKey = popupKey;
      openUpdateModal();
    }
  }
}

function renderProxyModalList() {
  const wrap = $('adminProxyList');
  if (!wrap) return;
  const px = appState?.proxy || {};
  const list = Array.isArray(appState?.adminProxies) ? appState.adminProxies : [];
  const isDirect = !px.enabled;

  let html =
    `<div class="toggle-row" style="border-color:${isDirect ? 'rgba(16,185,129,0.55)' : 'var(--border)'};background:${isDirect ? 'rgba(16,185,129,0.12)' : 'rgba(255,255,255,0.03)'};">` +
      `<div><strong>Direct Connection (No Proxy)</strong><span>Default — uses your own internet IP directly.</span></div>` +
      `<button type="button" class="${isDirect ? 'btn-primary-sm' : 'btn-ghost-sm'}" data-select-proxy="direct">${isDirect ? 'Active' : 'Use Direct'}</button>` +
    `</div>`;

  if (!list.length) {
    html += `<div style="padding:14px;text-align:center;font-size:12px;color:var(--muted);border:1px dashed var(--border);border-radius:12px;">No proxy servers added by Admin yet. Admin can add proxies anytime from the Admin Panel and they will appear here automatically.</div>`;
  } else {
    html += list.map((p) => {
      const active = Boolean(px.enabled && px.selectedAdminId === p.id);
      return (
        `<div class="toggle-row" style="border-color:${active ? 'rgba(16,185,129,0.55)' : 'var(--border)'};background:${active ? 'rgba(16,185,129,0.12)' : 'rgba(255,255,255,0.03)'};">` +
          `<div><strong>${esc(p.name)}${p.country ? (' · ' + esc(p.country)) : ''}</strong><span>PakFlow Managed ${esc(String(p.protocol || 'http').toUpperCase())} Proxy · WebRTC Protected</span></div>` +
          `<button type="button" class="${active ? 'btn-primary-sm' : 'btn-secondary'}" data-select-proxy="${esc(p.id)}">${active ? 'Connected ✓' : 'Connect'}</button>` +
        `</div>`
      );
    }).join('');
  }
  wrap.innerHTML = html;

  const customSec = $('customProxySection');
  if (customSec) {
    customSec.classList.toggle('hidden', !appState?.allowCustomProxy);
  }
}

// ── Login Form ──
$('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  $('loginError').classList.add('hidden');
  const btn = $('loginSubmitBtn');
  btn.disabled = true;
  btn.textContent = 'Signing in & Syncing Flow...';
  try {
    const res = await api.login($('emailInput').value.trim(), $('passwordInput').value);
    if (!res.ok) {
      $('loginError').textContent = res.error || 'Login failed.';
      $('loginError').classList.remove('hidden');
    } else if (res.state) {
      closeProxyModal();
      renderState(res.state);
      showToast('Welcome to PakFlow Desktop!', 'success');
    }
  } catch (err) {
    $('loginError').textContent = err.message || 'Unable to connect to server.';
    $('loginError').classList.remove('hidden');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Sign In & Launch Google Flow';
  }
});

// ── Top Bar Actions ──
let modeSwitchInFlight = false;
async function handleModeSwitch(targetMode) {
  if (modeSwitchInFlight) return;
  modeSwitchInFlight = true;
  const flowBtn = $('modeFlowBtn');
  const nanoBtn = $('modeNanoBtn');
  // Instant visual highlight (<1ms) so topbar feels snappy immediately
  flowBtn.classList.toggle('active', targetMode !== 'nano_banana');
  nanoBtn.classList.toggle('active', targetMode === 'nano_banana');
  flowBtn.disabled = true;
  nanoBtn.disabled = true;
  try {
    const res = await api.switchSlot(null, targetMode);
    if (!res.ok) {
      if (appState) renderState(appState);
      showToast(res.error || 'Could not switch mode. Please try again.', 'error');
    } else if (res.state) {
      renderState(res.state);
    }
  } catch (_) {
    if (appState) renderState(appState);
    showToast('Could not switch mode. Please try again.', 'error');
  } finally {
    modeSwitchInFlight = false;
    flowBtn.disabled = false;
    nanoBtn.disabled = false;
  }
}
$('modeFlowBtn').addEventListener('click', () => handleModeSwitch('google_flow'));
$('modeNanoBtn').addEventListener('click', () => handleModeSwitch('nano_banana'));
$('slotSelect').addEventListener('change', async () => {
  const num = Number($('slotSelect').value);
  if (!num) return;
  const res = await api.switchSlot(num, appState?.activeMode || 'google_flow');
  if (!res.ok) showToast(res.error || 'Failed to switch server', 'error');
  else if (res.state) {
    renderState(res.state);
    showToast(`Switched to Server ${num}`, 'success');
  }
});
$('reloadBtn').addEventListener('click', () => api.reloadFlow(true));
$('downloadsBtn').addEventListener('click', () => api.openDownloads());
$('logoutBtn').addEventListener('click', async () => {
  await api.logout();
  showToast('Signed out cleanly');
});
$('updateReadyBtn').addEventListener('click', () => {
  openUpdateModal();
});
if ($('verCheckBtn')) {
  $('verCheckBtn').addEventListener('click', async () => {
    const st = appState?.updateState?.status || 'idle';
    if (st === 'downloaded') {
      openUpdateModal();
      return;
    }
    openUpdateModal();
    if (st === 'idle') {
      try {
        const res = await api.checkUpdateNow();
        if (res && res.ok && res.message) {
          showToast(res.message, res.status === 'available' || res.status === 'hot-patched' ? 'success' : 'info');
        }
      } catch (_) {}
    }
  });
}
if ($('closeUpdateModalBtn')) $('closeUpdateModalBtn').addEventListener('click', closeUpdateModal);
if ($('updLaterBtn')) $('updLaterBtn').addEventListener('click', closeUpdateModal);
if ($('updCheckBtn')) {
  $('updCheckBtn').addEventListener('click', async () => {
    const btn = $('updCheckBtn');
    btn.disabled = true;
    btn.textContent = 'Checking...';
    try {
      const res = await api.checkUpdateNow();
      if (res.ok) showToast(res.message || 'Checked for updates', res.status === 'available' || res.status === 'hot-patched' ? 'success' : 'info');
      else showToast(res.error || 'Could not check updates', 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Check Now';
    }
  });
}
if ($('updDownloadBtn')) {
  $('updDownloadBtn').addEventListener('click', async () => {
    const btn = $('updDownloadBtn');
    btn.disabled = true;
    try {
      const res = await api.downloadUpdateNow();
      if (!res.ok) showToast(res.error || 'Could not start download', 'error');
    } finally {
      btn.disabled = false;
    }
  });
}
if ($('updRestartBtn')) {
  $('updRestartBtn').addEventListener('click', () => {
    api.installUpdate();
  });
}
if ($('autoUpdateToggle')) {
  $('autoUpdateToggle').addEventListener('change', async () => {
    const enabled = Boolean($('autoUpdateToggle').checked);
    const res = await api.setAutoUpdate(enabled);
    if (res.ok) {
      if (res.state) appState = res.state;
      showToast(enabled ? 'Auto-Update turned ON' : 'Auto-Update turned OFF (manual mode)', 'success');
    }
  });
}
$('openWebPortalBtn').addEventListener('click', () => api.openExternal('https://flowbypak.com'));

// ── Proxy Modal ──
async function openProxyModal() {
  if ($('updateModal')) $('updateModal').classList.add('hidden');
  $('proxyModal').classList.remove('hidden');
  api.setModalOpen(true);
  renderProxyModalList();
  try {
    const fresh = await api.refreshProxies();
    if (fresh) renderState(fresh);
  } catch (_) {}
}

function closeProxyModal() {
  $('proxyModal').classList.add('hidden');
  const updStillOpen = $('updateModal') && !$('updateModal').classList.contains('hidden');
  api.setModalOpen(Boolean(updStillOpen));
}

$('proxyBtn').addEventListener('click', openProxyModal);
$('closeProxyModalBtn').addEventListener('click', closeProxyModal);
$('proxyCancelBtn').addEventListener('click', closeProxyModal);
$('proxyRefreshBtn').addEventListener('click', async () => {
  const fresh = await api.refreshProxies();
  if (fresh) renderState(fresh);
  showToast('Proxy list refreshed');
});

$('adminProxyList').addEventListener('click', async (e) => {
  const btn = e.target.closest('button[data-select-proxy]');
  if (!btn) return;
  const id = btn.dataset.selectProxy;
  btn.disabled = true;
  try {
    const res = await api.selectAdminProxy(id);
    if (!res.ok) {
      showToast(res.error || 'Could not apply proxy', 'error');
    } else {
      if (res.state) renderState(res.state);
      closeProxyModal();
      showToast(id === 'direct' ? 'Switched to Direct connection' : 'Proxy connected & Flow reloaded!', 'success');
    }
  } finally {
    btn.disabled = false;
  }
});

// Optional Custom Proxy handlers (when enabled by Admin)
if ($('proxyParseBtn')) {
  $('proxyParseBtn').addEventListener('click', async () => {
    const parsed = await api.parseProxy($('proxyQuickPaste').value);
    if (!parsed) return showToast('Invalid proxy format', 'error');
    $('proxyProtocol').value = parsed.protocol || 'http';
    $('proxyHost').value = parsed.host || '';
    $('proxyPort').value = parsed.port || '';
    $('proxyUser').value = parsed.username || '';
    $('proxyPass').value = parsed.password || '';
    $('proxyEnabledToggle').checked = true;
    showToast('Proxy parsed!', 'success');
  });
}
if ($('proxyTestBtn')) {
  $('proxyTestBtn').addEventListener('click', async () => {
    const box = $('proxyTestResult');
    box.className = 'test-box';
    box.textContent = 'Testing custom proxy...';
    box.classList.remove('hidden');
    $('proxyTestBtn').disabled = true;
    try {
      const res = await api.testProxy({
        protocol: $('proxyProtocol').value,
        host: $('proxyHost').value.trim(),
        port: $('proxyPort').value.trim(),
        username: $('proxyUser').value.trim(),
        password: $('proxyPass').value === '__KEEP__' ? undefined : $('proxyPass').value,
      });
      if (res.ok) {
        box.className = 'test-box ok';
        box.textContent = `✓ Connected! Exit IP: ${res.ip} · ${res.country} · ${res.latencyMs}ms`;
      } else {
        box.className = 'test-box err';
        box.textContent = '✕ ' + (res.error || 'Proxy test failed');
      }
    } finally {
      $('proxyTestBtn').disabled = false;
    }
  });
}
if ($('proxySaveBtn')) {
  $('proxySaveBtn').addEventListener('click', async () => {
    const res = await api.saveProxy({
      enabled: $('proxyEnabledToggle').checked,
      protocol: $('proxyProtocol').value,
      host: $('proxyHost').value.trim(),
      port: $('proxyPort').value.trim(),
      username: $('proxyUser').value.trim(),
      password: $('proxyPass').value,
    });
    if (!res.ok) showToast(res.error || 'Could not save proxy', 'error');
    else {
      if (res.state) renderState(res.state);
      closeProxyModal();
      showToast('Custom proxy applied!', 'success');
    }
  });
}

// ── Events ──
api.onStateSync((st) => renderState(st));
api.onUpdateState((upd) => {
  if (appState) appState.updateState = upd;
  renderUpdatePill(upd);
});
api.onToast((t) => showToast(t.text || '', t.type || 'info'));
api.onFlowStatus((st) => {
  if (st.message) $('flowLoadingTitle').textContent = st.message;
  if (st.error) showToast(st.error, 'error');
  if (st.modUi && $('modUiPill')) {
    const p = $('modUiPill');
    if (!appState?.isDev) {
      p.style.display = 'none';
    } else {
      p.style.display = 'inline-flex';
      if (st.modUi.ok) {
        p.textContent = 'Mod UI: ON (' + (st.modUi.loadedCount || 0) + ')';
        p.style.background = 'rgba(16,185,129,0.22)';
        p.style.color = '#6ee7b7';
        p.style.borderColor = 'rgba(52,211,153,0.5)';
        p.title = 'All PakFlow Flow UI & Credit scripts active';
      } else {
        p.textContent = 'Mod UI: ERR (' + (st.modUi.loadedCount || 0) + ')';
        p.style.background = 'rgba(239,68,68,0.25)';
        p.style.color = '#fca5a5';
        p.style.borderColor = 'rgba(248,113,113,0.55)';
        p.title = st.modUi.errorCount ? ('Warnings: ' + (st.modUi.errors || []).join(' | ')) : 'Mod UI issue';
      }
    }
  }
});
api.onForcedLogout((info) => {
  $('loginError').textContent = info?.reason || 'Session ended. Please sign in again.';
  $('loginError').classList.remove('hidden');
});
api.onDownloadEvent((ev) => {
  if (ev.status === 'started') showToast(`Downloading ${ev.filename}...`);
  else if (ev.status === 'completed') showToast(`Saved ${ev.filename} to Downloads\\PakFlow`, 'success');
});

// ── Zoom Controls (− 100% +) ──
async function applyFlowZoom(nextFactor) {
  const clamped = Math.round(Math.max(0.5, Math.min(1.5, Number(nextFactor) || 1.0)) * 10) / 10;
  if (appState) appState.zoomFactor = clamped;
  if ($('zoomResetBtn')) $('zoomResetBtn').textContent = Math.round(clamped * 100) + '%';
  try {
    await api.setZoom(clamped);
  } catch (_) {}
}
if ($('zoomOutBtn')) {
  $('zoomOutBtn').addEventListener('click', () => {
    const cur = Number(appState?.zoomFactor || 1.0);
    applyFlowZoom(cur - 0.1);
  });
}
if ($('zoomInBtn')) {
  $('zoomInBtn').addEventListener('click', () => {
    const cur = Number(appState?.zoomFactor || 1.0);
    applyFlowZoom(cur + 0.1);
  });
}
if ($('zoomResetBtn')) {
  $('zoomResetBtn').addEventListener('click', () => applyFlowZoom(1.0));
}

api.bootstrap().then((st) => renderState(st));
