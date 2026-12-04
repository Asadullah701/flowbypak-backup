'use strict';

const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('pakflowDesktop', {
  bootstrap: () => ipcRenderer.invoke('pakflow:bootstrap'),
  login: (email, password) => ipcRenderer.invoke('pakflow:login', { email, password }),
  logout: () => ipcRenderer.invoke('pakflow:logout'),
  switchSlot: (slotNumber, mode) => ipcRenderer.invoke('pakflow:switch-slot', { slotNumber, mode }),
  reloadFlow: (hard = false) => ipcRenderer.invoke('pakflow:reload-flow', { hard }),
  setZoom: (factor) => ipcRenderer.invoke('pakflow:set-zoom', Number(factor)),
  setModalOpen: (isOpen) => ipcRenderer.invoke('pakflow:set-modal-open', Boolean(isOpen)),
  parseProxy: (raw) => ipcRenderer.invoke('pakflow:proxy-parse', raw),
  testProxy: (cfg) => ipcRenderer.invoke('pakflow:proxy-test', cfg),
  saveProxy: (cfg) => ipcRenderer.invoke('pakflow:proxy-save', cfg),
  selectAdminProxy: (proxyId) => ipcRenderer.invoke('pakflow:proxy-select-admin', proxyId),
  refreshProxies: () => ipcRenderer.invoke('pakflow:proxy-refresh-admin'),
  installUpdate: () => ipcRenderer.invoke('pakflow:update-install'),
  checkUpdateNow: () => ipcRenderer.invoke('pakflow:check-update-now'),
  downloadUpdateNow: () => ipcRenderer.invoke('pakflow:download-update-now'),
  setAutoUpdate: (enabled) => ipcRenderer.invoke('pakflow:set-auto-update', Boolean(enabled)),
  openDownloads: () => ipcRenderer.invoke('pakflow:open-downloads'),
  openExternal: (url) => ipcRenderer.invoke('pakflow:open-external', url),

  onStateSync: (cb) => ipcRenderer.on('pakflow:state-sync', (_e, data) => cb(data)),
  onFlowStatus: (cb) => ipcRenderer.on('pakflow:flow-status', (_e, data) => cb(data)),
  onToast: (cb) => ipcRenderer.on('pakflow:toast', (_e, data) => cb(data)),
  onForcedLogout: (cb) => ipcRenderer.on('pakflow:forced-logout', (_e, data) => cb(data)),
  onUpdateState: (cb) => ipcRenderer.on('pakflow:update-state', (_e, data) => cb(data)),
  onDownloadEvent: (cb) => ipcRenderer.on('pakflow:download-event', (_e, data) => cb(data)),
});
