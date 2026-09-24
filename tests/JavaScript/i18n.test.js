import { describe, expect, it } from 'vitest';
import { FALLBACK, translator } from '../../assets/shop/agent/i18n.js';

describe('translator', () => {
  it('prefers the dictionary the template handed over', () => {
    expect(translator({ 'card.add': 'Agregar' })('card.add')).toBe('Agregar');
  });

  it('falls back to English, then to the key', () => {
    const t = translator({});

    expect(t('card.add')).toBe(FALLBACK['card.add']);
    expect(t('card.unknown')).toBe('card.unknown');
  });
});
