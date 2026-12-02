/* PakFlow User Portal — My Saved Projects Viewer with Thumbnail Preview & Auto-Slot Open */
(() => {
  'use strict';
  if (window.__pakflowPortalProjectsLoaded) return;
  window.__pakflowPortalProjectsLoaded = true;

  let modalEl = null;
  let fabEl = null;
  let projectsCache = [];
  let activeSlotFilter = 'all';
  let searchQuery = '';
  let loadedOnce = false;
  let pendingOpenAcks = new Map();

  function getUserToken() {
    try {
      for (const k of ['pakflow_token', 'token', 'flow_token', 'userToken']) {
        const direct = localStorage.getItem(k);
        if (direct && direct.length > 10) return direct.trim();
      }
      const raw = localStorage.getItem('__flow_auth__');
      if (raw) {
        const parsed = JSON.parse(raw);
        const t = parsed?.token || parsed?.accessToken || parsed?.jwt || '';
        if (typeof t === 'string' && t.length > 10) return t.trim();
      }
    } catch {}
    return '';
  }

  function isEligiblePage() {
    const p = (window.location.pathname || '/').toLowerCase();
    if (p.startsWith('/admin') || p.startsWith('/reseller') || p.startsWith('/login') || p.startsWith('/signup') || p.startsWith('/register') || p.startsWith('/privacy') || p.startsWith('/terms')) {
      return false;
    }
    return Boolean(getUserToken());
  }

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function slotNumberFrom(slot) {
    const m = String(slot || 'slot_1').match(/(\d+)/);
    return m ? (parseInt(m[1], 10) || 1) : 1;
  }

  function formatDate(ts) {
    if (!ts) return 'Saved';
    const d = new Date(Number(ts));
    if (!Number.isFinite(d.getTime())) return 'Saved';
    return d.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
  }

  function showToast(msg, isWarn) {
    let box = document.getElementById('pfPortalProjToast');
    if (!box) {
      box = document.createElement('div');
      box.id = 'pfPortalProjToast';
      box.style.cssText = 'position:fixed;bottom:84px;right:20px;z-index:2147483647;max-width:340px;padding:11px 15px;border-radius:12px;font-family:Inter,system-ui,sans-serif;font-size:12.5px;font-weight:600;line-height:1.4;box-shadow:0 12px 32px rgba(0,0,0,0.45);transition:opacity .2s;';
      document.body.appendChild(box);
    }
    box.style.background = isWarn ? '#451a03' : '#064e3b';
    box.style.border = isWarn ? '1px solid #f59e0b' : '1px solid #10b981';
    box.style.color = isWarn ? '#fde68a' : '#d1fae5';
    box.textContent = msg;
    box.style.opacity = '1';
    box.style.display = 'block';
    clearTimeout(box.__t);
    box.__t = setTimeout(() => {
      box.style.opacity = '0';
      setTimeout(() => { box.style.display = 'none'; }, 220);
    }, 4200);
  }

  window.addEventListener('message', (ev) => {
    if (!ev || ev.source !== window || !ev.data || typeof ev.data !== 'object') return;
    if (ev.data.type === 'PAKFLOW_OPEN_PROJECT_ACK' && ev.data.reqId) {
      const cb = pendingOpenAcks.get(ev.data.reqId);
      if (cb) {
        pendingOpenAcks.delete(ev.data.reqId);
        cb(ev.data);
      }
    }
  });

  function openProjectInExactSlot(proj) {
    const slotNum = slotNumberFrom(proj.slot);
    const rawId = String(proj.rawId || proj.id || '').trim();
    const targetUrl = (proj.url && /^https:\/\/(?:flow\.google\.com|(?:[a-z0-9-]+\.)?labs\.google)\//i.test(String(proj.url)))
      ? String(proj.url).trim()
      : ('https://flow.google.com/project/' + rawId);
    const reqId = 'pfproj_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);

    let settled = false;
    const timer = setTimeout(() => {
      if (settled) return;
      settled = true;
      pendingOpenAcks.delete(reqId);
      showToast('This project is saved in Session #' + slotNum + '. Make sure Session #' + slotNum + ' is selected in your PakFlow Extension!', true);
      window.open(targetUrl, '_blank', 'noopener,noreferrer');
    }, 650);

    pendingOpenAcks.set(reqId, (ack) => {
      if (settled) return;
      settled = true;
      clearTimeout(timer);
      if (ack && ack.ok) {
        showToast('Switching to Session #' + slotNum + ' & opening your project in Google Flow...');
      } else {
        showToast('Opening project (Session #' + slotNum + ')...', true);
        window.open(targetUrl, '_blank', 'noopener,noreferrer');
      }
    });

    try {
      window.postMessage({
        type: 'PAKFLOW_OPEN_PROJECT_IN_SLOT',
        reqId,
        id: String(proj.id || '').toLowerCase(),
        rawId,
        slotNumber: slotNum,
        accountHash: String(proj.accountHash || ''),
        targetUrl,
      }, '*');
    } catch {
      clearTimeout(timer);
      window.open(targetUrl, '_blank', 'noopener,noreferrer');
    }
  }

  async function fetchProjects(silent) {
    const tok = getUserToken();
    if (!tok) return;
    const grid = document.getElementById('pfProjModalGrid');
    if (grid && !silent) {
      grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:38px 16px;color:#94a3b8;font-size:13px;">Loading your saved cloud projects...</div>';
    }
    try {
      const res = await fetch('/api/user/projects', {
        method: 'GET',
        headers: { Accept: 'application/json', Authorization: 'Bearer ' + tok },
        cache: 'no-store',
      });
      const data = await res.json().catch(() => ({}));
      if (res.ok && Array.isArray(data.projects)) {
        projectsCache = data.projects;
        loadedOnce = true;
        updateFabCount();
        renderModalContent();
      } else if (grid && !silent) {
        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:32px;color:#fda4af;font-size:13px;">Could not load saved projects right now.</div>';
      }
    } catch {
      if (grid && !silent) {
        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:32px;color:#fda4af;font-size:13px;">Network error loading saved projects.</div>';
      }
    }
  }

  function updateFabCount() {
    const badge = document.getElementById('pfPortalProjFabCount');
    if (badge) {
      badge.textContent = String(projectsCache.length);
      badge.style.display = projectsCache.length > 0 ? 'inline-flex' : 'none';
    }
  }

  function renderModalContent() {
    const pillsEl = document.getElementById('pfProjSessionPills');
    const gridEl = document.getElementById('pfProjModalGrid');
    const subEl = document.getElementById('pfProjModalSub');
    if (!pillsEl || !gridEl) return;

    const slotCounts = new Map();
    projectsCache.forEach((p) => {
      const n = slotNumberFrom(p.slot);
      slotCounts.set(n, (slotCounts.get(n) || 0) + 1);
    });
    const sortedSlots = Array.from(slotCounts.keys()).sort((a, b) => a - b);

    if (subEl) {
      subEl.textContent = projectsCache.length + ' saved project(s) across ' + sortedSlots.length + ' session(s) — click any project to open in its exact Session.';
    }

    const mkPill = (key, label) => {
      const on = activeSlotFilter === key;
      return '<button type="button" data-pf-slot="' + esc(key) + '" style="cursor:pointer;padding:5px 11px;border-radius:999px;font-size:11.5px;font-weight:700;border:1px solid ' + (on ? '#10b981' : 'rgba(148,163,184,0.28)') + ';background:' + (on ? 'rgba(16,185,129,0.2)' : 'rgba(255,255,255,0.04)') + ';color:' + (on ? '#6ee7b7' : '#cbd5e1') + ';">' + esc(label) + '</button>';
    };
    pillsEl.innerHTML = mkPill('all', 'All Sessions (' + projectsCache.length + ')') +
      sortedSlots.map((n) => mkPill(String(n), 'Session #' + n + ' (' + slotCounts.get(n) + ')')).join('');

    const q = searchQuery.trim().toLowerCase();
    const list = projectsCache.filter((p) => {
      const n = String(slotNumberFrom(p.slot));
      if (activeSlotFilter !== 'all' && activeSlotFilter !== n) return false;
      if (!q) return true;
      return ((p.title || '') + ' ' + (p.prompt || '') + ' session ' + n + ' slot_' + n).toLowerCase().includes(q);
    });

    if (!list.length) {
      gridEl.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:42px 16px;color:#94a3b8;font-size:13px;">' +
        (projectsCache.length ? 'No saved projects match this filter.' : 'No saved projects yet. Generate a video in Google Flow with the PakFlow Extension and your projects will automatically back up here!') +
        '</div>';
      return;
    }

    gridEl.innerHTML = list.map((p, idx) => {
      const n = slotNumberFrom(p.slot);
      const title = String(p.title || '').trim() || (p.prompt ? String(p.prompt).slice(0, 56) : ('Project #' + (idx + 1)));
      const thumb = typeof p.thumbnail === 'string' && /^(?:https:\/\/|data:image\/)/i.test(p.thumbnail.trim()) ? p.thumbnail.trim() : '';
      const dateStr = formatDate(p.updatedAt || p.createdAt);
      const pid = esc(String(p.id || idx));
      return (
        '<div style="background:rgba(15,23,42,0.85);border:1px solid rgba(148,163,184,0.2);border-radius:14px;overflow:hidden;display:flex;flex-direction:column;">' +
          '<div data-pf-open-idx="' + idx + '" style="position:relative;height:132px;background:linear-gradient(135deg,#0f172a,#1e1b4b);display:flex;align-items:center;justify-content:center;cursor:pointer;overflow:hidden;">' +
            (thumb ? '<img src="' + esc(thumb) + '" alt="' + esc(title) + '" loading="lazy" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;" onerror="this.remove()" />' : '') +
            '<span style="position:relative;z-index:2;width:36px;height:36px;border-radius:99px;background:rgba(0,0,0,0.62);border:1px solid rgba(255,255,255,0.3);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:14px;">&#9654;</span>' +
            '<span style="position:absolute;top:8px;left:8px;z-index:3;padding:3px 9px;border-radius:99px;background:rgba(16,185,129,0.92);color:#022c22;font-size:11px;font-weight:800;letter-spacing:0.2px;box-shadow:0 2px 8px rgba(0,0,0,0.35);">Session #' + n + '</span>' +
          '</div>' +
          '<div style="padding:11px 12px;display:flex;flex-direction:column;gap:6px;flex:1;">' +
            '<div style="font-size:13px;font-weight:700;color:#f8fafc;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="' + esc(title) + '">' + esc(title) + '</div>' +
            (p.prompt ? '<div style="font-size:11px;color:#94a3b8;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.35;">' + esc(p.prompt) + '</div>' : '') +
            '<div style="font-size:10.5px;color:#64748b;margin-top:auto;">Saved in Session #' + n + ' &middot; ' + esc(dateStr) + '</div>' +
            '<button type="button" data-pf-open-idx="' + idx + '" data-pf-pid="' + pid + '" style="margin-top:4px;width:100%;cursor:pointer;padding:7px 10px;border-radius:9px;border:1px solid rgba(16,185,129,0.5);background:rgba(16,185,129,0.16);color:#6ee7b7;font-size:12px;font-weight:700;">&#9654; Open in Session #' + n + '</button>' +
          '</div>' +
        '</div>'
      );
    }).join('');

    // Store filtered list for click handler
    gridEl.__pfFilteredList = list;
  }

  function ensureModal() {
    if (modalEl) return modalEl;
    modalEl = document.createElement('div');
    modalEl.id = 'pfPortalProjectsModal';
    modalEl.style.cssText = 'position:fixed;inset:0;z-index:2147483640;background:rgba(2,6,23,0.78);backdrop-filter:blur(6px);display:none;align-items:center;justify-content:center;padding:16px;font-family:Inter,system-ui,sans-serif;';
    modalEl.innerHTML =
      '<div style="width:100%;max-width:920px;max-height:86vh;background:#0b1120;border:1px solid rgba(148,163,184,0.26);border-radius:18px;box-shadow:0 24px 64px rgba(0,0,0,0.6);display:flex;flex-direction:column;overflow:hidden;">' +
        '<div style="padding:16px 20px;border-bottom:1px solid rgba(148,163,184,0.16);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">' +
          '<div>' +
            '<div style="font-size:17px;font-weight:800;color:#f8fafc;">&#127916; My Saved Projects</div>' +
            '<div id="pfProjModalSub" style="font-size:12px;color:#94a3b8;margin-top:2px;">Find which Session your projects are saved in &amp; open them directly.</div>' +
          '</div>' +
          '<div style="display:flex;align-items:center;gap:8px;">' +
            '<input id="pfProjSearchInput" type="search" placeholder="Search title or Session #..." style="padding:7px 11px;border-radius:9px;border:1px solid rgba(148,163,184,0.28);background:#020617;color:#f8fafc;font-size:12px;width:190px;outline:none;" />' +
            '<button id="pfProjRefreshBtn" type="button" style="cursor:pointer;padding:7px 12px;border-radius:9px;border:1px solid rgba(148,163,184,0.3);background:rgba(255,255,255,0.05);color:#e2e8f0;font-size:12px;font-weight:700;">Refresh</button>' +
            '<button id="pfProjCloseBtn" type="button" style="cursor:pointer;padding:7px 12px;border-radius:9px;border:1px solid rgba(244,63,94,0.45);background:rgba(244,63,94,0.12);color:#fda4af;font-size:12px;font-weight:700;">&times; Close</button>' +
          '</div>' +
        '</div>' +
        '<div id="pfProjSessionPills" style="padding:10px 20px;border-bottom:1px solid rgba(148,163,184,0.12);display:flex;align-items:center;gap:6px;flex-wrap:wrap;background:rgba(15,23,42,0.5);"></div>' +
        '<div id="pfProjModalGrid" style="padding:16px 20px;overflow-y:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;"></div>' +
      '</div>';
    document.body.appendChild(modalEl);

    modalEl.addEventListener('click', (e) => {
      if (e.target === modalEl) modalEl.style.display = 'none';
    });
    document.getElementById('pfProjCloseBtn').addEventListener('click', () => { modalEl.style.display = 'none'; });
    document.getElementById('pfProjRefreshBtn').addEventListener('click', () => fetchProjects(false));
    document.getElementById('pfProjSearchInput').addEventListener('input', (e) => {
      searchQuery = e.target.value || '';
      renderModalContent();
    });
    document.getElementById('pfProjSessionPills').addEventListener('click', (e) => {
      const b = e.target.closest('button[data-pf-slot]');
      if (!b) return;
      activeSlotFilter = b.dataset.pfSlot || 'all';
      renderModalContent();
    });
    document.getElementById('pfProjModalGrid').addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-pf-open-idx]');
      if (!trigger) return;
      const idx = Number(trigger.dataset.pfOpenIdx);
      const grid = document.getElementById('pfProjModalGrid');
      const item = grid && Array.isArray(grid.__pfFilteredList) ? grid.__pfFilteredList[idx] : null;
      if (item) openProjectInExactSlot(item);
    });
    return modalEl;
  }

  function ensureFab() {
    if (!isEligiblePage()) {
      if (fabEl) fabEl.style.display = 'none';
      return;
    }
    if (!fabEl) {
      fabEl = document.createElement('button');
      fabEl.id = 'pfPortalProjectsFab';
      fabEl.type = 'button';
      fabEl.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:2147483630;display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:999px;border:1px solid rgba(16,185,129,0.55);background:linear-gradient(135deg,#065f46,#0f172a);color:#ecfdf5;font-family:Inter,system-ui,sans-serif;font-size:13px;font-weight:800;cursor:pointer;box-shadow:0 10px 28px rgba(0,0,0,0.45);';
      fabEl.innerHTML = '<span>&#127916; My Projects</span><span id="pfPortalProjFabCount" style="display:none;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;border-radius:99px;background:#10b981;color:#022c22;font-size:11px;font-weight:900;">0</span>';
      fabEl.addEventListener('click', () => {
        const m = ensureModal();
        m.style.display = 'flex';
        fetchProjects(false);
      });
      document.body.appendChild(fabEl);
    }
    fabEl.style.display = 'inline-flex';
    if (!loadedOnce) {
      loadedOnce = true;
      fetchProjects(true);
    }
  }

  // Re-check route changes cleanly in SPA
  setInterval(ensureFab, 1500);
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', ensureFab);
  } else {
    ensureFab();
  }
})();
