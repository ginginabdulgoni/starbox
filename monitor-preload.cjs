const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('monitorAPI', {
  onAutomationUpdate: (callback) => {
    ipcRenderer.on('automation-update', (event, payload) => {
      if (typeof callback === 'function') {
        callback(payload);
      }
    });
  },
  toggleWidth: () => ipcRenderer.send('monitor-toggle-width'),
  copyText: (value) => ipcRenderer.invoke('monitor-copy-text', value),
  triggerFetchPending: (uid) => ipcRenderer.send('monitor-trigger-fetch-pending', uid),
  checkWhatsAppConnection: (uid) => ipcRenderer.invoke('is-whatsapp-connected', uid),
  queueAction: (uid, messageId, action) => ipcRenderer.send('monitor-queue-action', uid, messageId, action),
  controlAutomation: (uid, state) => ipcRenderer.send('monitor-control-automation', uid, state),
  setInputGuardState: (uid, enabled) => ipcRenderer.invoke('set-input-guard-state', uid, enabled),
  updateAutomationSettings: (uid, settings) => ipcRenderer.send('monitor-update-settings', uid, settings),
  toggleMiniMode: (enabled) => ipcRenderer.send('monitor-toggle-mini-mode', enabled)
});
