import { Application, Controller } from '@hotwired/stimulus';
import { afterEach, beforeEach, describe, expect, it, onTestFinished, vi } from 'vitest';
import { saveTranscript } from '../../assets/shop/agent/transcript-store.js';
import AgentChatController from '../../assets/shop/controllers/agent_chat_controller.js';

const STORAGE_KEY = 'shopping_assistant.session';

const widget = (principal, extra = '') => `
  <div data-controller="agent-chat" ${extra}
       data-agent-chat-i18n-value='{"card.add":"Add","card.rating":"%rating% out of 5, %count% reviews","card.retry":"Retry","error.http.turn_failed":"Something went wrong.","error.http.too_many_messages":"Too fast.","error.js.unanswered":"Unanswered.","error.limit.month":"Not available for now.","error.closed.text":"Write to us."}'
       data-agent-chat-principal-value="${principal}"
       data-agent-chat-session-url-value="/agent/session"
       data-agent-chat-chat-url-value="/agent/chat"
       data-agent-chat-cart-add-url-value="/agent/cart/add">
    <div data-agent-chat-target="nudge" hidden>
      <button class="nudge-close" data-action="agent-chat#dismissNudge"></button>
    </div>
    <button data-agent-chat-target="launcher" data-action="agent-chat#toggle"></button>
    <section data-agent-chat-target="panel" hidden>
      <button data-agent-chat-target="newChat" data-action="agent-chat#startOver" hidden></button>
      <span data-agent-chat-target="status"></span>
      <template data-agent-chat-target="indicator"><i></i></template>
      <div data-agent-chat-target="thread" data-action="scroll->agent-chat#trackScroll">
        <div data-agent-chat-target="brand">Logo</div>
        <div data-agent-chat-target="welcome">Welcome</div>
        <div data-agent-chat-target="chips" data-action="click->agent-chat#pick"><button type="button" class="agent-chip">Track my order</button></div>
      </div>
      <button type="button" data-agent-chat-target="jump" data-action="agent-chat#jump"></button>
      <form data-agent-chat-target="form" data-action="agent-chat#send">
        <textarea data-agent-chat-target="input"></textarea>
        <button type="submit" data-agent-chat-target="submit"></button>
      </form>
    </section>
  </div>`;

const sse = (...events) => {
  const body = events.map(([event, data]) => `event: ${event}\ndata: ${JSON.stringify(data)}\n\n`).join('');
  return new Response(new ReadableStream({
    start(controller) {
      controller.enqueue(new TextEncoder().encode(body));
      controller.close();
    },
  }), { status: 200, headers: { 'Content-Type': 'text/event-stream' } });
};

const product = { product_id: 'Navy_Tee', title: 'Navy tee', price: 20, currency: 'USD', in_stock: true, url: '/products/navy-tee' };

let application;

const mount = async (principal, extra = '') => {
  document.body.innerHTML = widget(principal, extra);
  application = Application.start();
  application.register('agent-chat', AgentChatController);
  await vi.waitFor(() => expect(application.controllers).toHaveLength(1));
};

const send = async (text) => {
  document.querySelector('textarea').value = text;
  document.querySelector('form').dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
};

beforeEach(() => {
  localStorage.clear();
  sessionStorage.clear();
  globalThis.fetch = vi.fn(async (url) => {
    if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });

    return sse(
      ['text_delta', { text: 'Here is a **navy** tee.' }],
      ['ui', { component: 'products', payload: { picks: [product] }, stream_id: 'tu-1' }],
      ['turn_complete', {}],
    );
  });
});

afterEach(() => {
  application?.stop();
  document.body.innerHTML = '';
  delete window.bootstrap;
  delete window.matchMedia;
  vi.restoreAllMocks();
});

const CONTACT = `data-agent-chat-contact-links-value='{"email":{"label":"info@shop.test","url":"mailto:info@shop.test"},"whatsapp":{"label":"WhatsApp","url":"https://wa.me/5491100000000"},"phone":{"label":"Call","url":"tel:+5491100000000","detail":"Mon to Fri"}}'`;

const failWith = (error) => {
  globalThis.fetch = vi.fn(async (url) => {
    if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });

    return sse(['error', error], ['turn_complete', {}]);
  });
};

describe('agent chat widget', () => {
  it('closes the chat with the store contact when a cap is reached', async () => {
    failWith({ code: 'budget_exceeded', message: 'limit', limit: 'month' });
    await mount('guest', CONTACT);
    await send('Trees');

    await vi.waitFor(() => expect(document.querySelector('.agent-closed')).not.toBeNull());
    const closed = document.querySelector('.agent-closed');
    expect(document.querySelector('form').hidden).toBe(true);
    expect(closed.querySelector('.agent-closed__title').textContent).toBe('Not available for now.');
    expect(closed.querySelector('.agent-closed__text').textContent).toBe('Write to us.');
    const [email, whatsapp, call] = closed.querySelectorAll('.agent-closed__link');
    expect([email.textContent, email.getAttribute('href'), email.target, email.dataset.contact]).toEqual(['info@shop.test', 'mailto:info@shop.test', '', 'email']);
    expect(email.classList.contains('agent-closed__link--primary')).toBe(true);
    expect([whatsapp.getAttribute('href'), whatsapp.rel]).toEqual(['https://wa.me/5491100000000', 'noopener noreferrer']);
    expect(whatsapp.classList.contains('agent-closed__link--primary')).toBe(false);
    expect([call.textContent, call.getAttribute('href')]).toEqual(['Call', 'tel:+5491100000000']);
    expect(closed.querySelector('.agent-closed__detail').textContent).toBe('Mon to Fri');
    expect(document.querySelector('.agent-error')).toBeNull();

    globalThis.fetch.mockClear();
    await send('Again');
    expect(globalThis.fetch).not.toHaveBeenCalled();
  });

  it('asks the server again after a reload instead of staying closed', async () => {
    failWith({ code: 'budget_exceeded', message: 'limit', limit: 'session' });
    await mount('guest', CONTACT);
    await send('Trees');
    await vi.waitFor(() => expect(document.querySelector('.agent-closed')).not.toBeNull());

    application.stop();
    await mount('guest', CONTACT);

    await vi.waitFor(() => expect(document.querySelector('.agent-error')).not.toBeNull());
    expect(document.querySelector('.agent-closed')).toBeNull();
    expect(document.querySelector('form').hidden).toBe(false);
    expect(document.querySelector('.agent-error__text').textContent).toBe('Unanswered. Retry');
    expect(document.querySelector('.agent-error__retry')).not.toBeNull();
  });

  it('keeps the retry and the composer when the turn failed', async () => {
    failWith({ code: 'turn_failed', message: 'failed' });
    await mount('guest', CONTACT);
    await send('Trees');

    await vi.waitFor(() => expect(document.querySelector('.agent-error')).not.toBeNull());
    const error = document.querySelector('.agent-error');
    expect(error.classList.contains('agent-error--retry')).toBe(true);
    expect(error.textContent).toContain('Something went wrong.');
    expect(error.querySelector('.agent-error__retry')).not.toBeNull();
    expect(document.querySelector('.agent-closed')).toBeNull();
    expect(document.querySelector('form').hidden).toBe(false);
  });

  it('retries in place, without repeating the question', async () => {
    const bodies = [];
    let calls = 0;
    globalThis.fetch = vi.fn(async (url, init) => {
      if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });
      bodies.push(JSON.parse(init.body));
      calls += 1;

      return calls === 1
        ? sse(['error', { code: 'turn_failed', message: 'failed' }], ['turn_complete', {}])
        : sse(['text_delta', { text: 'Cheaper ones.' }], ['turn_complete', {}]);
    });
    await mount('guest');
    await send('Cheaper ones');
    await vi.waitFor(() => expect(document.querySelector('.agent-error__retry')).not.toBeNull());

    document.querySelector('.agent-error__retry').click();

    await vi.waitFor(() => expect(document.querySelector('.agent-text')?.textContent).toBe('Cheaper ones.'));
    expect(document.querySelectorAll('.agent-user')).toHaveLength(1);
    expect(document.querySelector('.agent-error')).toBeNull();
    expect(bodies.map((body) => body.retry ?? false)).toEqual([false, true]);
    expect(bodies[1].message).toBe('Cheaper ones');
  });

  it('keeps the retry only on the last reply', async () => {
    failWith({ code: 'turn_failed', message: 'failed' });
    await mount('guest');
    await send('Trees');
    await vi.waitFor(() => expect(document.querySelectorAll('.agent-error')).toHaveLength(1));
    await send('Lights');

    await vi.waitFor(() => expect(document.querySelectorAll('.agent-error')).toHaveLength(2));
    const [first, second] = document.querySelectorAll('.agent-error');
    expect(first.querySelector('.agent-error__retry')).toBeNull();
    expect(second.querySelector('.agent-error__retry')).not.toBeNull();
  });

  it('asks to wait, with no retry, when messages come too fast', async () => {
    failWith({ code: 'too_many_messages', message: 'slow down' });
    await mount('guest');
    await send('Trees');

    await vi.waitFor(() => expect(document.querySelector('.agent-error--wait')).not.toBeNull());
    expect(document.querySelector('.agent-error').textContent).toBe('Too fast.');
    expect(document.querySelector('.agent-error__retry')).toBeNull();
  });

  it('marks a dropped connection apart', async () => {
    globalThis.fetch = vi.fn(async (url) => {
      if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });

      throw new TypeError('Failed to fetch');
    });
    await mount('guest');
    await send('Trees');

    await vi.waitFor(() => expect(document.querySelector('.agent-error--offline')).not.toBeNull());
    expect(document.querySelector('.agent-error__retry')).not.toBeNull();
  });

  it('keeps the contact links in a reply clickable', async () => {
    globalThis.fetch = vi.fn(async (url) => {
      if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });

      return sse(['text_delta', { text: '[Chat](https://wa.me/5491100000000), [call](tel:11-0000-0000) or [other](https://wa.me.evil.test/x)' }], ['turn_complete', {}]);
    });
    await mount('guest', CONTACT);
    await send('Help');

    await vi.waitFor(() => expect(document.querySelectorAll('[data-agent-chat-target="thread"] a')).toHaveLength(2));
    const links = [...document.querySelectorAll('[data-agent-chat-target="thread"] a')].map((a) => a.getAttribute('href'));
    expect(links).toEqual(['https://wa.me/5491100000000', 'tel:11-0000-0000']);
  });

  it('closes without buttons when the channel has no contact', async () => {
    failWith({ code: 'budget_exceeded', message: 'limit', limit: 'month' });
    await mount('guest');
    await send('Trees');

    await vi.waitFor(() => expect(document.querySelector('.agent-closed')).not.toBeNull());
    expect(document.querySelector('.agent-closed__text').textContent).toBe('Write to us.');
    expect(document.querySelector('.agent-closed__link')).toBeNull();
  });

  it('opens a session, streams the reply and renders the card', async () => {
    await mount('guest');
    await send('A navy tee');

    await vi.waitFor(() => expect(document.querySelector('.agent-product')).not.toBeNull());
    expect(document.querySelector('.agent-text strong')?.textContent).toBe('navy');
    expect(document.querySelector('.agent-product')?.textContent).toContain('Navy tee');
    expect(JSON.parse(localStorage.getItem(STORAGE_KEY))).toEqual({ id: 'session-1', principal: 'guest' });
  });

  it('starts a new conversation from the header', async () => {
    await mount('guest');
    const button = document.querySelector('[data-agent-chat-target="newChat"]');
    expect(button.hidden).toBe(true);

    await send('A navy tee');
    await vi.waitFor(() => expect(document.querySelector('.agent-product')).not.toBeNull());
    expect(button.hidden).toBe(false);

    button.click();

    expect(document.querySelector('.agent-user')).toBeNull();
    expect(document.querySelector('[data-agent-chat-target="welcome"]')?.textContent).toBe('Welcome');
    expect(document.querySelector('.agent-chip')?.textContent).toBe('Track my order');
    expect(localStorage.getItem(STORAGE_KEY)).toBeNull();
    expect(button.hidden).toBe(true);

    globalThis.fetch.mockClear();
    await send('A red cap');
    await vi.waitFor(() => expect(globalThis.fetch).toHaveBeenCalledWith('/agent/session', expect.anything()));
    expect(document.querySelectorAll('.agent-user')).toHaveLength(1);
  });

  it('shows the suggestions below the latest answer', async () => {
    globalThis.fetch.mockImplementation(async (url) => {
      if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });

      return sse(
        ['text_delta', { text: 'Here is a tee.' }],
        ['ui', { component: 'suggestions', payload: { suggestions: ['In red?', 'Shipping cost'] } }],
        ['turn_complete', {}],
      );
    });
    await mount('guest');
    await send('A tee');

    await vi.waitFor(() => expect(document.querySelectorAll('.agent-chip')).toHaveLength(2));
    const thread = document.querySelector('[data-agent-chat-target="thread"]');
    expect(thread.lastElementChild).toBe(document.querySelector('[data-agent-chat-target="chips"]'));
    expect(thread.firstElementChild.textContent).toBe('Logo');
  });

  it('keeps the logo when a new conversation starts', async () => {
    await mount('guest');
    await send('A navy tee');
    await vi.waitFor(() => expect(document.querySelector('.agent-product')).not.toBeNull());

    document.querySelector('[data-agent-chat-target="newChat"]').click();

    const thread = document.querySelector('[data-agent-chat-target="thread"]');
    expect([...thread.children].map((node) => node.dataset.agentChatTarget)).toEqual(['brand', 'welcome', 'chips']);
  });

  const scrollTo = (y) => {
    Object.defineProperty(window, 'scrollY', { value: y, configurable: true });
    window.dispatchEvent(new Event('scroll'));
  };
  const onPhone = (phone) => {
    window.matchMedia = (query) => ({ matches: phone && query.includes('max-width'), media: query });
  };

  it('keeps the launcher a pill on a desktop, however far the reader scrolls', async () => {
    onPhone(false);
    await mount('guest');
    const launcher = document.querySelector('[data-agent-chat-target="launcher"]');

    scrollTo(200);
    scrollTo(400);
    expect(launcher.classList.contains('is-folded')).toBe(false);
    scrollTo(0);
  });

  it('folds the launcher on a phone while the reader scrolls down, and opens it going back up', async () => {
    onPhone(true);
    await mount('guest');
    const launcher = document.querySelector('[data-agent-chat-target="launcher"]');

    // The browser restoring the position is no reader.
    scrollTo(5000);
    scrollTo(5060);
    expect(launcher.classList.contains('is-folded')).toBe(false);
    scrollTo(5120);
    expect(launcher.classList.contains('is-folded')).toBe(true);

    // A small move back up is still reading; a real one opens it.
    scrollTo(5090);
    expect(launcher.classList.contains('is-folded')).toBe(true);
    scrollTo(5040);
    expect(launcher.classList.contains('is-folded')).toBe(false);
    scrollTo(0);
    onPhone(false);
  });

  it('opens the folded launcher once the reader stops scrolling', async () => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
    onPhone(true);
    await mount('guest');
    const launcher = document.querySelector('[data-agent-chat-target="launcher"]');

    scrollTo(60);
    scrollTo(120);
    expect(launcher.classList.contains('is-folded')).toBe(true);
    vi.advanceTimersByTime(1500);
    expect(launcher.classList.contains('is-folded')).toBe(false);
    vi.useRealTimers();
    scrollTo(0);
    onPhone(false);
  });

  it('shows the nudge a few seconds into a product or category page, until its X closes it for the visit', async () => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
    await mount('guest', 'data-agent-chat-nudge-value="true"');
    const nudge = () => document.querySelector('[data-agent-chat-target="nudge"]');

    vi.advanceTimersByTime(5000);
    expect(nudge().hidden).toBe(true);
    vi.advanceTimersByTime(1000);
    expect(nudge().hidden).toBe(false);

    document.querySelector('.nudge-close').click();
    expect(nudge().hidden).toBe(true);

    // The next page of the visit leaves it closed.
    application.stop();
    await mount('guest', 'data-agent-chat-nudge-value="true"');
    vi.advanceTimersByTime(6000);
    expect(nudge().hidden).toBe(true);
    vi.useRealTimers();
  });

  it('keeps the nudge off the other pages', async () => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
    await mount('guest');

    vi.advanceTimersByTime(10000);
    expect(document.querySelector('[data-agent-chat-target="nudge"]').hidden).toBe(true);
    vi.useRealTimers();
  });

  it('hides the nudge for the visit once the chat opens', async () => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
    await mount('guest', 'data-agent-chat-nudge-value="true"');
    vi.advanceTimersByTime(6000);

    document.querySelector('[data-agent-chat-target="launcher"]').click();
    expect(document.querySelector('[data-agent-chat-target="nudge"]').hidden).toBe(true);
    expect(sessionStorage.getItem('shopping_assistant.nudge_dismissed')).toBe('1');
    vi.useRealTimers();
  });

  it('shows the products in a carousel with their rating', async () => {
    globalThis.fetch = vi.fn(async (url) => {
      if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });

      return sse(
        ['ui', { component: 'products', payload: { picks: [{ ...product, rating: 4.8, review_count: 126 }, ...['Red_Tee', 'Blue_Tee', 'Green_Tee'].map((id) => ({ ...product, product_id: id }))] }, stream_id: 'tu-1' }],
        ['turn_complete', {}],
      );
    });
    await mount('guest');
    await send('Tees');
    await vi.waitFor(() => expect(document.querySelectorAll('.agent-product')).toHaveLength(4));

    expect(document.querySelector('.agent-carousel .agent-products--carousel')).not.toBeNull();
    const [rated, ...unrated] = document.querySelectorAll('.agent-product__rating');
    expect(rated.textContent).toBe('★ 4.8 (126)');
    expect(rated.getAttribute('aria-label')).toBe('4.8 out of 5, 126 reviews');
    // The tiles without reviews keep the line, empty, so prices line up; in the wide window's
    // rows of three, the row without ratings drops it.
    expect(unrated.map((line) => [line.textContent, line.className])).toEqual([
      ['', 'agent-product__rating'],
      ['', 'agent-product__rating'],
      ['', 'agent-product__rating is-blank-row'],
    ]);
  });

  it('shows the jump button while the reader is above the latest message', async () => {
    await mount('guest');
    const thread = document.querySelector('[data-agent-chat-target="thread"]');
    const jump = document.querySelector('[data-agent-chat-target="jump"]');
    Object.defineProperty(thread, 'scrollHeight', { value: 1000 });
    Object.defineProperty(thread, 'clientHeight', { value: 400 });
    thread.scrollTo = vi.fn();

    Object.defineProperty(thread, 'scrollTop', { value: 100, writable: true });
    thread.dispatchEvent(new Event('scroll'));
    expect(jump.classList.contains('is-shown')).toBe(true);

    jump.click();
    expect(jump.classList.contains('is-shown')).toBe(false);
    expect(thread.scrollTo).toHaveBeenCalledWith(expect.objectContaining({ top: 1000 }));

    // The smooth scroll passes through the middle: the button stays hidden.
    thread.dispatchEvent(new Event('scroll'));
    expect(jump.classList.contains('is-shown')).toBe(false);
  });

  it('stops following a long answer once its start reaches the top', async () => {
    let release;
    globalThis.fetch = vi.fn(async (url) => {
      if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });

      return new Response(new ReadableStream({
        start(controller) {
          const frame = (event, data) => controller.enqueue(new TextEncoder().encode(`event: ${event}\ndata: ${JSON.stringify(data)}\n\n`));
          frame('text_delta', { text: 'A long answer.' });
          release = () => {
            frame('text_delta', { text: ' More of it.' });
            frame('turn_complete', {});
            controller.close();
          };
        },
      }), { headers: { 'Content-Type': 'text/event-stream' } });
    });
    await mount('guest');
    const thread = document.querySelector('[data-agent-chat-target="thread"]');
    const jump = document.querySelector('[data-agent-chat-target="jump"]');
    Object.defineProperty(thread, 'scrollHeight', { value: 1000 });
    Object.defineProperty(thread, 'clientHeight', { value: 400 });
    // The answer starts 300 px down the thread.
    const rect = Element.prototype.getBoundingClientRect;
    vi.spyOn(Element.prototype, 'getBoundingClientRect').mockImplementation(function () {
      return this.classList.contains('agent-turn') ? { ...rect.call(this), top: 300 - thread.scrollTop } : rect.call(this);
    });

    await send('Tell me everything');
    await vi.waitFor(() => expect(release).toBeTypeOf('function'));
    await vi.waitFor(() => expect(thread.scrollTop).toBe(288));
    expect(jump.classList.contains('is-shown')).toBe(true);

    // The rest streams below without moving the thread.
    release();
    await vi.waitFor(() => expect(document.querySelector('.agent-turn').textContent).toContain('More of it.'));
    expect(thread.scrollTop).toBe(288);
  });

  it('restores the thread on the next page', async () => {
    await mount('guest');
    await send('A navy tee');
    await vi.waitFor(() => expect(document.querySelector('.agent-product')).not.toBeNull());
    application.stop();

    await mount('guest');

    expect(document.querySelector('.agent-product')?.textContent).toContain('Navy tee');
    expect(document.querySelector('[data-agent-chat-target="welcome"]')).toBeNull();
    expect(document.querySelector('.agent-chip')).toBeNull();
  });

  it('adopts the guest session after sign-in', async () => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ id: 'session-9', principal: 'guest' }));

    await mount('customer-5');
    await send('Hi again');

    await vi.waitFor(() => expect(globalThis.fetch).toHaveBeenCalledWith('/agent/chat', expect.anything()));
    expect(globalThis.fetch).not.toHaveBeenCalledWith('/agent/session', expect.anything());
    expect(JSON.parse(localStorage.getItem(STORAGE_KEY))).toEqual({ id: 'session-9', principal: 'customer-5' });
  });

  it("never picks up another customer's session", async () => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ id: 'session-7', principal: 'customer-7' }));

    await mount('customer-5');
    await send('Hi');

    await vi.waitFor(() => expect(globalThis.fetch).toHaveBeenCalledWith('/agent/session', expect.anything()));
    await vi.waitFor(() => expect(JSON.parse(localStorage.getItem(STORAGE_KEY)).principal).toBe('customer-5'));
  });

  it("opens Sylius' cart offcanvas over the chat", async () => {
    const show = vi.fn();
    window.bootstrap = { Offcanvas: { getOrCreateInstance: vi.fn(() => ({ show })) } };
    await mount('guest');
    document.body.insertAdjacentHTML('beforeend', '<div id="offcanvasCart"></div>');

    application.controllers[0].openCart();

    expect(window.bootstrap.Offcanvas.getOrCreateInstance).toHaveBeenCalledWith(document.getElementById('offcanvasCart'));
    expect(show).toHaveBeenCalled();
  });

  describe('cards of other packages', () => {
    it('hands a card it does not know to another controller on the element', async () => {
      await mount('guest');
      const [controller] = application.controllers;
      document.querySelector('[data-controller="agent-chat"]').addEventListener('agent-chat:card', (event) => {
        if (event.detail.component !== 'quote') return;
        event.detail.node.append(event.detail.chat.element('p', `Quote ${event.detail.payload.number}`));
        event.preventDefault();
      });

      const node = controller.card('quote', { number: 7 });

      expect(node.textContent).toBe('Quote 7');
      expect(node.querySelector('pre')).toBeNull();
    });

    it('shows the payload when no controller takes the card', async () => {
      await mount('guest');
      const [controller] = application.controllers;

      const node = controller.card('quote', { number: 7 });

      expect(node.querySelector('pre').textContent).toContain('"number": 7');
    });

    describe('in a restored conversation', () => {
      class QuoteController extends Controller {
        connect() {
          this.element.addEventListener('agent-chat:card', (event) => {
            event.detail.node.append(`Quote ${event.detail.payload.number}`);
            event.preventDefault();
          });
        }
      }

      const mountWithQuote = async () => {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ id: 'session-1', principal: 'guest' }));
        saveTranscript('session-1', [{ kind: 'assistant', segments: [{ type: 'ui', component: 'quote', payload: { number: 7 } }] }]);
        document.body.innerHTML = widget('guest').replace('data-controller="agent-chat"', 'data-controller="agent-chat quote"');
        application = Application.start();
        application.register('agent-chat', AgentChatController);
        application.register('quote', QuoteController);
        await vi.waitFor(() => expect(document.querySelector('.agent-card--quote')).not.toBeNull());
      };

      it('waits for the controller that draws the card, connected after the chat', async () => {
        await mountWithQuote();

        expect(document.querySelector('.agent-card--quote').textContent).toBe('Quote 7');
      });

      it('restores once when the widget reconnects before the restore', async () => {
        await mountWithQuote();
        const chat = application.getControllerForElementAndIdentifier(document.querySelector('[data-controller]'), 'agent-chat');
        document.querySelector('.agent-turn').remove();

        chat.disconnect();
        chat.connect();
        chat.disconnect();
        chat.connect();
        await Promise.resolve();

        expect(document.querySelectorAll('.agent-card--quote')).toHaveLength(1);
      });
    });
  });

  describe('activity', () => {
    const listen = () => {
      const seen = [];
      const listener = ({ detail }) => seen.push(detail);
      document.addEventListener('agent:activity', listener);
      onTestFinished(() => document.removeEventListener('agent:activity', listener));

      return seen;
    };

    it('announces that the chat opened, not that it closed', async () => {
      await mount('guest-a');
      const seen = listen();

      document.querySelector('[data-agent-chat-target="launcher"]').click();
      document.querySelector('[data-agent-chat-target="launcher"]').click();

      expect(seen).toEqual([{ action: 'open' }]);
    });

    it('announces a message without its text', async () => {
      await mount('guest-a');
      const seen = listen();

      await send('My address is secret');
      await vi.waitFor(() => expect(document.querySelector('.agent-product')).not.toBeNull());

      expect(seen[0]).toEqual({ action: 'message', source: 'typed' });
      expect(JSON.stringify(seen)).not.toContain('secret');
    });

    it('announces the products shown once the card is final', async () => {
      globalThis.fetch = vi.fn(async (url) => {
        if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });

        return sse(
          ['ui_partial', { component: 'products', payload: { picks: [product] }, stream_id: 'tu-1' }],
          ['ui', { component: 'products', payload: { picks: [product, { ...product, product_id: 'Red_Tee', title: 'Red tee', variant_code: 'Red_Tee_M' }] }, stream_id: 'tu-1' }],
          ['turn_complete', {}],
        );
      });
      await mount('guest-a');
      const seen = listen();

      await send('Tees');
      await vi.waitFor(() => expect(seen).toHaveLength(2));

      expect(seen[1]).toEqual({
        action: 'products_shown',
        products: [{ product_id: 'Navy_Tee', title: 'Navy tee' }, { product_id: 'Red_Tee_M', title: 'Red tee' }],
      });
    });

    it('does not count again the products of a restored conversation', async () => {
      await mount('guest-a');
      await send('Navy tee');
      await vi.waitFor(() => expect(document.querySelector('.agent-product')).not.toBeNull());
      application.stop();
      const seen = listen();

      await mount('guest-a');

      expect(document.querySelector('.agent-product')).not.toBeNull();
      expect(seen).toEqual([]);
    });

    it('says when the message came from a suggestion', async () => {
      await mount('guest-a');
      const seen = listen();

      document.querySelector('.agent-chip').click();

      await vi.waitFor(() => expect(seen).toEqual([{ action: 'message', source: 'chip' }]));
    });

    it('announces a click on a product with its id', async () => {
      await mount('guest-a');
      await send('Navy tee');
      await vi.waitFor(() => expect(document.querySelector('.agent-product__name')).not.toBeNull());
      const seen = listen();

      const link = document.querySelector('.agent-product__name');
      link.addEventListener('click', (event) => event.preventDefault());
      link.click();

      expect(seen).toEqual([{ action: 'product_click', product_id: 'Navy_Tee', title: 'Navy tee', url: product.url }]);
    });

    it('says what the card button put in the cart', async () => {
      const added = { product_id: 'Navy_Tee', title: 'Navy tee', price: 20, quantity: 1 };
      const stream = globalThis.fetch;
      globalThis.fetch = vi.fn(async (url, options) => (url === '/agent/cart/add'
        ? Response.json({ ok: true, cart: { item_count: 1, added } })
        : stream(url, options)));
      await mount('guest-a');
      await send('Navy tee');
      await vi.waitFor(() => expect(document.querySelector('.agent-product__add')).not.toBeNull());
      const updated = vi.fn();
      document.addEventListener('agent:cart-updated', updated, { once: true });

      document.querySelector('.agent-product__add').click();

      await vi.waitFor(() => expect(updated).toHaveBeenCalled());
      expect(updated.mock.calls[0][0].detail).toMatchObject({ source: 'button', added });
    });

    it('says what the agent put in the cart', async () => {
      const added = { product_id: 'Navy_Tee', title: 'Navy tee', price: 20, quantity: 2 };
      globalThis.fetch = vi.fn(async (url) => {
        if (url === '/agent/session') return Response.json({ session_id: 'session-1', guest: true }, { status: 201 });

        return sse(['state_update', { key: 'cart', value: { item_count: 2, added } }], ['turn_complete', {}]);
      });
      await mount('guest-a');
      const updated = vi.fn();
      document.addEventListener('agent:cart-updated', updated, { once: true });

      await send('Add two');

      await vi.waitFor(() => expect(updated).toHaveBeenCalled());
      expect(updated.mock.calls[0][0].detail).toMatchObject({ source: 'agent', added });
    });
  });

  it('leaves the cart to a shop that handles the event', async () => {
    const show = vi.fn();
    window.bootstrap = { Offcanvas: { getOrCreateInstance: vi.fn(() => ({ show })) } };
    await mount('guest');
    document.body.insertAdjacentHTML('beforeend', '<div id="offcanvasCart"></div>');
    const handle = (event) => event.preventDefault();
    document.addEventListener('agent:open-cart', handle);

    application.controllers[0].openCart();

    expect(show).not.toHaveBeenCalled();
    document.removeEventListener('agent:open-cart', handle);
  });
});
