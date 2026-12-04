<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $conn->name }} — Remox Terminal</title>

    {{-- xterm.js --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/xterm@5.3.0/css/xterm.css">
    <script src="https://cdn.jsdelivr.net/npm/xterm@5.3.0/lib/xterm.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xterm-addon-fit@0.8.0/lib/xterm-addon-fit.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xterm-addon-web-links@0.9.0/lib/xterm-addon-web-links.js"></script>

    {{-- Socket.io (harus cocok dengan versi di remote-server) --}}
    <script src="https://cdn.jsdelivr.net/npm/socket.io-client@4.7.4/dist/socket.io.min.js"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; background: #0d1117; color: #e0e0e0; font-family: sans-serif; }

        .rmxt-shell { display: flex; flex-direction: column; height: 100vh; }

        /* ── Top bar ── */
        .rmxt-bar {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 14px; background: #161b22;
            border-bottom: 1px solid #30363d; flex-shrink: 0;
        }
        .rmxt-bar-title { font-size: 14px; font-weight: 600; color: #c9d1d9; flex: 1; }
        .rmxt-bar-meta  { font-size: 12px; color: #8b949e; }
        .rmxt-status {
            display: flex; align-items: center; gap: 6px;
            font-size: 12px; padding: 3px 10px; border-radius: 12px;
            background: rgba(255,255,255,0.05); border: 1px solid #30363d;
        }
        .rmxt-dot { width: 8px; height: 8px; border-radius: 50%; background: #555; flex-shrink: 0; }
        .rmxt-dot.connecting { background: #f0a040; animation: pulse 1s infinite; }
        .rmxt-dot.connected  { background: #3fb950; box-shadow: 0 0 6px #3fb95066; }
        .rmxt-dot.error,
        .rmxt-dot.disconnected { background: #f85149; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }

        /* ── Toolbar ── */
        .rmxt-toolbar {
            display: flex; align-items: center; gap: 8px;
            padding: 6px 14px; background: #161b22;
            border-bottom: 1px solid #30363d; flex-shrink: 0;
        }
        .rmxt-btn {
            background: rgba(255,255,255,0.06); border: 1px solid #30363d;
            color: #8b949e; border-radius: 5px; padding: 3px 10px;
            font-size: 12px; cursor: pointer; transition: background .15s, color .15s;
        }
        .rmxt-btn:hover { background: rgba(255,255,255,0.12); color: #c9d1d9; }
        .rmxt-btn.danger:hover { background: rgba(248,81,73,0.2); border-color: #f85149; color: #f85149; }
        .rmxt-btn.primary {
            background: rgba(63,185,80,0.15); border-color: #3fb950; color: #3fb950;
        }
        .rmxt-btn.primary:hover { background: rgba(63,185,80,0.28); }

        /* ── Terminal wrapper ── */
        .rmxt-terminal-wrap {
            flex: 1; display: flex; flex-direction: column; overflow: hidden; position: relative;
        }
        #rmxtTerm { width: 100%; height: 100%; padding: 4px; }

        /* ── Overlay (saat menghubungkan) ── */
        .rmxt-overlay {
            position: absolute; inset: 0;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            background: #0d1117; z-index: 10;
        }
        .rmxt-overlay.hidden { display: none; }
        .rmxt-spinner {
            width: 36px; height: 36px; border: 3px solid #30363d;
            border-top-color: #3fb950; border-radius: 50%;
            animation: spin 0.8s linear infinite; margin-bottom: 16px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .rmxt-overlay p { color: #8b949e; font-size: 14px; text-align: center; max-width: 320px; }
        .rmxt-overlay p strong { color: #c9d1d9; }
        .rmxt-overlay .rmxt-err { color: #f85149; margin-top: 8px; font-size: 13px; }
        .rmxt-overlay .rmxt-retry {
            margin-top: 16px; padding: 8px 20px; background: rgba(63,185,80,0.15);
            border: 1px solid #3fb950; color: #3fb950; border-radius: 6px;
            cursor: pointer; font-size: 13px;
        }
        .rmxt-overlay .rmxt-retry:hover { background: rgba(63,185,80,0.28); }
    </style>
</head>
<body>
<div class="rmxt-shell">

    {{-- ── Top bar ── --}}
    <div class="rmxt-bar">
        <span style="font-size:18px">🖥️</span>
        <span class="rmxt-bar-title">{{ $conn->name }}</span>
        <span class="rmxt-bar-meta">
            {{ strtoupper($conn->type) }} · {{ $conn->host }}:{{ $conn->port }}
            @if($conn->username) · {{ $conn->username }} @endif
            @if(($via ?? 'public') === 'local')
                <span class="badge bg-primary bg-opacity-15 text-primary border border-primary border-opacity-25 ms-1"
                      style="font-size:10px;font-weight:600">🏠 Lokal</span>
            @else
                <span class="badge bg-success bg-opacity-15 text-success border border-success border-opacity-25 ms-1"
                      style="font-size:10px;font-weight:600">🌐 Publik</span>
            @endif
        </span>
        <div class="rmxt-status">
            <span class="rmxt-dot connecting" id="rmxtDot"></span>
            <span id="rmxtStatusLabel">Menghubungkan…</span>
        </div>
    </div>

    {{-- ── Toolbar ── --}}
    <div class="rmxt-toolbar">
        <button class="rmxt-btn primary" onclick="rmxtConnect()" id="rmxtConnBtn">Hubungkan</button>
        <button class="rmxt-btn danger"  onclick="rmxtDisconnect()" id="rmxtDiscBtn" style="display:none">Putus</button>
        <button class="rmxt-btn" onclick="rmxtTerm?.clear()">Bersihkan</button>
        <span style="flex:1"></span>
        <a href="{{ route('remox.index') }}" class="rmxt-btn" style="text-decoration:none">← Kembali</a>
    </div>

    {{-- ── Terminal ── --}}
    <div class="rmxt-terminal-wrap">
        <div id="rmxtOverlay" class="rmxt-overlay">
            <div class="rmxt-spinner" id="rmxtSpinner"></div>
            <p id="rmxtOverlayMsg">
                Menghubungkan ke <strong>{{ $conn->host }}</strong>…
            </p>
            <div class="rmxt-err" id="rmxtOverlayErr" style="display:none"></div>
            <button class="rmxt-retry" id="rmxtRetryBtn" style="display:none" onclick="rmxtConnect()">
                🔄 Coba Lagi
            </button>
        </div>
        <div id="rmxtTerm"></div>
    </div>
</div>

<script>
(function () {
"use strict";

// ── Config dari server ──────────────────────────────────────────────────────
const CONN_UUID        = @json($conn->uuid);
const CONN_TYPE        = @json($conn->type);
const CONN_NAME        = @json($conn->name);
const ISSUE_URL        = @json(route('remox.terminal.issue'));
const REMOTE_WS_URL    = @json(rtrim(config('app.remote_server_url', 'https://starbox.weagate.com:4200'), '/'));
const CSRF_TOKEN       = document.querySelector('meta[name="csrf-token"]').content;
const VIA              = @json($via ?? 'public');              // 'public' | 'local'
const TARGET_CLIENT_ID = @json($targetClientId ?? null);      // remote_client_id StarBox lokal

// ── State ───────────────────────────────────────────────────────────────────
let rmxtTerm      = null;
let rmxtFit       = null;
let rmxtSocket    = null;
function generateUUID() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    // Fallback untuk non-secure context (HTTP)
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
        const r = Math.random() * 16 | 0;
        return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
    });
}
let rmxtSessionId = generateUUID();
let rmxtConnected = false;

// ── xterm.js init ───────────────────────────────────────────────────────────
function initTerminal() {
    if (rmxtTerm) return;
    rmxtTerm = new Terminal({
        theme: {
            background: '#0d1117', foreground: '#c9d1d9',
            cursor: '#58a6ff', selectionBackground: '#264f78',
            black: '#484f58', red: '#ff7b72', green: '#3fb950',
            yellow: '#d29922', blue: '#58a6ff', magenta: '#bc8cff',
            cyan: '#39c5cf', white: '#b1bac4',
            brightBlack: '#6e7681', brightRed: '#ffa198', brightGreen: '#56d364',
            brightYellow: '#e3b341', brightBlue: '#79c0ff', brightMagenta: '#d2a8ff',
            brightCyan: '#56d4dd', brightWhite: '#f0f6fc',
        },
        cursorBlink: true, fontFamily: '"Cascadia Code", "Fira Code", monospace', fontSize: 14,
        scrollback: 5000, allowTransparency: true,
    });
    rmxtFit = new FitAddon.FitAddon();
    rmxtTerm.loadAddon(rmxtFit);
    rmxtTerm.loadAddon(new WebLinksAddon.WebLinksAddon());
    rmxtTerm.open(document.getElementById('rmxtTerm'));
    rmxtFit.fit();

    window.addEventListener('resize', () => { rmxtFit?.fit(); sendResize(); });

    rmxtTerm.onData(data => {
        if (rmxtSocket && rmxtConnected) {
            rmxtSocket.emit('remox:web-data', { sessionId: rmxtSessionId, data });
        }
    });

    rmxtTerm.write('\x1b[1;32mStarBox Remox Web Terminal\x1b[0m\r\n');
    rmxtTerm.write(`Menghubungkan ke \x1b[1;36m${CONN_NAME}\x1b[0m...\r\n`);
}

// ── Status UI ───────────────────────────────────────────────────────────────
function setStatus(state, label) {
    const dot  = document.getElementById('rmxtDot');
    const lbl  = document.getElementById('rmxtStatusLabel');
    dot.className = 'rmxt-dot ' + state;
    lbl.textContent = label;
}

function setOverlay(show, msg = '', err = '', showRetry = false) {
    const ov  = document.getElementById('rmxtOverlay');
    const spinner = document.getElementById('rmxtSpinner');
    const msgEl   = document.getElementById('rmxtOverlayMsg');
    const errEl   = document.getElementById('rmxtOverlayErr');
    const retryEl = document.getElementById('rmxtRetryBtn');
    ov.classList.toggle('hidden', !show);
    spinner.style.display = (show && !err) ? '' : 'none';
    msgEl.innerHTML  = msg;
    errEl.textContent = err;
    errEl.style.display = err ? '' : 'none';
    retryEl.style.display = showRetry ? '' : 'none';
}

function setConnectButtons(connected) {
    document.getElementById('rmxtConnBtn').style.display = connected ? 'none' : '';
    document.getElementById('rmxtDiscBtn').style.display = connected ? '' : 'none';
}

// ── Resize ──────────────────────────────────────────────────────────────────
function sendResize() {
    if (!rmxtSocket || !rmxtConnected) return;
    rmxtSocket.emit('remox:web-resize', {
        sessionId: rmxtSessionId,
        cols: rmxtTerm?.cols ?? 80,
        rows: rmxtTerm?.rows ?? 24,
    });
}

// ── Connect flow ─────────────────────────────────────────────────────────────
async function rmxtConnect() {
    initTerminal();
    setOverlay(true, `Menghubungkan ke <strong>${CONN_NAME}</strong>…`);
    setStatus('connecting', 'Menghubungkan…');
    setConnectButtons(false);

    // Mode local wajib punya target client id; jangan fallback diam-diam ke mode public.
    if (VIA === 'local' && !TARGET_CLIENT_ID) {
        rmxtConnected = false;
        setStatus('error', 'Target lokal kosong');
        setOverlay(true, '', 'Target StarBox Lokal tidak dipilih. Kembali ke halaman Remox dan pilih machine lokal terlebih dahulu.', true);
        rmxtTerm?.write('\r\n\x1b[31m✗ Target StarBox Lokal tidak dipilih.\x1b[0m\r\n');
        return;
    }

    // 1. Minta terminal token dari Laravel (session auth)
    let token;
    try {
        const issueBody = { connection_uuid: CONN_UUID, via: VIA };
        if (VIA === 'local' && TARGET_CLIENT_ID) {
            issueBody.target_client_id = TARGET_CLIENT_ID;
        }
        const res = await fetch(ISSUE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify(issueBody),
        });
        if (!res.ok) {
            const e = await res.json().catch(() => ({}));
            throw new Error(e.error || `HTTP ${res.status}`);
        }
        const data = await res.json();
        token = data.terminal_token;
    } catch (err) {
        setStatus('error', 'Gagal');
        setOverlay(true, '', `Gagal mendapatkan token: ${err.message}`, true);
        rmxtTerm.write(`\r\n\x1b[31m✗ Gagal mendapatkan token: ${err.message}\x1b[0m\r\n`);
        return;
    }

    // 2. Hubungkan ke remote-server via Socket.io
    if (rmxtSocket) { rmxtSocket.disconnect(); rmxtSocket = null; }
    rmxtSocket = io(REMOTE_WS_URL, {
        transports: ['websocket'],
        reconnection: false,
        timeout: 10000,
    });

    rmxtSocket.on('connect', () => {
        if (VIA === 'local' && TARGET_CLIENT_ID) {
            setOverlay(true, `Menghubungkan via StarBox Lokal…`);
            rmxtSocket.emit('remox:web-connect-via-client', {
                sessionId:      rmxtSessionId,
                terminalToken:  token,
                targetClientId: TARGET_CLIENT_ID,
                cols: rmxtTerm?.cols ?? 80,
                rows: rmxtTerm?.rows ?? 24,
            });
        } else {
            setOverlay(true, `Membuka sesi <strong>${CONN_TYPE.toUpperCase()}</strong>…`);
            rmxtSocket.emit('remox:web-connect', {
                sessionId:     rmxtSessionId,
                terminalToken: token,
                cols: rmxtTerm?.cols ?? 80,
                rows: rmxtTerm?.rows ?? 24,
            });
        }
    });

    rmxtSocket.on('remox:web-status', ({ sessionId, status, message }) => {
        if (sessionId !== rmxtSessionId) return;
        if (status === 'connected') {
            rmxtConnected = true;
            setOverlay(false);
            setStatus('connected', 'Terhubung');
            setConnectButtons(true);
            rmxtTerm.write('\r\n\x1b[32m✓ Terhubung!\x1b[0m\r\n\r\n');
            sendResize();
            setTimeout(() => rmxtTerm.focus(), 100);
        } else if (status === 'connecting') {
            setOverlay(true, `Membuka koneksi ke <strong>${CONN_NAME}</strong>…`);
        } else if (status === 'disconnected') {
            rmxtConnected = false;
            setStatus('disconnected', 'Terputus');
            setConnectButtons(false);
            setOverlay(true, '', `Koneksi terputus${message ? ': ' + message : '.'}`, true);
            rmxtTerm.write(`\r\n\x1b[33m⚠ Koneksi terputus${message ? ': ' + message : '.'}\x1b[0m\r\n`);
        } else if (status === 'error') {
            rmxtConnected = false;
            setStatus('error', 'Error');
            setConnectButtons(false);
            setOverlay(true, '', `✗ ${message}`, true);
            rmxtTerm.write(`\r\n\x1b[31m✗ Error: ${message}\x1b[0m\r\n`);
        }
    });

    rmxtSocket.on('remox:web-data', ({ sessionId, data }) => {
        if (sessionId !== rmxtSessionId) return;
        rmxtTerm.write(data);
    });

    rmxtSocket.on('connect_error', (err) => {
        rmxtConnected = false;
        setStatus('error', 'Gagal konek');
        setConnectButtons(false);
        setOverlay(true, '', `Tidak dapat terhubung ke server: ${err.message}`, true);
        rmxtTerm.write(`\r\n\x1b[31m✗ Gagal konek ke server: ${err.message}\x1b[0m\r\n`);
    });

    rmxtSocket.on('disconnect', () => {
        rmxtConnected = false;
        setStatus('disconnected', 'Terputus');
        setConnectButtons(false);
        setOverlay(true, '', 'Socket terputus dari server remote.', true);
        rmxtTerm.write('\r\n\x1b[33m⚠ Socket terputus dari server.\x1b[0m\r\n');
    });
}

function rmxtDisconnect() {
    if (rmxtSocket) {
        rmxtSocket.emit('remox:web-disconnect', { sessionId: rmxtSessionId });
        rmxtSocket.disconnect();
        rmxtSocket = null;
    }
    rmxtConnected = false;
    setStatus('disconnected', 'Terputus');
    setConnectButtons(false);
    rmxtTerm?.write('\r\n\x1b[33m⚠ Koneksi diputus oleh pengguna.\x1b[0m\r\n');
}

// Expose untuk onclick
window.rmxtConnect    = rmxtConnect;
window.rmxtDisconnect = rmxtDisconnect;
window.rmxtTerm       = null; // set after init

// Auto-connect saat halaman load
document.addEventListener('DOMContentLoaded', () => { rmxtConnect(); });

})();
</script>
</body>
</html>
