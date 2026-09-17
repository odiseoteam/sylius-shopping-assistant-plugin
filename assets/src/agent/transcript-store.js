// Lo que el widget ya renderizó, guardado del lado del navegador para reponerlo al cambiar
// de página. Vive atado al id de sesión: otra sesión empieza en cero.

const TRANSCRIPT_KEY = 'commerce_agent.transcript';
const OPEN_KEY = 'commerce_agent.open';
const MAX_ITEMS = 40;

export function loadTranscript(sessionId) {
  try {
    const stored = JSON.parse(localStorage.getItem(TRANSCRIPT_KEY) ?? 'null');
    return stored && stored.session === sessionId && Array.isArray(stored.items) ? stored.items : [];
  } catch {
    return [];
  }
}

export function saveTranscript(sessionId, items) {
  try {
    localStorage.setItem(TRANSCRIPT_KEY, JSON.stringify({ session: sessionId, items: items.slice(-MAX_ITEMS) }));
  } catch {
    // Sin storage (o lleno) el hilo dura lo que dura la página.
  }
}

export function clearTranscript() {
  try {
    localStorage.removeItem(TRANSCRIPT_KEY);
  } catch {
    // idem
  }
}

export function wasPanelOpen() {
  try {
    return localStorage.getItem(OPEN_KEY) === '1';
  } catch {
    return false;
  }
}

export function rememberPanelOpen(open) {
  try {
    localStorage.setItem(OPEN_KEY, open ? '1' : '0');
  } catch {
    // idem
  }
}
