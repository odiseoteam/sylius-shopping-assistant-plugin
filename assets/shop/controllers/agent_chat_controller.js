import { Controller } from '@hotwired/stimulus';
import { describeToolCall, pendingComponent } from '../agent/tool-copy.js';
import { translator } from '../agent/i18n.js';
import { renderMarkdown } from '../agent/markdown.js';
import { clearTranscript, loadTranscript, rememberNudgeDismissed, rememberPanelOpen, rememberPanelWide, saveTranscript, wasNudgeDismissed, wasPanelOpen, wasPanelWide } from '../agent/transcript-store.js';

/**
 * Shopping assistant widget. Each message runs one turn over Server-Sent Events.
 *
 * A turn is a block of segments (text, card, error) with an activity line below it: shimmer
 * until the first event, then the running tool's label, then nothing once text arrives. A
 * presentation tool mounts a skeleton card that the next `ui` event of that component replaces.
 *
 * The session id is stored in localStorage with the principal (customer or guest) that opened
 * it. When a guest signs in, the server hands the session to the customer and the widget keeps
 * it; another customer in the same browser gets a new one. The rendered thread is saved after
 * each turn and restored on the next page load, since the shop is not a SPA.
 */
export default class extends Controller {
  static targets = ['panel', 'launcher', 'thread', 'brand', 'welcome', 'chips', 'form', 'input', 'submit', 'indicator', 'expand', 'cartCount', 'newChat', 'jump', 'nudge'];
  static values = {
    principal: String, sessionUrl: String, chatUrl: String, cartAddUrl: String, cartUrl: String, cartCountUrl: String, showcase: Object,
    // A page where choosing is the question (a product or a category): the nudge may show there.
    nudge: Boolean,
    // Strings translated by Symfony, plus the channel's locale and currency for prices.
    i18n: Object, locale: { type: String, default: 'en' }, currency: { type: String, default: 'USD' },
    // Where the person can go on when the assistant cannot answer: links ({label, url}) by name.
    contactLinks: Object,
    // Hosts, besides the shop's, whose links in a reply are kept.
    linkHosts: Array,
    // Values other packages' controllers read, by key.
    extensions: Object,
  };

  // Errors after which the chat cannot go on here: the composer gives way to the store's contact.
  static CLOSING_ERRORS = ['budget_exceeded', 'not_configured'];
  // Errors that pass by waiting, so they have no retry.
  static WAIT_ERRORS = ['too_many_messages', 'too_many_sessions', 'too_many_cart_changes'];
  static ERROR_ICONS = { retry: 'retry', wait: 'clock', offline: 'offline' };
  // 24×24 stroke paths; the ones in FILLED_ICONS are filled brand marks.
  static FILLED_ICONS = ['whatsapp'];
  static ICONS = {
    retry: 'M21 12a9 9 0 1 1-3-6.7L21 8M21 3v5h-5',
    clock: 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 2',
    offline: 'M2 8.5a15 15 0 0 1 20 0M5 12a10 10 0 0 1 14 0M8.5 15.5a5 5 0 0 1 7 0M12 19h.01M3 3l18 18',
    // WhatsApp's mark, from Simple Icons (CC0).
    whatsapp: 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z',
    mail: 'M5 5h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zM3 7l9 6 9-6',
    phone: 'M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z',
    link: 'M7 17 17 7M8 7h9v9',
  };

  static STORAGE_KEY = 'shopping_assistant.session';
  static STICK_PX = 96;
  static JUMP_MS = 600;
  // Room left above an answer's start once it reaches the top of the thread.
  static ANSWER_TOP_PX = 12;
  // On a phone the launcher folds while the reader scrolls down past this, and opens again when
  // they scroll back up or stop.
  static LAUNCHER_FOLD_PX = 100;
  static LAUNCHER_UNFOLD_PX = 40;
  static LAUNCHER_REST_MS = 1500;
  static NUDGE_MS = 6000;
  static MOBILE_QUERY = '(max-width: 767.98px)';
  static INPUT_MAX_LINES = 6;
  static SHOP_CART_EVENTS = ['sylius:shop:cart_changed', 'sylius:shop:cart_cleared'];

  connect() {
    this.t = translator(this.i18nValue);
    this.sessionId = null;
    this.open = false;
    this.wide = wasPanelWide();
    this.setStick(true);
    this.lastMessage = null;
    this.turn = null;
    this.closedNode = null;
    this.items = [];
    // What a new conversation starts from: the welcome and the starter chips, before a turn removes them.
    this.blankThread = this.hasWelcomeTarget ? this.welcomeTarget.cloneNode(true) : null;
    this.starterChips = [...this.chipsTarget.children].map((chip) => chip.cloneNode(true));
    this.setBusy(false);
    this.draft();
    this.readonly = false;
    // The chat's writes carry the count; the shop's own (Sylius events) do not, so it is fetched.
    this.onCartUpdated = (event) => this.setCartCount(event.detail?.cart?.item_count);
    this.onShopCartChanged = () => this.refreshCartCount();
    document.addEventListener('agent:cart-updated', this.onCartUpdated);
    this.constructor.SHOP_CART_EVENTS.forEach((name) => document.addEventListener(name, this.onShopCartChanged));
    this.watchLauncherFold();
    this.scheduleNudge();
    if ((this.showcaseValue.cards ?? []).length > 0) {
      this.mountShowcase();
      return;
    }
    // Stimulus connects the element's controllers one by one: the restore waits for all of them, as
    // another package's controller may draw one of the cards.
    const restoring = {};
    this.restoring = restoring;
    queueMicrotask(() => {
      if (this.restoring === restoring) this.restore();
    });
  }

  disconnect() {
    this.restoring = null;
    document.removeEventListener('agent:cart-updated', this.onCartUpdated);
    this.constructor.SHOP_CART_EVENTS.forEach((name) => document.removeEventListener(name, this.onShopCartChanged));
    this.stopLauncherFold();
    clearTimeout(this.nudgeTimer);
    clearTimeout(this.draftTimer);
    clearTimeout(this.leaveTimer);
  }

  // On a desktop the launcher stays a pill: a corner has room, and its label is what gets the
  // chat used. On a phone it covers the shop, so it folds to its badge while the reader scrolls
  // down, and opens again when they scroll back up or stop.
  watchLauncherFold() {
    if (!this.hasLauncherTarget) return;
    let lastY = window.scrollY;
    let down = 0;
    let up = 0;
    this.onPageScroll = () => {
      const delta = window.scrollY - lastY;
      lastY = window.scrollY;
      clearTimeout(this.restTimer);
      // A jump of more than a screen is the browser restoring the position, not the reader.
      if (!this.isMobile()) {
        this.foldLauncher(false);
        return;
      }
      if (Math.abs(delta) > window.innerHeight) return;
      if (delta > 0) {
        down += delta;
        up = 0;
        if (down > this.constructor.LAUNCHER_FOLD_PX) this.foldLauncher(true);
      } else {
        up -= delta;
        down = 0;
        if (up > this.constructor.LAUNCHER_UNFOLD_PX) this.foldLauncher(false);
      }
      this.restTimer = setTimeout(() => {
        down = 0;
        this.foldLauncher(false);
      }, this.constructor.LAUNCHER_REST_MS);
    };
    window.addEventListener('scroll', this.onPageScroll, { passive: true });
  }

  isMobile() {
    return window.matchMedia?.(this.constructor.MOBILE_QUERY).matches ?? false;
  }

  foldLauncher(folded) {
    this.launcherTarget.classList.toggle('is-folded', folded);
  }

  // The nudge shows once per visit, a few seconds into a product or category page: opening the
  // chat or its X hides it until the next visit.
  scheduleNudge() {
    if (!this.nudgeValue || !this.hasNudgeTarget) return;
    this.nudgeTimer = setTimeout(() => this.showNudge(), this.constructor.NUDGE_MS);
  }

  showNudge() {
    if (!this.hasNudgeTarget || this.open || wasNudgeDismissed()) return;
    this.nudgeTarget.hidden = false;
  }

  dismissNudge() {
    rememberNudgeDismissed();
    clearTimeout(this.nudgeTimer);
    if (this.hasNudgeTarget) this.nudgeTarget.hidden = true;
  }

  stopLauncherFold() {
    window.removeEventListener('scroll', this.onPageScroll);
    clearTimeout(this.restTimer);
  }

  // Showcase page (dev): every card with a ready payload, no session or turn. Read-only:
  // actions that would hit the server (chips, options, "Add") are shown in a box instead.
  mountShowcase() {
    this.readonly = true;
    document.body.classList.add('agent-showcase');
    if (this.hasWelcomeTarget) this.welcomeTarget.remove();
    if (this.hasBrandTarget) this.brandTarget.remove();
    this.threadTarget.append(this.element('p', 'activity', 'agent-showcase__label'));
    const busy = this.activityLine();
    busy.message.textContent = this.t('tool.search_products');
    this.threadTarget.append(this.activityLine().line, busy.line);
    for (const card of this.showcaseValue.cards) {
      this.threadTarget.append(this.element('p', card.label, 'agent-showcase__label'));
      this.replay({ kind: 'assistant', segments: [{ type: 'ui', component: card.component, payload: card.payload }] });
    }
    this.threadTarget.append(this.element('p', 'suggestions', 'agent-showcase__label'));
    this.renderChips(this.showcaseValue.suggestions ?? []);
    this.prefill = this.element('div', undefined, 'agent-showcase__prefill');
    this.prefill.hidden = true;
    this.chipsTarget.after(this.prefill);
    this.setOpen(true);
  }

  showPrefill(text) {
    this.prefill.replaceChildren(this.element('p', 'composer prefill', 'agent-showcase__label'), this.element('p', text));
    this.prefill.hidden = false;
    this.prefill.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  toggle() {
    this.setOpen(!this.open);
    rememberPanelOpen(this.open);
    if (!this.open) return;
    this.inputTarget.focus();
    this.announce('open');
  }

  setOpen(open) {
    this.open = open;
    this.launcherTarget.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('agent-chat-open', open);
    if (!open) {
      this.leave();
      return;
    }
    this.dismissNudge();
    this.panelTarget.hidden = false;
    this.renderWide();
    this.enter();
    this.draft();
    this.scroll(true);
  }

  // Drawer entry: paint the panel off its docked edge, then let the transition bring it in on
  // the next frame. Done here rather than with a CSS animation so it also runs on restore.
  enter() {
    clearTimeout(this.leaveTimer);
    this.panelTarget.classList.remove('is-leaving');
    this.panelTarget.classList.add('is-entering');
    requestAnimationFrame(() => {
      requestAnimationFrame(() => this.panelTarget.classList.remove('is-entering'));
    });
  }

  // Same move backwards. The panel stays wide while it slides out, so it leaves the way it came
  // instead of shrinking and sliding at once; the classes reset once it is out of sight.
  leave() {
    const panel = this.panelTarget;
    panel.classList.add('is-leaving', 'is-entering');
    clearTimeout(this.leaveTimer);
    this.leaveTimer = setTimeout(() => {
      panel.hidden = true;
      panel.classList.remove('is-entering', 'is-leaving', 'is-wide');
    }, this.durationMs('--sa-dur-panel-out'));
  }

  // Read from the token so the wait never drifts from the stylesheet.
  durationMs(token) {
    const raw = getComputedStyle(this.panelTarget).getPropertyValue(token);
    return parseFloat(raw) || 420;
  }

  // -- wide panel ----------------------------------------------------------------

  toggleWide() {
    this.wide = !this.wide;
    rememberPanelWide(this.wide);
    this.renderWide();
    // The font size changes at once and the width over the transition: measure for both.
    this.draft();
    clearTimeout(this.draftTimer);
    this.draftTimer = setTimeout(() => this.draft(), this.durationMs('--sa-dur-expand'));
  }

  renderWide() {
    const wide = this.open && this.wide === true;
    this.panelTarget.classList.toggle('is-wide', wide);
    if (!this.hasExpandTarget) return;
    this.expandTarget.setAttribute('aria-pressed', String(wide));
    this.expandTarget.setAttribute('aria-label', this.t(wide ? 'widget.collapse' : 'widget.expand'));
  }

  // -- cart ----------------------------------------------------------------------

  // The shop owns its cart UI, so the button only announces the intent. Anything that calls
  // `preventDefault` takes over; otherwise Sylius' cart offcanvas opens, or the cart page.
  openCart() {
    const event = new CustomEvent('agent:open-cart', { cancelable: true });
    if (!document.dispatchEvent(event)) return;

    const offcanvas = document.getElementById('offcanvasCart');
    if (offcanvas && window.bootstrap?.Offcanvas) {
      window.bootstrap.Offcanvas.getOrCreateInstance(offcanvas).show();
      return;
    }
    if (this.cartUrlValue) window.location.assign(this.cartUrlValue);
  }

  // Only the latest request may write, so two quick changes cannot land out of order.
  async refreshCartCount() {
    if (!this.cartCountUrlValue) return;
    const request = (this.cartCountRequest ?? 0) + 1;
    this.cartCountRequest = request;
    try {
      const response = await fetch(this.cartCountUrlValue, { headers: { Accept: 'application/json' } });
      if (!response.ok) return;
      const { count } = await response.json();
      if (request === this.cartCountRequest) this.setCartCount(count);
    } catch {
      // The badge keeps its number; the next change or page load corrects it.
    }
  }

  setCartCount(count) {
    if (!this.hasCartCountTarget) return;
    const items = Number(count) || 0;
    this.cartCountTarget.textContent = String(items);
    this.cartCountTarget.hidden = items <= 0;
  }

  // -- composer ----------------------------------------------------------------

  keydown(event) {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
      event.preventDefault();
      this.formTarget.requestSubmit();
    }
  }

  // Autosize the textarea. While the panel is hidden scrollHeight is 0, so it is measured
  // again on open.
  draft() {
    const input = this.inputTarget;
    this.submitTarget.disabled = this.busy || input.value.trim() === '';
    if (input.offsetParent === null) {
      input.style.height = '';
      return;
    }
    input.style.height = 'auto';
    const style = getComputedStyle(input);
    const line = parseFloat(style.lineHeight) || 20;
    const max = line * this.constructor.INPUT_MAX_LINES + parseFloat(style.paddingTop) + parseFloat(style.paddingBottom);
    input.style.height = `${Math.min(input.scrollHeight, max)}px`;
    input.style.overflowY = input.scrollHeight > max ? 'auto' : 'hidden';
  }

  pick(event) {
    const chip = event.target.closest('.agent-chip');
    if (!chip || this.busy) return;
    this.submit(chip.textContent.trim(), 'chip');
  }

  send(event) {
    event.preventDefault();
    this.submit(this.inputTarget.value);
  }

  async submit(text, source = 'typed') {
    const message = text.trim();
    if (message === '' || this.busy || this.closedNode) return;
    if (this.readonly) {
      this.showPrefill(message);
      return;
    }

    this.announce('message', { source });
    this.inputTarget.value = '';
    this.draft();
    this.clearChips();
    if (this.hasWelcomeTarget) this.welcomeTarget.remove();
    // A new message leaves the earlier errors behind: only the last reply can be retried.
    for (const button of this.threadTarget.querySelectorAll('.agent-error__retry')) button.remove();
    this.items.push({ kind: 'user', text: message });
    this.refreshNewChat();
    this.appendUser(message);
    await this.ask(message);
  }

  async ask(message, retry = false) {
    this.lastMessage = message;
    this.setStick(true);
    this.openTurn();
    this.setBusy(true);

    try {
      await this.stream(message, retry);
    } catch (error) {
      // A refused session start (429) carries the server's reason; anything else is the network.
      const data = error?.data?.code ? error.data : null;
      this.appendError(this.errorText(data, this.t('error.js.connection_lost')), data ? this.errorOptions(data) : { kind: 'offline' });
    } finally {
      this.closeTurn();
      this.setBusy(false);
      this.inputTarget.focus();
    }
  }

  // The failed reply goes and the same question is answered again under it; the server does not
  // store it twice.
  retry() {
    if (!this.lastMessage || this.busy || this.closedNode) return;
    if (this.items[this.items.length - 1]?.kind === 'assistant') {
      this.items.pop();
      [...this.threadTarget.querySelectorAll(':scope > .agent-turn')].pop()?.remove();
    }
    this.ask(this.lastMessage, true);
  }

  // A new conversation: the thread and the session are dropped, the cart stays. The old
  // conversation is still on the server. The store's logo stays at the top.
  startOver() {
    if (this.busy) return;
    this.forgetSession();
    this.items = [];
    this.lastMessage = null;
    this.turn = null;
    this.answer = null;
    this.reopen();
    this.threadTarget.replaceChildren(
      ...(this.hasBrandTarget ? [this.brandTarget] : []),
      ...(this.blankThread ? [this.blankThread.cloneNode(true)] : []),
      this.chipsTarget,
    );
    this.chipsTarget.replaceChildren(...this.starterChips.map((chip) => chip.cloneNode(true)));
    this.refreshNewChat();
    this.setStick(true);
    this.inputTarget.focus();
  }

  refreshNewChat() {
    if (!this.hasNewChatTarget) return;
    this.newChatTarget.hidden = this.items.length === 0;
    this.newChatTarget.disabled = this.busy;
  }

  // -- transport ----------------------------------------------------------------

  async stream(message, retry = false) {
    const sessionId = await this.session();
    let response = await this.post(sessionId, message, retry);

    if (response.status === 401) {
      // Expired session or new principal: open another one and retry once.
      this.forgetSession();
      response = await this.post(await this.session(), message);
    }

    return this.consume(response);
  }

  post(sessionId, message, retry = false) {
    return fetch(this.chatUrlValue, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-Session-Id': sessionId },
      body: JSON.stringify({ message, page: this.page(), ...(retry ? { retry: true } : {}) }),
    });
  }

  async consume(response) {
    if (response.status === 429 || response.status === 400) {
      const data = await response.json().catch(() => ({}));
      this.appendError(this.errorText(data), this.errorOptions(data));
      return;
    }

    if (!response.ok || !response.body) {
      this.appendError(this.t('error.js.unavailable'), this.errorOptions({ code: 'unavailable' }));
      return;
    }

    const reader = response.body.getReader();
    const decoder = new TextDecoder();
    let buffer = '';

    for (;;) {
      const { done, value } = await reader.read();
      if (done) break;

      buffer += decoder.decode(value, { stream: true });

      let boundary;
      while ((boundary = buffer.indexOf('\n\n')) !== -1) {
        const frame = buffer.slice(0, boundary);
        buffer = buffer.slice(boundary + 2);
        this.handleFrame(frame);
      }
    }
  }

  handleFrame(frame) {
    let name = null;
    let payload = '';

    for (const line of frame.split('\n')) {
      if (line.startsWith('event: ')) name = line.slice(7).trim();
      if (line.startsWith('data: ')) payload += line.slice(6);
    }

    if (name === null) return;

    let data;
    try {
      data = JSON.parse(payload);
    } catch {
      return;
    }

    this.handle(name, data);
  }

  handle(name, data) {
    switch (name) {
      case 'text_delta':
        this.appendText(data.text);
        break;
      case 'progress':
        if (data.message) this.setActivity(data.message);
        break;
      case 'tool_call':
        this.toolCalled(data);
        break;
      case 'state_update':
        if (data.key === 'cart') this.cartChanged(data.value);
        break;
      case 'ui_partial':
        this.renderComponent(data.component, data.payload, data.stream_id, true);
        break;
      case 'ui':
        this.renderComponent(data.component, data.payload, data.stream_id ?? null);
        break;
      case 'turn_complete':
        this.clearActivity();
        break;
      case 'error':
        this.appendError(this.errorText(data), this.errorOptions(data));
        break;
      default:
        break;
    }
  }

  // The shop listens to this to react to cart changes (refresh the badge, open the offcanvas).
  // `source` is 'button' for the card button and 'agent' for a change made in the chat; `added`
  // is what went in, when something did.
  cartChanged(cart, source = 'agent') {
    this.setCartCount(cart?.item_count);
    document.dispatchEvent(new CustomEvent('agent:cart-updated', { detail: { cart, source, added: cart?.added ?? null } }));
  }

  // The shop listens to this to measure the chat. `action` is 'open', 'message' (with its
  // `source`: 'typed', 'chip' or 'card'), 'products_shown' (with its `products`) or
  // 'product_click' (with the product and its `url`). It never carries what the person wrote.
  announce(action, detail = {}) {
    document.dispatchEvent(new CustomEvent('agent:activity', { detail: { action, ...detail } }));
  }

  // A store measures by variant, so a product with only one goes by that variant's code.
  measured(product) {
    return { product_id: product.variant_code ?? product.product_id, title: product.title };
  }

  announceShown(component, payload) {
    const products = {
      products: payload.picks,
      comparison: payload.entries,
      plan: (payload.steps ?? []).flatMap((step) => step.products ?? []),
      guide: payload.related_products,
    }[component] ?? [];
    if (products.length > 0) this.announce('products_shown', { products: products.map((product) => this.measured(product)) });
  }

  // -- "Add" button --------------------------------------------------------------

  // Adds without the model: the server runs the same tool with the same gates and leaves a note
  // for the next turn. A product with options is not added directly; the assistant asks for them.
  async addToCart(product, button) {
    if (this.readonly) {
      this.showPrefill(`add_to_cart · ${product.title} (${product.product_id}) ×1`);
      return;
    }
    if (button.dataset.phase && button.dataset.phase !== 'idle') return;
    this.setAddPhase(button, 'busy');

    let ok = false;
    let reason = this.t('error.js.add_refused');
    try {
      const response = await this.postCartAdd(product.product_id, 1);
      if (response.ok) {
        const data = await response.json();
        ok = true;
        this.cartChanged(data.cart, 'button');
      } else if (response.status === 401) {
        this.forgetSession();
        reason = this.t('error.js.session_expired');
      } else {
        reason = this.errorText(await response.json().catch(() => ({})), reason);
      }
    } catch (error) {
      reason = this.errorText(error?.data, this.t('error.js.connection_lost'));
    }

    this.setAddPhase(button, ok ? 'done' : 'error', ok ? null : reason);
    window.setTimeout(() => this.setAddPhase(button, 'idle'), ok ? 1500 : 2500);
  }

  async postCartAdd(productId, quantity) {
    const sessionId = await this.session();
    return fetch(this.cartAddUrlValue, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-Session-Id': sessionId },
      body: JSON.stringify({ product_id: productId, quantity, page: this.page() }),
    });
  }

  setAddPhase(button, phase, reason = null) {
    button.dataset.phase = phase;
    button.disabled = phase === 'busy';
    button.classList.toggle('is-done', phase === 'done');
    button.classList.toggle('is-error', phase === 'error');
    button.textContent = { busy: this.t('card.adding'), done: this.t('card.added'), error: this.t('card.add_failed') }[phase] ?? this.t('card.add');

    // The reason stays under the button until the next attempt.
    const card = button.closest('.agent-product, .agent-compare');
    if (phase === 'busy' || reason) card?.querySelector('.agent-product__error')?.remove();
    if (reason) {
      const note = this.element('p', reason, 'agent-product__error');
      note.setAttribute('role', 'alert');
      (button.closest('.agent-product__foot, .agent-compare__foot') ?? button).after(note);
    }
  }

  // -- turn ----------------------------------------------------------------------

  openTurn() {
    const node = this.element('div', undefined, 'agent-turn');
    const segments = this.element('div', undefined, 'agent-turn__segments');
    const activity = this.element('div', undefined, 'agent-turn__activity');
    activity.setAttribute('role', 'status');
    node.append(segments, activity);
    this.threadTarget.append(node);

    const record = { kind: 'assistant', segments: [], chips: [] };
    this.items.push(record);
    this.turn = { node, segments, activity, record, text: null, textRecord: null, raw: '', pending: new Map(), streams: new Map(), afterTool: false, message: null, messageAt: 0, messageTimer: null };
    this.answer = node;
    this.showThinking();
    this.scroll();
  }

  closeTurn() {
    if (!this.turn) return;
    this.turn.activity.remove();
    for (const skeleton of this.turn.pending.values()) skeleton.remove();
    // A card still partial never got its ui event: the call was rejected.
    for (const node of this.turn.streams.values()) {
      if (node.dataset.partial === undefined) continue;
      this.turn.record.segments = this.turn.record.segments.filter((segment) => segment !== node.record);
      node.remove();
    }
    clearTimeout(this.turn.messageTimer);
    this.turn = null;
    if (this.sessionId) saveTranscript(this.sessionId, this.items);
    requestAnimationFrame(() => this.scroll());
  }

  // -- restore the previous page's thread ----------------------------------------

  restore() {
    const stored = this.ownSession();
    if (!stored) {
      clearTranscript();
      return;
    }

    const items = loadTranscript(stored.id);
    if (items.length === 0) return;

    this.items = items;
    this.refreshNewChat();
    if (this.hasWelcomeTarget) this.welcomeTarget.remove();
    this.clearChips();
    items.forEach((item, index) => this.replay(item, index === items.length - 1));

    const last = items[items.length - 1];
    if (last.kind === 'assistant' && (last.chips ?? []).length > 0) this.renderChips(last.chips);
    this.lastMessage = items.filter((item) => item.kind === 'user').pop()?.text ?? null;

    if (wasPanelOpen()) this.setOpen(true);
    this.scroll(true);
  }

  replay(item, last = false) {
    if (item.kind === 'user') {
      this.appendUser(item.text);
      return;
    }

    const node = this.element('div', undefined, 'agent-turn');
    const segments = this.element('div', undefined, 'agent-turn__segments');
    for (const segment of item.segments ?? []) {
      if (segment.type === 'text') {
        const text = this.element('div', undefined, 'agent-text');
        renderMarkdown(segment.text, text, this.markdownOptions());
        segments.append(text);
      } else if (segment.type === 'ui') {
        const card = this.card(segment.component, segment.payload);
        card.classList.remove('agent-reveal');
        card.dataset.component = segment.component;
        segments.append(card);
      } else if (segment.type === 'error') {
        // The chat closed there; the server decides again whether it goes on now.
        const kind = segment.kind ?? (segment.retry === false ? 'closing' : 'retry');
        segments.append(kind === 'closing' ? this.errorNode(this.t('error.js.unanswered'), 'retry', last) : this.errorNode(segment.text, kind, last));
      }
    }
    node.append(segments);
    this.threadTarget.append(node);
  }

  // Activity indicator, below the streaming text for the whole turn. The node comes from the
  // shop's template (a dot by default), next to the running tool's label.
  showThinking() {
    const { line, message } = this.activityLine();
    this.turn.message = message;
    this.turn.activity.replaceChildren(line);
  }

  activityLine() {
    const template = this.hasIndicatorTarget ? this.indicatorTarget.content.firstElementChild : null;
    const indicator = template ? template.cloneNode(true) : this.element('i', undefined, 'agent-activity__dot');
    indicator.classList.add('agent-activity__indicator');
    const line = this.element('p', undefined, 'agent-activity');
    line.setAttribute('aria-label', this.t('widget.status.thinking'));
    const message = this.element('span');
    line.append(indicator, message);
    return { line, message };
  }

  // A label stays until replaced or content arrives, and at least ACTIVITY_HOLD_MS so fast
  // tools don't flicker.
  static ACTIVITY_HOLD_MS = 600;

  setActivity(message) {
    if (!this.turn) return;
    clearTimeout(this.turn.messageTimer);
    this.turn.message.textContent = message;
    this.turn.messageAt = performance.now();
    this.scroll();
  }

  clearActivity() {
    if (!this.turn) return;
    const turn = this.turn;
    const remaining = this.constructor.ACTIVITY_HOLD_MS - (performance.now() - turn.messageAt);
    clearTimeout(turn.messageTimer);
    if (remaining > 0) turn.messageTimer = setTimeout(() => { turn.message.textContent = ''; }, remaining);
    else turn.message.textContent = '';
  }

  // Pending skeletons stay last: text that streams while the tool runs goes above the card.
  keepPendingLast() {
    for (const skeleton of this.turn.pending.values()) this.turn.segments.append(skeleton);
  }

  toolCalled(data) {
    if (!this.turn) return;
    this.turn.afterTool = true;
    const label = typeof data.label === 'string' && data.label.trim() !== '' ? data.label.trim() : describeToolCall(data.tool, data.input ?? {}, this.t);
    this.setActivity(label);

    const component = pendingComponent(data.tool);
    if (component && !this.turn.pending.has(component) && !this.turn.segments.querySelector(`[data-component="${component}"]`)) {
      const skeleton = this.skeleton(component, label);
      this.turn.pending.set(component, skeleton);
      this.turn.segments.append(skeleton);
      this.turn.text = null;
      this.scroll();
    }
  }

  skeleton(component, label) {
    // No text: the label already shows next to the activity indicator.
    const node = this.element('section', undefined, `agent-card agent-card--skeleton agent-card--${component}`);
    node.setAttribute('role', 'status');
    node.setAttribute('aria-label', label);

    if (component === 'products') {
      const row = this.element('div', undefined, 'agent-products agent-products--carousel');
      for (let i = 0; i < 3; i++) row.append(this.skeletonTile());
      node.append(row);
    } else if (component === 'comparison') {
      const grid = this.element('div', undefined, 'agent-comparison');
      for (let i = 0; i < 2; i++) grid.append(this.skeletonTile('compare'));
      node.append(grid);
    } else {
      node.append(this.skeletonLines(['70%', '45%', '55%']));
    }
    return node;
  }

  // -- cards -------------------------------------------------------------------

  renderComponent(component, payload, streamId, partial = false) {
    if (component === 'suggestions') {
      this.renderChips(payload.suggestions ?? []);
      if (this.turn) this.turn.record.chips = payload.suggestions ?? [];
      return;
    }
    if (!this.turn) this.openTurn();

    const node = this.card(component, payload, partial);
    node.dataset.component = component;
    const existing = (streamId && this.turn.streams.get(streamId)) || this.turn.pending.get(component) || null;

    // A partial frame replacing another only animates the products that are new.
    if (partial) node.dataset.partial = '';
    if (existing?.dataset.partial !== undefined) {
      node.classList.remove('agent-reveal');
      const shown = existing.querySelectorAll('.agent-product').length;
      node.querySelectorAll('.agent-product').forEach((product, index) => { if (index >= shown) product.classList.add('agent-reveal'); });
    }

    // A replaced partial keeps its record; a skeleton has none.
    const record = existing?.record ?? { type: 'ui' };
    record.component = component;
    record.payload = payload;
    node.record = record;
    if (!existing?.record) this.turn.record.segments.push(record);

    if (existing) {
      existing.replaceWith(node);
      this.turn.pending.delete(component);
    } else {
      this.turn.segments.append(node);
      this.keepPendingLast();
    }

    if (streamId) this.turn.streams.set(streamId, node);
    this.turn.text = null;
    this.clearActivity();
    this.scroll();
    if (!partial) this.announceShown(component, payload);
  }

  // A partial frame ends with a skeleton for the item the model is still writing.
  card(component, payload, partial = false) {
    const node = this.element('section', undefined, `agent-card agent-card--${component} agent-reveal`);

    const render = {
      products: () => this.renderProducts(node, payload, partial),
      comparison: () => this.renderComparison(node, payload, partial),
      plan: () => this.renderPlan(node, payload, partial),
      guide: () => this.renderGuide(node, payload, partial),
      order_status: () => this.renderOrderStatus(node, payload),
      checkout: () => this.renderCheckout(node, payload),
    }[component];

    if (render) {
      render();
    } else if (!this.renderElsewhere(node, component, payload, partial)) {
      node.append(this.element('pre', JSON.stringify(payload, null, 2)));
    }

    return node;
  }

  // A card of another package: its controller, on this element, fills the node on `agent-chat:card`
  // and cancels the event. The detail carries this controller for its helpers (element, t, submit).
  renderElsewhere(node, component, payload, partial) {
    // `element` is this controller's DOM helper, so the event goes out from the context's element.
    const event = this.dispatch('card', { target: this.context.element, detail: { node, component, payload, partial, chat: this }, cancelable: true });

    return event.defaultPrevented;
  }

  renderProducts(node, payload, partial = false) {
    if (payload.title) node.append(this.element('h3', payload.title, 'agent-card__title'));

    const picks = payload.picks ?? [];
    const row = payload.layout === 'list';
    const list = row ? this.element('div', undefined, 'agent-products agent-products--list') : this.carousel();
    // If any tile has a reason or a rating, all reserve its height so prices and buttons line up.
    const noted = picks.some((pick) => pick.reason);
    const ratings = picks.map((pick) => Boolean(pick.rating));
    picks.forEach((pick, index) => {
      const card = this.productCard(pick, { note: pick.reason ?? (noted ? '' : null), rated: !row && ratings.includes(true), variant: row ? 'row' : 'tile' });
      // The wide window lays the carousel out in rows of three: a row without ratings drops the empty line.
      const start = index - (index % 3);
      if (!row && !ratings.slice(start, start + 3).includes(true)) card.querySelector('.agent-product__rating')?.classList.add('is-blank-row');
      list.append(card);
    });
    if (partial) list.append(this.skeletonTile(row ? 'row' : 'tile'));
    node.append(list.closest('.agent-carousel') ?? list);
  }

  // Horizontal scroller with arrows and fades shown only when there is more on that side.
  // Returns the list; the wrapper is `list.closest('.agent-carousel')`.
  carousel(compact = false) {
    const wrapper = this.element('div', undefined, 'agent-carousel');
    const list = this.element('div', undefined, `agent-products agent-products--carousel${compact ? ' agent-products--compact' : ''}`);
    const nav = (direction, label) => {
      const button = this.element('button', undefined, `agent-carousel__nav agent-carousel__nav--${direction > 0 ? 'next' : 'prev'}`);
      button.type = 'button';
      button.setAttribute('aria-label', label);
      button.addEventListener('click', () => list.scrollBy({ left: direction * (list.clientWidth - 80), behavior: 'smooth' }));
      return button;
    };
    wrapper.append(list, nav(-1, this.t('card.carousel.prev')), nav(1, this.t('card.carousel.next')));

    const sync = () => {
      wrapper.classList.toggle('has-prev', list.scrollLeft > 4);
      wrapper.classList.toggle('has-next', list.scrollLeft + list.clientWidth < list.scrollWidth - 4);
    };
    list.addEventListener('scroll', sync, { passive: true });
    if (typeof ResizeObserver !== 'undefined') new ResizeObserver(sync).observe(list);
    return list;
  }

  skeletonTile(variant = 'tile') {
    return this.element('div', undefined, `agent-skeleton agent-skeleton--tile agent-skeleton--${variant}`);
  }

  skeletonLines(widths) {
    const block = this.element('div', undefined, 'agent-skeleton__lines');
    for (const width of widths) {
      const line = this.element('div', undefined, 'agent-skeleton agent-skeleton--line');
      line.style.width = width;
      block.append(line);
    }
    return block;
  }

  // Carousel tile by default; `compact` is the plan's mini tile and `row` a list row.
  productCard(product, { note = null, rated = false, variant = 'tile' } = {}) {
    const card = this.element('article', undefined, `agent-product agent-product--${variant}`);

    card.append(this.productMedia(product));

    const body = this.element('div', undefined, 'agent-product__body');
    body.append(this.element('span', product.brand ?? product.category ?? '', 'agent-product__category'));
    const link = this.element('a', product.title ?? product.product_id, 'agent-product__name');
    link.title = product.title ?? '';
    this.linkProduct(link, product);
    body.append(link);
    if (product.rating || rated) body.append(this.rating(product));
    if (product.option_values) {
      body.append(this.element('span', Object.values(product.option_values).join(' · '), 'agent-product__options'));
    }
    if (note !== null) {
      const text = this.element('p', note, 'agent-product__note');
      text.title = note;
      body.append(text);
    }

    const foot = this.element('div', undefined, 'agent-product__foot');
    foot.append(this.price(product));
    if (product.in_stock !== false) foot.append(this.addButton(product));
    body.append(foot);
    card.append(body);

    return card;
  }

  // Stars, average and count; empty when the product has no reviews, to keep the tiles aligned.
  rating(product) {
    const line = this.element('span', undefined, 'agent-product__rating');
    if (!product.rating) return line;
    const value = new Intl.NumberFormat(this.localeValue, { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(product.rating);
    line.setAttribute('role', 'img');
    line.setAttribute('aria-label', this.t('card.rating').replace('%rating%', value).replace('%count%', product.review_count ?? 0));
    line.append(this.element('span', '★', 'agent-product__star'), ` ${value} (${product.review_count ?? 0})`);
    return line;
  }

  linkProduct(link, product) {
    if (!product.url) return;
    link.href = product.url;
    link.addEventListener('click', () => this.announce('product_click', { ...this.measured(product), url: product.url }));
  }

  productMedia(product, className = 'agent-product__media') {
    const media = this.element('a', undefined, className);
    this.linkProduct(media, product);
    if (product.image_url) {
      const image = document.createElement('img');
      image.src = product.image_url;
      image.alt = product.title ?? '';
      image.loading = 'lazy';
      media.append(image);
    } else {
      media.append(this.element('span', '🧸', 'agent-product__placeholder'));
    }
    if (product.in_stock === false) {
      media.append(this.element('span', this.t('card.out_of_stock'), 'agent-product__badge agent-product__badge--out'));
    } else if (this.discount(product)) {
      media.append(this.element('span', `-${this.discount(product)}%`, 'agent-product__badge agent-product__badge--off'));
    }
    return media;
  }

  addButton(product) {
    const add = this.element('button', product.has_options ? this.t('card.choose_options') : this.t('card.add'), 'agent-product__add');
    add.type = 'button';
    add.dataset.phase = 'idle';
    add.addEventListener('click', () => (product.has_options
      ? this.submit(this.t('card.choose_options_message').replace('%title%', product.title).replace('%id%', product.product_id), 'card')
      : this.addToCart(product, add)));
    return add;
  }

  discount(product) {
    if (!product.original_price || product.original_price <= product.price) return 0;
    return Math.round((1 - product.price / product.original_price) * 100);
  }

  price(product) {
    const wrapper = this.element('p', undefined, 'agent-product__price');
    if (product.has_options) wrapper.append(this.element('span', this.t('card.price_from'), 'agent-product__from'));
    wrapper.append(this.element('strong', this.money(product.price, product.currency)));
    if (product.original_price && product.original_price > product.price) {
      wrapper.append(this.element('s', this.money(product.original_price, product.currency)));
    }
    return wrapper;
  }

  // Each block (header, best for, pros, cons, button) is a subgrid row, so it lines up
  // across columns.
  renderComparison(node, payload, partial = false) {
    if (payload.title) node.append(this.element('h3', payload.title, 'agent-card__title'));

    const entries = payload.entries ?? [];
    const grid = this.element('div', undefined, 'agent-comparison');
    for (const entry of entries) {
      const card = this.element('article', undefined, 'agent-compare');
      const recommended = entry.product_id === payload.recommended_product_id;
      if (recommended) card.classList.add('is-recommended');

      const head = this.element('div', undefined, 'agent-compare__head');
      head.append(this.productMedia(entry, 'agent-compare__media'));
      const info = this.element('div', undefined, 'agent-compare__info');
      if (recommended) info.append(this.element('span', this.t('card.recommended'), 'agent-compare__label'));
      const name = this.element('a', entry.title ?? entry.product_id, 'agent-compare__name');
      this.linkProduct(name, entry);
      info.append(name, this.price(entry));
      head.append(info);
      card.append(head);

      const best = this.element('div', undefined, 'agent-compare__best');
      if (entry.best_for) {
        best.append(this.element('span', `${this.t('card.best_for')}: `, 'agent-compare__best-label'), document.createTextNode(entry.best_for));
      } else {
        best.hidden = true;
      }
      card.append(best);

      for (const [label, items, kind] of [[this.t('card.pros'), entry.pros, 'pros'], [this.t('card.cons'), entry.cons, 'cons']]) {
        const block = this.element('div', undefined, `agent-compare__terms agent-compare__terms--${kind}`);
        if ((items ?? []).length > 0) {
          block.append(this.element('span', label, 'agent-compare__terms-label'));
          const list = document.createElement('ul');
          for (const item of items) list.append(this.element('li', item));
          block.append(list);
        }
        card.append(block);
      }

      const foot = this.element('div', undefined, 'agent-compare__foot');
      if (entry.in_stock !== false) foot.append(this.addButton(entry));
      card.append(foot);
      grid.append(card);
    }
    if (partial) grid.append(this.skeletonTile('compare'));
    node.append(grid);

    const prices = entries.map((entry) => entry.price).filter((price) => typeof price === 'number');
    if (prices.length > 1 && Math.max(...prices) > Math.min(...prices)) {
      const currency = entries[0].currency;
      const delta = this.element('p', undefined, 'agent-comparison__delta');
      delta.append(
        this.element('span', `${this.t('card.comparison.price_difference')}: `),
        this.element('strong', this.money(Math.max(...prices) - Math.min(...prices), currency)),
        this.element('span', ` (${this.money(Math.min(...prices), currency)} vs ${this.money(Math.max(...prices), currency)})`, 'agent-comparison__range'),
      );
      node.append(delta);
    }
    if ((payload.dimensions ?? []).length > 0) {
      node.append(this.element('p', `${this.t('card.comparison.compared_on')}: ${payload.dimensions.join(' · ')}`, 'agent-card__sources'));
    }
  }

  renderPlan(node, payload, partial = false) {
    if (payload.title) node.append(this.element('h3', payload.title, 'agent-card__title'));
    if (payload.intro) node.append(this.element('p', payload.intro, 'agent-card__intro'));

    const steps = payload.steps ?? [];
    if (!partial) {
      const budget = this.planBudget(steps);
      if (budget) node.append(budget);
    }

    const list = this.element('ol', undefined, 'agent-plan');
    steps.forEach((step, index) => {
      const item = this.element('li', undefined, 'agent-plan__step');
      item.append(this.element('span', String(index + 1), 'agent-plan__num'));
      const body = this.element('div', undefined, 'agent-plan__body');
      body.append(this.element('strong', step.label, 'agent-plan__label'));
      if (step.detail) body.append(this.element('p', step.detail, 'agent-plan__detail'));

      const products = step.products ?? [];
      if (products.length === 1) {
        body.append(this.productCard(products[0], { variant: 'row' }));
      } else if (products.length > 1) {
        const row = this.carousel(true);
        for (const product of products) row.append(this.productCard(product, { variant: 'compact' }));
        body.append(row.closest('.agent-carousel'));
      } else if (!partial) {
        body.append(this.element('p', this.t('card.plan.no_items'), 'agent-plan__empty'));
      }
      item.append(body);
      list.append(item);
    });
    if (partial) {
      const item = this.element('li', undefined, 'agent-plan__step');
      item.append(this.element('span', undefined, 'agent-plan__num agent-skeleton'));
      const body = this.element('div', undefined, 'agent-plan__body');
      body.append(this.skeletonLines(['40%']), this.skeletonTile('row'));
      item.append(body);
      list.append(item);
    }
    node.append(list);
  }

  // Each step adds its cheapest product; the bar splits the total by step.
  planBudget(steps) {
    const priced = steps.map((step) => ((step.products ?? []).length > 0 ? Math.min(...step.products.map((product) => product.price)) : 0));
    const total = priced.reduce((sum, price) => sum + price, 0);
    if (total <= 0 || steps.length < 2) return null;
    const currency = steps.flatMap((step) => step.products ?? []).find((product) => product.currency)?.currency;

    const block = this.element('div', undefined, 'agent-plan__budget');
    const bar = this.element('div', undefined, 'agent-plan__bar');
    priced.forEach((price, index) => {
      if (price <= 0) return;
      const segment = this.element('span', undefined, `agent-plan__seg agent-plan__seg--${index % 5}`);
      segment.style.width = `${(price / total) * 100}%`;
      segment.title = `${steps[index].label} · ${this.money(price, currency)}`;
      bar.append(segment);
    });
    const caption = this.element('p', undefined, 'agent-plan__caption');
    caption.append(this.element('span', `${this.t('card.plan.planned_picks')} `), this.element('strong', this.money(total, currency)));
    if (steps.some((step) => (step.products ?? []).length > 1)) caption.append(this.element('span', ` ${this.t('card.plan.cheapest')}`));
    const empty = steps.filter((step) => (step.products ?? []).length === 0).length;
    if (empty > 0) caption.append(this.element('span', this.t('card.plan.steps_without_items').replace('%count%', String(empty)), 'agent-plan__caption-note'));
    block.append(bar, caption);
    return block;
  }

  renderGuide(node, payload, partial = false) {
    if (payload.title) node.append(this.element('h3', payload.title, 'agent-card__title'));
    const sections = this.element('div', undefined, 'agent-guide');
    for (const section of payload.sections ?? []) {
      const block = this.element('div', undefined, 'agent-guide__section');
      block.append(this.element('h4', section.heading), this.element('p', section.body));
      sections.append(block);
    }
    if (partial) sections.append(this.skeletonLines(['35%', '90%', '75%']));
    node.append(sections);
    if ((payload.related_products ?? []).length > 0) {
      const row = this.carousel(true);
      for (const product of payload.related_products) row.append(this.productCard(product, { variant: 'compact' }));
      const related = row.closest('.agent-carousel');
      related.classList.add('agent-guide__related');
      node.append(related);
    }
    if ((payload.sources ?? []).length > 0) {
      node.append(this.element('p', `${this.t('card.sources')}: ${payload.sources.join(' · ')}`, 'agent-card__sources'));
    }
  }

  // Sylius states: always placed; paid by payment_state, shipped by shipping_state. A
  // cancelled order has no progress rail.
  static ORDER_STAGES = [
    { key: 'placed', reached: () => true },
    { key: 'paid', reached: (order) => ['paid', 'partially_paid', 'partially_refunded', 'refunded'].includes(order.payment_state) },
    { key: 'shipped', reached: (order) => ['shipped', 'partially_shipped'].includes(order.shipping_state) },
  ];

  renderOrderStatus(node, payload) {
    const order = payload.order ?? {};
    const head = this.element('div', undefined, 'agent-order__head');
    head.append(this.element('h3', `${this.t('card.order.number')} ${order.order_id ?? ''}`, 'agent-card__title'));
    if (order.status) head.append(this.element('span', order.status.replaceAll('_', ' '), `agent-order__state agent-order__state--${order.status}`));
    node.append(head);
    if (payload.summary) node.append(this.element('p', payload.summary, 'agent-order__summary'));

    if (order.status !== 'cancelled') {
      const rail = this.element('ol', undefined, 'agent-order__rail');
      for (const stage of this.constructor.ORDER_STAGES) {
        const item = this.element('li', undefined, `agent-order__stage${stage.reached(order) ? ' is-done' : ''}`);
        item.append(this.element('i', undefined, 'agent-order__dot'), this.element('span', this.t(`card.order.stage.${stage.key}`), 'agent-order__stage-label'));
        const sub = stage.key === 'placed' ? this.shortDate(order.placed_at) : stage.key === 'shipped' ? [order.shipping_method, this.shortDate(order.estimated_delivery)].filter(Boolean).join(' · ') : null;
        if (sub) item.append(this.element('span', sub, 'agent-order__stage-sub'));
        rail.append(item);
      }
      node.append(rail);
    }

    if ((order.items ?? []).length > 0) {
      const lines = this.element('div', undefined, 'agent-lines agent-lines--well');
      for (const line of order.items) {
        const row = this.element('div', undefined, 'agent-lines__row');
        const label = this.element('span', undefined, 'agent-lines__label');
        label.append(this.element('span', `${line.title} × ${line.quantity}`, 'agent-lines__title'));
        const options = Object.values(line.option_values ?? {}).filter((value) => !(line.title ?? '').includes(value));
        if (options.length > 0) label.append(this.element('span', options.join(' · '), 'agent-lines__options'));
        row.append(label, this.element('span', this.money(line.unit_price * line.quantity, order.currency), 'agent-lines__amount'));
        lines.append(row);
      }
      if (order.total) {
        const total = this.element('div', undefined, 'agent-lines__row agent-lines__row--total');
        total.append(this.element('span', this.t('card.total')), this.element('span', this.money(order.total, order.currency), 'agent-lines__amount'));
        lines.append(total);
      }
      node.append(lines);
    }

    if (order.tracking_url) {
      const link = this.element('a', `${this.t('card.track_shipment')} ↗`, 'agent-card__action');
      link.href = order.tracking_url;
      link.target = '_blank';
      link.rel = 'noopener';
      node.append(link);
    }
    if (payload.next_step) node.append(this.element('p', payload.next_step, 'agent-order__next'));
  }

  // Date only, parsed by parts so the time zone can't shift it a day.
  shortDate(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? '');
    if (!match) return value ?? null;
    try {
      return new Intl.DateTimeFormat(this.localeValue, { month: 'short', day: 'numeric' }).format(new Date(+match[1], +match[2] - 1, +match[3]));
    } catch {
      return match[0];
    }
  }

  renderCheckout(node, payload) {
    const cart = payload.cart ?? { items: [] };
    const review = payload.intent === 'review';
    node.classList.toggle('is-review', review);

    const head = this.element('div', undefined, 'agent-checkout__head');
    head.append(this.element('h3', this.t(review ? 'card.cart_title' : 'card.checkout.ready'), 'agent-card__title'));
    const pills = this.element('div', undefined, 'agent-checkout__pills');
    pills.append(this.element('span', this.t('card.checkout.not_charged'), 'agent-pill'));
    if (payload.fulfillment_method) pills.append(this.element('span', this.t(`card.checkout.method.${payload.fulfillment_method}`), 'agent-pill agent-pill--accent'));
    head.append(pills);
    node.append(head);
    if (payload.note) node.append(this.element('p', payload.note, 'agent-card__intro'));

    const lines = this.element('div', undefined, 'agent-lines agent-lines--well');
    for (const line of cart.items ?? []) {
      const row = this.element('div', undefined, 'agent-lines__row agent-lines__row--item');
      const thumb = this.element('span', undefined, 'agent-lines__thumb');
      if (line.image_url) {
        const image = document.createElement('img');
        image.src = line.image_url;
        image.alt = '';
        image.loading = 'lazy';
        thumb.append(image);
      }
      const label = this.element('span', undefined, 'agent-lines__label');
      label.append(this.element('span', `${line.title} × ${line.quantity}`, 'agent-lines__title'));
      // A Sylius variant name already includes its options; don't repeat them.
      const options = Object.values(line.option_values ?? {}).filter((value) => !(line.title ?? '').includes(value));
      const meta = [options.length > 0 ? options.join(' · ') : null, line.quantity > 1 ? this.t('card.checkout.each').replace('%price%', this.money(line.unit_price, cart.currency)) : null].filter(Boolean);
      if (meta.length > 0) label.append(this.element('span', meta.join(' · '), 'agent-lines__options'));
      row.append(thumb, label, this.element('span', this.money(line.line_total, cart.currency), 'agent-lines__amount'));
      lines.append(row);
    }

    const rows = [
      [this.t('card.checkout.subtotal'), this.money(cart.items_total ?? 0, cart.currency), 'agent-lines__row--first'],
      cart.promotion_total ? [this.t('card.checkout.discount'), this.money(cart.promotion_total, cart.currency), 'agent-lines__row--ok'] : null,
      [this.t('card.checkout.shipping'), cart.shipping_total > 0 ? this.money(cart.shipping_total, cart.currency) : this.t('card.checkout.at_checkout'), cart.shipping_total > 0 ? '' : 'agent-lines__row--soft'],
      [this.t('card.checkout.tax'), this.t('card.checkout.at_checkout'), 'agent-lines__row--soft'],
      [this.t('card.checkout.estimated_total'), this.money(cart.total ?? 0, cart.currency), 'agent-lines__row--total'],
    ];
    for (const entry of rows) {
      if (!entry) continue;
      const [label, amount, className] = entry;
      const row = this.element('div', undefined, `agent-lines__row ${className}`.trim());
      row.append(this.element('span', label), this.element('span', amount, 'agent-lines__amount'));
      lines.append(row);
    }
    lines.append(this.element('p', this.t(cart.shipping_total > 0 ? 'card.checkout.before_tax_note' : 'card.checkout.before_note'), 'agent-lines__note'));
    node.append(lines);

    if (payload.checkout_url && (cart.items ?? []).length > 0) {
      const button = this.element('a', payload.checkout_label ?? this.t('card.checkout.cta'), 'agent-checkout__cta');
      button.href = payload.checkout_url;
      node.append(button);
    }
    node.append(this.element('p', this.t('card.checkout.footnote'), 'agent-checkout__foot'));
  }

  // Below the latest answer, so they scroll away with it.
  renderChips(chips) {
    this.clearChips();
    chips.forEach((chip, index) => {
      const button = this.element('button', chip, 'agent-chip agent-reveal');
      button.type = 'button';
      button.style.animationDelay = `${index * 70}ms`;
      this.chipsTarget.append(button);
    });
    this.threadTarget.append(this.chipsTarget);
    this.scroll();
  }

  // -- thread ------------------------------------------------------------------

  appendUser(text) {
    const node = this.element('div', text, 'agent-user');
    this.threadTarget.append(node);
    this.scroll();
  }

  appendText(text) {
    if (!this.turn) this.openTurn();
    if (!this.turn.text) {
      this.turn.text = this.element('div', undefined, 'agent-text');
      this.turn.raw = '';
      this.turn.textRecord = { type: 'text', text: '' };
      this.turn.record.segments.push(this.turn.textRecord);
      this.turn.segments.append(this.turn.text);
      this.keepPendingLast();
    } else if (this.turn.afterTool && !/\s$/.test(this.turn.raw) && !/^\s/.test(text)) {
      // Text on both sides of a tool shares a segment, split by a paragraph break.
      this.turn.raw += '\n\n';
    }
    this.turn.afterTool = false;
    this.turn.raw += text;
    this.turn.textRecord.text = this.turn.raw;
    renderMarkdown(this.turn.raw, this.turn.text, this.markdownOptions());
    this.clearActivity();
    this.scroll();
  }

  // Server errors come as `{code, message}`, a reached cap also as `limit`: translate the limit
  // or the code, or show `message`.
  errorText(data, fallback = this.t('error.js.unavailable')) {
    for (const key of [data?.limit ? `error.limit.${data.limit}` : null, data?.code ? `error.http.${data.code}` : null]) {
      if (key && this.t(key) !== key) return this.t(key);
    }
    return data?.message ?? fallback;
  }

  errorOptions(data) {
    const code = data?.code ?? null;
    if (this.constructor.CLOSING_ERRORS.includes(code)) return { kind: 'closing' };
    if (this.constructor.WAIT_ERRORS.includes(code)) return { kind: 'wait' };
    return { kind: 'retry' };
  }

  appendError(message, { kind = 'retry' } = {}) {
    if (!this.turn) this.openTurn();
    this.turn.record.segments.push({ type: 'error', text: message, kind });
    if (kind === 'closing') {
      this.close(message);
    } else {
      this.turn.segments.append(this.errorNode(message, kind));
    }
    this.turn.text = null;
    this.clearActivity();
    this.scroll();
  }

  // A line in the turn: retry, wait, or offline (the connection dropped).
  errorNode(message, kind = 'retry', retry = true) {
    const node = this.element('div', undefined, `agent-error agent-error--${kind}`);
    node.setAttribute('role', 'alert');
    const text = this.element('span', message, 'agent-error__text');
    if (retry && kind !== 'wait') {
      const button = this.element('button', this.t('card.retry'), 'agent-error__retry');
      button.type = 'button';
      button.addEventListener('click', () => this.retry());
      text.append(' ', button);
    }
    node.append(this.icon(this.constructor.ERROR_ICONS[kind] ?? 'retry'), text);
    return node;
  }

  // The composer gives way to the store's contact until the page reloads: by then the cap may
  // have lifted, and the next message asks the server again.
  close(reason) {
    if (this.closedNode) return;
    this.clearChips();
    this.closedNode = this.closedCard(reason);
    this.formTarget.hidden = true;
    this.formTarget.after(this.closedNode);
  }

  reopen() {
    this.closedNode?.remove();
    this.closedNode = null;
    this.formTarget.hidden = false;
  }

  // What happened as the title, the way on below it; the first contact link is the main button.
  closedCard(reason) {
    const node = this.element('div', undefined, 'agent-closed');
    node.setAttribute('role', 'status');
    node.append(
      this.element('p', reason, 'agent-closed__title'),
      this.element('p', this.t('error.closed.text'), 'agent-closed__text'),
    );
    Object.entries(this.contactLinksValue).forEach(([name, link], index) => node.append(this.contactLink(name, link, index === 0)));
    return node;
  }

  contactLink(name, { label, url, detail }, primary) {
    const item = this.element('div', undefined, 'agent-closed__contact');
    const link = this.element('a', undefined, primary ? 'agent-closed__link agent-closed__link--primary' : 'agent-closed__link');
    link.href = url;
    link.dataset.contact = name;
    if (url.startsWith('https:')) {
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
    }
    link.append(this.icon(this.contactIcon(url)), this.element('span', label));
    item.append(link);
    if (detail) item.append(this.element('span', detail, 'agent-closed__detail'));
    return item;
  }

  contactIcon(url) {
    if (url.startsWith('mailto:')) return 'mail';
    if (url.startsWith('tel:')) return 'phone';
    try {
      if (/(^|\.)(wa\.me|whatsapp\.com)$/.test(new URL(url).hostname)) return 'whatsapp';
    } catch {
      // A malformed link gets the generic icon.
    }
    return 'link';
  }

  icon(name) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('agent-icon');
    if (this.constructor.FILLED_ICONS.includes(name)) svg.classList.add('agent-icon--filled');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', this.constructor.ICONS[name]);
    svg.append(path);
    return svg;
  }

  // The links a reply may keep: the allowed hosts plus the contact links' hosts, and mailto:/tel:
  // only to the contact links' addresses and numbers.
  markdownOptions() {
    const hosts = [...this.linkHostsValue];
    const contacts = [];
    for (const { url } of Object.values(this.contactLinksValue)) {
      try {
        const parsed = new URL(url);
        if (parsed.protocol === 'https:') hosts.push(parsed.hostname);
        else contacts.push(decodeURIComponent(parsed.pathname));
      } catch {
        // A malformed link adds nothing.
      }
    }
    return { linkHosts: hosts, contacts };
  }

  clearChips() {
    this.chipsTarget.replaceChildren();
  }

  setBusy(busy) {
    this.busy = busy;
    this.inputTarget.disabled = busy;
    this.inputTarget.placeholder = this.t(busy ? 'widget.input.placeholder_busy' : 'widget.input.placeholder');
    this.submitTarget.disabled = busy || this.inputTarget.value.trim() === '';
    this.panelTarget.classList.toggle('is-busy', busy);
    this.refreshNewChat();
  }

  // Follow the answer while the reader is at the bottom; stay put if they scrolled up.
  trackScroll() {
    if (this.jumping) return;
    const node = this.threadTarget;
    this.setStick(node.scrollHeight - node.scrollTop - node.clientHeight < this.constructor.STICK_PX);
  }

  // The jump button shows while the reader is away from the bottom.
  setStick(stick) {
    this.stick = stick;
    if (this.hasJumpTarget) this.jumpTarget.classList.toggle('is-shown', !stick);
  }

  // Back to the latest message. The smooth scroll's own events would show the button again.
  jump() {
    this.setStick(true);
    this.jumping = true;
    clearTimeout(this.jumpTimer);
    this.jumpTimer = setTimeout(() => { this.jumping = false; }, this.constructor.JUMP_MS);
    const smooth = !window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    this.threadTarget.scrollTo({ top: this.threadTarget.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
  }

  // Follows the latest answer down until its start reaches the top, then stops: a long one is read
  // from its start, and the jump button takes the reader to its end.
  scroll(force = false) {
    if (!force && !this.stick) return;
    const thread = this.threadTarget;
    const start = !force && this.answer?.isConnected
      ? this.answer.getBoundingClientRect().top - thread.getBoundingClientRect().top + thread.scrollTop - this.constructor.ANSWER_TOP_PX
      : Infinity;
    const bottom = thread.scrollHeight - thread.clientHeight;
    if (bottom > 0 && start < bottom) {
      thread.scrollTop = Math.max(0, start);
      this.answer = null;
      this.setStick(false);
      return;
    }
    thread.scrollTop = thread.scrollHeight;
  }

  // -- helpers -----------------------------------------------------------------

  element(tag, text, className) {
    const node = document.createElement(tag);
    if (text !== undefined && text !== null) node.textContent = text;
    if (className) node.className = className;
    return node;
  }

  // Locale and currency come from the channel.
  money(amount, currency) {
    const code = currency || this.currencyValue;
    try {
      return new Intl.NumberFormat(this.localeValue, { style: 'currency', currency: code }).format(amount);
    } catch {
      return `${code} ${amount}`;
    }
  }

  page() {
    const body = document.body;
    return {
      path: window.location.pathname,
      route: body.dataset.route ?? null,
    };
  }

  async session() {
    if (this.sessionId) return this.sessionId;

    const stored = this.ownSession();
    if (stored) {
      this.sessionId = stored.id;
      return this.sessionId;
    }

    const response = await fetch(this.sessionUrlValue, { method: 'POST', credentials: 'same-origin' });
    if (!response.ok) {
      const error = new Error('session');
      error.data = await response.json().catch(() => ({}));
      throw error;
    }

    this.sessionId = (await response.json()).session_id;
    this.storeSession(this.sessionId);
    return this.sessionId;
  }

  // The stored session, if it belongs to this principal. A guest session is adopted after
  // sign-in: the server claimed it, or answers 401 and a new one opens.
  ownSession() {
    const stored = this.storedSession();
    if (!stored) return null;
    if (stored.principal === this.principalValue) return stored;
    if (stored.principal !== 'guest' || this.principalValue === 'guest') return null;

    this.storeSession(stored.id);
    return stored;
  }

  storeSession(id) {
    try {
      localStorage.setItem(this.constructor.STORAGE_KEY, JSON.stringify({ id, principal: this.principalValue }));
    } catch {
      // Without storage the session lasts as long as the page.
    }
  }

  storedSession() {
    try {
      const raw = localStorage.getItem(this.constructor.STORAGE_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  }

  forgetSession() {
    this.sessionId = null;
    clearTranscript();
    try {
      localStorage.removeItem(this.constructor.STORAGE_KEY);
    } catch {
      // Same as above.
    }
  }
}
