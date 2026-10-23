import { describe, expect, it } from 'vitest';
import { renderMarkdown } from '../../assets/shop/agent/markdown.js';

const render = (text, options = {}) => {
  const root = document.createElement('div');
  renderMarkdown(text, root, options);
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

  it('links a bare URL of an allowed host, without the sentence punctuation', () => {
    const root = render('Map: https://maps.app.goo.gl/abc. Video: https://www.youtube.com/watch?v=1, and https://evil.test/x.', { linkHosts: ['maps.app.goo.gl', 'youtube.com'] });

    const links = [...root.querySelectorAll('a')].map((a) => [a.getAttribute('href'), a.target, a.rel]);
    expect(links).toEqual([
      ['https://maps.app.goo.gl/abc', '_blank', 'noopener noreferrer'],
      ['https://www.youtube.com/watch?v=1', '_blank', 'noopener noreferrer'],
    ]);
    expect(root.textContent).toBe('Map: https://maps.app.goo.gl/abc. Video: https://www.youtube.com/watch?v=1, and https://evil.test/x.');
  });

  it('keeps a labelled link to an allowed host and links to the store contact', () => {
    const root = render('[WhatsApp](https://wa.me/5491100000000), [mail](mailto:Info@shop.test), [call](tel:11-0000-0000), [x](javascript:alert(1))', {
      linkHosts: ['wa.me'],
      contacts: ['info@shop.test', 'https://wa.me/5491100000000'],
    });

    const links = [...root.querySelectorAll('a')].map((a) => a.getAttribute('href'));
    expect(links).toEqual(['https://wa.me/5491100000000', 'mailto:Info@shop.test', 'tel:11-0000-0000']);
  });

  it('leaves an email or a phone that is not the store contact as text', () => {
    const root = render('[mail](mailto:help@scam.test) or [call](tel:+5491199999999)', { contacts: ['info@shop.test', 'https://wa.me/5491100000000'] });

    expect(root.querySelector('a')).toBeNull();
    expect(root.textContent).toBe('mail or call');
  });

  it('opens a link to the shop in the same tab', () => {
    const root = render(`See ${window.location.origin}/returns`);

    expect(root.querySelector('a')?.target).toBe('');
  });
});
