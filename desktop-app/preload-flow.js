'use strict';

// Crash-free bridge between Electron Main Process and the bundled PakFlow Desktop Engine extension
// (flow-mod-ext) loaded inside flowSes. Never touches document.documentElement before DOM ready.
const { ipcRenderer } = require('electron');

let latestPayload = null;

function pushPayloadToPage() {
  if (!latestPayload) return;
  try {
    window.postMessage({ type: '__PAKFLOW_DESKTOP_SYNC__', payload: latestPayload }, '*');
  } catch (_) {}
}

ipcRenderer.on('pakflow:user-meta', (_e, meta) => {
  if (meta && typeof meta === 'object') {
    latestPayload = meta;
    pushPayloadToPage();
  }
});

window.addEventListener('message', (ev) => {
  if (!ev || ev.source !== window || !ev.data) return;
  if (ev.data.type === '__PAKFLOW_DESKTOP_BRIDGE_READY__') {
    if (latestPayload) {
      pushPayloadToPage();
    } else {
      ipcRenderer.invoke('pakflow:get-flow-sync-payload').then((p) => {
        if (p) {
          latestPayload = p;
          pushPayloadToPage();
        }
      }).catch(() => {});
    }
  } else if (ev.data.type === '__PAKFLOW_DESKTOP_CREDITS_CHANGED__' && typeof ev.data.credits === 'number') {
    ipcRenderer.send('pakflow:flow-credits-updated', ev.data.credits);
  } else if (ev.data.type === '__PAKFLOW_DESKTOP_PROJECTS_BLOB__' && ev.data.blob) {
    ipcRenderer.send('pakflow:flow-projects-blob-save', ev.data.blob);
  }
});

window.addEventListener('DOMContentLoaded', () => {
  ipcRenderer.invoke('pakflow:get-flow-sync-payload').then((p) => {
    if (p) {
      latestPayload = p;
      pushPayloadToPage();
    }
  }).catch(() => {});
  setTimeout(pushPayloadToPage, 350);
  setTimeout(pushPayloadToPage, 1200);
});
