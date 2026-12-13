/* global wp */
(() => {
	'use strict';

	const { createElement: el, createRoot, flushSync, useState } = wp.element;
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
		const fields = item.item_data || [];
		const options = fields.filter(field => field.key !== window.TT_ORDER_UI?.allergens);
		const allergens = fields.find(field => field.key === window.TT_ORDER_UI?.allergens);
		return el('div', { className: 'sline' },
			el('div', { className: 'sline__img' }, image ? el('img', { src: image, alt: '' }) : item.name.slice(0, 1)),
			el('div', { className: 'tt:min-w-0' },
				el('div', { className: 'sline__name tt:wrap-break-word' }, item.name),
				options.length > 0 && el('dl', { className: 'sline__options tt:wrap-break-word' },
					options.map((field, index) => el('div', { key: index }, el('dt', null, field.key), el('dd', null, field.value)))),
				allergens && el('details', { className: 'tt-order-allergens' },
					el('summary', null, allergens.key), el('p', null, allergens.value)),
				el('div', { className: 'stepper stepper--sm' },
					el(QuantityButton, { item, step: -1, label: ui(last ? 'removeItem' : 'oneFewer', labels), icon: last ? 'close' : 'minus' }),
					el('output', { className: 'tt:tabular-nums' }, item.quantity),
					el(QuantityButton, { item, step: 1, label: ui('oneMore', labels), icon: 'plus' }))),
			el('div', { className: 'sline__price num' }, amount(item.totals.line_subtotal, item.totals)));
	}

	function CouponForm({ cart, coupon }) {
		const [busy, setBusy] = useState(false);
		const [error, setError] = useState('');
		const change = async (code, remove = false) => {
			if (!code || busy) return;
			setBusy(true);
			setError('');
			try { await coupon(code, remove); }
			catch (fault) { setError(fault.message || labels.couponFailed); }
			finally { setBusy(false); }
		};
		return el('details', { className: 'tt-order-coupons' },
			el('summary', null, labels.coupon),
			cart.coupons?.map(item => el('p', { key: item.code, className: 'tt:flex tt:gap-3 tt:items-center' },
				item.code, el('button', { type: 'button', disabled: busy, onClick: () => change(item.code, true) }, labels.remove))),
			el('form', { onSubmit: event => {
				event.preventDefault();
				change(String(new FormData(event.currentTarget).get('coupon')).trim());
			} }, el('label', null, labels.code, el('input', { name: 'coupon', required: true, maxLength: 100 })),
			el('button', { type: 'submit', disabled: busy }, labels.apply)),
			error && el('p', { role: 'alert' }, error));
	}
	const labels = window.TT_ORDER_UI || {};
	function BasketLines({ cart, ui, amount, checkoutUrl, page, coupon }) {
		const totals = cart.totals || {};
		const total = amount(totals.total_price, totals);
		const charge = (value, label) => Number(value) > 0
			? el('div', { key: label }, el('dt', null, label), el('dd', { className: 'num' }, amount(value, totals))) : null;
		return el('div', { className: page ? 'tt-order-basket-grid' : 'sbag__filled' },
			el('div', { className: 'sbag__lines' }, cart.items.map(item => el(BasketLine, { key: item.key, item, ui, amount }))),
			el('div', { className: page ? 'tt-order-basket-summary' : '' },
			el('dl', { className: 'totals' },
				el('div', null, el('dt', null, ui('subtotal')), el('dd', { className: 'num' }, amount(totals.total_items, totals))),
				page && charge(totals.total_shipping, labels.delivery),
				page && charge(totals.total_tax, labels.tax),
				page && (cart.fees || []).map(fee => charge(fee.totals?.total, fee.name)),
				page && Number(totals.total_discount) > 0 && el('div', null, el('dt', null, labels.discount), el('dd', null, '−' + amount(totals.total_discount, totals))),
				el('div', { className: 'total' }, el('dt', null, ui('total')), el('dd', { className: 'num' }, total))),
			el('a', { className: page ? 'btn btn--primary btn--block' : 'btn btn--primary btn--block btn--split', href: checkoutUrl },
				el('span', null, ui('checkout')), !page && el('span', { className: 'num' }, total)),
			page && el(CouponForm, { cart, coupon })));
	}

	function TipChoices({ title, options }) {
		return el('fieldset', { className: 'tt-order-tip' }, el('legend', null, title),
			el('div', { className: 'tt-order-choices' }, options.map(option => el('label', { key: option.value },
				el('input', {
					type: 'radio', name: 'ttos_order_tip', value: option.value, defaultChecked: option.checked,
					onChange: () => window.jQuery?.(document.body).trigger('update_checkout'),
				}), el('span', null, option.label)))));
	}

	function ExtraButton({ id, name, text }) {
		const [state, setState] = useState('ready');
		const [error, setError] = useState('');
		return el('div', null,
			el('button', {
				type: 'button', className: 'ttos-smart-upsell-add', disabled: state !== 'ready',
				'aria-label': state === 'added' ? undefined : text + ' ' + name,
				onClick: async () => {
					setState('busy');
					setError('');
					try { await window.TT_AddCheckoutExtra(id, name); setState('added'); }
					catch (fault) { setError(fault.message); setState('ready'); }
				},
			}, state === 'added' ? labels.added : state === 'busy' ? labels.adding : text),
			error && el('p', { role: 'alert' }, error));
	}

	function AccountNav({ label, links }) {
		return el('nav', { className: 'woocommerce-MyAccount-navigation tt-order-account-nav', 'aria-label': label },
			el('ul', null, links.map(link => el('li', {
				className: link.current ? 'is-active' : '', key: link.url,
			}, el('a', { href: link.url, 'aria-current': link.current ? 'page' : undefined }, link.name)))));
	}

	function OrderProgress({ label, steps }) {
		return el('ol', { className: 'ttos-tracker-timeline tt-order-timeline', 'aria-label': label }, steps.map(step =>
			el('li', { className: step.style, 'aria-current': step.current ? 'step' : undefined, key: step.text }, step.text)));
	}

	function enhance(node, component, props) {
		if (!node) return;
		const container = document.createElement('div');
		container.className = 'tt:contents';
		node.replaceWith(container);
		createRoot(container).render(el(component, props));
	}

	document.addEventListener('DOMContentLoaded', () => {
		const tips = document.querySelector('[data-order-tip]');
		if (tips) enhance(tips, TipChoices, {
			title: tips.querySelector('legend').textContent,
			options: Array.from(tips.querySelectorAll('label'), label => {
				const field = label.querySelector('input');
				return { value: field.value, checked: field.checked, label: label.textContent.trim() };
			}),
		});
		if (window.TT_AddCheckoutExtra) document.querySelectorAll('[data-order-extra]').forEach(button => {
			const name = button.closest('article')?.querySelector('h3')?.textContent.trim();
			if (name) enhance(button, ExtraButton, { id: Number(button.dataset.orderExtra), name, text: button.textContent.trim() });
		});
		const account = document.querySelector('[data-order-screen="account"] .woocommerce-MyAccount-navigation');
		if (account) enhance(account, AccountNav, {
			label: account.getAttribute('aria-label') || labels.account,
			links: Array.from(account.querySelectorAll('a'), link => ({
				url: link.href, name: link.textContent.trim(), current: link.closest('.is-active') !== null,
			})),
		});
		const timeline = document.querySelector('.ttos-tracker-timeline');
		if (timeline) enhance(timeline, OrderProgress, {
			label: timeline.getAttribute('aria-label'),
			steps: Array.from(timeline.children, step => ({
				text: step.textContent, style: step.className, current: step.hasAttribute('aria-current'),
			})),
		});
	});

	window.TT_RenderBasket = (bag, cart, props) => {
		const empty = bag.querySelector('.sbag__empty');
		const hasItems = cart.items.length > 0;
		if (empty) empty.hidden = hasItems;

		const page = bag.hasAttribute('data-order-basket');
		if (page) {
			bag.hidden = false;
			const native = document.querySelector('[data-order-native-basket]');
			native?.classList.add('tt-order-native-enhanced');
		}
		let entry = roots.get(bag);
		if (!entry && !hasItems) return;
		if (!entry) {
			const container = document.createElement('div');
			bag.append(container);
			entry = { container, root: createRoot(container) };
			roots.set(bag, entry);
		}
		const focused = entry.container.contains(document.activeElement);
		flushSync(() => entry.root.render(hasItems ? el(BasketLines, { ...props, cart, page }) : null));
		if (focused && !entry.container.contains(document.activeElement)) {
			const nextFocus = hasItems ? entry.container.querySelector('button, a') : empty?.querySelector('a') || bag.closest('dialog')?.querySelector('form button');
			nextFocus?.focus({ preventScroll: true });
		}
	};
})();
