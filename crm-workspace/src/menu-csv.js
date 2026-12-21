// Carry only the server-reviewed revision and selected fields back to the importer.
export function selectedMenuUpdates(rows, selection) {
  return (rows ?? []).filter(row=>row.state==='UPDATE').flatMap(row=>{
    const fields=Object.keys(row.changes??{}).filter(field=>selection[row.sku]?.includes(field));
    return fields.length?[{sku:row.sku,id:row.id,revision:row.revision,fingerprint:row.fingerprint,fields}]:[];
  });
}
export function selectAllMenuUpdates(rows) {
  return Object.fromEntries((rows??[]).filter(row=>row.state==='UPDATE').map(row=>[row.sku,Object.keys(row.changes??{})]));
}
