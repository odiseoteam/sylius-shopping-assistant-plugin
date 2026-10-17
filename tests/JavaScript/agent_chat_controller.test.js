import { Application } from '@hotwired/stimulus';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import AgentChatController from '../../assets/shop/controllers/agent_chat_controller.js';

const STORAGE_KEY = 'shopping_assistant.session';

const widget = (principal) => `
  <div data-controller="agent-chat"
       data-agent-chat-i18n-value='{"card.add":"Add"}'
       data-agent-chat-principal-value="${principal}"
       data-agent-chat-session-url-value="/agent/session"
       data-agent-chat-chat-url-value="/agent/chat"
       data-agent-chat-cart-add-url-value="/agent/cart/add">
    <button data-agent-chat-target="launcher" data-action="agent-chat#toggle"></button>
    <section data-agent-chat-target="panel" hidden>
      <button data-agent-chat-target="newChat" data-action="agent-chat#startOver" hidden></button>
      <span data-agent-chat-target="status"></span>
      <template data-agent-chat-target="indicator"><i></i></template>
      <div data-agent-chat-target="thread"><div data-agent-chat-target="welcome">Welcome</div></div>
      <div data-agent-chat-target="chips" data-action="click->agent-chat#pick"><button type="button" class="agent-chip">Track my order</button></div>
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

const mount = async (principal) => {
  document.body.innerHTML = widget(principal);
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
});

describe('agent chat widget', () => {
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

  it('restores the thread on the next page', async () => {
    await mount('guest');
    await send('A navy tee');
    await vi.waitFor(() => expect(document.querySelector('.agent-product')).not.toBeNull());
    application.stop();

    await mount('guest');

    expect(document.querySelector('.agent-product')?.textContent).toContain('Navy tee');
    expect(document.querySelector('[data-agent-chat-target="welcome"]')).toBeNull();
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
