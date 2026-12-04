@extends('layouts.app')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h4 mb-0 fw-bold">🌐 MikroTik Manager</h1>
        <p class="text-muted small mb-0">Kelola dan remote MikroTik dari StarBox Anda</p>
    </div>
    <button class="btn btn-outline-secondary btn-sm" onclick="mtkRefresh()">
        🔄 Refresh Status
    </button>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- Tidak ada device --}}
@if($devices->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <div style="font-size:48px">🌐</div>
            <h5 class="mt-3 mb-1">Belum ada MikroTik tersinkron</h5>
            <p class="text-muted small mb-0">
                Buka StarBox Desktop → halaman MikroTik → klik <strong>Sync ke Server</strong>
                untuk mengirim daftar device ke dashboard ini.
            </p>
        </div>
    </div>
@else

{{-- Grid device --}}
<div class="row g-3" id="mtk-grid">
    @foreach($devices as $device)
        @php $online = in_array($device->client_id, $onlineClientIds); @endphp
        <div class="col-12 col-md-6 col-xl-4" id="mtk-card-{{ $device->id }}">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body pb-2">
                    <div class="d-flex align-items-start gap-3 mb-2">
                        <div style="width:42px;height:42px;border-radius:12px;background:#fff8e7;display:grid;place-items:center;flex-shrink:0;font-size:22px">
                            🌐
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h6 class="mb-0 fw-bold text-truncate">{{ $device->name ?? $device->host }}</h6>
                                <span class="badge {{ $online ? 'bg-success' : 'bg-secondary' }} bg-opacity-15 text-{{ $online ? 'success' : 'secondary' }} border border-{{ $online ? 'success' : 'secondary' }} border-opacity-25 small" style="font-size:10px">
                                    {{ $online ? '● Online' : '○ Offline' }}
                                </span>
                            </div>
                            <small class="text-muted">{{ $device->host }}</small>
                        </div>
                    </div>

                    <div class="small text-muted mb-1">
                        <span class="me-3">🖥️ {{ $device->hostname ?? 'Unknown' }}</span>
                        <span>{{ $device->platform ?? '' }}</span>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <span class="badge bg-light text-dark border">SSH :{{ $device->ssh_port }}</span>
                        <span class="badge bg-light text-dark border">Web :{{ $device->web_port }}</span>
                        <span class="badge bg-light text-dark border">Winbox :{{ $device->winbox_port }}</span>
                    </div>
                    @if($device->note)
                        <p class="small text-muted mb-2">📝 {{ $device->note }}</p>
                    @endif
                    <div class="text-muted" style="font-size:11px">
                        Sync: {{ $device->last_synced_at?->diffForHumans() ?? '-' }}
                        · Agent: <code class="small">{{ Str::limit($device->client_id, 20) }}</code>
                    </div>
                </div>

                <div class="card-footer bg-transparent border-0 pt-0 pb-3">
                    <div class="d-flex flex-wrap gap-2">
                        {{-- SSH Terminal --}}
                        <button
                            class="btn btn-sm btn-primary"
                            onclick="mtkOpenSSH({{ $device->id }}, {{ $online ? 'true' : 'false' }})"
                            {{ $online ? '' : 'disabled' }}
                            title="{{ $online ? 'Buka SSH Terminal' : 'Agent offline' }}"
                        >
                            🖥️ SSH
                        </button>

                        {{-- Web UI --}}
                        <button
                            class="btn btn-sm btn-outline-success"
                            onclick="mtkOpenWebUI({{ $device->id }}, {{ $online ? 'true' : 'false' }})"
                            {{ $online ? '' : 'disabled' }}
                            title="{{ $online ? 'Buka Web UI MikroTik' : 'Agent offline' }}"
                        >
                            🌐 Web UI
                        </button>

                        {{-- Winbox info --}}
                        <button
                            class="btn btn-sm btn-outline-secondary"
                            onclick="mtkShowWinboxInfo('{{ $device->host }}', {{ $device->winbox_port }})"
                            title="Info Winbox Relay"
                        >
                            🔧 Winbox
                        </button>

                        {{-- Hapus --}}
                        <button
                            class="btn btn-sm btn-outline-danger ms-auto"
                            onclick="mtkDelete({{ $device->id }}, '{{ addslashes($device->name ?? $device->host) }}')"
                        >
                            🗑️
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endif

{{-- ── SSH Terminal Modal ─────────────────────────────────────────── --}}
<div class="modal fade" id="mtkTerminalModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width:1100px">
        <div class="modal-content bg-dark text-light border-0" style="height:82vh">
            <div class="modal-header border-secondary py-2 px-3">
                <span id="mtkTermTitle" class="fw-semibold small">🖥️ MikroTik SSH Terminal</span>
                <div class="ms-auto d-flex align-items-center gap-2">
                    <span class="badge" id="mtkTermBadge" style="background:rgba(255,255,255,0.08);font-size:11px">
                        <span id="mtkTermDot" style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#f0a040;margin-right:5px"></span>
                        <span id="mtkTermStatus">Menghubungkan…</span>
                    </span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2" onclick="mtkTermDisconnect()">Putus</button>
                    <button class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="mtkTermDisconnect()"></button>
                </div>
            </div>
            <div class="modal-body p-0 position-relative" style="flex:1;overflow:hidden">
                <div id="mtkTermOverlay" style="position:absolute;inset:0;background:#0d1117;display:flex;flex-direction:column;align-items:center;justify-content:center;z-index:10">
                    <div id="mtkTermSpinner" style="width:32px;height:32px;border:3px solid #30363d;border-top-color:#3fb950;border-radius:50%;animation:mtkSpin .8s linear infinite;margin-bottom:12px"></div>
                    <p id="mtkTermMsg" class="text-secondary small text-center px-4" style="max-width:320px">Menghubungkan…</p>
                    <p id="mtkTermErr" class="text-danger small" style="display:none"></p>
                    <button id="mtkRetryBtn" class="btn btn-sm btn-outline-success mt-2" style="display:none" onclick="mtkTermConnect()">🔄 Coba Lagi</button>
                </div>
                <div id="mtkTerm" style="width:100%;height:100%;padding:4px"></div>
            </div>
        </div>
    </div>
</div>

{{-- ── Winbox Info Modal ──────────────────────────────────────────── --}}
<div class="modal fade" id="mtkWinboxModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">🔧 Winbox via StarBox Desktop</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Browser tidak dapat menjalankan Winbox secara langsung.
                    Gunakan <strong>StarBox Desktop</strong> untuk membuka Winbox via relay.
                </p>
                <ol class="small">
                    <li>Buka <strong>StarBox Desktop</strong> di komputer Anda</li>
                    <li>Pergi ke halaman <strong>MikroTik</strong></li>
                    <li>Temukan device <strong id="mtkWinboxDeviceHost"></strong></li>
                    <li>Klik tombol <strong>Winbox via Relay</strong></li>
                    <li>StarBox akan membuka Winbox dan menghubungkan otomatis</li>
                </ol>
                <div class="alert alert-secondary small mt-3 mb-0">
                    <strong>Host:</strong> <code id="mtkWinboxHost"></code> &nbsp;
                    <strong>Port:</strong> <code id="mtkWinboxPort"></code>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes mtkSpin { to { transform: rotate(360deg); } }
</style>

<script>
(function () {
"use strict";

const ISSUE_URL    = @json(route('mikrotik.terminal.issue'));
const REMOTE_WS    = @json(rtrim(config('app.remote_server_url', 'https://starbox.weagate.com:4200'), '/'));
const CSRF         = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

let mtkTerm    = null;
let mtkFit     = null;
let mtkSocket  = null;
let mtkSession = null;
let mtkConnected = false;
let mtkCurrentDeviceId = null;

// ── Refresh status agent ───────────────────────────────────────────
async function mtkRefresh() {
    try {
        const res  = await fetch('/api/mikrotik/devices', { headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } });
        const data = await res.json();
        const onlineClientIds = (data.devices || []).filter(d => d.agent_online).map(d => d.client_id);

        document.querySelectorAll('[id^="mtk-card-"]').forEach(card => {
            const id       = parseInt(card.id.replace('mtk-card-', ''));
            const device   = (data.devices || []).find(d => d.id === id);
            if (!device) return;
            const online   = onlineClientIds.includes(device.client_id);
            const badge    = card.querySelector('.badge');
            if (badge) {
                badge.className = `badge ${online ? 'bg-success' : 'bg-secondary'} bg-opacity-15 text-${online ? 'success' : 'secondary'} border border-${online ? 'success' : 'secondary'} border-opacity-25 small`;
                badge.style.fontSize = '10px';
                badge.textContent    = online ? '● Online' : '○ Offline';
            }
            card.querySelectorAll('.btn-primary, .btn-outline-success').forEach(btn => {
                btn.disabled = !online;
                btn.title    = online ? '' : 'Agent offline';
            });
        });
    } catch (e) {
        console.warn('mtkRefresh error:', e);
    }
}

// ── SSH Terminal ───────────────────────────────────────────────────
window.mtkOpenSSH = async function (deviceId, online) {
    if (!online) { alert('Agent StarBox sedang offline.'); return; }

    mtkCurrentDeviceId = deviceId;
    mtkSession = crypto.randomUUID?.() ?? Date.now().toString(36);

    const modal = new bootstrap.Modal(document.getElementById('mtkTerminalModal'));
    modal.show();

    // Inisialisasi terminal
    if (!mtkTerm) {
        // Muat xterm.js on demand
        await loadScript('https://cdn.jsdelivr.net/npm/xterm@5.3.0/lib/xterm.js');
        await loadScript('https://cdn.jsdelivr.net/npm/xterm-addon-fit@0.8.0/lib/xterm-addon-fit.js');
        if (!document.querySelector('link[href*="xterm"]')) {
            const link = document.createElement('link');
            link.rel  = 'stylesheet';
            link.href = 'https://cdn.jsdelivr.net/npm/xterm@5.3.0/css/xterm.css';
            document.head.appendChild(link);
        }
        mtkTerm = new Terminal({
            theme: {
                background: '#0d1117', foreground: '#c9d1d9', cursor: '#58a6ff',
                selectionBackground: '#264f78',
            },
            cursorBlink: true, fontFamily: '"Cascadia Code","Fira Code",monospace',
            fontSize: 14, scrollback: 5000,
        });
        mtkFit = new FitAddon.FitAddon();
        mtkTerm.loadAddon(mtkFit);
        mtkTerm.open(document.getElementById('mtkTerm'));
        mtkFit.fit();
        window.addEventListener('resize', () => { mtkFit?.fit(); mtkSendResize(); });
        mtkTerm.onData(data => {
            if (mtkSocket && mtkConnected)
                mtkSocket.emit('remox:web-data', { sessionId: mtkSession, data });
        });
    } else {
        mtkTerm.clear();
        mtkFit.fit();
    }

    mtkTermConnect();
};

async function mtkTermConnect() {
    setOverlay(true, 'Meminta token…');
    setTermStatus('connecting', 'Menghubungkan…');

    // 1. Issue token dari Laravel
    let token, targetClientId, relayUrl;
    try {
        const res  = await fetch(ISSUE_URL, {
            method: 'POST',
            headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify({ device_id: mtkCurrentDeviceId }),
        });
        if (!res.ok) { const e = await res.json().catch(()=>({})); throw new Error(e.message || `HTTP ${res.status}`); }
        const data     = await res.json();
        token          = data.terminal_token;
        targetClientId = data.target_client_id;
        relayUrl       = data.relay_url ?? REMOTE_WS;
    } catch (err) {
        setOverlay(true, '', `Gagal mendapatkan token: ${err.message}`, true);
        setTermStatus('error', 'Gagal');
        return;
    }

    // 2. Hubungkan ke relay via Socket.IO
    if (mtkSocket) { mtkSocket.disconnect(); mtkSocket = null; }
    await loadScript('https://cdn.jsdelivr.net/npm/socket.io-client@4.7.4/dist/socket.io.min.js');

    mtkSocket = io(relayUrl, { transports: ['websocket'], reconnection: false, timeout: 10000 });

    mtkSocket.on('connect', () => {
        setOverlay(true, 'Membuka sesi SSH via StarBox lokal…');
        mtkSocket.emit('remox:web-connect-via-client', {
            sessionId:      mtkSession,
            terminalToken:  token,
            targetClientId: targetClientId,
            cols: mtkTerm?.cols ?? 80,
            rows: mtkTerm?.rows ?? 24,
        });
    });

    mtkSocket.on('remox:web-status', ({ sessionId, status, message }) => {
        if (sessionId !== mtkSession) return;
        if (status === 'connected') {
            mtkConnected = true;
            setOverlay(false);
            setTermStatus('connected', 'Terhubung');
            mtkTerm.write('\r\n\x1b[32m✓ Terhubung ke MikroTik!\x1b[0m\r\n\r\n');
            mtkSendResize();
            setTimeout(() => mtkTerm.focus(), 100);
        } else if (status === 'disconnected' || status === 'error') {
            mtkConnected = false;
            setTermStatus(status, status === 'error' ? 'Error' : 'Terputus');
            setOverlay(true, '', (message || 'Koneksi terputus.'), true);
            mtkTerm.write(`\r\n\x1b[${status === 'error' ? '31' : '33'}m⚠ ${message || 'Terputus.'}\x1b[0m\r\n`);
        }
    });

    mtkSocket.on('remox:web-data', ({ sessionId, data }) => {
        if (sessionId === mtkSession) mtkTerm.write(data);
    });

    mtkSocket.on('connect_error', (err) => {
        mtkConnected = false;
        setTermStatus('error', 'Gagal konek');
        setOverlay(true, '', `Tidak dapat terhubung ke relay: ${err.message}`, true);
    });

    mtkSocket.on('disconnect', () => {
        mtkConnected = false;
        setTermStatus('disconnected', 'Terputus');
        setOverlay(true, '', 'Socket terputus dari relay.', true);
    });
}

window.mtkTermDisconnect = function () {
    if (mtkSocket) {
        mtkSocket.emit('remox:web-disconnect', { sessionId: mtkSession });
        mtkSocket.disconnect();
        mtkSocket = null;
    }
    mtkConnected = false;
    setTermStatus('disconnected', 'Terputus');
};

// Expose untuk retry button di overlay
window.mtkTermConnect = mtkTermConnect;

function mtkSendResize() {
    if (mtkSocket && mtkConnected)
        mtkSocket.emit('remox:web-resize', { sessionId: mtkSession, cols: mtkTerm?.cols ?? 80, rows: mtkTerm?.rows ?? 24 });
}

function setTermStatus(state, label) {
    const dot = document.getElementById('mtkTermDot');
    const lbl = document.getElementById('mtkTermStatus');
    const colors = { connecting: '#f0a040', connected: '#3fb950', error: '#f85149', disconnected: '#f85149' };
    dot.style.background = colors[state] ?? '#555';
    lbl.textContent = label;
}

function setOverlay(show, msg = '', err = '', showRetry = false) {
    document.getElementById('mtkTermOverlay').style.display  = show ? 'flex' : 'none';
    document.getElementById('mtkTermSpinner').style.display  = (show && !err) ? '' : 'none';
    document.getElementById('mtkTermMsg').innerHTML           = msg;
    const errEl = document.getElementById('mtkTermErr');
    errEl.textContent  = err;
    errEl.style.display = err ? '' : 'none';
    document.getElementById('mtkRetryBtn').style.display     = showRetry ? '' : 'none';
}

// ── Web UI ─────────────────────────────────────────────────────────
window.mtkOpenWebUI = async function (deviceId, online) {
    if (!online) { alert('Agent StarBox sedang offline.'); return; }
    alert('Fitur Web UI via Relay akan dibuka di StarBox Desktop.\n\nGunakan tombol "Web UI via Relay" di halaman MikroTik pada StarBox Desktop Anda.');
};

// ── Winbox Info ────────────────────────────────────────────────────
window.mtkShowWinboxInfo = function (host, port) {
    document.getElementById('mtkWinboxDeviceHost').textContent = host;
    document.getElementById('mtkWinboxHost').textContent       = host;
    document.getElementById('mtkWinboxPort').textContent       = port;
    new bootstrap.Modal(document.getElementById('mtkWinboxModal')).show();
};

// ── Hapus device ───────────────────────────────────────────────────
window.mtkDelete = async function (deviceId, name) {
    if (!confirm(`Hapus device "${name}"?`)) return;
    try {
        const res = await fetch(`/mikrotik/${deviceId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        });
        if (!res.ok) throw new Error('Gagal menghapus');
        const card = document.getElementById(`mtk-card-${deviceId}`);
        card?.remove();
        if (!document.querySelector('[id^="mtk-card-"]')) {
            document.getElementById('mtk-grid')?.remove();
            // Reload to show empty state
            window.location.reload();
        }
    } catch (e) {
        alert(`Gagal: ${e.message}`);
    }
};

// ── Utility: lazy load script ──────────────────────────────────────
function loadScript(src) {
    return new Promise((resolve, reject) => {
        if (document.querySelector(`script[src="${src}"]`)) return resolve();
        const s = document.createElement('script');
        s.src = src;
        s.onload = resolve;
        s.onerror = reject;
        document.head.appendChild(s);
    });
}

// Expose ke global scope (dipakai oleh onclick di HTML)
window.mtkRefresh         = mtkRefresh;
window.mtkOpenSSH         = mtkOpenSSH;
window.mtkOpenWebUI       = mtkOpenWebUI;
window.mtkShowWinboxInfo  = mtkShowWinboxInfo;
window.mtkDelete          = mtkDelete;
window.mtkTermConnect     = mtkTermConnect;
window.mtkTermDisconnect  = mtkTermDisconnect;

// Auto refresh status saat halaman load
document.addEventListener('DOMContentLoaded', () => {
    @if(!$devices->isEmpty())
    mtkRefresh();
    @endif
});

})();
</script>
@endsection
