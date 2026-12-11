import assert from 'node:assert/strict';
import { createHandler } from '../supabase/functions/ari-site/handler.ts';
const pair=await crypto.subtle.generateKey({name:'RSASSA-PKCS1-v1_5',hash:'SHA-256',modulusLength:2048,publicExponent:new Uint8Array([1,0,1])},true,['sign','verify']);
const der=Buffer.from(await crypto.subtle.exportKey('spki',pair.publicKey)).toString('base64');
const pem='-----BEGIN PUBLIC KEY-----\n'+der.match(/.{1,64}/g)!.join('\n')+'\n-----END PUBLIC KEY-----\n';
const hash=(s:string)=>crypto.subtle.digest('SHA-256',new TextEncoder().encode(s)).then(b=>Buffer.from(b).toString('hex'));
let saved:any;let publicQuery='';
const handler=createHandler({url:'https://test.invalid',secret:'sb_secret_TEST',fetch:async(input:any,init:any)=>{
  const u=new URL(input);const body=init.body?JSON.parse(init.body):null;
  if(u.pathname.endsWith('ari_training_admin_keys'))return Response.json([{public_key:pem}]);
  if(u.pathname.endsWith('ari_site_nonces'))return new Response(null,{status:201});
  if(u.pathname.endsWith('ari_testimonials')){
    if(init.method==='POST'){saved=body;return new Response(null,{status:201});}
    if(init.method==='PATCH'){saved={...saved,...body};return Response.json([saved]);}
    publicQuery=u.search;return Response.json([saved]);
  }
  throw new Error('Unexpected request '+input);
}});
async function call(payload:any,expected=200){
  const body=JSON.stringify({scope:'ari-site-v1',...payload}),time=Math.floor(Date.now()/1000),nonce=crypto.randomUUID().replaceAll('-','');
  const signature=Buffer.from(await crypto.subtle.sign('RSASSA-PKCS1-v1_5',pair.privateKey,new TextEncoder().encode(time+'\n'+nonce+'\n'+await hash(body)))).toString('base64');
  const r=await handler(new Request('https://test.invalid',{method:'POST',body,headers:{'X-ARI-Key':await hash(pem),'X-ARI-Time':String(time),'X-ARI-Nonce':nonce,'X-ARI-Signature':signature}}));
  assert.equal(r.status,expected,await r.clone().text());return r.json();
}
const base={action:'testimonial_save',label:'Exemple fictif',quote_fr:'Un texte de test.',is_fictional:true,visible:false,sort_order:99};
assert.equal((await handler(new Request('https://test.invalid',{method:'POST',body:'{}'}))).status,401);
for(const path of ['https://evil.invalid/track.jpg','/uploads/testimonials/../../config.php','/uploads/testimonials/a.svg','/assets/testimonials/test.webp?tracking=1'])await call({...base,photo_path:path},400);
await call({...base,photo_path:'/assets/testimonials/portrait.webp',summary_fr:'Résumé.',context_fr:'Formation',video_reformulated:true});
assert.equal(saved.photo_path,'/assets/testimonials/portrait.webp');assert.equal(saved.video_reformulated,true);
await call({...base,id:1,quote_fr:'Texte remplacé.'});assert.equal(saved.photo_path,'/assets/testimonials/portrait.webp','Old editor must preserve extended fields');
await call({action:'testimonials_public'});assert.match(publicQuery,/visible=eq.true/);assert.match(publicQuery,/summary_fr/);assert.match(publicQuery,/photo_path/);
await call({...base,id:1,photo_path:'',video_reformulated:false});assert.equal(saved.photo_path,'');assert.equal(saved.video_reformulated,false);
console.log('PASS: authentication, portrait path validation, metadata, old-editor compatibility, public fields and photo removal.');
