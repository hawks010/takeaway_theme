// Refund maths for the order sheet. Plain JS so node --test can cover it.

const pennies = value => Math.round(Number(value) * 100);

/** The amount a refund form would send, never more than what is left to refund. */
export function refundAmount(refund, items, refundable) {
  const cap = pennies(refundable);
  let total = 0;
  if (refund.mode === 'all') total = cap;
  else if (refund.mode === 'custom') total = pennies(refund.custom || 0);
  else for (const item of items) {
    const qty = refund.lines[item.id] || 0;
    if (!qty) continue;
    const remaining = item.quantity - item.refunded_qty;
    total += item.refund_parts
      ? item.refund_parts.reduce((sum, part) => sum + Math.round(part * qty / remaining), 0)
      : pennies(item.unit) * qty;
  }
  if (!Number.isFinite(total) || total <= 0) return 0;
  return Math.min(total, cap) / 100;
}
