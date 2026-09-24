import { beforeEach, describe, expect, it } from 'vitest';
import { clearTranscript, loadTranscript, rememberPanelOpen, saveTranscript, wasPanelOpen } from '../../assets/shop/agent/transcript-store.js';

describe('transcript store', () => {
  beforeEach(() => localStorage.clear());

  it('gives the thread back only to the session that saved it', () => {
    saveTranscript('s1', [{ kind: 'user', text: 'hi' }]);

    expect(loadTranscript('s1')).toEqual([{ kind: 'user', text: 'hi' }]);
    expect(loadTranscript('s2')).toEqual([]);
  });

  it('keeps the last 40 items', () => {
    saveTranscript('s1', Array.from({ length: 50 }, (_, i) => ({ kind: 'user', text: String(i) })));

    const items = loadTranscript('s1');
    expect(items).toHaveLength(40);
    expect(items[0].text).toBe('10');
  });

  it('forgets the thread and remembers whether the panel was open', () => {
    saveTranscript('s1', [{ kind: 'user', text: 'hi' }]);
    clearTranscript();
    rememberPanelOpen(true);

    expect(loadTranscript('s1')).toEqual([]);
    expect(wasPanelOpen()).toBe(true);
  });
});
