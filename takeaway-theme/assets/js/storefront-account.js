(() => {
    const { createElement: h, createRoot, flushSync, useState } = window.wp.element;
    const { __, sprintf } = window.wp.i18n;

    function mount(node, component, props) {
        if (!node) return false;
        try {
            const root = createRoot(node);
            flushSync(() => root.render(h(component, props)));
            return node.childElementCount > 0;
        } catch (error) {
            console.error('Takeaway account view could not load.', error);
            return false;
        }
    }

    function AccountHeading({ title, links }) {
        return h('header', { className: 'tt-account-screen-heading' },
            h('h2', null, title),
            links.length > 0 && h('nav', { className: 'tt-account-section-tabs', 'aria-label': __('In this section', 'takeaway-theme') },
                links.map(link => h('a', {
                    key: link.url, href: link.url, 'aria-current': link.current ? 'page' : undefined
                }, link.label)))
        );
    }

    function AccountRecords({ records }) {
        return h('ul', { className: 'tt-account-records' }, records.map(record =>
            h('li', { className: 'tt-account-record', key: record.key },
                h('div', { className: 'tt-account-record-main' },
                    record.url
                        ? h('a', { href: record.url, className: 'tt-account-record-name' }, record.title)
                        : h('strong', { className: 'tt-account-record-name' }, record.title),
                    h('span', { className: 'tt-account-muted' }, record.details)
                ),
                record.status && h('span', { className: 'tt-account-badge tt-account-record-status' }, record.status),
                record.total && h('strong', { className: 'tt-account-record-total' }, record.total),
                h('div', { className: 'tt-account-actions' }, record.actions.map(action =>
                    h('a', {
                        key: action.href, href: action.href, className: action.className + ' tt-account-record-action',
                        'aria-label': action.label || sprintf(__('%1$s for %2$s', 'takeaway-theme'), action.text, record.title)
                    }, action.text)))
            )
        ));
    }

    function enhanceAccountRecords(screen) {
        const orders = screen.dataset.ttAccountScreen === 'orders';
        const payments = screen.dataset.ttAccountScreen === 'payment-methods';
        if (!orders && !payments) return;

        const table = screen.parentElement.querySelector(orders ? '.woocommerce-orders-table' : '.account-payment-methods-table');
        if (!table || !table.tBodies.length) return;
        const names = orders ? ['order-number', 'order-date', 'order-status', 'order-total', 'order-actions'] : ['method', 'expires', 'actions'];
        const prefix = orders ? '.woocommerce-orders-table__cell-' : '.payment-method-';
        const rows = Array.from(table.tBodies).flatMap(body => Array.from(body.rows));
        const text = cell => cell.textContent.trim().replace(/\s+/g, ' ');
        const records = [];

        for (const row of rows) {
            // Leave gateway extensions and richer order totals on the styled WooCommerce table.
            if (row.cells.length !== names.length || row.querySelector('[id], input, button, select, del, ins, img, [onclick]')) return;
            const cells = names.map(name => row.querySelector(prefix + name));
            if (cells.some(cell => !cell)) return;
            const actionsCell = cells[cells.length - 1];
            if (Array.from(actionsCell.children).some(child => child.tagName !== 'A')) return;
            const actions = Array.from(actionsCell.querySelectorAll('a[href]'), link => ({
                href: link.href, text: text(link), label: link.getAttribute('aria-label'), className: link.className
            }));
            if (actions.some(action => !/^https?:/.test(action.href))) return;

            const [primary, detail] = cells;
            const url = orders ? primary.querySelector('a[href]')?.href : '';
            const expires = detail.dataset.title;
            records.push({
                key: url || actions[0]?.href || records.length,
                title: text(primary),
                url,
                details: !orders && expires ? expires + ' ' + text(detail) : text(detail),
                status: orders ? text(cells[2]) : row.classList.contains('default-payment-method') ? __('Default', 'takeaway-theme') : '',
                total: orders ? text(cells[3]) : '',
                actions
            });
        }

        if (!records.length) return;
        const root = document.createElement('div');
        table.before(root);
        if (mount(root, AccountRecords, { records })) table.hidden = true;
    }

    function RecentOrder({ order }) {
        return h('li', { className: 'tt-account-order-row' },
            h('div', { className: 'tt:grid tt:gap-1' },
                h('a', { href: order.url, className: 'tt-account-text-link' }, sprintf(__('Order #%s', 'takeaway-theme'), order.number)),
                h('span', { className: 'tt-account-muted' }, order.date)
            ),
            h('span', { className: 'tt-account-badge' }, order.status),
            h('strong', null, order.total),
            order.receipt && h('a', { href: order.receipt, className: 'tt-account-text-link' }, __('Receipt', 'takeaway-theme'))
        );
    }

    function Overview({ name, menu, ordersUrl, stats, orders, hasBanner }) {
        return h('div', { className: 'tt-account-stack' },
            h('section', { className: 'tt-account-welcome' },
                h('div', null,
                    h('h2', null, sprintf(__('Good to see you, %s', 'takeaway-theme'), name)),
                    h('p', null, __('Manage your orders, details and rewards.', 'takeaway-theme'))
                ),
                !hasBanner && h('a', { className: 'tt-account-button', href: menu }, __('Browse the menu', 'takeaway-theme'))
            ),
            h('dl', { className: 'tt-account-stats-new' }, stats.map(({ label, value }) =>
                h('div', { key: label }, h('dt', null, label), h('dd', null, value))
            )),
            h('section', { className: 'tt-account-surface' },
                h('div', { className: 'tt-account-section-head' },
                    h('h3', null, __('Recent orders', 'takeaway-theme')),
                    orders.length > 0 && h('a', { href: ordersUrl, className: 'tt-account-text-link' }, __('View all orders', 'takeaway-theme'))
                ),
                orders.length
                    ? h('ul', { className: 'tt-account-order-list' }, orders.map((order) => h(RecentOrder, { key: order.url, order })))
                    : h('p', null, __('Your orders and receipts will appear here once you order.', 'takeaway-theme'))
            )
        );
    }

    function SelectOptions({ options }) {
        return Object.entries(options).map(([code, label]) => h('option', { key: code, value: code }, label));
    }

    function AddressFields({ values, countries, states, fields }) {
        const [country, setCountry] = useState(values.country);
        const [region, setRegion] = useState(values.state || '');
        const options = states[country] || {};
        const addressFields = fields[country] || {};

        return h('div', { className: 'tt-account-fields' },
            h('label', { className: 'tt-account-field' },
                __('Label (optional)', 'takeaway-theme'),
                h('input', { name: 'ttheme_address[label]', placeholder: __('Home or work', 'takeaway-theme'), maxLength: 200, defaultValue: values.label })
            ),
            h('label', { className: 'tt-account-field' },
                __('Country', 'takeaway-theme'),
                h('select', {
                    name: 'ttheme_address[country]', autoComplete: 'country', value: country, required: true,
                    onChange: (event) => { setCountry(event.target.value); setRegion(''); }
                }, h(SelectOptions, { options: countries }))
            ),
            Object.entries(addressFields).filter(([key, field]) => key !== 'country' && !field.hidden).map(([key, field]) => {
                const props = { name: 'ttheme_address[' + key + ']', autoComplete: field.autocomplete || undefined, required: field.required };
                let control = h('input', { ...props, maxLength: 200, defaultValue: values[key] });
                if (key === 'state') {
                    const stateProps = { ...props, value: region, onChange: (event) => setRegion(event.target.value) };
                    control = Object.keys(options).length
                        ? h('select', stateProps, h('option', { value: '' }, __('Select a region', 'takeaway-theme')), h(SelectOptions, { options }))
                        : h('input', { ...stateProps, maxLength: 200 });
                }
                return h('label', { className: 'tt-account-field', key }, field.required ? field.label : sprintf(__('%s (optional)', 'takeaway-theme'), field.label), control);
            })
        );
    }

    function CopyReferralLink({ input }) {
        const [status, setStatus] = useState('');
        async function copy() {
            try {
                await navigator.clipboard.writeText(input.value);
                setStatus(__('Link copied', 'takeaway-theme'));
            } catch {
                input.focus();
                input.select();
                setStatus(__('Link selected. Copy it to share.', 'takeaway-theme'));
            }
        }
        return h('div', { className: 'tt-account-actions' },
            h('button', { type: 'button', className: 'tt-account-button', onClick: copy }, __('Copy link', 'takeaway-theme')),
            h('span', { role: 'status' }, status)
        );
    }

    const accountScreen = document.querySelector('[data-tt-account-screen]');
    if (accountScreen) {
        mount(accountScreen, AccountHeading, JSON.parse(accountScreen.dataset.accountHeading));
        enhanceAccountRecords(accountScreen);
    }

    const overview = document.querySelector('[data-tt-account-overview]');
    if (overview && mount(overview, Overview, { ...JSON.parse(overview.dataset.account), hasBanner: !!document.querySelector('.tt-account-banner') })) {
        document.querySelectorAll('[data-tt-account-fallback]').forEach((element) => { element.hidden = true; });
    }

    const addressFields = document.querySelector('[data-tt-address-fields]');
    if (addressFields && mount(addressFields, AddressFields, JSON.parse(addressFields.dataset.address))) {
        document.querySelector('[data-tt-address-fallback]')?.remove();
    }

    const referralInput = document.querySelector('#tt-account-referral-link');
    if (referralInput) mount(document.querySelector('[data-tt-copy-referral]'), CopyReferralLink, { input: referralInput });
})();
