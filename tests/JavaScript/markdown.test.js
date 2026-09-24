import { describe, expect, it } from 'vitest';
import { renderMarkdown } from '../../assets/shop/agent/markdown.js';

const render = (text) => {
  const root = document.createElement('div');
  renderMarkdown(text, root);
  return root;
};

describe('renderMarkdown', () => {
  it('renders emphasis, lists and headings as elements', () => {
    const root = render('## Picks\n\n- **Navy** tee\n- *Grey* tee');

    expect(root.querySelector('h2, h3, h4')?.textContent).toBe('Picks');
    expect(root.querySelectorAll('li')).toHaveLength(2);
    expect(root.querySelector('strong')?.textContent).toBe('Navy');
    expect(root.querySelector('em')?.textContent).toBe('Grey');
  });

  it('never turns text into HTML', () => {
    const root = render('<img src=x onerror="alert(1)"> and <script>alert(1)</script>');

    expect(root.querySelector('img, script')).toBeNull();
    expect(root.textContent).toContain('<script>');
  });

  it('keeps links to the shop and drops the rest', () => {
    const root = render('[Returns](/returns) and [elsewhere](https://example.com/x)');

    const links = [...root.querySelectorAll('a')].map((a) => a.getAttribute('href'));
    expect(links).toEqual(['/returns']);
    expect(root.textContent).toContain('elsewhere');
  });
});
