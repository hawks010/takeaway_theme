// The existing manager selects available native panels from server-provided capabilities.
export function coreManagerViews(config) {
  const finance=config.corePayments === '1';
  const management=config.coreManagement === '1';
  if (!finance && !management) return [['kitchen','Kitchen tickets']];
  return [
    ['orders','Orders'],
    ['kitchen','Kitchen display'],
    ...(management ? [['menu','Menu']] : []),
    ...(finance ? [['overview','Reports']] : []),
    ...(management ? [['settings','Settings']] : []),
  ];
}
