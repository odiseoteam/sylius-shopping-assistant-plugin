import { describe, expect, it } from 'vitest';
import { describeToolCall, pendingComponent } from '../../assets/shop/agent/tool-copy.js';

const t = (key) => ({ 'tool.search_products': 'Searching…', 'tool.presenting': 'Preparing…' })[key] ?? key;

describe('describeToolCall', () => {
  it('shows the query of a search next to its label', () => {
    expect(describeToolCall('search_products', { query: ' navy tee ' }, t)).toBe('Searching · “navy tee”');
  });

  it('uses one label for every presentation tool', () => {
    expect(describeToolCall('present_products', {}, t)).toBe('Preparing…');
  });

  it('falls back to the tool name', () => {
    expect(describeToolCall('lookup_store_hours', {}, t)).toBe('lookup store hours…');
  });
});

describe('pendingComponent', () => {
  it('maps a presentation tool to the card it will render', () => {
    expect(pendingComponent('present_products')).toBe('products');
    expect(pendingComponent('search_products')).toBeNull();
  });
});
