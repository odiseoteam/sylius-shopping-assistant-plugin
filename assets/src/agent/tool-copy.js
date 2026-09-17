// Lo que ve el comprador mientras corre cada tool, cuando el modelo no mandó su propio label.
//
// El texto ya no vive acá: lo resuelve el traductor de Symfony y llega al controller como
// diccionario. Este módulo solo sabe qué clave le toca a cada tool, y recibe la función `t`
// para resolverla.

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

// Las tools que tienen una línea propia en el catálogo; el resto cae al nombre de la tool.
const KNOWN_TOOLS = new Set([
  'search_products',
  'get_product_details',
  'search_policies',
  'get_orders',
  'get_order_status',
  'get_fulfillment_options',
  'get_cart',
  'add_to_cart',
  'update_cart_item',
  'remove_from_cart',
  'checkout',
  'recall_memories',
  'save_memory',
  'load_skill',
]);

export function describeToolCall(tool, input = {}, t = (key) => key) {
  const copy = KNOWN_TOOLS.has(tool) ? t(`tool.${tool}`) : null;
  const query = typeof input.query === 'string' ? input.query.trim() : '';
  if (copy && query && QUERY_TOOLS.has(tool)) {
    return `${copy.replace(/…$/, '')} · “${query}”`;
  }
  if (copy) return copy;
  if (tool.startsWith('present_')) return t('tool.presenting');

  return `${tool.replaceAll('_', ' ')}…`;
}

export function pendingComponent(tool) {
  return PENDING_COMPONENT[tool] ?? null;
}
