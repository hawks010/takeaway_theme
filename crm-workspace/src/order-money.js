// Refund maths for the order sheet. Plain JS so node --test can cover it.

const pennies = value => Math.round(Number(value) * 100);

/** The amount a refund form would send, never more than what is left to refund. */
export function refundAmount(refund, items, refundable) {
  const cap = pennies(refundable);
  let total = 0;
  if (refund.mode === 'all') total = cap;
  else if (refund.mode === 'custom') total = pennies(refund.custom || 0);
  else for (const item of items) {
    const quantity = refund.lines[item.id] || 0;
    if (!quantity) continue;
    if (Array.isArray(item.refund_amounts_pence)) {
      total += item.refund_amounts_pence[quantity] ?? NaN;
    } else if (item.refund_parts) {
      const remaining = item.quantity - item.refunded_qty;
      total += item.refund_parts.reduce((sum, part) => sum + Math.round(part * quantity / remaining), 0);
    } else total += pennies(item.unit) * quantity;
  }
  if (!Number.isFinite(total) || total <= 0) return 0;
  return Math.min(total, cap) / 100;
}
