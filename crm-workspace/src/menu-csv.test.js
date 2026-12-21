import test from 'node:test';
import assert from 'node:assert/strict';
import {selectedMenuUpdates,selectAllMenuUpdates} from './menu-csv.js';
const rows=[{sku:'A',state:'UPDATE',id:1,revision:'rev',fingerprint:'fp',changes:{name:{before:'Old',after:'New'},base_price_pence:{before:300,after:400}}},{sku:'B',state:'EXISTING'},{sku:'C',state:'CREATE'}];
test('existing-SKU edits remain unselected by default',()=>{
  assert.deepEqual(selectedMenuUpdates(rows,{}),[]);
  assert.deepEqual(selectedMenuUpdates(rows,{B:['name'],C:['name']}),[]);
});
test('only actual selected preview fields and exact reviewed identity are submitted',()=>{
  assert.deepEqual(selectedMenuUpdates(rows,{A:['base_price_pence','allergen_mask','base_price_pence']}),[{sku:'A',id:1,revision:'rev',fingerprint:'fp',fields:['base_price_pence']}]);
  assert.deepEqual(selectAllMenuUpdates(rows),{A:['name','base_price_pence']});
});
