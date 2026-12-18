// The label shown while a tool runs, unless the model sent its own. This module only maps each
// tool to its translation key; `t` resolves it.

const QUERY_TOOLS = new Set(['search_products', 'search_knowledge']);

// The skeleton mounts when the model starts writing the card, not on search: otherwise it
// stayed empty when the model answered in text.
const PENDING_COMPONENT = {
  present_products: 'products',
  present_comparison: 'comparison',
  present_plan: 'plan',
  present_guide: 'guide',
  present_order_status: 'order_status',
};

// Tools with their own label. Another package's tool gets one by passing `tool.<name>` among the
// widget's texts; the rest fall back to the tool name.
const KNOWN_TOOLS = new Set([
  'search_products',
  'get_product_details',
  'search_knowledge',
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
  const key = `tool.${tool}`;
  const translated = t(key);
  const copy = KNOWN_TOOLS.has(tool) || translated !== key ? translated : null;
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
