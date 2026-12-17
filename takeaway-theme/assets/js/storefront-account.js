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

    function AccountNavigation({ links }) {
        return h('ul', { className: 'tt-account-tabs' }, links.map(({ url, label, current }) =>
            h('li', { key: url }, h('a', { href: url, 'aria-current': current ? 'page' : undefined }, label))
        ));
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

    function Overview({ name, menu, ordersUrl, stats, orders }) {
        return h('div', { className: 'tt-account-stack' },
            h('section', { className: 'tt-account-welcome' },
                h('div', null,
                    h('h2', null, sprintf(__('Good to see you, %s', 'takeaway-theme'), name)),
                    h('p', null, __('Manage your orders, details and rewards.', 'takeaway-theme'))
                ),
                h('a', { className: 'tt-account-button', href: menu }, __('Browse the menu', 'takeaway-theme'))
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
                h('input', { name: 'ttheme_address[label]', maxLength: 200, defaultValue: values.label })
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
                return h('label', { className: 'tt-account-field', key }, field.label, control);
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

    const nav = document.querySelector('.woocommerce-MyAccount-navigation');
    if (nav) {
        const list = nav.querySelector('ul');
        const current = new URL(window.location.href).searchParams.get('tt_account');
        const links = Array.from(list?.querySelectorAll('a') || []).map((link) => ({
            url: link.href,
            label: link.textContent.trim(),
            current: current
                ? new URL(link.href).searchParams.get('tt_account') === current
                : link.getAttribute('aria-current') === 'page'
        }));
        if (links.length) {
            const root = document.createElement('div');
            nav.append(root);
            if (mount(root, AccountNavigation, { links })) {
                list.hidden = true;
                nav.classList.add('tt-account-nav-enhanced');
            }
        }
    }

    const overview = document.querySelector('[data-tt-account-overview]');
    if (overview && mount(overview, Overview, JSON.parse(overview.dataset.account))) {
        document.querySelectorAll('[data-tt-account-fallback]').forEach((element) => { element.hidden = true; });
    }

    const addressFields = document.querySelector('[data-tt-address-fields]');
    if (addressFields && mount(addressFields, AddressFields, JSON.parse(addressFields.dataset.address))) {
        document.querySelector('[data-tt-address-fallback]')?.remove();
    }

    const referralInput = document.querySelector('#tt-account-referral-link');
    if (referralInput) mount(document.querySelector('[data-tt-copy-referral]'), CopyReferralLink, { input: referralInput });
})();
