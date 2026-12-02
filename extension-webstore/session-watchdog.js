/* PakFlow Session Watchdog — MV3-resilient access guard.
 * Tolerates Chrome Manifest V3 service-worker wakeups and atomic cookie swaps
 * so active /project/<id> editor tabs are NEVER refreshed/kicked on a 1-tick hiccup. */
(() => {
  'use strict';
  if (window !== window.top) return;

  const host = String(location.hostname || '').toLowerCase();
  if (!(host === 'flow.google.com' || host === 'labs.google' || host.endsWith('.labs.google'))) return;
  if (host !== 'flow.google.com' && !/\/tools\/flow(?:\/|$)/i.test(location.pathname)) return;

  const ABOUT_URL = 'https://flow.google.com/about';
  const CHECK_INTERVAL_MS = 2500;
  const MAX_TRANSIENT_ERRORS = 5;   // ~12.5s tolerance for MV3 service-worker wakeups
  const MAX_DENIED_STREAK = 3;      // ~7.5s confirmation before redirecting to /about

  let redirected = false;
  let startedAt = Date.now();
  let hadAllowed = false;
  let transientErrStreak = 0;
  let deniedStreak = 0;
  let checkInFlight = false;

  function redirectToAbout() {
    if (redirected) return;
    redirected = true;
    try { sessionStorage.clear(); } catch {}
    if (!/^\/about(?:\/|$)/i.test(location.pathname)) {
      location.replace(ABOUT_URL);
    }
  }

  function runCheck() {
    if (redirected || checkInFlight) return;
    try {
      if (!chrome?.runtime?.id) {
        transientErrStreak += 1;
        if (transientErrStreak >= 3) {
          redirectToAbout();
        }
        return;
      }
      checkInFlight = true;
      chrome.runtime.sendMessage({ type: 'CHECK_FLOW_ACCESS' }, (resp) => {
        checkInFlight = false;
        try {
          if (chrome.runtime.lastError) {
            transientErrStreak += 1;
            if (transientErrStreak >= MAX_TRANSIENT_ERRORS) {
              redirectToAbout();
            }
            return;
          }
          transientErrStreak = 0;
          if (resp && resp.allowed === true) {
            hadAllowed = true;
            deniedStreak = 0;
            return;
          }
          if (resp && resp.allowed === false) {
            if (hadAllowed || (Date.now() - startedAt) > 15000) {
              deniedStreak += 1;
              if (deniedStreak >= MAX_DENIED_STREAK) {
                redirectToAbout();
              }
            }
          }
        } catch {
          transientErrStreak += 1;
          if (transientErrStreak >= MAX_TRANSIENT_ERRORS) {
            redirectToAbout();
          }
        }
      });
    } catch {
      checkInFlight = false;
      transientErrStreak += 1;
      if (transientErrStreak >= MAX_TRANSIENT_ERRORS) {
        redirectToAbout();
      }
    }
  }

  runCheck();
  setInterval(runCheck, CHECK_INTERVAL_MS);
})();
