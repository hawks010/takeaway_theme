// A dish click selects a recipe. Only the Core customiser can put it into the basket.
document.addEventListener('click', function (event) {
	const action = event.target.closest('[data-action]');
	if (!action || !['item', 'quick', 'quick-add', 'basket', 'cart', 'bag'].includes(action.dataset.action)) return;
	const menu = window.TT_STORE?.coreMenu;
	if (!menu) return;
	event.preventDefault();
	event.stopImmediatePropagation();
	if (action.matches(':disabled, [aria-disabled="true"]')) return;
	const target = new URL(menu);
	const match = /^core-([1-9][0-9]*)$/.exec(action.dataset.id || '');
	if (match) target.searchParams.set('dish', match[1]);
	target.hash = match ? 'native-order' : 'tos-basket';
	window.location.assign(target.href);
}, true);
