import React,{useEffect,useState} from 'react';
import {managerRequest,useManagerRead} from './wp-request.js';

export function MenuSuggestions({config}){
  const [refresh,setRefresh]=useState(0);
  const result=useManagerRead(config.menuSuggestions,config.nonce,refresh,'GET');
  const [draft,setDraft]=useState([]);
  const [source,setSource]=useState('');
  const [target,setTarget]=useState('');
  const [busy,setBusy]=useState(false);
  const [message,setMessage]=useState('');
  const [error,setError]=useState('');
  const data=result?.data;
  useEffect(()=>{if(data)setDraft(data.rules);},[data]);
  const choices=data?.choices??[];
  const names=new Map(choices.map(dish=>[dish.id,dish.name]));
  const related=draft.find(rule=>rule.dish_id===Number(source))?.related_ids??[];
  function add(){
    const dish=Number(source),extra=Number(target);
    if(!names.has(dish)||!names.has(extra)||dish===extra||related.includes(extra)||related.length>=8)return;
    setDraft(current=>current.some(rule=>rule.dish_id===dish)?current.map(rule=>rule.dish_id===dish?{...rule,related_ids:[...rule.related_ids,extra]}:rule):[...current,{dish_id:dish,related_ids:[extra]}]);
    setTarget('');
  }
  function remove(dish,extra){setDraft(current=>current.map(rule=>rule.dish_id===dish?{...rule,related_ids:rule.related_ids.filter(id=>id!==extra)}:rule).filter(rule=>rule.related_ids.length));}
  async function save(event){
    event.preventDefault();if(!data||busy)return;setBusy(true);setError('');setMessage('');
    try{await managerRequest(config.menuSuggestions,config.nonce,{revision:data.revision,rules:draft},new AbortController());setMessage('Related dishes saved.');setRefresh(value=>value+1);}
    catch(failure){setError(failure.message);}
    finally{setBusy(false);}
  }
  return <section className="tm-panel"><div className="tm-heading-row"><div><h2>Menu suggestions</h2><p>Choose the dishes to suggest alongside an item or basket. Customers review their choices before ordering.</p></div><button className="tm-button" disabled={busy} onClick={()=>{setRefresh(value=>value+1);setSource('');setTarget('');}}>Reload</button></div>
    {!result?<p role="status" className="tm-empty">Loading menu suggestions…</p>:result.error?<p role="alert">{result.error}</p>:<form className="tm-widget tm-suggestion-form" onSubmit={save}>
      <p>{data.enabled?'Suggestions are enabled.':'Enable Menu suggestions in Add-ons to publish these rules.'}</p>
      <div className="tm-health-form"><label htmlFor="tm-suggest-source">Dish<select id="tm-suggest-source" aria-label="Dish" value={source} disabled={busy} onChange={event=>{setSource(event.target.value);setTarget('');}}><option value="">Choose a dish</option>{choices.map(dish=><option value={dish.id} key={dish.id}>{dish.name} · #{dish.id}</option>)}</select></label>
      <label htmlFor="tm-suggest-target">Suggest alongside<select id="tm-suggest-target" aria-label="Suggest alongside" value={target} disabled={busy||!source||related.length>=8} onChange={event=>setTarget(event.target.value)}><option value="">Choose an extra</option>{choices.filter(dish=>dish.id!==Number(source)&&!related.includes(dish.id)).map(dish=><option value={dish.id} key={dish.id}>{dish.name} · #{dish.id}</option>)}</select></label>
      <button className="tm-button" type="button" disabled={busy||!source||!target||related.length>=8||draft.length>=500&&!related.length} onClick={add}>Add suggestion</button></div>
      {draft.length===0&&<p>No configured rules yet.</p>}
      {draft.map(rule=><fieldset key={rule.dish_id}><legend>{names.get(rule.dish_id)??'Retired dish'}</legend>{rule.related_ids.map(id=><div className="tm-health-heading" key={id}><span>{names.get(id)??'Retired dish'}</span><button type="button" className="tm-button" disabled={busy} aria-label={'Remove suggestion '+(names.get(id)??id)} onClick={()=>remove(rule.dish_id,id)}>Remove</button></div>)}</fieldset>)}
      <button className="tm-button tm-primary" disabled={busy||JSON.stringify(data.rules)===JSON.stringify(draft)}>{busy?'Saving…':'Save suggestions'}</button>
      {message&&<p role="status">{message}</p>}{error&&<p role="alert">{error}</p>}
    </form>}
  </section>;
}
export function TipPolicy({config}){
  const [refresh,setRefresh]=useState(0);
  const result=useManagerRead(config.gratuities,config.nonce,refresh,'GET');
  const [maximum,setMaximum]=useState(500),[policy,setPolicy]=useState(''),[confirmed,setConfirmed]=useState(false),[busy,setBusy]=useState(false),[message,setMessage]=useState(''),[error,setError]=useState('');
  const data=result?.data;
  useEffect(()=>{if(data){setMaximum(data.policy?.maximum_pence??500);setPolicy(data.policy?.policy_text??'');setConfirmed(false);}},[data]);
  async function save(event){
    event.preventDefault();if(!data||busy||!confirmed)return;setBusy(true);setMessage('');setError('');
    try{await managerRequest(config.gratuities,config.nonce,{branch_id:Number(config.coreBranch),maximum_pence:maximum,policy_text:policy,revision:data.policy?.revision??0,confirmed:true},new AbortController());setMessage('Tip policy saved.');setRefresh(value=>value+1);}catch(failure){setError(failure.message);}finally{setBusy(false);}
  }
  return <section className="tm-widget"><h2>Voluntary tips</h2><p>Allow voluntary tips for online collection and delivery with a confirmed distribution policy. Provider accounting requires commissioning.</p>
    {!result?<p role="status">Loading policy…</p>:result.error?<p role="alert">{result.error}</p>:<form className="tm-suggestion-form" onSubmit={save}>
      <p>{data.available?'Available at checkout.':'Unavailable at checkout. Check the policy, Add-ons and integration settings.'}</p>
      <label htmlFor="tm-tip-maximum">Maximum tip (pence)<input id="tm-tip-maximum" type="number" min="100" max="10000" step="1" value={maximum} required disabled={busy} onChange={event=>setMaximum(Number(event.target.value))}/></label>
      <label htmlFor="tm-tip-policy">Customer-facing distribution policy<textarea id="tm-tip-policy" minLength="20" maxLength="1000" required value={policy} disabled={busy} onChange={event=>{setPolicy(event.target.value);setConfirmed(false);}}/></label>
      <label className="tm-check"><input type="checkbox" checked={confirmed} disabled={busy} onChange={event=>setConfirmed(event.target.checked)}/> I confirm the distribution policy for this business.</label>
      <button className="tm-button tm-primary" disabled={!confirmed||busy}>{busy?'Saving…':'Save tip policy'}</button>
      {message&&<p role="status">{message}</p>}{error&&<p role="alert">{error}</p>}
    </form>}
  </section>;
}
