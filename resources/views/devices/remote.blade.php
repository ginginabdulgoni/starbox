<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $device->hostname }} — StarDesk Remote</title>

    <script src="https://cdn.jsdelivr.net/npm/socket.io-client@4.7.4/dist/socket.io.min.js"></script>

    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        html,body{height:100%;background:#0d1117;color:#c9d1d9;font-family:system-ui,sans-serif;overflow:hidden}

        /* ── Layout ── */
        .sd-shell{display:flex;flex-direction:column;height:100vh}

        /* ── Top bar ── */
        .sd-bar{
            display:flex;align-items:center;gap:10px;
            padding:6px 14px;background:#161b22;
            border-bottom:1px solid #30363d;flex-shrink:0;min-height:42px;
        }
        .sd-bar-title{font-size:13px;font-weight:600;color:#c9d1d9;flex:1}
        .sd-bar-meta{font-size:11px;color:#8b949e}
        .sd-status{
            display:flex;align-items:center;gap:5px;
            font-size:11px;padding:2px 8px;border-radius:10px;
            background:rgba(255,255,255,.05);border:1px solid #30363d;
        }
        .sd-dot{width:7px;height:7px;border-radius:50%;background:#555;flex-shrink:0}
        .sd-dot.connecting{background:#f0a040;animation:pulse 1s infinite}
        .sd-dot.online{background:#3fb950;box-shadow:0 0 5px #3fb95066}
        .sd-dot.offline{background:#f85149}
        @keyframes pulse{0%,100%{opacity:1}50%{opacity:.4}}

        /* ── Toolbar ── */
        .sd-toolbar{
            display:flex;align-items:center;gap:6px;
            padding:5px 14px;background:#161b22;
            border-bottom:1px solid #30363d;flex-shrink:0;
        }
        .sd-btn{
            background:rgba(255,255,255,.06);border:1px solid #30363d;
            color:#8b949e;border-radius:4px;padding:3px 9px;
            font-size:11px;cursor:pointer;transition:background .15s,color .15s;
            display:inline-flex;align-items:center;gap:4px;
        }
        .sd-btn:hover{background:rgba(255,255,255,.12);color:#c9d1d9}
        .sd-btn.active{background:rgba(63,185,80,.15);border-color:#3fb950;color:#3fb950}
        .sd-btn.danger:hover{background:rgba(248,81,73,.2);border-color:#f85149;color:#f85149}
        .sd-sep{width:1px;height:18px;background:#30363d;flex-shrink:0}
        .sd-label{font-size:11px;color:#8b949e}
        .sd-zoom-label{
            min-width:44px;text-align:center;font-size:11px;color:#8b949e;
            padding:0 4px;
        }

        /* ── Body ── */
        .sd-body{flex:1;display:flex;overflow:hidden}

        /* ── Sidebar ── */
        .sd-sidebar{
            width:220px;flex-shrink:0;
            background:#0d1117;border-right:1px solid #30363d;
            display:flex;flex-direction:column;overflow:hidden;
        }
        .sd-sidebar-hdr{
            padding:8px 10px;font-size:11px;font-weight:600;
            color:#8b949e;text-transform:uppercase;letter-spacing:.6px;
            border-bottom:1px solid #30363d;flex-shrink:0;
        }
        .sd-device-list{flex:1;overflow-y:auto;padding:4px 0}
        .sd-device-item{
            padding:7px 10px;font-size:12px;cursor:pointer;
            border-left:2px solid transparent;transition:background .12s;
        }
        .sd-device-item:hover{background:rgba(255,255,255,.05)}
        .sd-device-item.selected{background:rgba(63,185,80,.08);border-left-color:#3fb950}
        .sd-device-name{font-weight:500;color:#c9d1d9;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .sd-device-meta{font-size:10px;color:#8b949e;margin-top:1px}
        .sd-device-badge{
            display:inline-block;font-size:9px;padding:1px 5px;border-radius:3px;
            background:rgba(63,185,80,.15);color:#3fb950;margin-top:2px;
        }
        .sd-device-badge.stopped{background:rgba(248,81,73,.12);color:#f85149}
        .sd-device-actions{display:flex;gap:4px;margin-top:6px;flex-wrap:wrap}
        .sd-empty{padding:20px 10px;font-size:12px;color:#8b949e;text-align:center}

        /* ── Main viewer ── */
        .sd-viewer{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;position:relative;overflow:hidden;background:#0a0d12}

        /* Overlay saat loading/offline */
        .sd-overlay{
            position:absolute;inset:0;display:flex;flex-direction:column;
            align-items:center;justify-content:center;
            background:rgba(13,17,23,.92);z-index:20;
        }
        .sd-overlay.hidden{display:none}
        .sd-spinner{
            width:36px;height:36px;border:3px solid #30363d;
            border-top-color:#3fb950;border-radius:50%;
            animation:spin .8s linear infinite;margin-bottom:14px;
        }
        @keyframes spin{to{transform:rotate(360deg)}}
        .sd-overlay p{color:#8b949e;font-size:13px;text-align:center;max-width:300px}
        .sd-overlay p strong{color:#c9d1d9}
        .sd-overlay .sd-err{color:#f85149;margin-top:8px;font-size:12px}
        .sd-overlay .sd-retry{
            margin-top:14px;padding:7px 18px;background:rgba(63,185,80,.15);
            border:1px solid #3fb950;color:#3fb950;border-radius:5px;
            cursor:pointer;font-size:12px;
        }
        .sd-overlay .sd-retry:hover{background:rgba(63,185,80,.28)}

        /* Canvas */
        #sdCanvas{
            max-width:100%;max-height:100%;
            object-fit:contain;cursor:crosshair;
            display:block;
        }
        #sdCanvas.grabbing{cursor:grabbing}

        /* Screenshot info */
        .sd-frame-info{
            position:absolute;bottom:8px;right:10px;
            font-size:10px;color:#8b949e;
            background:rgba(0,0,0,.5);padding:2px 6px;border-radius:3px;
            pointer-events:none;
        }

        /* ── Tab bar (tab yang dipilih device) ── */
        .sd-tabbar{
            width:220px;flex-shrink:0;
            background:#0d1117;border-right:1px solid #30363d;border-top:1px solid #30363d;
            overflow-y:auto;max-height:180px;
        }
        .sd-tab-item{
            padding:6px 10px;font-size:11px;cursor:pointer;
            border-left:2px solid transparent;transition:background .12s;
        }
        .sd-tab-item:hover{background:rgba(255,255,255,.05)}
        .sd-tab-item.active-tab{background:rgba(56,139,253,.08);border-left-color:#58a6ff}
        .sd-tab-title{color:#c9d1d9;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:500}
        .sd-tab-url{font-size:10px;color:#8b949e;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}

        /* ── URL bar ── */
        .sd-urlbar{
            display:flex;align-items:center;gap:6px;
            padding:4px 10px;background:#161b22;border-bottom:1px solid #30363d;
        }
        .sd-url-input{
            flex:1;background:#0d1117;border:1px solid #30363d;border-radius:4px;
            color:#c9d1d9;padding:3px 8px;font-size:12px;outline:none;
        }
        .sd-url-input:focus{border-color:#58a6ff}
        .sd-url-go{background:rgba(88,166,255,.15);border:1px solid #58a6ff;color:#58a6ff;border-radius:4px;padding:3px 10px;font-size:11px;cursor:pointer}
        .sd-url-go:hover{background:rgba(88,166,255,.28)}

        ::-webkit-scrollbar{width:4px}
        ::-webkit-scrollbar-track{background:transparent}
        ::-webkit-scrollbar-thumb{background:#30363d;border-radius:2px}
    </style>
</head>
<body>
<div class="sd-shell">

    {{-- ── Top bar ── --}}
    <div class="sd-bar">
        <span style="font-size:16px">🖥️</span>
        <span class="sd-bar-title" id="sdBarTitle">{{ $device->hostname ?? $device->machine_id }}</span>
        <span class="sd-bar-meta" id="sdBarMeta">
            {{ $device->platform ?? '' }} · {{ $device->machine_id }}
        </span>
        <div class="sd-status">
            <span class="sd-dot connecting" id="sdDot"></span>
            <span id="sdStatusLabel">Menghubungkan…</span>
        </div>
    </div>

    {{-- ── Toolbar ── --}}
    <div class="sd-toolbar">
        <button class="sd-btn" id="sdRefreshDevBtn" onclick="sdLoadDevices()">🔄 Muat Device</button>
        <div class="sd-sep"></div>
        <button class="sd-btn" id="sdSnapshotBtn" onclick="sdTakeSnapshot()" disabled>📸 Snapshot</button>
        <button class="sd-btn active" id="sdAutoBtn" onclick="sdToggleAuto()">▶ Auto</button>
        <div class="sd-sep"></div>
        <span class="sd-label">Interval:</span>
        <select id="sdIntervalSel" onchange="sdSetInterval()" style="background:#161b22;border:1px solid #30363d;color:#8b949e;border-radius:4px;font-size:11px;padding:2px 4px">
            <option value="1000">1s</option>
            <option value="2000" selected>2s</option>
            <option value="5000">5s</option>
            <option value="10000">10s</option>
        </select>
        <div class="sd-sep"></div>
        <button class="sd-btn" onclick="sdZoomOut()" title="Zoom Out">－</button>
        <span class="sd-zoom-label" id="sdZoomLabel">100%</span>
        <button class="sd-btn" onclick="sdZoomIn()" title="Zoom In">＋</button>
        <button class="sd-btn" onclick="sdZoomReset()" title="Reset Zoom">Fit</button>
        <div class="sd-sep"></div>
        <span style="flex:1"></span>
        <a href="{{ route('devices.show', $device) }}" class="sd-btn" style="text-decoration:none">← Kembali</a>
    </div>

    {{-- ── Body ── --}}
    <div class="sd-body">

        {{-- ── Sidebar ── --}}
        <div style="display:flex;flex-direction:column;width:220px;flex-shrink:0;border-right:1px solid #30363d">
            <div class="sd-sidebar-hdr">Web Devices</div>
            <div class="sd-device-list" id="sdDeviceList">
                <div class="sd-empty">Belum ada data.<br>Klik "Muat Device"</div>
            </div>

            <div style="border-top:1px solid #30363d">
                <div class="sd-sidebar-hdr">Tab Aktif</div>
                <div class="sd-device-list" id="sdTabList" style="max-height:160px">
                    <div class="sd-empty">Pilih device terlebih dahulu</div>
                </div>
            </div>
        </div>

        {{-- ── Viewer ── --}}
        <div class="sd-viewer" id="sdViewer">
            <div class="sd-overlay" id="sdOverlay">
                <div class="sd-spinner" id="sdSpinner"></div>
                <p id="sdOverlayMsg">Menghubungkan ke <strong>{{ $device->hostname ?? $device->machine_id }}</strong>…</p>
                <div class="sd-err" id="sdOverlayErr" style="display:none"></div>
                <button class="sd-retry" id="sdRetryBtn" style="display:none" onclick="sdConnect()">🔄 Coba Lagi</button>
            </div>

            {{-- URL bar (muncul saat device dipilih) --}}
            <div class="sd-urlbar" id="sdUrlBar" style="position:absolute;top:0;left:0;right:0;display:none">
                <button class="sd-btn" onclick="sdNavigate('back')" title="Back">‹</button>
                <button class="sd-btn" onclick="sdNavigate('forward')" title="Forward">›</button>
                <button class="sd-btn" onclick="sdReload()" title="Reload">↻</button>
                <input id="sdUrlInput" class="sd-url-input" type="text" placeholder="Masukkan URL..." onkeydown="if(event.key==='Enter')sdGoUrl()">
                <button class="sd-url-go" onclick="sdGoUrl()">Go</button>
            </div>

            <canvas id="sdCanvas" style="display:none"></canvas>
            <div class="sd-frame-info" id="sdFrameInfo" style="display:none"></div>
        </div>
    </div>
</div>

<script>
(function () {
"use strict";

// ── Config dari Blade ────────────────────────────────────────────────────────
const MACHINE_ID     = @json($device->machine_id);
const HOSTNAME       = @json($device->hostname ?? $device->machine_id);
const ISSUE_URL      = @json(route('stardesk.issue-token'));
const REMOTE_WS_URL  = @json(rtrim(config('app.remote_server_url', 'https://starbox.weagate.com:4200'), '/'));
const CSRF_TOKEN     = document.querySelector('meta[name="csrf-token"]').content;

// ── State ────────────────────────────────────────────────────────────────────
let sdSocket         = null;
let sdConnected      = false;
let sdWebToken       = null;
let sdSelectedDev    = null;   // uid device yang sedang di-preview
let sdSelectedTab    = null;   // tab id yang dipilih
let sdAutoSnap       = true;
let sdSnapTimer      = null;
let sdSnapInterval   = 2000;
let sdAllDevices     = [];
let sdSnapping       = false;  // guard: hindari parallel capture
let sdLastInteract   = 0;      // timestamp interaksi terakhir (click/scroll)
let sdBurstTimer     = null;   // timer burst setelah interaksi
const SD_BURST_DELAY = 200;    // ms antar snapshot burst setelah interaksi
const SD_BURST_COUNT = 4;      // maks frame burst setelah 1 interaksi
let sdBurstLeft      = 0;
let sdActionTimer    = null;
let sdZoom           = 1;
const SD_ZOOM_MIN    = 0.5;
const SD_ZOOM_MAX    = 2.5;
const SD_ZOOM_STEP   = 0.1;

const canvas  = document.getElementById('sdCanvas');
const ctx     = canvas.getContext('2d');

// ── UI helpers ───────────────────────────────────────────────────────────────
function setStatus(state, label) {
    document.getElementById('sdDot').className = 'sd-dot ' + state;
    document.getElementById('sdStatusLabel').textContent = label;
}

function setOverlay(show, msg, err, showRetry) {
    const ov      = document.getElementById('sdOverlay');
    const spinner = document.getElementById('sdSpinner');
    const msgEl   = document.getElementById('sdOverlayMsg');
    const errEl   = document.getElementById('sdOverlayErr');
    const retryEl = document.getElementById('sdRetryBtn');
    ov.classList.toggle('hidden', !show);
    spinner.style.display = (show && !err) ? '' : 'none';
    if (msg) msgEl.innerHTML = msg;
    errEl.textContent = err || '';
    errEl.style.display = err ? '' : 'none';
    retryEl.style.display = showRetry ? '' : 'none';
}

function setBtnEnabled(id, enabled) {
    const el = document.getElementById(id);
    if (enabled) el.removeAttribute('disabled');
    else el.setAttribute('disabled', '');
}

function clearViewer() {
    clearAutoSnap();
    sdSnapping = false;
    sdBurstLeft = 0;
    clearTimeout(sdBurstTimer);

    canvas.style.display = 'none';
    try { ctx.clearRect(0, 0, canvas.width || 0, canvas.height || 0); } catch {}

    const info = document.getElementById('sdFrameInfo');
    info.style.display = 'none';
    info.textContent = '';
    document.getElementById('sdUrlInput').value = '';
}

function syncCanvasOffset() {
    const urlBar = document.getElementById('sdUrlBar');
    const shown = urlBar && urlBar.style.display !== 'none';
    canvas.style.marginTop = shown ? '42px' : '0';
}

function applyCanvasZoom() {
    canvas.style.transformOrigin = 'top center';
    canvas.style.transform = `scale(${sdZoom})`;
    const label = document.getElementById('sdZoomLabel');
    if (label) label.textContent = `${Math.round(sdZoom * 100)}%`;
}

// ── Connect flow ─────────────────────────────────────────────────────────────
async function sdConnect() {
    setOverlay(true, `Menghubungkan ke <strong>${HOSTNAME}</strong>…`);
    setStatus('connecting', 'Menghubungkan…');

    // 1. Minta web token dari Laravel
    try {
        const res = await fetch(ISSUE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ machine_id: MACHINE_ID }),
        });
        if (!res.ok) {
            const e = await res.json().catch(() => ({}));
            throw new Error(e.error || `HTTP ${res.status}`);
        }
        const tokenData = await res.json();
        sdWebToken = tokenData.web_token;
        // Gunakan remote_client_id (format Electron) sebagai to_client_id
        if (tokenData.remote_client_id) {
            window._sdTargetClientId = tokenData.remote_client_id;
        }
    } catch (err) {
        setStatus('offline', 'Gagal');
        setOverlay(true, '', `Gagal mendapatkan token: ${err.message}`, true);
        return;
    }

    // 2. Connect ke remote-server
    if (sdSocket) { sdSocket.disconnect(); sdSocket = null; }

    sdSocket = io(REMOTE_WS_URL, {
        auth:         { web_token: sdWebToken },
        transports:   ['websocket'],
        reconnection: false,
        timeout:      10000,
    });

    sdSocket.on('connect', () => {
        sdConnected = true;
        setStatus('online', 'Terhubung');
        setOverlay(true, 'Memeriksa status desktop…');
        setBtnEnabled('sdSnapshotBtn', true);
        setBtnEnabled('sdRefreshDevBtn', true);
        sdLoadDevices();
    });

    sdSocket.on('connect_error', (err) => {
        setStatus('offline', 'Gagal konek');
        setOverlay(true, '', `Tidak dapat terhubung ke server: ${err.message}`, true);
    });

    sdSocket.on('disconnect', () => {
        sdConnected = false;
        setStatus('offline', 'Terputus');
        clearViewer();
        setBtnEnabled('sdSnapshotBtn', false);
    });

    // Hasil command (list_devices, get_tabs, capture_tab, dll)
    sdSocket.on('command:result', ({ command_id, status, result, error }) => {
        if (status !== 'success') {
            if (
                command_id?.startsWith('list_') ||
                command_id?.startsWith('start_device:') ||
                command_id?.startsWith('stop_device:') ||
                command_id?.startsWith('restart_device:')
            ) {
                setOverlay(true, '', error || 'Desktop offline atau tidak merespons.', true);
            }
            return;
        }

        if (command_id?.startsWith('list_devices:')) {
            handleDeviceList(result);
        } else if (command_id?.startsWith('get_tabs:')) {
            handleTabList(result);
        } else if (command_id?.startsWith('capture:')) {
            handleFrame(result);
        } else if (
            command_id?.startsWith('start_device:') ||
            command_id?.startsWith('stop_device:') ||
            command_id?.startsWith('restart_device:') ||
            command_id?.startsWith('open_tab:') ||
            command_id?.startsWith('close_tab:')
        ) {
            setOverlay(true, 'Menyegarkan status device…');
            if (sdActionTimer) clearTimeout(sdActionTimer);
            sdActionTimer = setTimeout(() => sdLoadDevices(), 650);
        }
    });

    sdSocket.on('command:error', ({ command_id, error, message }) => {
        clearAutoSnap();
        const errorMap = {
            'TARGET_OFFLINE': `Desktop <strong>${HOSTNAME}</strong> sedang offline atau belum terhubung ke server.`,
            'FORBIDDEN':      `Akses ditolak: device ini tidak terdaftar di akun Anda di remote-server.<br><small style="color:#8b949e">Pastikan StarBox desktop sudah login dan terhubung ke server yang sama.</small>`,
            'SERVER_ERROR':   'Terjadi kesalahan di server.',
            'UNKNOWN_COMMAND':'Command tidak dikenal oleh server.',
            'FEATURE_DISABLED':'Fitur ini tidak diaktifkan di server.',
        };
        const friendlyMsg = errorMap[error] || `Error: ${error}`;
        setOverlay(true, friendlyMsg, message || '', true);
        console.warn('[StarDesk] command:error', error, message);
    });

    // StarDesk continuous stream frames
    sdSocket.on('stardesk:frame', ({ frame_data, width, height, timestamp }) => {
        if (frame_data) renderFrame(frame_data, width, height, timestamp, true);
    });
}

// ── Command helpers ───────────────────────────────────────────────────────────
function sdCmd(command, payload, commandIdPrefix) {
    if (!sdSocket || !sdConnected) return;
    const cid      = (commandIdPrefix || command) + ':' + Date.now();
    // Pakai remote_client_id (format Electron: sb-hostname-mid) bukan raw machine_id
    const targetId = window._sdTargetClientId || MACHINE_ID;
    sdSocket.emit('command:request', {
        command_id:   cid,
        to_client_id: targetId,
        command,
        payload:      payload || {},
    });
    return cid;
}

// ── Device list ───────────────────────────────────────────────────────────────
function sdLoadDevices() {
    if (!sdConnected) return;
    setOverlay(true, 'Memuat daftar device…');
    sdCmd('list_devices', {}, 'list_devices');
}

function handleDeviceList(result) {
    sdAllDevices = result?.devices || result || [];
    const list = document.getElementById('sdDeviceList');

    if (!sdAllDevices.length) {
        list.innerHTML = '<div class="sd-empty">Tidak ada device aktif</div>';
        sdSelectedDev = null;
        sdSelectedTab = null;
        document.getElementById('sdTabList').innerHTML = '<div class="sd-empty">Tidak ada device aktif</div>';
        document.getElementById('sdUrlBar').style.display = 'none';
        syncCanvasOffset();
        clearViewer();
        setOverlay(false);
        return;
    }

    list.innerHTML = sdAllDevices.map(d => {
        const uid = String(d.uid || '');
        const encUid = encodeURIComponent(uid);
        const running = !!d.running;
        return `
        <div class="sd-device-item${running ? '' : ' sd-dim'}" onclick="sdSelectDeviceByEnc('${encUid}')" id="sddev-${uid}"
             style="${running ? '' : 'opacity:.78'}">
            <div class="sd-device-name">${esc(d.name || d.uid)}</div>
            <div class="sd-device-meta">${esc(d.service || '')}</div>
            <span class="sd-device-badge ${running ? '' : 'stopped'}">${running ? 'Aktif' : 'Mati'}</span>
            <div class="sd-device-actions" onclick="event.stopPropagation()">
                ${running
                    ? `<button class="sd-btn" onclick="sdSelectDeviceByEnc('${encUid}')">Pilih</button>
                       <button class="sd-btn" onclick="sdSelectAndSnapByEnc('${encUid}')">📸</button>
                       <button class="sd-btn danger" onclick="sdQuickActionByEnc('restart_device','${encUid}')">Restart</button>
                       <button class="sd-btn danger" onclick="sdQuickActionByEnc('stop_device','${encUid}')">Stop</button>`
                    : `<button class="sd-btn active" onclick="sdQuickActionByEnc('start_device','${encUid}')">▶ Start</button>`
                }
            </div>
        </div>
    `;
    }).join('');

    setOverlay(false);

    // Auto-select first running device
    const first = sdAllDevices.find(d => d.running) || null;
    if (!first) {
        sdSelectedDev = null;
        sdSelectedTab = null;
        document.getElementById('sdTabList').innerHTML = '<div class="sd-empty">Semua device mati. Klik Start untuk menyalakan.</div>';
        document.getElementById('sdUrlBar').style.display = 'none';
        syncCanvasOffset();
        clearViewer();
        return;
    }

    const stillSelectedRunning = sdSelectedDev && sdAllDevices.some((d) => d.uid === sdSelectedDev && d.running);
    if (stillSelectedRunning) sdSelectDevice(sdSelectedDev);
    else sdSelectDevice(first.uid);
}

// ── Tab / device selection ────────────────────────────────────────────────────
function sdSelectDevice(uid) {
    const dev = sdAllDevices.find(d => d.uid === uid);
    if (!dev) return;

    if (!dev.running) {
        sdSelectedDev = null;
        sdSelectedTab = null;
        document.querySelectorAll('.sd-device-item').forEach(el => el.classList.remove('selected'));
        document.getElementById('sddev-' + uid)?.classList.add('selected');
        document.getElementById('sdTabList').innerHTML = '<div class="sd-empty">Device ini masih mati. Klik tombol Start.</div>';
        document.getElementById('sdUrlBar').style.display = 'none';
        syncCanvasOffset();
        clearViewer();
        return;
    }

    sdSelectedDev = uid;

    // Highlight
    document.querySelectorAll('.sd-device-item').forEach(el => el.classList.remove('selected'));
    document.getElementById('sddev-' + uid)?.classList.add('selected');

    // Load tab info (url saat ini) dari semua running device
    sdCmd('get_tabs', {}, 'get_tabs');
    document.getElementById('sdTabList').innerHTML = '<div class="sd-empty">Memuat…</div>';

    // Show URL bar & start snapshot
    document.getElementById('sdUrlBar').style.display = 'flex';
    syncCanvasOffset();
    startAutoSnap();
    sdTakeSnapshot();
}

function handleTabList(result) {
    const tabs = result?.tabs || result || [];
    const list = document.getElementById('sdTabList');

    if (!tabs.length) {
        list.innerHTML = '<div class="sd-empty">Tidak ada device aktif</div>';
        return;
    }

    list.innerHTML = tabs.map((t) => `
        <div class="sd-tab-item${t.uid === sdSelectedDev ? ' active-tab' : ''}"
             onclick="sdSelectDevice('${t.uid}')" id="sdtab-${t.uid}">
            <div class="sd-tab-title">${esc(t.title || t.url || t.uid)}</div>
            <div class="sd-tab-url">${esc(t.url || '')}</div>
        </div>
    `).join('');

    // Update URL bar jika device aktif ada di list
    const active = tabs.find(t => t.uid === sdSelectedDev);
    if (active?.url) {
        document.getElementById('sdUrlInput').value = active.url;
    }
}

// ── Screenshot / frame ────────────────────────────────────────────────────────
function sdTakeSnapshot() {
    if (!sdConnected || !sdSelectedDev) return;
    if (sdSnapping) return;  // jangan tumpuk request
    sdSnapping = true;
    // capture_tab hanya butuh uid; max_width/height untuk hemat bandwidth
    sdCmd('capture_tab', {
        uid:       sdSelectedDev,
        quality:   60,
        max_width: 1280,
    }, 'capture');
}

// Jadwalkan snapshot secepatnya tanpa bentrok dengan yang sedang berjalan
function sdSnapSoon(delayMs) {
    clearTimeout(sdBurstTimer);
    sdBurstTimer = setTimeout(() => {
        if (!sdSnapping) sdTakeSnapshot();
        else sdBurstTimer = setTimeout(() => sdTakeSnapshot(), SD_BURST_DELAY);
    }, delayMs ?? SD_BURST_DELAY);
}

// Dipanggil setelah interaksi user (click / scroll) — mulai burst cepat
function sdOnInteract() {
    sdLastInteract = Date.now();
    sdBurstLeft    = SD_BURST_COUNT;
    sdSnapSoon(SD_BURST_DELAY);
}

function handleFrame(result) {
    sdSnapping = false;  // selesai — boleh capture lagi

    // Hindari frame lama menimpa tampilan saat user sudah pindah device.
    if (result?.uid && sdSelectedDev && result.uid !== sdSelectedDev) {
        return;
    }

    // Electron returns image_base64 (Buffer.toBase64())
    const src = result?.image_base64 || result?.screenshot || result?.dataUrl || result?.image;
    if (!src) return;
    // Update URL bar jika ada
    if (result.url) document.getElementById('sdUrlInput').value = result.url;
    renderFrame(src, result.width, result.height, null, false);

    // Jika masih dalam mode burst pasca-interaksi, minta frame berikutnya
    if (sdBurstLeft > 0) {
        sdBurstLeft--;
        sdSnapSoon(SD_BURST_DELAY);
    }
}

function renderFrame(src, w, h, ts, isStream) {
    const img = new Image();
    img.onload = () => {
        canvas.width  = w || img.naturalWidth;
        canvas.height = h || img.naturalHeight;
        ctx.drawImage(img, 0, 0);
        canvas.style.display = 'block';
        applyCanvasZoom();

        const info = document.getElementById('sdFrameInfo');
        info.style.display = '';
        info.textContent = `${canvas.width}×${canvas.height}${isStream ? ' · stream' : ' · snapshot'} · ${new Date().toLocaleTimeString()}`;
    };
    img.src = src.startsWith('data:') ? src : 'data:image/jpeg;base64,' + src;
}

// ── Auto snapshot ─────────────────────────────────────────────────────────────
function startAutoSnap() {
    clearAutoSnap();
    if (sdAutoSnap && sdSelectedDev) {
        sdSnapTimer = setInterval(() => {
            if (sdConnected && sdSelectedDev && !sdSnapping) sdTakeSnapshot();
        }, sdSnapInterval);
    }
}

function clearAutoSnap() {
    if (sdSnapTimer) { clearInterval(sdSnapTimer); sdSnapTimer = null; }
}

window.sdToggleAuto = function () {
    sdAutoSnap = !sdAutoSnap;
    const btn = document.getElementById('sdAutoBtn');
    if (sdAutoSnap) {
        btn.textContent = '⏸ Auto';
        btn.classList.add('active');
        startAutoSnap();
    } else {
        btn.textContent = '▶ Auto';
        btn.classList.remove('active');
        clearAutoSnap();
    }
};

window.sdSetInterval = function () {
    sdSnapInterval = parseInt(document.getElementById('sdIntervalSel').value, 10);
    if (sdAutoSnap) startAutoSnap();
};

// ── Navigation ────────────────────────────────────────────────────────────────
window.sdGoUrl = function () {
    let url = document.getElementById('sdUrlInput').value.trim();
    if (!url || !sdSelectedDev) return;
    if (!/^https?:\/\//i.test(url)) url = 'https://' + url;
    sdCmd('navigate_url', { uid: sdSelectedDev, url }, 'nav');
    sdOnInteract();
};

window.sdNavigate = function (dir) {
    if (!sdSelectedDev) return;
    sdCmd('key_tab', {
        uid:  sdSelectedDev,
        key:  dir === 'back' ? 'ArrowLeft' : 'ArrowRight',
        modifiers: ['alt'],
    }, 'key');
    sdOnInteract();
};

window.sdReload = function () {
    if (!sdSelectedDev) return;
    sdCmd('reload_tab', { uid: sdSelectedDev }, 'reload');
    sdLastInteract = Date.now();
    sdBurstLeft    = SD_BURST_COUNT + 2;  // reload perlu lebih banyak frame
    sdSnapSoon(400);  // halaman perlu waktu load
};

window.sdZoomIn = function () {
    sdZoom = Math.min(SD_ZOOM_MAX, +(sdZoom + SD_ZOOM_STEP).toFixed(2));
    applyCanvasZoom();
};

window.sdZoomOut = function () {
    sdZoom = Math.max(SD_ZOOM_MIN, +(sdZoom - SD_ZOOM_STEP).toFixed(2));
    applyCanvasZoom();
};

window.sdZoomReset = function () {
    sdZoom = 1;
    applyCanvasZoom();
};

window.sdQuickAction = function (command, uid) {
    if (!sdConnected) return;
    if (!uid) return;
    setOverlay(true, `Menjalankan <strong>${esc(command)}</strong>…`);
    sdCmd(command, { uid }, command);
};

window.sdQuickActionByEnc = function (command, encUid) {
    window.sdQuickAction(command, decodeURIComponent(encUid || ''));
};

window.sdSelectDeviceByEnc = function (encUid) {
    window.sdSelectDevice(decodeURIComponent(encUid || ''));
};

window.sdSelectAndSnapByEnc = function (encUid) {
    const uid = decodeURIComponent(encUid || '');
    window.sdSelectDevice(uid);
    window.sdTakeSnapshot();
};

// ── Canvas mouse input ────────────────────────────────────────────────────────
canvas.addEventListener('click', (e) => {
    if (!sdConnected || !sdSelectedDev) return;
    const r = canvas.getBoundingClientRect();
    // Kirim koordinat dalam ruang canvas asli; Electron akan scale ke window size via frame_width/height
    const x = Math.round((e.clientX - r.left) / r.width  * canvas.width);
    const y = Math.round((e.clientY - r.top)  / r.height * canvas.height);
    sdCmd('tap_tab', {
        uid:          sdSelectedDev,
        x, y,
        frame_width:  canvas.width,
        frame_height: canvas.height,
    }, 'tap');
    sdOnInteract();  // burst snapshot setelah klik
});

// Buat canvas bisa menerima fokus keyboard
canvas.setAttribute('tabindex', '0');
canvas.style.outline = 'none';

// Klik canvas → fokus agar keyboard events masuk
canvas.addEventListener('mousedown', () => canvas.focus());

// ── Keyboard input ────────────────────────────────────────────────────────────
canvas.addEventListener('keydown', (e) => {
    if (!sdConnected || !sdSelectedDev) return;
    // Jangan intercept browser shortcuts (Ctrl+R, Ctrl+T, dll) kecuali yang umum di web app
    if ((e.ctrlKey || e.metaKey) && ['r','t','w','n','Tab'].includes(e.key)) return;

    e.preventDefault();
    e.stopPropagation();

    const modifiers = [];
    if (e.ctrlKey)  modifiers.push('control');  // Electron expects "control" not "ctrl"
    if (e.altKey)   modifiers.push('alt');
    if (e.shiftKey) modifiers.push('shift');
    if (e.metaKey)  modifiers.push('meta');

    if (e.key.length === 1 && modifiers.length === 0) {
        // Karakter biasa tanpa modifier — gunakan insertText via key_tab (paling stabil)
        sdCmd('key_tab', {
            uid:  sdSelectedDev,
            key:  e.key,
            text: e.key,  // key_tab akan pakai insertText() ketika text ada dan key pendek
        }, 'key');
    } else if (e.key !== 'Unidentified') {
        // Tombol spesial atau shortcut modifier
        sdCmd('key_tab', {
            uid:       sdSelectedDev,
            key:       e.key,
            modifiers: modifiers.length ? modifiers : undefined,
        }, 'key');
    }
    sdOnInteract();
});

canvas.addEventListener('wheel', (e) => {
    if (!sdConnected || !sdSelectedDev) return;
    e.preventDefault();
    const targetId = window._sdTargetClientId || MACHINE_ID;
    sdSocket.emit('command:request', {
        command_id:      'scroll:' + Date.now(),
        to_client_id:    targetId,
        command:         'scroll_tab',
        payload:         { uid: sdSelectedDev, delta_x: Math.round(e.deltaX), delta_y: Math.round(e.deltaY) },
        fire_and_forget: true,
    });
    sdOnInteract();  // burst snapshot setelah scroll
}, { passive: false });

// ── Utils ─────────────────────────────────────────────────────────────────────
function esc(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Expose globals for inline handlers
window.sdConnect      = sdConnect;
window.sdLoadDevices  = sdLoadDevices;
window.sdTakeSnapshot = sdTakeSnapshot;
window.sdSelectDevice = sdSelectDevice;

// Auto connect
document.addEventListener('DOMContentLoaded', () => {
    applyCanvasZoom();
    syncCanvasOffset();
    sdConnect();
});

})();
</script>
</body>
</html>
