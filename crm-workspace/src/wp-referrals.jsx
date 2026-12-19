import React,{useEffect,useState} from 'react';
import {managerRequest} from './wp-request.js';

function pence(value) {
  if(!/^\d{1,4}(?:\.\d{1,2})?$/.test(value))return NaN;
  const [whole,fraction='']=value.split('.');
  return Number(whole)*100+Number(fraction.padEnd(2,'0'));
}
export function ReferralProgram({config,money}) {
  const [data,setData]=useState(null),[revision,refresh]=useState(0),[busy,setBusy]=useState(false),[error,setError]=useState(''),[notice,setNotice]=useState('');
  useEffect(()=>{const controller=new AbortController();managerRequest(config.referrals,config.nonce,null,controller).then(value=>{if(!controller.signal.aborted){setData(value);setError('');}}).catch(e=>{if(!controller.signal.aborted)setError(e.message);});return()=>controller.abort();},[config.referrals,config.nonce,revision]);
  async function save(event) {
    event.preventDefault();if(!data||busy)return;const form=new FormData(event.currentTarget);
    const reward=pence(String(form.get('reward'))),qualifying=pence(String(form.get('qualifying'))),minimum=pence(String(form.get('minimum'))),days=Number(form.get('days'));
    if(![reward,qualifying,minimum,days].every(Number.isInteger)||reward<1||qualifying<reward*2||minimum<reward+50){setError('Check all amounts. First-order spend must be at least twice the reward, and reward redemption must leave 50p to pay.');return;}
    setBusy(true);setError('');setNotice('');
    try{setData(await managerRequest(config.referrals,config.nonce,{version:data.program.version,reward_pence:reward,qualifying_pence:qualifying,reward_minimum_pence:minimum,validity_days:days},new AbortController()));setNotice('Referral terms saved for new invites.');}catch(e){setError(e.message);}finally{setBusy(false);}
  }
  return <section className="tm-widget" aria-label="Referral discounts"><div className="tm-widget-heading"><h3>Referral discounts</h3><button className="tm-button" onClick={()=>refresh(n=>n+1)}>Refresh</button></div>
    {!data&&!error&&<p role="status">Loading referral programme…</p>}
    {data&&<><p>{data.enabled?'Customers can earn an account discount when a new customer completes their qualifying first order. Rewards are held for 24 hours after completion, and unused rewards can be revoked after refunds.':'New referral rewards are paused. Ask Inkfire to enable the referral and Promo engine add-ons.'}</p>
      <dl className="tm-metrics">{Object.entries(data.counts).map(([key,count])=><div key={key}><dt>{key.toLowerCase()}</dt><dd>{count}</dd></div>)}</dl>
      {data.enabled&&<form key={data.program.version} onSubmit={save}><fieldset className="tm-growth-fields tm-account-offer-fields" disabled={busy}><label>Referral reward (£)<input name="reward" inputMode="decimal" defaultValue={(data.program.reward_pence/100).toFixed(2)} required/></label><label>First-order retained spend (£)<input name="qualifying" inputMode="decimal" defaultValue={(data.program.qualifying_pence/100).toFixed(2)} required/></label><label>Reward minimum food spend (£)<input name="minimum" inputMode="decimal" defaultValue={(data.program.reward_minimum_pence/100).toFixed(2)} required/></label><label>Discount validity (days)<input name="days" type="number" min="1" max="365" defaultValue={data.program.validity_days} required/></label><button className="tm-button tm-primary">{busy?'Saving…':'Save referral terms'}</button></fieldset></form>}
      <p>Existing invitations retain the terms recorded when claimed. Current reward {money(data.program.reward_pence/100,'GBP')}.</p>
      {data.recent?.length>0&&<><h4>Recent referrals</h4>{data.recent.map(row=><div className="tm-stat" key={row.id}><span>{row.state.toLowerCase()} · {row.order??'Waiting for first order'}</span><span>Inviter {row.referrer_email??row.referrer} · New customer {row.referred_email??row.referred}</span></div>)}</>}
    </>}
    {error&&<p role="alert">{error}</p>}{notice&&<p role="status">{notice}</p>}
  </section>;
}
