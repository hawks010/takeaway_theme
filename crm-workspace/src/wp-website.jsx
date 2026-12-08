import React, { useState } from 'react';
import { useManagerRead } from './wp-request.js';

function colour(value) {
  return <span className="tm-website-colour"><span aria-hidden="true" style={{ backgroundColor: value }} />{value}</span>;
}

function WebsiteDetails({ title, fields, link, linkLabel }) {
  return (
    <section className="tm-website-details">
      <h3>{title}</h3>
      <dl>
        {fields.map(([label, value]) => (
          <div key={label}>
            <dt>{label}</dt>
            <dd>{value}</dd>
          </div>
        ))}
      </dl>
      <a className="tm-button" href={link}>{linkLabel}</a>
    </section>
  );
}

export function Website({ config }) {
  const [attempt, setAttempt] = useState(0);
  const result = useManagerRead(config.websiteEndpoint, config.nonce, attempt, 'GET');
  const { identity, hero } = result?.data || {};

  return (
    <section className="tm-panel" aria-labelledby="tm-website-title">
      <div className="tm-heading-row">
        <div>
          <h2 id="tm-website-title">Website</h2>
          <p>Review saved settings. Changes are made in the WordPress editors.</p>
        </div>
        <div className="tm-actions">
          <button type="button" className="tm-button" disabled={!result} onClick={() => setAttempt(previous => previous + 1)}>
            Refresh
          </button>
          <a className="tm-button tm-primary" href={config.storefrontUrl}>View storefront</a>
        </div>
      </div>
      {!result && <p className="tm-empty" role="status">Loading saved website settings…</p>}
      {result?.error && <p className="tm-message" role="alert">{result.error}</p>}
      {identity && hero && (
        <div className="tm-website-grid">
          <WebsiteDetails title="Shop identity" link={config.websiteBrandingUrl} linkLabel="Edit business and branding" fields={[
            ['Shop name', identity.name],
            ['Primary colour', colour(identity.primary)],
            ['Accent colour', colour(identity.accent)],
            ['Logo', identity.logo ? 'Logo set' : 'Uses theme fallback'],
          ]} />
          <WebsiteDetails title="Homepage hero" link={config.websiteContentUrl} linkLabel="Edit homepage content" fields={[
            ['Eyebrow', hero.eyebrow || 'Uses theme default'],
            ['Headline', hero.title || 'Uses theme default'],
            ['Supporting copy', hero.subtitle || 'Uses theme default'],
            ['Food image', hero.image ? 'Image set' : 'Uses theme fallback'],
            ['Background image', hero.background ? 'Image set' : 'Uses theme fallback'],
          ]} />
        </div>
      )}
    </section>
  );
}
