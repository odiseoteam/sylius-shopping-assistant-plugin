import { Controller } from '@hotwired/stimulus';
import { describeToolCall, pendingComponent } from '../agent/tool-copy.js';
import { translator } from '../agent/i18n.js';
import { renderMarkdown } from '../agent/markdown.js';
import { clearTranscript, loadTranscript, rememberPanelOpen, saveTranscript, wasPanelOpen } from '../agent/transcript-store.js';

/**
 * Widget del asistente de compras: un turno por envío, en Server-Sent Events.
 *
 * Cada turno es un bloque con segmentos (texto, card, error) y una línea de actividad al pie:
 * líneas shimmer hasta el primer evento, el label de la tool mientras corre, nada cuando llega
 * texto. Una tool presentable monta una card esqueleto que el `ui` siguiente del mismo
 * componente reemplaza; `ui_partial` se maneja desde el principio aunque el core aún no lo emita.
 *
 * La sesión del agente queda en localStorage junto con el principal (cliente o invitado) que
 * la abrió. Si el invitado se loguea, el servidor le pasa la sesión al cliente y el widget la
 * sigue; si otro cliente entra en el mismo navegador, se abre una nueva. Lo que
 * se renderizó (mensajes, cards, chips) se guarda al cerrar cada turno y se repone al cargar
 * la página siguiente; la tienda no es SPA.
 */
export default class extends Controller {
  static targets = ['panel', 'launcher', 'thread', 'welcome', 'chips', 'form', 'input', 'submit', 'status', 'indicator'];
  static values = {
    principal: String, sessionUrl: String, chatUrl: String, cartAddUrl: String, showcase: Object,
    // Copy resuelto por el traductor de Symfony, y el locale/moneda del canal para los precios.
    i18n: Object, locale: { type: String, default: 'en' }, currency: { type: String, default: 'USD' },
  };

  static STORAGE_KEY = 'commerce_agent.session';
  static STICK_PX = 96;
  static INPUT_MAX_LINES = 6;

  connect() {
    this.t = translator(this.i18nValue);
    this.sessionId = null;
    this.open = false;
    this.stick = true;
    this.lastMessage = null;
    this.turn = null;
    this.items = [];
    this.setBusy(false);
    this.draft();
    this.readonly = false;
    if ((this.showcaseValue.cards ?? []).length > 0) {
      this.mountShowcase();
      return;
    }
    this.restore();
  }

  // Página de muestra (dev): cada card con su payload ya enriquecido, sin sesión ni turno.
  // Es de solo lectura: lo que tocaría al servidor (chips, opciones, "Agregar") se muestra
  // en un cuadro al pie en lugar de mandarse.
  mountShowcase() {
    this.readonly = true;
    document.body.classList.add('agent-showcase');
    if (this.hasWelcomeTarget) this.welcomeTarget.remove();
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
    if (this.open) this.inputTarget.focus();
  }

  setOpen(open) {
    this.open = open;
    this.panelTarget.hidden = !open;
    this.launcherTarget.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('agent-chat-open', open);
    if (open) {
      this.draft();
      this.scroll(true);
    }
  }

  // -- composer ----------------------------------------------------------------

  keydown(event) {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
      event.preventDefault();
      this.formTarget.requestSubmit();
    }
  }

  // Autosize del textarea. Con el panel oculto no hay layout y scrollHeight vale 0: ahí se
  // deja la altura natural y se vuelve a medir al abrir.
  draft() {
    const input = this.inputTarget;
    this.submitTarget.disabled = this.busy || input.value.trim() === '';
    if (input.offsetParent === null) {
      input.style.height = '';
      return;
    }
    input.style.height = 'auto';
    const line = parseFloat(getComputedStyle(input).lineHeight) || 20;
    const max = line * this.constructor.INPUT_MAX_LINES + 18;
    input.style.height = `${Math.min(input.scrollHeight, max)}px`;
    input.style.overflowY = input.scrollHeight > max ? 'auto' : 'hidden';
  }

  pick(event) {
    const chip = event.target.closest('.agent-chip');
    if (!chip || this.busy) return;
    this.submit(chip.textContent.trim());
  }

  send(event) {
    event.preventDefault();
    this.submit(this.inputTarget.value);
  }

  async submit(text) {
    const message = text.trim();
    if (message === '' || this.busy) return;
    if (this.readonly) {
      this.showPrefill(message);
      return;
    }

    this.inputTarget.value = '';
    this.draft();
    this.clearChips();
    this.lastMessage = message;
    this.stick = true;
    if (this.hasWelcomeTarget) this.welcomeTarget.remove();
    this.items.push({ kind: 'user', text: message });
    this.appendUser(message);
    this.openTurn();
    this.setBusy(true);

    try {
      await this.stream(message);
    } catch (error) {
      // A refused session start (429) carries the server's reason; anything else is the network.
      this.appendError(this.errorText(error?.data, this.t('error.js.connection_lost')));
    } finally {
      this.closeTurn();
      this.setBusy(false);
      this.inputTarget.focus();
    }
  }

  retry() {
    if (this.lastMessage) this.submit(this.lastMessage);
  }

  // -- transporte ---------------------------------------------------------------

  async stream(message) {
    const sessionId = await this.session();
    let response = await this.post(sessionId, message);

    if (response.status === 401) {
      // La sesión venció o cambió de principal: se abre otra y se reintenta una vez.
      this.forgetSession();
      response = await this.post(await this.session(), message);
    }

    return this.consume(response);
  }

  post(sessionId, message) {
    return fetch(this.chatUrlValue, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-Session-Id': sessionId },
      body: JSON.stringify({ message, page: this.page() }),
    });
  }

  async consume(response) {
    if (response.status === 429 || response.status === 400) {
      this.appendError(this.errorText(await response.json().catch(() => ({}))));
      return;
    }

    if (!response.ok || !response.body) {
      this.appendError(this.t('error.js.unavailable'));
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
        this.appendError(this.errorText(data));
        break;
      default:
        break;
    }
  }

  // Lo que la tienda quiera hacer cuando cambió el carrito (refrescar el badge, abrir el
  // offcanvas) lo escucha acá; el widget sólo avisa. `source` distingue el botón de la card
  // ('button') de una escritura del agente por chat ('agent').
  cartChanged(cart, source = 'agent') {
    document.dispatchEvent(new CustomEvent('agent:cart-updated', { detail: { cart, source } }));
  }

  // -- botón "Agregar" -------------------------------------------------------------

  // Agrega sin pasar por el modelo: el servidor corre la misma tool con los mismos gates y le
  // deja una nota al asistente para el turno siguiente. Una familia con opciones no se agrega
  // directo: se lo pide al asistente, que las resuelve por chat.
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

    // El motivo queda a la vista hasta el próximo intento, debajo de la fila del botón.
    const card = button.closest('.agent-product, .agent-compare');
    if (phase === 'busy' || reason) card?.querySelector('.agent-product__error')?.remove();
    if (reason) {
      const note = this.element('p', reason, 'agent-product__error');
      note.setAttribute('role', 'alert');
      (button.closest('.agent-product__foot, .agent-compare__foot') ?? button).after(note);
    }
  }

  // -- turno ---------------------------------------------------------------------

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
    this.showThinking();
    this.scroll();
  }

  closeTurn() {
    if (!this.turn) return;
    this.turn.activity.remove();
    for (const skeleton of this.turn.pending.values()) skeleton.remove();
    // Una card que quedó en parcial nunca recibió su ui: la llamada terminó rechazada.
    for (const node of this.turn.streams.values()) {
      if (node.dataset.partial === undefined) continue;
      this.turn.record.segments = this.turn.record.segments.filter((segment) => segment !== node.record);
      node.remove();
    }
    clearTimeout(this.turn.messageTimer);
    this.turn = null;
    this.setStatus(this.t('widget.status.online'));
    if (this.sessionId) saveTranscript(this.sessionId, this.items);
    requestAnimationFrame(() => this.scroll());
  }

  // -- reponer el hilo de la página anterior -------------------------------------

  restore() {
    const stored = this.ownSession();
    if (!stored) {
      clearTranscript();
      return;
    }

    const items = loadTranscript(stored.id);
    if (items.length === 0) return;

    this.items = items;
    if (this.hasWelcomeTarget) this.welcomeTarget.remove();
    for (const item of items) this.replay(item);

    const last = items[items.length - 1];
    if (last.kind === 'assistant' && (last.chips ?? []).length > 0) this.renderChips(last.chips);
    this.lastMessage = items.filter((item) => item.kind === 'user').pop()?.text ?? null;

    if (wasPanelOpen()) this.setOpen(true);
    this.scroll(true);
  }

  replay(item) {
    if (item.kind === 'user') {
      this.appendUser(item.text);
      return;
    }

    const node = this.element('div', undefined, 'agent-turn');
    const segments = this.element('div', undefined, 'agent-turn__segments');
    for (const segment of item.segments ?? []) {
      if (segment.type === 'text') {
        const text = this.element('div', undefined, 'agent-text');
        renderMarkdown(segment.text, text);
        segments.append(text);
      } else if (segment.type === 'ui') {
        const card = this.card(segment.component, segment.payload);
        card.classList.remove('agent-reveal');
        card.dataset.component = segment.component;
        segments.append(card);
      } else if (segment.type === 'error') {
        segments.append(this.errorNode(segment.text));
      }
    }
    node.append(segments);
    this.threadTarget.append(node);
  }

  // Indicador de actividad: vive debajo de lo que se va escribiendo durante todo el turno.
  // El nodo sale de la plantilla de la tienda (o es un punto por defecto); al lado, el
  // mensaje de la tool en curso cuando lo hay.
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

  // El mensaje queda hasta que lo reemplace otro o llegue contenido, y nunca menos de
  // ACTIVITY_HOLD_MS: una tool rápida lo mostraría unos milisegundos y parpadearía.
  static ACTIVITY_HOLD_MS = 600;

  setActivity(message) {
    if (!this.turn) return;
    clearTimeout(this.turn.messageTimer);
    this.turn.message.textContent = message;
    this.turn.messageAt = performance.now();
    this.setStatus(message);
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

  // Los skeletons pendientes van siempre al final: el texto que llega mientras corre la
  // tool queda arriba y la card cae debajo, donde el modelo la termina de presentar.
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
    // Sin texto: el mensaje ya va al lado del indicador de actividad, justo debajo.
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

    // Un frame parcial que reemplaza a otro no vuelve a animar la card entera: sólo entran
    // con reveal los productos que no estaban en el frame anterior.
    if (partial) node.dataset.partial = '';
    if (existing?.dataset.partial !== undefined) {
      node.classList.remove('agent-reveal');
      const shown = existing.querySelectorAll('.agent-product').length;
      node.querySelectorAll('.agent-product').forEach((product, index) => { if (index >= shown) product.classList.add('agent-reveal'); });
    }

    // Un parcial reemplazado conserva su registro; un skeleton no tiene ninguno.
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
  }

  // Un frame parcial lleva al final un esqueleto: el producto, la columna, el paso o la
  // sección que el modelo está escribiendo en ese momento.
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
    } else {
      node.append(this.element('pre', JSON.stringify(payload, null, 2)));
    }

    return node;
  }

  renderProducts(node, payload, partial = false) {
    if (payload.title) node.append(this.element('h3', payload.title, 'agent-card__title'));

    const picks = payload.picks ?? [];
    const list = payload.layout === 'list' ? this.element('div', undefined, 'agent-products agent-products--list') : this.carousel();
    // Todas las tiles reservan el alto de la razón cuando alguna la trae, así el precio y el
    // botón quedan a la misma altura en toda la fila.
    const noted = picks.some((pick) => pick.reason);
    for (const pick of picks) {
      list.append(this.productCard(pick, { note: pick.reason ?? (noted ? '' : null), variant: payload.layout === 'list' ? 'row' : 'tile' }));
    }
    if (partial) list.append(this.skeletonTile(payload.layout === 'list' ? 'row' : 'tile'));
    node.append(list.closest('.agent-carousel') ?? list);
  }

  // Fila con scroll horizontal, flechas y fades que aparecen sólo cuando hay más contenido
  // de cada lado. Devuelve la lista; el wrapper es `list.closest('.agent-carousel')`.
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

  // Una tile del carousel por defecto; `compact` es la mini tile del plan y `row` la fila
  // con miniatura de una lista.
  productCard(product, { note = null, variant = 'tile' } = {}) {
    const card = this.element('article', undefined, `agent-product agent-product--${variant}`);

    card.append(this.productMedia(product));

    const body = this.element('div', undefined, 'agent-product__body');
    body.append(this.element('span', product.brand ?? product.category ?? '', 'agent-product__category'));
    const link = this.element('a', product.title ?? product.product_id, 'agent-product__name');
    link.title = product.title ?? '';
    if (product.url) link.href = product.url;
    body.append(link);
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

  productMedia(product, className = 'agent-product__media') {
    const media = this.element('a', undefined, className);
    if (product.url) media.href = product.url;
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
      ? this.submit(this.t('card.choose_options_message').replace('%title%', product.title).replace('%id%', product.product_id))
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

  // Cada card es una fila de la grilla (cabecera, ideal para, pros, contras, botón) con
  // subgrid, así el mismo bloque queda a la misma altura en todas las columnas.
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
      if (entry.url) name.href = entry.url;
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

  // Cada paso con productos aporta el más barato; la barra reparte el total entre pasos.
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

  // Estados de Sylius: el pedido siempre está hecho; pagado según payment_state y enviado
  // según shipping_state. Un pedido cancelado no lleva riel.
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

  // Sólo la fecha, leída por partes para que la zona horaria no la corra un día.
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
      // El nombre de una variante en Sylius ya trae sus opciones; no se repiten debajo.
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

  renderChips(chips) {
    this.clearChips();
    chips.forEach((chip, index) => {
      const button = this.element('button', chip, 'agent-chip agent-reveal');
      button.type = 'button';
      button.style.animationDelay = `${index * 70}ms`;
      this.chipsTarget.append(button);
    });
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
      // Prosa a los dos lados de una tool comparte segmento; el límite lleva salto de párrafo.
      this.turn.raw += '\n\n';
    }
    this.turn.afterTool = false;
    this.turn.raw += text;
    this.turn.textRecord.text = this.turn.raw;
    renderMarkdown(this.turn.raw, this.turn.text);
    this.clearActivity();
    this.scroll();
  }

  // Un error del servidor trae `{code, message}`: se traduce el código y, si la tienda no lo
  // tiene, queda el texto neutro con el que vino.
  errorText(data, fallback = this.t('error.js.unavailable')) {
    const key = data?.code ? `error.http.${data.code}` : null;
    if (key && this.t(key) !== key) return this.t(key);
    return data?.message ?? fallback;
  }

  appendError(message) {
    if (!this.turn) this.openTurn();
    this.turn.record.segments.push({ type: 'error', text: message });
    this.turn.segments.append(this.errorNode(message));
    this.turn.text = null;
    this.clearActivity();
    this.scroll();
  }

  errorNode(message) {
    const node = this.element('div', undefined, 'agent-error');
    node.setAttribute('role', 'alert');
    node.append(this.element('span', message));
    const retry = this.element('button', this.t('card.retry'), 'agent-error__retry');
    retry.type = 'button';
    retry.addEventListener('click', () => this.retry());
    node.append(retry);
    return node;
  }

  clearChips() {
    this.chipsTarget.replaceChildren();
  }

  setStatus(text) {
    this.statusTarget.textContent = text;
  }

  setBusy(busy) {
    this.busy = busy;
    this.inputTarget.disabled = busy;
    this.inputTarget.placeholder = this.t(busy ? 'widget.input.placeholder_busy' : 'widget.input.placeholder');
    this.submitTarget.disabled = busy || this.inputTarget.value.trim() === '';
    this.panelTarget.classList.toggle('is-busy', busy);
    if (busy) this.setStatus(this.t('widget.status.typing'));
  }

  // El scroll sigue a la respuesta mientras el lector esté abajo; si subió a leer, se queda.
  trackScroll() {
    const node = this.threadTarget;
    this.stick = node.scrollHeight - node.scrollTop - node.clientHeight < this.constructor.STICK_PX;
  }

  scroll(force = false) {
    if (!force && !this.stick) return;
    this.threadTarget.scrollTop = this.threadTarget.scrollHeight;
  }

  // -- helpers -----------------------------------------------------------------

  element(tag, text, className) {
    const node = document.createElement(tag);
    if (text !== undefined && text !== null) node.textContent = text;
    if (className) node.className = className;
    return node;
  }

  // El locale y la moneda salen del canal, no del código: formatear siempre en es-AR con cero
  // decimales redondeaba los precios de cualquier tienda que no vendiera en pesos.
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

  // La sesión guardada, si es de este principal. La de un invitado que ya se logueó se adopta:
  // el servidor la reclamó al login y, si no, contesta 401 y se abre otra.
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
      // Sin storage la sesión dura lo que dura la página.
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
      // idem
    }
  }
}
