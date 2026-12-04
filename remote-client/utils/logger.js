"use strict";

// Logger ringan untuk remote-client (di Electron main process)
// Forward ke console; di production bisa di-pipe ke file logger yang sudah ada

function jakartaTimestamp(date = new Date()) {
  const parts = Object.fromEntries(
    new Intl.DateTimeFormat("en-GB", {
      timeZone: "Asia/Jakarta",
      year: "numeric", month: "2-digit", day: "2-digit",
      hour: "2-digit", minute: "2-digit", second: "2-digit",
      hourCycle: "h23",
    }).formatToParts(date).filter((part) => part.type !== "literal").map((part) => [part.type, part.value])
  );
  return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}:${parts.second}.${String(date.getMilliseconds()).padStart(3, "0")}+07:00`;
}

function fmt(level, ...args) {
  const ts = jakartaTimestamp();
  const prefix = `[${ts}] [RemoteClient:${level.toUpperCase()}]`;
  if (level === "error") console.error(prefix, ...args);
  else console.log(prefix, ...args);
}

module.exports = {
  debug: (...a) => (process.env.NODE_ENV === "development" ? fmt("debug", ...a) : null),
  info:  (...a) => fmt("info", ...a),
  warn:  (...a) => fmt("warn", ...a),
  error: (...a) => fmt("error", ...a),
};
