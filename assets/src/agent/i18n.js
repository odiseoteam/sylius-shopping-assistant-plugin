// Fallbacks del widget, en inglés.
//
// El copy real lo manda el template como diccionario plano (`data-agent-chat-i18n-value`),
// resuelto por el traductor de Symfony contra el dominio OdiseoSyliusShoppingAssistant. Esto es solo
// la red: si una tienda se quedó con un override viejo del template, el widget sigue en inglés
// en lugar de mostrar la clave cruda.

export const FALLBACK = {
  'card.pros': 'Pros',
  'card.cons': 'Cons',
  'card.recommended': 'Recommended',
  'card.out_of_stock': 'Out of stock',
  'card.add': 'Add',
  'card.adding': 'Adding…',
  'card.added': 'Added',
  'card.add_failed': 'Not added',
  'card.choose_options': 'Choose options',
  'card.choose_options_message': 'I want to add "%title%" (%id%) to the cart',
  'card.cart_title': 'Your cart',
  'card.total': 'Total',
  'card.checkout': 'Go to checkout',
  'card.track_shipment': 'Track the shipment',
  'card.retry': 'Try again',
  'card.order.payment': 'Payment',
  'card.order.shipping': 'Shipping',
  'card.order.eta': 'Arrives',
  'card.order.number': 'Order',
  'card.price_from': 'from',
  'card.best_for': 'Best for',
  'card.sources': 'Sources',

  'widget.input.placeholder': 'Type your question',
  'widget.input.placeholder_busy': 'Thinking…',
  'widget.status.online': 'Online',
  'widget.status.typing': 'Typing…',
  'widget.status.thinking': 'Thinking',

  'tool.search_products': 'Searching the catalog…',
  'tool.get_product_details': 'Reading the product page…',
  'tool.search_policies': 'Checking the policies…',
  'tool.get_orders': 'Looking up your orders…',
  'tool.get_order_status': 'Looking up your order…',
  'tool.get_fulfillment_options': 'Checking delivery and pickup…',
  'tool.get_cart': 'Checking the cart…',
  'tool.add_to_cart': 'Updating the cart…',
  'tool.update_cart_item': 'Updating the cart…',
  'tool.remove_from_cart': 'Updating the cart…',
  'tool.checkout': 'Preparing the summary…',
  'tool.recall_memories': 'Remembering what you told me…',
  'tool.save_memory': 'Noting that for next time…',
  'tool.load_skill': 'Loading…',
  'tool.presenting': 'Putting the answer together…',

  'error.js.connection_lost': 'The connection dropped. Please try again.',
  'error.js.unavailable': 'The assistant is unavailable right now.',
  'error.js.session_expired': 'The conversation expired. Write to the assistant again.',
  'error.js.add_refused': 'That could not be added. Ask the assistant for it.',
};

/** @param {Record<string, string>} dictionary the translated strings handed over by the template */
export function translator(dictionary) {
  return (key) => dictionary?.[key] ?? FALLBACK[key] ?? key;
}
