/**
 * baileys-manager.js
 * WhatsApp Gateway Manager using @whiskeysockets/baileys
 * Handles multi-device connections with SQLite session storage
 */

const { WAGatewayStorage } = require("./wa-storage");
const path = require("path");
const fs = require("fs");
const crypto = require("crypto");
const https = require("https");
const { pathToFileURL } = require("url");

const CHROME_VERSIONS_URL =
  "https://cdn.jsdelivr.net/gh/berstend/chrome-versions/data/stable/all/version/latest.json";
const CHROME_VERSION_REFRESH_INTERVAL_MS = 6 * 60 * 60 * 1000; // 6 jam
const PLATFORM_TO_CHROME_KEY = {
  win32: "windows",
  darwin: "mac",
  linux: "linux",
};
const DEFAULT_BROWSER_VERSION = "120.0.0";

let chromeVersionCache = {
  version: DEFAULT_BROWSER_VERSION,
  updatedAt: 0,
};

const RANDOM_BROWSER_VARIANTS = [
  () =>
    typeof Browsers?.macOS === "function" ? Browsers.macOS("Desktop") : null,
  () => (process.platform === "darwin" ? ["Safari", "Safari"] : null),
  () =>
    typeof Browsers?.windows === "function"
      ? Browsers.windows("Desktop")
      : null,
  () =>
    typeof Browsers?.linux === "function" ? Browsers.linux("Desktop") : null,
  () => ["Chrome", "Chrome"],
  () => ["Firefox", "Firefox"],
  () => ["Edge", "Edge"],
];

function parseChromeVersionResponse(buffer) {
  try {
    const payload = JSON.parse(buffer.toString());
    if (!payload || typeof payload !== "object") {
      throw new Error("Payload Chrome version invalid");
    }
    return payload;
  } catch (err) {
    throw new Error(`Gagal parse versi Chrome: ${err?.message || err}`);
  }
}

async function fetchLatestChromeVersions() {
  return new Promise((resolve, reject) => {
    https
      .get(CHROME_VERSIONS_URL, (res) => {
        if (res.statusCode !== 200) {
          res.resume();
          reject(
            new Error(
              `Chrome versions API responded with status ${res.statusCode}`
            )
          );
          return;
        }
        const chunks = [];
        res.on("data", (chunk) => chunks.push(chunk));
        res.on("end", () => {
          try {
            const payload = parseChromeVersionResponse(Buffer.concat(chunks));
            resolve(payload);
          } catch (err) {
            reject(err);
          }
        });
      })
      .on("error", (err) => {
        reject(err);
      });
  });
}

async function resolveChromeBrowserVersion() {
  const now = Date.now();
  if (now - chromeVersionCache.updatedAt < CHROME_VERSION_REFRESH_INTERVAL_MS) {
    return chromeVersionCache.version;
  }

  try {
    const payload = await fetchLatestChromeVersions();
    const platformKey = PLATFORM_TO_CHROME_KEY[process.platform] || "windows";
    const entry =
      payload[platformKey] ||
      payload.windows ||
      payload.mac ||
      payload.linux ||
      null;
    const version = entry?.version || DEFAULT_BROWSER_VERSION;
    chromeVersionCache = { version, updatedAt: now };
    console.log(
      `🌐 Menggunakan versi Chrome ${version} (platform ${platformKey})`
    );
    return version;
  } catch (err) {
    console.warn(
      "⚠️ Gagal mendapatkan versi Chrome terbaru, gunakan fallback:",
      err?.message || err
    );
    return chromeVersionCache.version || DEFAULT_BROWSER_VERSION;
  }
}

function getRandomBrowserDescriptor(chromeVersion) {
  const variants = [...RANDOM_BROWSER_VARIANTS];
  for (let i = variants.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [variants[i], variants[j]] = [variants[j], variants[i]];
  }

  for (const generator of variants) {
    try {
      const candidate = generator();
      if (!candidate) continue;
      if (Array.isArray(candidate)) {
        if (candidate.length === 2) {
          return [...candidate, chromeVersion];
        }
        return candidate;
      }
      return candidate;
    } catch {
      continue;
    }
  }

  return ["Chrome", "Chrome", chromeVersion];
}

const WA_AUTO_RECONNECT = process.env.WA_AUTO_RECONNECT !== "false";

// Lazy load electron app - will be initialized when needed
let electronApp = null;
function getElectronApp() {
  if (!electronApp) {
    electronApp = require("electron").app;
  }
  return electronApp;
}

// Polyfill for Web Crypto API in Node.js/Electron
if (!globalThis.crypto) {
  globalThis.crypto = crypto.webcrypto;
}

// Dynamic imports for ES modules
let makeWASocket,
  useMultiFileAuthState,
  DisconnectReason,
  fetchLatestBaileysVersion,
  fetchLatestWaWebVersion,
  Browsers,
  P,
  QRCode;
let baileysLoaded = false;

let baileysEntryPath = null;

function getBaileysEntryPath() {
  if (baileysEntryPath) {
    return baileysEntryPath;
  }

  // Baileys terpasang di node_modules milik modul ini (bukan di app.asar)
  try {
    baileysEntryPath = require.resolve("@whiskeysockets/baileys/lib/index.js", {
      paths: [__dirname],
    });
  } catch (err) {
    throw new Error(
      `Baileys tidak ditemukan di modul WhatsApp Gateway (${__dirname}). ` +
        `Pasang ulang modul dari halaman Modul. Detail: ${err?.message || err}`
    );
  }
  return baileysEntryPath;
}

async function loadBaileys() {
  if (baileysLoaded) return;

  try {
    const baileysPath = getBaileysEntryPath();
    const baileys = await import(pathToFileURL(baileysPath).href);
    makeWASocket = baileys.default;
    useMultiFileAuthState = baileys.useMultiFileAuthState;
    DisconnectReason = baileys.DisconnectReason;
    fetchLatestBaileysVersion = baileys.fetchLatestBaileysVersion;
    fetchLatestWaWebVersion = baileys.fetchLatestWaWebVersion;
    Browsers = baileys.Browsers;

    // Load QRCode library
    try {
      QRCode = require("qrcode");
    } catch (qrError) {
      console.warn("⚠️ Failed to load qrcode library:", qrError.message);
    }

    // Try to load pino, use fallback if fails
    try {
      const pinoModule = await import("pino");
      P = pinoModule.default;
    } catch (pinoError) {
      console.warn(
        "⚠️ Failed to load pino, using console logger:",
        pinoError.message
      );
      // Fallback logger
      P = () => ({
        fatal: console.error,
        error: console.error,
        warn: console.warn,
        info: console.info,
        debug: console.debug,
        trace: console.debug,
        child: () => P(),
      });
    }

    baileysLoaded = true;
    console.log("✅ Baileys loaded successfully");
  } catch (error) {
    console.error("❌ Failed to load Baileys:", error);
    throw error;
  }
}

// Versi di repo Baileys sering tertinggal dari WA Web; WhatsApp menolak versi
// lama dengan 405 sebelum QR dikirim. Ambil client_revision langsung dari
// web.whatsapp.com (cache 30 menit agar reconnect tidak membanjiri request),
// fallback ke versi repo Baileys lalu versi bawaan library.
const WA_VERSION_CACHE_TTL_MS = 30 * 60 * 1000;
const waVersionCache = { value: null, fetchedAt: 0, promise: null };

let lastWaVersion = null;

function parseWaVersion(value) {
  const raw = String(value || "").trim();
  return /^\d+\.\d+\.\d+$/.test(raw) ? raw.split(".").map(Number) : null;
}

// Pin versi manual bila build WA Web terbaru memicu perilaku server yang
// belum didukung Baileys: dari halaman WA Gateway (tersimpan di storage) atau
// env STARBOX_WA_VERSION_OVERRIDE (mis. 2.3000.1056491763) yang didahulukan.
function getWaVersionOverride() {
  const fromEnv = parseWaVersion(process.env.STARBOX_WA_VERSION_OVERRIDE);
  if (fromEnv) return { version: fromEnv, isLatest: false, source: "env" };
  let fromSettings = null;
  try {
    fromSettings = parseWaVersion(ensureStorage().getSettings().waVersionOverride);
  } catch (_) {}
  if (fromSettings) return { version: fromSettings, isLatest: false, source: "override" };
  return null;
}

function getWaVersionInfo() {
  let baileysVersion = null;
  try {
    const pkgPath = path.join(path.dirname(getBaileysEntryPath()), "..", "package.json");
    baileysVersion = JSON.parse(fs.readFileSync(pkgPath, "utf8")).version;
  } catch (_) {}
  let override = "";
  try {
    override = ensureStorage().getSettings().waVersionOverride || "";
  } catch (_) {}
  return {
    current: lastWaVersion,
    override,
    envOverride: parseWaVersion(process.env.STARBOX_WA_VERSION_OVERRIDE) ? process.env.STARBOX_WA_VERSION_OVERRIDE.trim() : "",
    baileysVersion,
  };
}

// value kosong = kembali ke versi WA Web terbaru. Berlaku saat device connect berikutnya.
function setWaVersionOverride(value) {
  const raw = String(value || "").trim();
  if (raw && !parseWaVersion(raw)) {
    throw new Error("Format versi harus seperti 2.3000.1056491763");
  }
  ensureStorage().updateSettings({ waVersionOverride: raw });
  waVersionCache.value = null;
  return getWaVersionInfo();
}

async function resolveWaVersion() {
  const web = fetchLatestWaWebVersion
    ? await fetchLatestWaWebVersion().catch(() => null)
    : null;
  if (web?.isLatest && Array.isArray(web.version)) {
    return { version: web.version, isLatest: true, source: "waweb" };
  }

  const repo = await fetchLatestBaileysVersion().catch(() => null);
  if (repo && Array.isArray(repo.version)) {
    return { version: repo.version, isLatest: repo.isLatest, source: "baileys" };
  }

  return { version: web?.version, isLatest: false, source: "default" };
}

async function getLatestWaVersion() {
  const override = getWaVersionOverride();
  if (override) return override;

  const { value, fetchedAt, promise } = waVersionCache;
  if (value?.isLatest && Date.now() - fetchedAt < WA_VERSION_CACHE_TTL_MS) return value;
  if (promise) return promise;

  waVersionCache.promise = resolveWaVersion()
    .then((result) => {
      waVersionCache.value = result;
      waVersionCache.fetchedAt = Date.now();
      return result;
    })
    .finally(() => {
      waVersionCache.promise = null;
    });

  return waVersionCache.promise;
}

// SQLite Database setup
let DB_PATH;
let storage;

function ensureStorage() {
  if (!storage) {
    const baseDir = path.dirname(
      DB_PATH || getElectronApp().getPath("userData")
    );
    storage = new WAGatewayStorage(baseDir);
  }
  return storage;
}
let databaseReady = false;

// Store active connections
const activeConnections = new Map();

// Control QR code generation and expiry (avoid repeated emission while waiting for user scan)
const qrGenerationAllowed = new Map();
const qrExpiryTimers = new Map();
const autoReconnectBlocked = new Set();
const reconnectAttemptCount = new Map();
// Reconnect bertahap untuk device yang sudah ter-pair; device yang belum
// pernah scan QR cukup sekali agar QR tidak terus dibuat ulang.
const RECONNECT_DELAYS_MS = [5000, 15000, 30000, 60000, 120000, 300000, 600000];
const MAX_AUTO_RECONNECT_UNPAIRED = 1;
const QR_EXPIRY_MS = 5 * 60 * 1000; // mark QR as expired after 5 minutes

function allowQRCode(deviceId) {
  qrGenerationAllowed.set(deviceId, true);
}

function consumeQRCode(deviceId) {
  qrGenerationAllowed.set(deviceId, false);
}

function isQRCodeAllowed(deviceId) {
  return qrGenerationAllowed.get(deviceId) ?? false;
}

function normalizeJidForFilter(jidOrPhone) {
  if (!jidOrPhone) return "";
  return String(jidOrPhone).trim().toLowerCase();
}

function normalizePhoneKey(value) {
  if (!value) return "";
  const normalized = normalizeJidForFilter(value);
  return normalized.split("@")[0].replace(/\D/g, "");
}

function delay(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

function isPersonalOrGroupJid(jidOrPhone) {
  const normalized = normalizeJidForFilter(jidOrPhone);
  if (!normalized) return false;
  if (normalized.endsWith("@broadcast") || normalized.includes("broadcast")) {
    return false;
  }
  if (normalized.endsWith("@s.whatsapp.net") || normalized.endsWith("@g.us")) {
    return true;
  }
  const digitsOnly = normalized.replace(/\D/g, "");
  return digitsOnly.length >= 7;
}

function clearQRCodeExpiry(deviceId) {
  const timer = qrExpiryTimers.get(deviceId);
  if (timer) {
    clearTimeout(timer);
    qrExpiryTimers.delete(deviceId);
  }
}

async function expireQRCode(deviceId) {
  clearQRCodeExpiry(deviceId);

  console.log(`⏳ QR Code expired for ${deviceId}, stopping connection`);
  autoReconnectBlocked.add(deviceId);

  const sock = activeConnections.get(deviceId);
  if (sock) {
    try {
      await sock.logout();
    } catch (error) {
      console.error(
        `❌ Failed to logout expired socket for ${deviceId}:`,
        error
      );
    }
  } else {
    updateDevice(deviceId, { status: "disconnected", qr_code: null });
  }
}

function scheduleQRCodeExpiry(deviceId) {
  clearQRCodeExpiry(deviceId);
  const timer = setTimeout(() => {
    expireQRCode(deviceId).catch((error) => {
      console.error(`❌ Error expiring QR for ${deviceId}:`, error);
    });
  }, QR_EXPIRY_MS);
  qrExpiryTimers.set(deviceId, timer);
}

function isAutoReconnectBlocked(deviceId) {
  return autoReconnectBlocked.has(deviceId);
}

function cleanupSessionDir(deviceId) {
  if (!deviceId) return;
  const sessionPath = path.join(
    getElectronApp().getPath("userData"),
    "wa-sessions",
    deviceId
  );
  if (fs.existsSync(sessionPath)) {
    fs.rmSync(sessionPath, { recursive: true, force: true });
    console.log(`🗑️ Cleaned up stale session for ${deviceId}`);
  }
}

/**
 * Initialize SQLite database
 */
async function initDatabase() {
  if (!DB_PATH) {
    DB_PATH = path.join(
      getElectronApp().getPath("userData"),
      "wa-gateway-data.json"
    );
  }
  // Log only to console without writing to file
  if (process.env.NODE_ENV === "development") {
    process.stdout.write(
      `🗄️ Initializing WhatsApp Gateway storage at: ${DB_PATH}\n`
    );
  }
  await loadBaileys();
  storage = new WAGatewayStorage(path.dirname(DB_PATH));
  if (process.env.NODE_ENV === "development") {
    process.stdout.write("✅ JSON storage initialized\n");
  }
  databaseReady = true;
  return storage;
}

/**
 * Get all WA Gateway devices
 */
function getDevices() {
  return ensureStorage().getDevices();
}

/**
 * Get single device
 */
function getDevice(deviceId) {
  return ensureStorage().getDevice(deviceId);
}

/**
 * Create new WA Gateway device
 */
function createDevice(deviceId, name) {
  return ensureStorage().saveDevice({
    id: deviceId,
    name,
    status: "disconnected",
  });
}

/**
 * Update device status and info
 */
function updateDevice(deviceId, updates) {
  const store = ensureStorage();
  const device = store.getDevice(deviceId);
  if (!device) return null;
  return store.saveDevice({
    ...device,
    ...updates,
    id: deviceId,
  });
}

/**
 * Delete device
 */
async function deleteDevice(deviceId) {
  if (activeConnections.has(deviceId)) {
    await stopDevice(deviceId);
  }
  const sessionPath = path.join(
    getElectronApp().getPath("userData"),
    "wa-sessions",
    deviceId
  );
  if (fs.existsSync(sessionPath)) {
    fs.rmSync(sessionPath, { recursive: true, force: true });
  }
  ensureStorage().deleteDevice(deviceId);
  return { success: true };
}

/**
 * Start WhatsApp connection for a device
 */
async function startDevice(
  deviceId,
  onQR,
  onConnected,
  onMessage,
  onStatusChange
) {
  try {
    console.log(`🚀 Starting WA device: ${deviceId}`);

    // Ensure Baileys is loaded
    await loadBaileys();

    const device = getDevice(deviceId);
    if (!device) {
      cleanupSessionDir(deviceId);
      throw new Error("Device not found");
    }

    // Check if already connected
    const deviceStatus = device.status;
    const isConnectedStatus =
      deviceStatus === "connected" || deviceStatus === "connecting";
    if (activeConnections.has(deviceId) || isConnectedStatus) {
      console.log(
        `⚠️ Device ${deviceId} status '${deviceStatus}' already connected/connecting; skipping new start`
      );
      return { success: false, message: "Device already connected" };
    }

    // Session path
    const sessionPath = path.join(
      getElectronApp().getPath("userData"),
      "wa-sessions",
      deviceId
    );
    if (!fs.existsSync(sessionPath)) {
      fs.mkdirSync(sessionPath, { recursive: true });
    }

    // Load auth state
    const { state, saveCreds } = await useMultiFileAuthState(sessionPath);

    // Versi WA Web live (lihat getLatestWaVersion); undefined = default Baileys
    const { version, isLatest, source } = await getLatestWaVersion();
    lastWaVersion = {
      version: version ? version.join(".") : null,
      isLatest: Boolean(isLatest),
      source,
      at: new Date().toISOString(),
    };
    console.log(
      `📱 Using WA v${version ? version.join(".") : "default"} (${source}), isLatest: ${isLatest}`
    );

    // Create socket with safe logger
    let logger;
    try {
      logger = P({ level: "silent" });
    } catch (loggerError) {
      console.warn("⚠️ Failed to create pino logger, using fallback");
      logger = {
        fatal: () => {},
        error: () => {},
        warn: () => {},
        info: () => {},
        debug: () => {},
        trace: () => {},
        child: () => logger,
      };
    }

    const chromeBrowserVersion = await resolveChromeBrowserVersion();
    const browserDescriptor = getRandomBrowserDescriptor(chromeBrowserVersion);

    const sock = makeWASocket({
      ...(Array.isArray(version) ? { version } : {}),
      auth: state,
      printQRInTerminal: false,
      logger,
      browser: browserDescriptor,
      defaultQueryTimeoutMs: undefined,
    });

    // Store connection
    activeConnections.set(deviceId, sock);
    console.log(`📱 Device ${deviceId} added to active connections`);
    console.log(`📱 Total active connections: ${activeConnections.size}`);

    autoReconnectBlocked.delete(deviceId);
    allowQRCode(deviceId);

    // QR Code handler
    sock.ev.on("connection.update", async (update) => {
      const { connection, lastDisconnect, qr } = update;

      if (qr) {
        if (!isQRCodeAllowed(deviceId)) {
          return;
        }

        console.log(`📱 QR Code generated for ${deviceId}`);

        // Convert QR string to data URL
        let qrDataURL = qr;
        if (QRCode) {
          try {
            qrDataURL = await QRCode.toDataURL(qr, {
              width: 400,
              margin: 2,
              errorCorrectionLevel: "M",
            });
            console.log(`✅ QR Code converted to data URL`);
          } catch (qrErr) {
            console.error("❌ Failed to convert QR to data URL:", qrErr);
          }
        }

        updateDevice(deviceId, { status: "qr_ready", qr_code: qrDataURL });
        if (onQR) onQR(qrDataURL);
        consumeQRCode(deviceId);
        scheduleQRCodeExpiry(deviceId);
      }

      if (connection === "connecting") {
        clearQRCodeExpiry(deviceId);
        console.log(`🔄 QR scanned for ${deviceId}, waiting for login sync`);
        updateDevice(deviceId, { status: "connecting", qr_code: null });
        if (onStatusChange) onStatusChange("connecting");
        return;
      }

      if (connection === "close") {
        clearQRCodeExpiry(deviceId);
        const closeStatusCode = lastDisconnect?.error?.output?.statusCode;
        const shouldReconnect = closeStatusCode !== DisconnectReason.loggedOut;
        const shouldBlockReconnect = autoReconnectBlocked.has(deviceId);
        const previousAttempts = reconnectAttemptCount.get(deviceId) || 0;
        const isPaired = Boolean(state?.creds?.me?.id);
        const maxAttempts = isPaired
          ? RECONNECT_DELAYS_MS.length
          : MAX_AUTO_RECONNECT_UNPAIRED;
        const isAutoReconnectAllowed =
          shouldReconnect &&
          WA_AUTO_RECONNECT &&
          !shouldBlockReconnect &&
          previousAttempts < maxAttempts;

        // 405 = versi klien ditolak WA; ambil ulang versi WA Web saat reconnect.
        if (closeStatusCode === 405) {
          waVersionCache.value = null;
        }
        const nextStatus = isAutoReconnectAllowed
          ? "reconnecting"
          : "disconnected";

        console.log(
          `❌ Connection closed for ${deviceId} (code ${closeStatusCode ?? "-"}), reconnect:`,
          isAutoReconnectAllowed
            ? `attempt ${previousAttempts + 1}/${maxAttempts}`
            : shouldReconnect
        );

        activeConnections.delete(deviceId);

        updateDevice(deviceId, { status: nextStatus, qr_code: null });
        if (onStatusChange) onStatusChange(nextStatus);

        if (isAutoReconnectAllowed) {
          reconnectAttemptCount.set(deviceId, previousAttempts + 1);
          const delayMs =
            RECONNECT_DELAYS_MS[Math.min(previousAttempts, RECONNECT_DELAYS_MS.length - 1)];
          setTimeout(() => {
            // Bisa saja dihentikan manual selama menunggu.
            if (autoReconnectBlocked.has(deviceId) || activeConnections.has(deviceId)) return;
            startDevice(deviceId, onQR, onConnected, onMessage, onStatusChange);
          }, delayMs);
        } else if (shouldReconnect && !WA_AUTO_RECONNECT) {
          console.log(
            `ℹ️ Auto-reconnect disabled for ${deviceId}; awaiting manual restart.`
          );
        }

        if (!shouldReconnect) {
          cleanupSessionDir(deviceId);
        }
      } else if (connection === "open") {
        clearQRCodeExpiry(deviceId);
        console.log(`✅ Connected: ${deviceId}`);

        // Get phone number
        const phone = sock.user?.id?.split(":")[0] || "";

        updateDevice(deviceId, {
          status: "connected",
          phone: phone,
          qr_code: null,
        });

        reconnectAttemptCount.set(deviceId, 0);

        if (onConnected) onConnected(phone);
        if (onStatusChange) onStatusChange("connected");
      }
    });

    // Save credentials
    sock.ev.on("creds.update", saveCreds);

    // ── Auto-reject incoming calls ──────────────────────────────────────────
    sock.ev.on("call", async (calls) => {
      for (const call of calls) {
        // Only act on incoming offer calls (not ended/rejected)
        if (call.status !== "offer") continue;

        const currentDevice = getDevice(deviceId);
        if (!currentDevice?.auto_reject_calls) continue;

        console.log(
          `📵 Auto-rejecting call from ${call.from} (callId: ${call.id}) for device ${deviceId}`
        );
        try {
          await sock.rejectCall(call.id, call.from);
          console.log(`✅ Call rejected: ${call.id}`);
        } catch (err) {
          console.warn(`⚠️ Failed to reject call ${call.id}:`, err?.message || err);
        }
      }
    });

    // Message handler
    sock.ev.on("messages.upsert", async ({ messages, type }) => {
      const [firstMessage] = messages;
      if (firstMessage) {
        // console.log(
        //   `📥 messages.upsert (${type}) from ${firstMessage.key?.remoteJid || "unknown"}:`,
        //   JSON.stringify(firstMessage, null, 2)
        // );
      }
      if (type !== "notify") return;

      for (const msg of messages) {
        if (!msg.message) continue;

        const from = msg.key.remoteJid;
        const messageText =
          msg.message.conversation ||
          msg.message.extendedTextMessage?.text ||
          "";

        // Always log to storage
        logMessage(deviceId, from, messageText, "received", "success", {
          source: "received",
        });

        const isFromMe = Boolean(msg.key?.fromMe);
        if (!isFromMe) {
          console.log(`📨 Message from ${from}: ${messageText}`);

          if (onMessage) onMessage(from, messageText, msg);
          await handleAutoReply(deviceId, sock, from, messageText);
        } else {
          if (onMessage) onMessage(from, messageText, msg);
        }
      }
    });

    updateDevice(deviceId, { status: "connecting" });

    return { success: true, message: "Connection started" };
  } catch (error) {
    const normalizedMessage =
      (error && typeof error === "object" && error.message) ||
      (typeof error === "string" && error) ||
      "Unknown error starting device";
    console.error(
      `❌ Error starting device ${deviceId}:`,
      normalizedMessage,
      error?.stack || error
    );
    updateDevice(deviceId, { status: "error" });
    return { success: false, message: normalizedMessage };
  }
}

/**
 * Stop WhatsApp connection
 */
async function stopDevice(deviceId, options = {}) {
  const { logout = true, cleanup = logout, closeSocket = true } = options;
  const sock = activeConnections.get(deviceId);
  clearQRCodeExpiry(deviceId);
  autoReconnectBlocked.add(deviceId);

  if (sock) {
    try {
      if (logout) {
        await sock.logout();
      } else if (closeSocket) {
        try {
          if (sock.ws && typeof sock.ws.close === "function") {
            sock.ws.close();
          } else if (typeof sock.close === "function") {
            sock.close();
          } else if (typeof sock.end === "function") {
            sock.end();
          }
        } catch (closeError) {
          console.warn(
            `⚠️ Failed to close socket for ${deviceId}:`,
            closeError?.message || closeError
          );
        }
      }
    } catch (error) {
      console.warn(
        `⚠️ Logout failed for ${deviceId}:`,
        error?.message || error
      );
    } finally {
      activeConnections.delete(deviceId);
      updateDevice(deviceId, { status: "disconnected", qr_code: null });
      if (cleanup) {
        cleanupSessionDir(deviceId);
      }
      console.log(`🛑 Stopped device: ${deviceId}`);
      reconnectAttemptCount.delete(deviceId);
    }
    return { success: true };
  }

  console.warn(`⚠️ stopDevice called but ${deviceId} had no active socket.`);
  updateDevice(deviceId, { status: "disconnected", qr_code: null });
  reconnectAttemptCount.delete(deviceId);
  return { success: true, message: "Device already disconnected" };
}

/**
 * Send message via WhatsApp
 */
// options.media = { url, type: "image"|"document", fileName, mimetype };
// teks pesan menjadi caption lampiran.
function buildMessageContent(message, media) {
  if (!media?.url) return { text: message };
  let urlPath = "";
  try {
    urlPath = new URL(media.url).pathname;
  } catch (_) {}
  const ext = path.extname(urlPath).toLowerCase();
  const isImage =
    media.type === "image" ||
    String(media.mimetype || "").startsWith("image/") ||
    (media.type !== "document" && [".jpg", ".jpeg", ".png", ".webp"].includes(ext));
  const caption = message || undefined;
  if (isImage) {
    return { image: { url: media.url }, caption };
  }
  const mimetype =
    media.mimetype || (ext === ".pdf" ? "application/pdf" : "application/octet-stream");
  return {
    document: { url: media.url },
    mimetype,
    fileName: media.fileName || decodeURIComponent(path.basename(urlPath)) || "lampiran",
    caption,
  };
}

async function sendMessage(deviceId, phone, message, options = {}) {
  console.log(`📤 Attempting to send message from device: ${deviceId}`);
  console.log(`📤 Active connections count: ${activeConnections.size}`);
  console.log(
    `📤 Device in active connections: ${activeConnections.has(deviceId)}`
  );

  const sock = activeConnections.get(deviceId);

  if (!sock) {
    const device = getDevice(deviceId);
    console.error(
      `❌ Device ${deviceId} (${device?.name}) not connected to socket`
    );
    console.error(`❌ Database status: ${device?.status}`);
    console.error(
      `❌ Active connections IDs:`,
      Array.from(activeConnections.keys())
    );
    throw new Error(`Device not connected. Please reconnect the device first.`);
  }

  try {
    console.log(`📤 Sending to phone: ${phone}`);

    // Format phone number
    const jid = phone.includes("@") ? phone : `${phone}@s.whatsapp.net`;

    await sock.sendMessage(jid, buildMessageContent(message, options.media));

    console.log(`✅ Message sent successfully to ${phone}`);

    // Log message
    logMessage(deviceId, phone, message, "sent", "success", {
      fromMe: true,
      allowFromMe: true,
      source: options.source || "manual",
    });

    return { success: true };
  } catch (error) {
    console.error("❌ Send message error:", error);
    console.error("❌ Error details:", {
      name: error.name,
      message: error.message,
      stack: error.stack,
    });
    logMessage(deviceId, phone, message, "sent", "failed", {
      fromMe: true,
      allowFromMe: true,
      source: options.source || "manual",
    });
    throw error;
  }
}

// Cek nomor terdaftar di WhatsApp. true/false; null bila tidak bisa dipastikan
// (mis. timeout) agar pengiriman tetap dicoba.
async function checkNumberOnWhatsApp(deviceId, phone) {
  const sock = activeConnections.get(deviceId);
  if (!sock || typeof sock.onWhatsApp !== "function") return null;
  const jid = phone.includes("@") ? phone : `${phone}@s.whatsapp.net`;
  try {
    const result = await Promise.race([
      sock.onWhatsApp(jid),
      new Promise((resolve) => setTimeout(() => resolve(undefined), 10000)),
    ]);
    if (!Array.isArray(result)) return null;
    return Boolean(result[0]?.exists);
  } catch (_) {
    return null;
  }
}

function isDeviceOnline(deviceId) {
  return activeConnections.has(deviceId) && getDevice(deviceId)?.status === "connected";
}

async function sendTypingStatus(deviceId, target) {
  const sock = activeConnections.get(deviceId);
  if (!sock) {
    throw new Error("Device not connected");
  }

  const jid = target.includes("@") ? target : `${target}@s.whatsapp.net`;
  await sock.sendPresenceUpdate("composing", jid);
  await delay(800);
  await sock.sendPresenceUpdate("paused", jid);
}

/**
 * Get device connection status
 */
function getConnectionStatus(deviceId) {
  const isConnected = activeConnections.has(deviceId);
  const device = getDevice(deviceId);

  return {
    connected: isConnected,
    status: device?.status || "unknown",
    phone: device?.phone || null,
  };
}

/**
 * Get profile data for connected device
 */
function getDeviceProfile(deviceId) {
  const sock = activeConnections.get(deviceId);
  const device = getDevice(deviceId);
  if (!sock) {
    return {
      jid: device?.jid || "",
      phone: device?.phone || null,
      displayName: device?.name || "WhatsApp",
      pictureUrl: null,
      notifyName: null,
      connected: false,
      status: device?.status || "disconnected",
      fallback: true,
    };
  }

  const contact = sock.user || {};
  const jid = contact.id || "";
  const phone = jid.split(":")[0] || "";
  const displayName =
    contact.name || contact.notify || contact.verifiedName || "WhatsApp";
  const pictureUrl =
    contact.pictureUrl ||
    contact.imgUrl ||
    contact.avatar ||
    contact.profilePicture ||
    null;
  return {
    jid,
    phone,
    displayName,
    pictureUrl,
    notifyName: contact.notify || null,
    connected: true,
    status: device?.status || "connected",
  };
}

/**
 * Auto-reply handler
 */
async function handleAutoReply(deviceId, sock, from, messageText) {
  const device = getDevice(deviceId);

  if (!device || !device.auto_reply_enabled) {
    return;
  }

  const autoReplies = ensureStorage()
    .getAutoReplies(deviceId)
    .filter((rule) => rule.is_active);

  for (const rule of autoReplies) {
    const keywordRaw = (rule.keyword || "").toLowerCase();
    const messageNormalized = messageText.toLowerCase().trim();
    if (!keywordRaw) continue;

    const scope = (rule.scope || "both").toLowerCase();
    const isGroup = from?.endsWith("@g.us");
    if (scope === "personal" && isGroup) {
      continue;
    }
    if (scope === "group" && !isGroup) {
      continue;
    }

    if (!from?.endsWith("@s.whatsapp.net") && !from?.endsWith("@g.us")) {
      console.log(
        `⚠️ Skip auto-reply for ${from} because it is not a personal/group JID`
      );
      continue;
    }

    const matchType = (rule.match_type || "contains").toLowerCase();
    const matches =
      matchType === "exact"
        ? messageNormalized === keywordRaw
        : messageNormalized.includes(keywordRaw);

    if (!matches) {
      continue;
    }

    console.log(`🤖 Auto-reply triggered for keyword: ${keywordRaw}`);

    try {
      const replyText = rule.reply_message || "";
      const typingSpeed = 120;
      const minDelay = 500;
      const maxDelay = 3200;
      const baseDelay = Math.min(
        Math.max(replyText.length * typingSpeed, minDelay),
        maxDelay
      );
      const jitter = Math.floor(Math.random() * 500);
      const composeDelay = baseDelay + jitter;

      await sock.sendPresenceUpdate("composing", from);
      await delay(composeDelay);
      await sock.sendPresenceUpdate("paused", from);

      await sock.sendMessage(from, { text: rule.reply_message });
      logMessage(deviceId, from, rule.reply_message, "auto_reply", "success", {
        fromMe: true,
        allowFromMe: true,
        source: "auto_reply",
      });
    } catch (error) {
      console.error("❌ Auto-reply error:", error);
    }

    break; // Only send first matching reply
  }
}

/**
 * Log message to database
 */
function logMessage(deviceId, phone, message, type, status, options = {}) {
  const { fromMe = false, allowFromMe = false } = options;
  if (fromMe && !allowFromMe) {
    return;
  }

  if (!isPersonalOrGroupJid(phone)) {
    return;
  }

  const device = getDevice(deviceId);
  const devicePhoneKey = normalizePhoneKey(device?.phone);
  const targetPhoneKey = normalizePhoneKey(phone);
  if (devicePhoneKey && targetPhoneKey && devicePhoneKey === targetPhoneKey) {
    return;
  }

  ensureStorage().logMessage({
    device_id: deviceId,
    phone,
    message,
    type,
    status,
    source: options.source,
  });
}

function updateScheduleLastRun(scheduleId, timestamp) {
  ensureStorage().updateSchedule(scheduleId, { last_run: timestamp });
}

function updateScheduleStatus(scheduleId, status) {
  ensureStorage().updateSchedule(scheduleId, { last_status: status });
}

function clearMessageLogs(deviceId, olderThanDays = 0) {
  ensureStorage().clearMessageLogs(olderThanDays);
  return { success: true };
}

function getAutoReplies(deviceId) {
  return ensureStorage().getAutoReplies(deviceId);
}

function addAutoReply(
  deviceId,
  keyword,
  replyMessage,
  scope = "both",
  matchType = "contains"
) {
  return ensureStorage().addAutoReply({
    device_id: deviceId,
    keyword,
    reply_message: replyMessage,
    scope,
    match_type: matchType,
    is_active: true,
  });
}

function deleteAutoReply(replyId) {
  ensureStorage().deleteAutoReply(replyId);
  return { success: true };
}

function toggleAutoReply(replyId, isActive) {
  const reply = ensureStorage().toggleAutoReply(replyId, isActive);
  return { success: !!reply };
}

/**
 * Get schedules for a device
 */
function getSchedules(deviceId) {
  return ensureStorage().getSchedules(deviceId);
}

/**
 * Add schedule
 */
function addSchedule(
  deviceId,
  scheduleName,
  cronExpression,
  message,
  recipients
) {
  const { v4: uuidv4 } = require("uuid");
  const id = uuidv4();
  return ensureStorage().addSchedule({
    id,
    device_id: deviceId,
    schedule_name: scheduleName,
    cron_expression: cronExpression,
    message,
    recipients: JSON.stringify(recipients),
  });
}

/**
 * Delete schedule
 */
function deleteSchedule(scheduleId) {
  ensureStorage().deleteSchedule(scheduleId);
  return { success: true };
}

/**
 * Get message logs
 */
function getMessageLogs(deviceId, limit = 100) {
  return ensureStorage().getMessageLogs(deviceId, limit);
}

function isDatabaseReady() {
  return databaseReady && !!storage;
}

module.exports = {
  initDatabase,
  getDevices,
  getDevice,
  createDevice,
  updateDevice,
  deleteDevice,
  startDevice,
  stopDevice,
  sendMessage,
  sendTypingStatus,
  checkNumberOnWhatsApp,
  isDeviceOnline,
  getWaVersionInfo,
  setWaVersionOverride,
  getConnectionStatus,
  getDeviceProfile,
  isAutoReconnectBlocked,
  getAutoReplies,
  addAutoReply,
  deleteAutoReply,
  toggleAutoReply,
  getSchedules,
  addSchedule,
  deleteSchedule,
  getMessageLogs,
  clearMessageLogs,
  updateScheduleLastRun,
  updateScheduleStatus,
  isDatabaseReady,
};
