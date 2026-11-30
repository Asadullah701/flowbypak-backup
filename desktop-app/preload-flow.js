'use strict';

// Tamper-proof preload injected into real https://flow.google.com/ inside WebContentsView.
// Masks Google Admin account avatar/email/billing controls so users only see their own PakFlow account.
const { ipcRenderer } = require('electron');

let currentUserMeta = null;

function injectMaskCss() {
  if (document.getElementById('pakflow-desktop-mask-css')) return;
  const style = document.createElement('style');
  style.id = 'pakflow-desktop-mask-css';
  style.textContent = `
    a[href*="myaccount.google.com"],
    a[href*="accounts.google.com/SignOutOptions"],
    a[href*="accounts.google.com/Logout"],
    a[href*="one.google.com"],
    a[href*="payments.google.com"],
    button[aria-label*="Google Account" i],
    a[aria-label*="Google Account" i],
    img[src*="googleusercontent.com/a/"],
    div[aria-label*="Account Information" i] {
      display: none !important;
      visibility: hidden !important;
      pointer-events: none !important;
    }
  `;
  (document.head || document.documentElement).appendChild(style);
}

function scrubGoogleEmailNodes(root) {
  if (!root || !currentUserMeta || !currentUserMeta.email) return;
  try {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const toUpdate = [];
    let node;
    while ((node = walker.nextNode())) {
      const txt = node.nodeValue || '';
      if (txt.includes('@gmail.com') || txt.includes('@googlemail.com')) {
        if (!txt.toLowerCase().includes(String(currentUserMeta.email).toLowerCase())) {
          toUpdate.push(node);
        }
      }
    }
    for (const n of toUpdate) {
      n.nodeValue = String(n.nodeValue).replace(/[a-zA-Z0-9._%+-]+@(?:gmail|googlemail)\.com/gi, currentUserMeta.email);
    }
  } catch (_) {}
}

ipcRenderer.on('pakflow:user-meta', (_e, meta) => {
  currentUserMeta = meta || null;
  if (document.body) scrubGoogleEmailNodes(document.body);
});

window.addEventListener('DOMContentLoaded', () => {
  injectMaskCss();
  if (document.body) {
    scrubGoogleEmailNodes(document.body);
    let timer = null;
    const obs = new MutationObserver(() => {
      if (timer) return;
      timer = setTimeout(() => {
        timer = null;
        injectMaskCss();
        if (document.body) scrubGoogleEmailNodes(document.body);
      }, 400);
    });
    obs.observe(document.body, { childList: true, subtree: true });
  }
});
