# PakFlow Web Studio (Isolated `studio-proxy/`)

Standalone **No-Extension Web Studio** + **Real Chrome Flow Ultra Worker Engine** for PakFlow.
100% isolated inside `studio-proxy/` — **zero edits** to live `flowbypak.com` (`index.php`, `src/`, `views/`, `extension-src/`, `desktop-app/`).

## How It Works (Zero Cookie Leak)
1. **End Users** open the Web Studio (`http://localhost:3050` locally, or `https://studio.flowbypak.com` on VPS) from **any browser** (iPhone Safari, Android Chrome, Windows, Mac) and sign in with their normal PakFlow account.
2. **`server.js`** authenticates users via CLI-only `bridge.php`, atomically deducts exact credits (`Veo Lite: 5`, `Omni 1.1: 12`, `Veo Fast: 20`, `Omni 1.2: 60`, `Veo Quality: 100`, `Nano Banana Pro: 10`), and enqueues generation jobs.
3. **`worker.js`** launches genuine Google Chrome profiles per active PakFlow cookie slot on `https://flow.google.com/` (optionally routed through per-slot Residential Proxies), so **reCAPTCHA Enterprise passes natively** and **end users never receive Google cookies**.
4. Rendered HD `.mp4` / `.png` files are downloaded server-side into `storage/media/` and served permanently to the user's gallery — even when Admin swaps or rotates Google slots. If a slot hits "High demand", the job auto-retries on a different slot; if it fails permanently, credits are auto-refunded.

---

## Quick Local Test (Windows PC — 2 Minutes)
1. Open PowerShell in `studio-proxy`:
   ```powershell
   cd c:\xampp\htdocs\flowbypak_New\studio-proxy
   npm install
   ```
   *(Only installs lightweight `playwright-core` — automatically uses your installed Google Chrome, no 300 MB browser download!)*
2. Double-click **`start-studio.bat`** (or run `node server.js` in Terminal 1 and `node worker.js` in Terminal 2).
3. Open **`http://localhost:3050`** in your browser and sign in with your PakFlow account.

---

## Production Deployment (`studio.flowbypak.com` on Hostinger KVM 2 + Worker)

### 1. Run Studio Server on Hostinger VPS (Port `3050`)
```bash
cd /var/www/flowbypak/studio-proxy
pm2 start server.js --name pakflow-studio-server
cat storage/worker_key.txt
```

### 2. Nginx Reverse Proxy for `studio.flowbypak.com`
```nginx
server {
    server_name studio.flowbypak.com;
    client_max_body_size 150M;

    location / {
        proxy_pass http://127.0.0.1:3050;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_read_timeout 300s;
    }
}
```

### 3. Run Real Chrome Worker(s) on VPS or Windows RDP
Copy `STUDIO_WORKER_KEY` from `storage/worker_key.txt` and run with residential proxies (1 proxy per slot recommended to avoid "High demand" / "Unusual activity"):
```bash
STUDIO_URL=https://studio.flowbypak.com \
STUDIO_WORKER_KEY=pfw_your_key_here \
MAX_CONCURRENCY=3 \
PROXIES="http://user:pass@res-proxy-1:8000,http://user:pass@res-proxy-2:8000" \
HEADLESS=true \
node worker.js
```
