// Lo que ve el comprador mientras corre cada tool, cuando el modelo no mandó su propio label.

const TOOL_COPY = {
  search_products: 'Buscando en el catálogo…',
  get_product_details: 'Leyendo la ficha…',
  search_policies: 'Revisando las políticas…',
  get_orders: 'Buscando tus pedidos…',
  get_order_status: 'Buscando tu pedido…',
  get_fulfillment_options: 'Consultando envíos y retiro…',
  get_cart: 'Revisando el carrito…',
  add_to_cart: 'Actualizando el carrito…',
  update_cart_item: 'Actualizando el carrito…',
  remove_from_cart: 'Actualizando el carrito…',
  checkout: 'Preparando el resumen…',
  recall_memories: 'Recordando lo que me contaste…',
  save_memory: 'Anotando para la próxima…',
  load_skill: 'Cargando…',
};

const QUERY_TOOLS = new Set(['search_products', 'search_policies']);

// La card esqueleto se monta cuando el modelo empieza a escribir la card, no antes: anclarla
// a la búsqueda mostraba un esqueleto que después no llegaba si el modelo respondía en texto.
const PENDING_COMPONENT = {
  present_products: 'products',
  present_comparison: 'comparison',
  present_plan: 'plan',
  present_guide: 'guide',
  present_order_status: 'order_status',
};

export function describeToolCall(tool, input = {}) {
  const copy = TOOL_COPY[tool];
  const query = typeof input.query === 'string' ? input.query.trim() : '';
  if (copy && query && QUERY_TOOLS.has(tool)) {
    return `${copy.replace(/…$/, '')} · “${query}”`;
  }
  if (copy) return copy;
  if (tool.startsWith('present_')) return 'Armando la respuesta…';
  return `${tool.replaceAll('_', ' ')}…`;
}

export function pendingComponent(tool) {
  return PENDING_COMPONENT[tool] ?? null;
}
