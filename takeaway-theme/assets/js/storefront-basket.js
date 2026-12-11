/* global wp */
(() => {
	'use strict';

	const { createElement: el, createRoot, flushSync } = wp.element;
	const roots = new WeakMap();

	function QuantityButton({ item, step, label, icon }) {
		return el('button', {
			type: 'button',
			'data-action': 'line-qty',
			'data-step': step,
			'data-key': item.key,
			'data-q': item.quantity + step,
			'aria-label': label,
		}, el('svg', { className: 'i', 'aria-hidden': true }, el('use', { href: '#i-' + icon })));
	}

	function BasketLine({ item, ui, amount }) {
		const labels = { name: item.name };
		const last = item.quantity < 2;
		const image = item.images?.[0]?.thumbnail;
		const options = item.item_data?.length ? el('dl', { className: 'sline__options tt:wrap-break-word' },
			item.item_data.map((field, index) => el('div', { key: index }, el('dt', null, field.key), el('dd', null, field.value)))) : null;
		return el('div', { className: 'sline' },
			el('div', { className: 'sline__img' }, image ? el('img', { src: image, alt: '' }) : item.name.slice(0, 1)),
			el('div', { className: 'tt:min-w-0' },
				el('div', { className: 'sline__name tt:wrap-break-word' }, item.name),
				options,
				el('div', { className: 'stepper stepper--sm' },
					el(QuantityButton, { item, step: -1, label: ui(last ? 'removeItem' : 'oneFewer', labels), icon: last ? 'close' : 'minus' }),
					el('output', { className: 'tt:tabular-nums' }, item.quantity),
					el(QuantityButton, { item, step: 1, label: ui('oneMore', labels), icon: 'plus' }))),
			el('div', { className: 'sline__price num' }, amount(item.totals.line_subtotal, item.totals)));
	}

	function BasketLines({ cart, ui, amount, checkoutUrl }) {
		const totals = cart.totals || {};
		const total = amount(totals.total_price, totals);
		return el('div', { className: 'sbag__filled' },
			el('div', { className: 'sbag__lines' }, cart.items.map(item => el(BasketLine, { key: item.key, item, ui, amount }))),
			el('dl', { className: 'totals' },
				el('div', null, el('dt', null, ui('subtotal')), el('dd', { className: 'num' }, amount(totals.total_items, totals))),
				el('div', { className: 'total' }, el('dt', null, ui('total')), el('dd', { className: 'num' }, total))),
			el('a', { className: 'btn btn--primary btn--block btn--split', href: checkoutUrl },
				el('span', null, ui('checkout')), el('span', { className: 'num' }, total)));
	}

	window.TT_RenderBasket = (bag, cart, props) => {
		const empty = bag.querySelector('.sbag__empty');
		const hasItems = cart.items.length > 0;
		if (empty) empty.hidden = hasItems;

		let entry = roots.get(bag);
		if (!entry && !hasItems) return;
		if (!entry) {
			const container = document.createElement('div');
			bag.append(container);
			entry = { container, root: createRoot(container) };
			roots.set(bag, entry);
		}
		const focused = entry.container.contains(document.activeElement);
		flushSync(() => entry.root.render(hasItems ? el(BasketLines, { ...props, cart }) : null));
		if (focused && !entry.container.contains(document.activeElement)) {
			const nextFocus = hasItems ? entry.container.querySelector('button, a') : empty?.querySelector('a') || bag.closest('dialog')?.querySelector('form button');
			nextFocus?.focus({ preventScroll: true });
		}
	};
})();
