import React, { useState } from 'react';
import { useManagerRead } from './wp-request.js';

function Check({ title, state, tone, description, href, link }) {
  return (
    <li className="tm-launch-check">
      <div className="tm-launch-label">
        <h4>{title}</h4>
        <span className="tm-tag" data-tone={tone}>{state}</span>
      </div>
      <p>{description}</p>
      {href && <a className="tm-button" href={href}>{link}</a>}
    </li>
  );
}

function Service({ label, service, href }) {
  let description = `${label} is off in Takeaway’s checkout settings.`;
  if (service.enabled) {
    description = service.hours
      ? 'This service is enabled and a weekly window is saved.'
      : 'This service is enabled. Add a weekly service window before testing.';
  }
  return <Check title={label} state={service.enabled ? 'Enabled' : 'Off'} tone={service.enabled ? 'accepted' : undefined}
    description={description} href={href} link={`Review ${label.toLowerCase()} settings`} />;
}

export function LaunchSetup({ config }) {
  const [attempt, setAttempt] = useState(0);
  const result = useManagerRead(config.launchEndpoint, config.nonce, attempt, 'GET');
  const data = result?.data;
  const hasHours = data?.services.collection.hours || data?.services.delivery.hours;

  return (
    <section className="tm-panel" aria-labelledby="tm-launch-title">
      <div className="tm-heading-row">
        <div>
          <h2 id="tm-launch-title">Launch Setup</h2>
          <p>Review the shop’s saved configuration before the staging handover.</p>
        </div>
        <button type="button" className="tm-button" disabled={!result} onClick={() => setAttempt(previous => previous + 1)}>Refresh checks</button>
      </div>
      {!result && <p className="tm-empty" role="status">Loading setup checks…</p>}
      {result?.error && <p className="tm-message" role="alert">{result.error}</p>}
      {data && (
        <>
          <section className="tm-launch-section" aria-labelledby="tm-launch-merchant">
            <h3 id="tm-launch-merchant">Merchant setup</h3>
            <ul className="tm-launch-list">
              <Check title="Shop identity" state={data.business_name_saved ? 'Configured' : 'Needs setup'} tone={data.business_name_saved ? 'ready' : 'preparing'}
                description={data.business_name_saved
                  ? (data.logo_available ? 'A shop name and logo are saved.' : 'A shop name is saved. The storefront uses its logo fallback.')
                  : 'Save a shop name in business settings.'}
                href={config.websiteBrandingUrl} link="Open business and branding" />
              <Check title="Menu" state={data.has_menu_item ? 'Configured' : 'Needs setup'} tone={data.has_menu_item ? 'ready' : 'preparing'}
                description={data.has_menu_item === null ? 'Activate WooCommerce to check the menu.'
                  : data.has_menu_item ? 'An in-stock item is published in a menu category.' : 'Publish an in-stock item in a menu category.'}
                href={config.menuUrl} link="Open native Menu Builder" />
              <Check title="Trading hours" state={hasHours ? 'Configured' : 'Needs setup'} tone={hasHours ? 'ready' : 'preparing'}
                description={hasHours ? 'A weekly service window is saved. Review the hours for each enabled service.'
                  : 'Add an opening and closing time to the weekly schedule.'}
                href={config.launchHoursUrl} link="Open trading hours" />
              <Service label="Collection" service={data.services.collection} href={config.launchFulfilmentUrl} />
              <Service label="Delivery" service={data.services.delivery} href={config.launchFulfilmentUrl} />
            </ul>
          </section>
          <section className="tm-launch-section" aria-labelledby="tm-launch-inkfire">
            <h3 id="tm-launch-inkfire">Inkfire provisioning and checks</h3>
            <ul className="tm-launch-list">
              <Check title="Payment settings" state={data.payments.gateway_enabled ? 'Gateway enabled' : 'Needs setup'}
                tone={data.payments.gateway_enabled ? 'accepted' : 'preparing'}
                description={data.payments.gateway_enabled ? 'WooCommerce has an enabled gateway.'
                  : data.payments.gateway_enabled === null ? 'Activate WooCommerce to check gateway settings.' : 'WooCommerce has no enabled gateway.'}
                href={config.launchPaymentsUrl} link="Open payments checklist" />
              <Check title="Provider payment test" state="Not verified" tone="preparing"
                description="Inkfire needs to run a payment, decline and refund in the selected provider’s sandbox and record the results in the launch handover." />
            </ul>
            <p className="tm-launch-handoff">Inkfire also confirms staging access, domain and rollback, and tests checkout for the enabled services and the shop’s delivery areas.</p>
          </section>
        </>
      )}
    </section>
  );
}
