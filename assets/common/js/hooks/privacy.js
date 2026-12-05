const { useSyncExternalStore } = require('react');

// State lives in localStorage + a window event, not in module scope: every Encore entry (shell, each page)
// bundles its own copy of this module, so only window/localStorage are shared between React roots.
const KEY = 'nompaw.privacy';
const EVENT = 'nompaw:privacy';
const MASK = '••••';

function isPrivate() {
    try { return localStorage.getItem(KEY) === '1'; } catch (e) { return false; }
}

function setPrivate(value) {
    try { localStorage.setItem(KEY, value ? '1' : '0'); } catch (e) {}
    window.dispatchEvent(new Event(EVENT));
}

function subscribe(callback) {
    window.addEventListener(EVENT, callback);
    window.addEventListener('storage', callback);
    return () => {
        window.removeEventListener(EVENT, callback);
        window.removeEventListener('storage', callback);
    };
}

// Call in a page's root component so the whole subtree re-renders when the eye is toggled.
function usePrivacy() {
    return useSyncExternalStore(subscribe, isPrivate);
}

module.exports = { isPrivate, setPrivate, usePrivacy, MASK };
