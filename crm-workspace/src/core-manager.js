// The existing manager selects available native panels from server-provided capabilities.
export function coreManagerViews(config) {
  const finance=config.corePayments === '1';
  const management=config.coreManagement === '1';
  const truck=config.coreTruck==='1'?[['truck-status','Van status']]:[];
  if (!finance && !management) return [['kitchen','Kitchen tickets'],...truck];
  return [
    ['orders','Orders'],
    ['kitchen','Kitchen display'],
    ...truck,
    ...(management ? [['menu','Menu'],['customers','Customers'],['customers/tickets','Tickets'],...(config.growthDrafts?[['marketing','Marketing']]:[]),...(config.notifications?[['notifications','Notifications']]:[]),...(config.coreWebsite?[['content','Content']]:[])] : []),
    ...(finance ? [['overview','Reports']] : []),
    ...(management ? [...(config.addonsEndpoint?[['addons','Add-ons']]:[]),['settings','Settings']] : []),
  ];
}

// Branch selection is encoded in the server-provided native endpoint. Bind it
// into every native POST body; legacy requests retain their existing contract.
export function managerBody(endpoint,body) {
  if(body===null)return undefined;
  const url=new URL(endpoint,globalThis.location?.href);
  const route=url.searchParams.get('rest_route') || url.pathname;
  if(!route.includes('/takeaway-os/v1/manager/')&&!/\/takeaway-os\/v1\/(?:communications\/(?:settings|preview)|management\/(?:vat-registration|gratuities|migration-reconciliation|migration-menu-mapping|migration-menu\/photo|outbox\/retry))\/?$/.test(route))return JSON.stringify(body);
  const branch=Number(url.searchParams.get('branch_id'));
  if(!Number.isSafeInteger(branch)||branch<1)throw new Error('Select a valid branch.');
  return JSON.stringify({...body,branch_id:branch});
}
