'use strict';

const api = window.pakflowDesktop;
const $ = (id) => document.getElementById(id);

let appState = null;
let toastTimer = null;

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
  if ($('appVerTag') && st.appVersion) $('appVerTag').textContent = 'v' + st.appVersion;

  if (!st.authenticated) {
    $('topBar').classList.add('hidden');
    $('flowLoadingPane').classList.add('hidden');
    $('loginView').classList.remove('hidden');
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
        return `<option value="${s.slotNumber}"${selected}${disabled}>${s.name || 'Server ' + s.slotNumber}${statusTag}</option>`;
      })
      .join('');
  }

  // Proxy button status
  const px = st.proxy || {};
  const proxyBtn = $('proxyBtn');
  const proxyDot = $('proxyDot');
  const proxyLbl = $('proxyBtnLabel');
  if (px.enabled && px.host) {
    proxyBtn.classList.add('proxy-active');
    proxyDot.className = 'dot dot-on';
    const tag = px.lastTestedIp ? `${px.lastTestedCountry ? px.lastTestedCountry + ' · ' : ''}${px.lastTestedIp}` : px.host;
    proxyLbl.textContent = 'Proxy: ON (' + tag + ')';
  } else {
    proxyBtn.classList.remove('proxy-active');
    proxyDot.className = 'dot dot-off';
    proxyLbl.textContent = 'Proxy: OFF';
  }

  renderUpdatePill(st.updateState);
}

function renderUpdatePill(upd) {
  const btn = $('updateReadyBtn');
  if (!btn || !upd) return;
  if (upd.status === 'downloaded') {
    btn.textContent = `Update v${upd.version || ''} Ready · Restart`;
    btn.classList.remove('hidden');
  } else if (upd.status === 'downloading') {
    btn.textContent = `Downloading v${upd.version || ''} (${upd.percent || 0}%)`;
    btn.classList.remove('hidden');
  } else {
    btn.classList.add('hidden');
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
$('modeFlowBtn').addEventListener('click', async () => {
  const res = await api.switchSlot(null, 'google_flow');
  if (!res.ok) showToast(res.error || 'Failed to switch mode', 'error');
  else if (res.state) renderState(res.state);
});
$('modeNanoBtn').addEventListener('click', async () => {
  const res = await api.switchSlot(null, 'nano_banana');
  if (!res.ok) showToast(res.error || 'Failed to switch to Nano Banana', 'error');
  else if (res.state) renderState(res.state);
});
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
  if (appState?.updateState?.status === 'downloaded') {
    api.installUpdate();
  }
});
$('openWebPortalBtn').addEventListener('click', () => api.openExternal('https://flowbypak.com'));

// ── Proxy Manager Modal ──
function openProxyModal() {
  const px = appState?.proxy || {};
  $('proxyEnabledToggle').checked = Boolean(px.enabled);
  $('proxyProtocol').value = px.protocol || 'http';
  $('proxyHost').value = px.host || '';
  $('proxyPort').value = px.port || '';
  $('proxyUser').value = px.username || '';
  $('proxyPass').value = px.hasPassword ? '__KEEP__' : '';
  $('proxyQuickPaste').value = '';
  $('proxyTestResult').classList.add('hidden');
  $('proxyModal').classList.remove('hidden');
  api.setModalOpen(true);
}

function closeProxyModal() {
  $('proxyModal').classList.add('hidden');
  api.setModalOpen(false);
}

$('proxyBtn').addEventListener('click', openProxyModal);
$('openPreLoginProxyBtn').addEventListener('click', openProxyModal);
$('closeProxyModalBtn').addEventListener('click', closeProxyModal);
$('proxyCancelBtn').addEventListener('click', closeProxyModal);

$('proxyParseBtn').addEventListener('click', async () => {
  const parsed = await api.parseProxy($('proxyQuickPaste').value);
  if (!parsed) {
    showToast('Invalid format. Use host:port:user:pass or http://user:pass@host:port', 'error');
    return;
  }
  $('proxyProtocol').value = parsed.protocol || 'http';
  $('proxyHost').value = parsed.host || '';
  $('proxyPort').value = parsed.port || '';
  $('proxyUser').value = parsed.username || '';
  $('proxyPass').value = parsed.password || '';
  $('proxyEnabledToggle').checked = true;
  showToast('Proxy details parsed! Click Test Proxy IP or Save.', 'success');
});

$('proxyTestBtn').addEventListener('click', async () => {
  const box = $('proxyTestResult');
  box.className = 'test-box';
  box.textContent = 'Testing proxy connection...';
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
      box.textContent = `✓ Connected! Exit IP: ${res.ip} · ${res.country}${res.isp ? ' (' + res.isp + ')' : ''} · ${res.latencyMs}ms`;
    } else {
      box.className = 'test-box err';
      box.textContent = '✕ ' + (res.error || 'Proxy test failed');
    }
  } catch (err) {
    box.className = 'test-box err';
    box.textContent = '✕ ' + (err.message || 'Proxy test error');
  } finally {
    $('proxyTestBtn').disabled = false;
  }
});

$('proxySaveBtn').addEventListener('click', async () => {
  $('proxySaveBtn').disabled = true;
  try {
    const res = await api.saveProxy({
      enabled: $('proxyEnabledToggle').checked,
      protocol: $('proxyProtocol').value,
      host: $('proxyHost').value.trim(),
      port: $('proxyPort').value.trim(),
      username: $('proxyUser').value.trim(),
      password: $('proxyPass').value,
    });
    if (!res.ok) {
      showToast(res.error || 'Could not save proxy', 'error');
    } else {
      renderState(res.state);
      closeProxyModal();
      showToast(
        $('proxyEnabledToggle').checked ? 'Proxy enabled & Flow reloaded!' : 'Proxy disabled (Direct mode).',
        'success'
      );
    }
  } finally {
    $('proxySaveBtn').disabled = false;
  }
});

// ── Main Process Events ──
api.onStateSync((st) => renderState(st));
api.onUpdateState((upd) => {
  if (appState) appState.updateState = upd;
  renderUpdatePill(upd);
});
api.onToast((t) => showToast(t.text || '', t.type || 'info'));
api.onFlowStatus((st) => {
  if (st.message) $('flowLoadingTitle').textContent = st.message;
  if (st.error) showToast('Flow load error: ' + st.error, 'error');
});
api.onForcedLogout((info) => {
  $('loginError').textContent = info?.reason || 'Session ended. Please sign in again.';
  $('loginError').classList.remove('hidden');
});
api.onDownloadEvent((ev) => {
  if (ev.status === 'started') showToast(`Downloading ${ev.filename}...`);
  else if (ev.status === 'completed') showToast(`Saved ${ev.filename} to Downloads\\PakFlow`, 'success');
});

// Boot
api.bootstrap().then((st) => renderState(st));
