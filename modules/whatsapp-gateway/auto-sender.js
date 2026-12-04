// ═══════════════════════════════════════════════════════════════════════════════
// Auto Sender lewat Baileys
// Mengambil pesan pending dari endpoint billing yang sama dengan Auto Sender
// WA Web (POST /schedule/getpendingmessage {uid}), mengirimnya lewat socket
// Baileys tanpa browser, lalu melaporkan status ke /schedule/updatestatusmessage
// ({status, id, uid, error}).
//
// Konfigurasi disimpan per device di field `auto_sender`:
//   enabled, pending_url, callback_url, token, interval_sec, country_code,
//   backup_device_id (failover: device lain yang mengirim antrean ini saat
//   device utama offline).
//
// Item pending boleh membawa lampiran: media_url (atau file_url) + opsional
// media_type (image|document), file_name, mimetype. message menjadi caption.
// ═══════════════════════════════════════════════════════════════════════════════

const DEFAULT_INTERVAL_SEC = 30;
const MIN_INTERVAL_SEC = 10;
const TICK_MS = 5000;
const FAILOVER_GRACE_MS = 2 * 60 * 1000;
const SENT_ID_TTL_MS = 24 * 60 * 60 * 1000;
const FOREIGN_PHONE_PATTERNS_STARTING_WITH_8 = [
  /^8869\d{8}$/,
  /^861[3-9]\d{9}$/,
  /^84[35789]\d{8}$/,
  /^8801[3-9]\d{8}$/,
];

let manager = null;
let netFetch = null;
let tickTimer = null;
// deviceId -> { running, nextRunAt, offlineSince, lastRunAt, lastError, sentToday, failedToday, day, sender }
const runtime = new Map();
// "deviceId:messageId" -> { status, at }: pesan yang sudah diproses tetapi
// callback-nya belum diterima server. Jangan dikirim ulang, cukup ulangi callback.
const handled = new Map();

function sanitizeUrl(url = "") {
  const raw = String(url || "").trim().replace(/\/+$/, "");
  if (!raw) return "";
  if (raw.startsWith("//")) return `https:${raw}`;
  return /^[a-z][a-z\d+.-]*:\/\//i.test(raw) ? raw : `https://${raw}`;
}

function withDefaultPath(url, defaultPath) {
  const sanitized = sanitizeUrl(url);
  if (!sanitized) return "";
  try {
    const parsed = new URL(sanitized);
    if (!parsed.pathname || parsed.pathname === "/") parsed.pathname = defaultPath;
    return parsed.toString().replace(/\/+$/, "");
  } catch {
    return "";
  }
}

function resolveEndpoints(config) {
  const pending = withDefaultPath(config.pending_url, "/schedule/getpendingmessage");
  let callback = withDefaultPath(config.callback_url, "/schedule/updatestatusmessage");
  if (!callback && pending) {
    // Ikuti path pending (mis. /mywifi/schedule/...) bila memakai nama standar.
    callback = /getpendingmessage/i.test(pending)
      ? pending.replace(/getpendingmessage/i, "updatestatusmessage")
      : withDefaultPath(new URL(pending).origin, "/schedule/updatestatusmessage");
  }
  return { pending, callback };
}

function normalizePhone(phone = "", countryCode = "62") {
  const raw = String(phone || "").trim();
  const digits = raw.replace(/\D/g, "");
  if (!digits) return "";
  const cc = /^[1-9]\d{0,3}$/.test(String(countryCode)) ? String(countryCode) : "62";
  if (raw.startsWith("+")) return digits;
  if (digits.startsWith("00")) return digits.slice(2);
  if (digits.startsWith("0")) return `${cc}${digits.slice(1)}`;
  if (cc !== "62") return digits;
  if (FOREIGN_PHONE_PATTERNS_STARTING_WITH_8.some((pattern) => pattern.test(digits))) return digits;
  if (digits.startsWith("8")) return `62${digits}`;
  return digits;
}

function getConfig(device) {
  const config = device?.auto_sender;
  if (!config || typeof config !== "object") return null;
  return config;
}

function getRuntime(deviceId) {
  let state = runtime.get(deviceId);
  const today = new Date().toISOString().slice(0, 10);
  if (!state) {
    state = { running: false, nextRunAt: 0, offlineSince: null, sentToday: 0, failedToday: 0, day: today };
    runtime.set(deviceId, state);
  }
  if (state.day !== today) {
    state.day = today;
    state.sentToday = 0;
    state.failedToday = 0;
  }
  return state;
}

async function postJson(url, payload) {
  const response = await netFetch(url, {
    method: "POST",
    headers: { "Content-Type": "application/json", Accept: "application/json" },
    body: JSON.stringify(payload),
  });
  const text = await response.text();
  let data = null;
  try {
    data = text ? JSON.parse(text) : null;
  } catch (_) {}
  return { ok: response.ok, status: response.status, data, text };
}

async function reportStatus(callbackUrl, payload) {
  if (!callbackUrl) return true;
  try {
    const result = await postJson(callbackUrl, payload);
    return result.ok && result.data?.success === true;
  } catch (_) {
    return false;
  }
}

function pruneHandled() {
  const now = Date.now();
  for (const [key, entry] of handled) {
    if (now - entry.at > SENT_ID_TTL_MS) handled.delete(key);
  }
}

// Device yang benar-benar mengirim: device utama bila online, atau device
// cadangan setelah device utama offline lebih dari FAILOVER_GRACE_MS.
function pickSender(device, config, state) {
  if (manager.isDeviceOnline(device.id)) {
    state.offlineSince = null;
    return device.id;
  }
  if (!state.offlineSince) state.offlineSince = Date.now();
  const backupId = config.backup_device_id;
  if (
    backupId &&
    backupId !== device.id &&
    Date.now() - state.offlineSince >= FAILOVER_GRACE_MS &&
    manager.isDeviceOnline(backupId)
  ) {
    return backupId;
  }
  return null;
}

function buildMedia(item) {
  const url = String(item.media_url || item.file_url || "").trim();
  if (!/^https?:\/\//i.test(url)) return null;
  return {
    url,
    type: String(item.media_type || "").toLowerCase(),
    fileName: item.file_name || null,
    mimetype: item.mimetype || null,
  };
}

async function processMessage(device, config, senderId, item, callbackUrl) {
  const messageId = item.id ?? item.phone;
  const key = `${device.id}:${messageId}`;
  const token = String(config.token || "").trim();
  const state = getRuntime(device.id);

  const previous = handled.get(key);
  if (previous) {
    // Sudah dikirim/ditandai gagal; server belum mencatat. Ulangi callback saja.
    const ok = await reportStatus(callbackUrl, { status: previous.status, id: messageId, uid: token, error: previous.error });
    if (ok) handled.delete(key);
    return;
  }

  const phone = normalizePhone(item.phone, config.country_code);
  let status = "done";
  let error;

  if (!/^\d{8,15}$/.test(phone)) {
    status = "failed";
    error = "Nomor tujuan tidak valid";
  } else if ((await manager.checkNumberOnWhatsApp(senderId, phone)) === false) {
    status = "failed";
    error = "Nomor tidak terdaftar di WhatsApp";
  } else {
    try {
      await manager.sendTypingStatus(senderId, phone).catch(() => {});
      await new Promise((resolve) => setTimeout(resolve, 1200 + Math.random() * 1800));
      await manager.sendMessage(senderId, phone, String(item.message || ""), {
        source: senderId === device.id ? "auto-sender" : "auto-sender-failover",
        media: buildMedia(item),
      });
    } catch (err) {
      status = "failed";
      error = `Gagal kirim: ${err?.message || err}`;
    }
  }

  if (status === "done") state.sentToday += 1;
  else state.failedToday += 1;

  const payload = { status, id: messageId, uid: token };
  if (error) payload.error = error;
  if (senderId !== device.id) payload.sender_device = senderId;
  const ok = await reportStatus(callbackUrl, payload);
  if (!ok) handled.set(key, { status, error, at: Date.now() });
}

async function runDevice(device) {
  const config = getConfig(device);
  const state = getRuntime(device.id);
  const intervalMs = Math.max(MIN_INTERVAL_SEC, Number(config.interval_sec) || DEFAULT_INTERVAL_SEC) * 1000;
  state.nextRunAt = Date.now() + intervalMs;

  const senderId = pickSender(device, config, state);
  state.sender = senderId;
  if (!senderId) {
    state.lastError = "Device offline; menunggu terhubung kembali.";
    return;
  }

  const { pending, callback } = resolveEndpoints(config);
  const token = String(config.token || "").trim();
  if (!pending || !token) {
    state.lastError = "Pending URL dan token wajib diisi.";
    return;
  }

  state.running = true;
  state.lastRunAt = new Date().toISOString();
  try {
    const result = await postJson(pending, { uid: token, service: "wa", services: "wa" });
    if (!result.ok) {
      throw new Error(result.data?.message || `HTTP ${result.status}`);
    }
    const items = Array.isArray(result.data)
      ? result.data
      : Array.isArray(result.data?.data)
      ? result.data.data
      : [];
    state.lastError = null;
    for (const item of items) {
      if (!item || (!item.phone && !item.target)) continue;
      if (!manager.isDeviceOnline(senderId)) {
        state.lastError = "Device terputus di tengah antrean.";
        break;
      }
      await processMessage(device, config, senderId, { ...item, phone: item.phone ?? item.target }, callback);
      // Jeda acak antar pesan untuk meniru ritme manusia.
      await new Promise((resolve) => setTimeout(resolve, 3000 + Math.random() * 4000));
    }
  } catch (err) {
    state.lastError = err?.message || String(err);
  } finally {
    state.running = false;
  }
}

async function tick() {
  pruneHandled();
  let devices = [];
  try {
    devices = manager.getDevices() || [];
  } catch (_) {
    return;
  }
  const now = Date.now();
  for (const device of devices) {
    const config = getConfig(device);
    if (!config?.enabled) {
      runtime.delete(device.id);
      continue;
    }
    const state = getRuntime(device.id);
    if (state.running || now < state.nextRunAt) continue;
    runDevice(device).catch((err) => {
      state.running = false;
      state.lastError = err?.message || String(err);
    });
  }
}

function start({ BaileysManager, fetchImpl }) {
  manager = BaileysManager;
  netFetch = fetchImpl;
  if (tickTimer) clearInterval(tickTimer);
  tickTimer = setInterval(() => tick().catch(() => {}), TICK_MS);
}

function stop() {
  if (tickTimer) clearInterval(tickTimer);
  tickTimer = null;
}

function sanitizeConfig(input = {}) {
  const interval = Math.max(MIN_INTERVAL_SEC, Math.min(3600, Math.floor(Number(input.interval_sec) || DEFAULT_INTERVAL_SEC)));
  const countryCode = String(input.country_code || "62").replace(/\D/g, "");
  return {
    enabled: Boolean(input.enabled),
    pending_url: String(input.pending_url || "").trim(),
    callback_url: String(input.callback_url || "").trim(),
    token: String(input.token || "").trim(),
    interval_sec: interval,
    country_code: /^[1-9]\d{0,3}$/.test(countryCode) ? countryCode : "62",
    backup_device_id: input.backup_device_id ? String(input.backup_device_id) : "",
  };
}

// Paksa siklus berikutnya segera (setelah konfigurasi disimpan).
function resetSchedule(deviceId) {
  const state = runtime.get(deviceId);
  if (state) state.nextRunAt = 0;
}

function getStatus(deviceId) {
  const state = runtime.get(deviceId);
  if (!state) return null;
  return {
    running: state.running,
    lastRunAt: state.lastRunAt || null,
    nextRunAt: state.nextRunAt ? new Date(state.nextRunAt).toISOString() : null,
    lastError: state.lastError || null,
    sentToday: state.sentToday,
    failedToday: state.failedToday,
    sender: state.sender || null,
    failover: Boolean(state.sender && state.sender !== deviceId),
  };
}

module.exports = { start, stop, sanitizeConfig, resetSchedule, getStatus, normalizePhone, resolveEndpoints };
