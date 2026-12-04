(function () {
  if (window.__pakflowCreditHooked) return;
  window.__pakflowCreditHooked = true;

  var DEDUPE_ATTR = "data-pf-last-deduct-ms";
  var DEDUPE_MS = 5000;

  function claimDeductSlot() {
    var now = Date.now();
    try {
      var docEl = document.documentElement;
      if (docEl) {
        var prev = parseInt(docEl.getAttribute(DEDUPE_ATTR) || "0", 10) || 0;
        if (now - prev < DEDUPE_MS) return false;
        docEl.setAttribute(DEDUPE_ATTR, String(now));
        return true;
      }
    } catch (_e) {}
    var last = Number(window.__pakflowLastCreditDeductAt || 0);
    if (now - last < DEDUPE_MS) return false;
    window.__pakflowLastCreditDeductAt = now;
    return true;
  }

  function extractBodySnippet(body) {
    try {
      if (!body) return "";
      if (typeof body === "string") return body.slice(0, 4000);
      if (typeof URLSearchParams !== "undefined" && body instanceof URLSearchParams) {
        return body.toString().slice(0, 4000);
      }
    } catch (_e) {}
    return "";
  }

  function isIgnoredUrl(u) {
    return /checkAsync|batchCheck|getProject|listProject|getCredit|getUser|telemetry|logEvent|upload|getSession|deleteProject|updateProject|renameProject|listMedia|getMedia|searchMedia|fetchUser|getWorkflow|listWorkflow|analytics|metrics|feedback|preferences|heartbeat|keepalive|signout|logout|thumbnail|preview|download/i.test(u);
  }

  function isFlowGenerationRequest(url, method, bodyText) {
    if (String(method || "GET").toUpperCase() !== "POST") return false;
    var u = String(url || "");
    if (!u || isIgnoredUrl(u)) return false;

    var isFlowApi =
      u.indexOf("aisandbox-pa.googleapis.com") !== -1 ||
      u.indexOf("labs.google/fx/api") !== -1 ||
      u.indexOf("flow.google.com/fx/api") !== -1 ||
      u.indexOf("flow.google.com/_/") !== -1 ||
      u.indexOf("flow.google.com/api/") !== -1 ||
      u.indexOf("/_/FlowUi/data/batchexecute") !== -1 ||
      u.indexOf("/fx/api/trpc/") !== -1;
    if (!isFlowApi) return false;

    if (/generateVideo|batchAsyncGenerate|batchGenerate|generateImage|generateMedia|flowMedia|video:batch|image:batch|media:batch|runVideoFx|runImageFx|upsample|extendVideo|createClip|createGeneration|startGeneration|videoGeneration|imageGeneration|textToVideo|imageToVideo|textToImage|referenceToVideo/i.test(u)) {
      return true;
    }

    // For generic RPCs like batchexecute, require BOTH a prompt/input AND a generation model/task key
    var b = String(bodyText || "");
    if (b) {
      if (/checkAsync|batchCheckAsyncVideoGenerationStatus|getUserProjects|listProjects|deleteProject|getProject/i.test(b)) {
        return false;
      }
      var hasGenKey = /videoModelKey|imageModelName|batchAsyncGenerate|generateVideo|generateImage|textToVideo|imageToVideo|referenceToVideo|VIDEO_ASPECT_RATIO|IMAGE_ASPECT_RATIO/i.test(b);
      var hasPromptKey = /prompt|textInput|userPrompt|textPrompt/i.test(b);
      if (hasGenKey && hasPromptKey) {
        return true;
      }
    }
    return false;
  }

  function parseModelCostByName(rawName) {
    var low = String(rawName || "").toLowerCase();
    if (!low) return 0;
    if (low.indexOf("omni 1.2") !== -1) return 60;
    if (low.indexOf("omni 1.1") !== -1) return 12;
    if (low.indexOf("veo") !== -1 && low.indexOf("quality") !== -1) return 100;
    if (low.indexOf("veo") !== -1 && low.indexOf("lite") !== -1) return 5;
    if (low.indexOf("veo") !== -1 && low.indexOf("fast") !== -1) return 20;
    return 0;
  }

  function readSelectedModelCost(reqUrl, bodyText) {
    try {
      // 1. Highest priority: exact selected UI model cost synced by core_module.js (immune to hidden Lower Priority backend payload!)
      var docEl = document.documentElement;
      if (docEl) {
        var syncedCost = parseInt(docEl.getAttribute("data-pf-model-cost") || "", 10);
        if (syncedCost >= 1 && syncedCost <= 200) return syncedCost;
      }

      // 2. Fake credit badge written by core_module.js
      var credEl = document.querySelector("[data-fake-credits]");
      if (credEl) {
        var cVal = parseInt(credEl.getAttribute("data-fake-credits") || "", 10);
        if (cVal >= 1 && cVal <= 200) return cVal;
      }

      // 3. Visible model button (either data-fake-model or real visible model text)
      var modBtn =
        document.querySelector("button[data-fake-model]") ||
        Array.from(document.querySelectorAll('button[aria-haspopup="menu"], button[aria-haspopup="listbox"], button[aria-haspopup="true"]')).find(function (b) {
          var t = (b.textContent || "");
          return !b.closest(".force-hide-radix") && /\b(Veo|Omni|Nano|Imagen)\b/i.test(t);
        });
      if (modBtn) {
        var byBtn = parseModelCostByName(modBtn.getAttribute("data-fake-model") || modBtn.textContent || "");
        if (byBtn > 0) return byBtn;
      }

      // 4. Flow's real on-page "Generating will use X credits" label (when Lower Priority is not overriding it)
      var g1Link = document.querySelector('a[href*="g1_ai_credit_menu"]');
      if (g1Link) {
        var g1Num = parseInt((g1Link.textContent || "").replace(/[^\d]/g, ""), 10);
        if (g1Num >= 1 && g1Num <= 200) return g1Num;
      }

      // 5. Image generation fallback
      var sig = (String(reqUrl || "") + " " + String(bodyText || "")).toLowerCase();
      if (/generateimage|image:batch|runimagefx|imagen|gem_pix|image_aspect_ratio/i.test(sig)) return 10;

      // 6. Last resort: inspect request signature only if NOT lower_priority
      if (sig.indexOf("lower_priority") === -1) {
        if (sig.indexOf("omni_1_2") !== -1 || sig.indexOf("omni-1.2") !== -1) return 60;
        if (sig.indexOf("omni_1_1") !== -1 || sig.indexOf("omni-1.1") !== -1) return 12;
        if (sig.indexOf("veo") !== -1 && sig.indexOf("quality") !== -1) return 100;
        if (sig.indexOf("veo") !== -1 && sig.indexOf("lite") !== -1) return 5;
        if (sig.indexOf("veo") !== -1 && sig.indexOf("fast") !== -1) return 20;
      }
    } catch (_e) {}
    return 20;
  }

  function isVideoGenerationEndpoint(url, bodyText) {
    var u = String(url || "");
    var b = String(bodyText || "");
    if (/generateImage|image:batch|runImageFx|batchGenerateImages|IMAGE_ASPECT_RATIO|imageModelName/i.test(u + " " + b)) return false;
    if (/generateVideo|batchAsyncGenerate|video:batch|runVideoFx|upsample|extendVideo|createClip|videoModelKey|VIDEO_ASPECT_RATIO/i.test(u + " " + b)) return true;
    try {
      var modBtn = document.querySelector("button[data-fake-model]");
      var modelName = modBtn ? String(modBtn.getAttribute("data-fake-model") || "") : "";
      if (/veo|omni|video/i.test(modelName)) return true;
    } catch (_e) {}
    return false;
  }

  function triggerDeduction(reqUrl, bodyText) {
    if (!claimDeductSlot()) return;
    var modelCost = readSelectedModelCost(reqUrl, bodyText);
    var saveAsVideoProject = isVideoGenerationEndpoint(reqUrl, bodyText);
    var mProj = saveAsVideoProject ? String(location.pathname || "").match(/\/project\/([^/?#]+)/i) : null;
    var rawProjId = mProj && mProj[1] ? String(mProj[1]).trim() : "";
    var projId = rawProjId ? rawProjId.toLowerCase() : "";
    var projUrl = rawProjId ? String(location.href || ("https://flow.google.com/project/" + rawProjId)) : "";
    var promptTxt = "";
    if (saveAsVideoProject) {
      try {
        var ta = document.querySelector('textarea, [contenteditable="true"]');
        if (ta) promptTxt = String(ta.value || ta.textContent || "").replace(/\s+/g, " ").trim().slice(0, 140);
      } catch (_e) {}
    }
    window.postMessage({
      type: "PAKFLOW_DEDUCT_CREDITS",
      amount: modelCost,
      projectId: projId,
      rawId: rawProjId,
      url: projUrl,
      prompt: promptTxt
    }, "*");
  }

  var origFetch = window.fetch;
  if (typeof origFetch === "function") {
    window.fetch = function (input, init) {
      var url = "";
      var method = "GET";
      var bodyText = "";
      try {
        url = typeof input === "string" ? input : (input && input.url ? input.url : "");
        method = String((init && init.method) || (input && input.method) || "GET").toUpperCase();
        if (method === "POST") {
          bodyText = extractBodySnippet(init && init.body);
        }
      } catch (_e) {}

      var p = origFetch.apply(this, arguments);
      if (isFlowGenerationRequest(url, method, bodyText)) {
        p.then(function (res) {
          if (res && res.ok) triggerDeduction(url, bodyText);
        }).catch(function () {});
      }
      return p;
    };
  }

  // Fallback XHR hook for any Google Flow client call using XMLHttpRequest
  try {
    var origOpen = XMLHttpRequest.prototype.open;
    var origSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method, url) {
      this.__pfMethod = method;
      this.__pfUrl = url;
      return origOpen.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function (body) {
      var selfXhr = this;
      var bodyText = String(this.__pfMethod || "").toUpperCase() === "POST" ? extractBodySnippet(body) : "";
      if (isFlowGenerationRequest(this.__pfUrl, this.__pfMethod, bodyText)) {
        this.addEventListener("load", function () {
          if (selfXhr.status >= 200 && selfXhr.status < 300) triggerDeduction(selfXhr.__pfUrl, bodyText);
        });
      }
      return origSend.apply(this, arguments);
    };
  } catch (_e) {}
})();
