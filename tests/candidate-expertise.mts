import assert from 'node:assert/strict';
import { createHandler } from '../supabase/functions/ari-site/handler.ts';

const pair=await crypto.subtle.generateKey({name:'RSASSA-PKCS1-v1_5',hash:'SHA-256',modulusLength:2048,publicExponent:new Uint8Array([1,0,1])},true,['sign','verify']);
const pem='-----BEGIN PUBLIC KEY-----\n'+Buffer.from(await crypto.subtle.exportKey('spki',pair.publicKey)).toString('base64')+'\n-----END PUBLIC KEY-----';
const hash=async(s:string)=>Buffer.from(await crypto.subtle.digest('SHA-256',new TextEncoder().encode(s))).toString('hex');
const queries:any[]=[];
const handler=createHandler({url:'https://test.invalid',secret:'sb_secret_TEST',fetch:async(url:any,init:any)=>{
  const path=new URL(url).pathname;
  if(path.endsWith('/ari_training_admin_keys'))return Response.json([{public_key:pem}]);
  if(path.endsWith('/ari_site_nonces'))return new Response(null,{status:201});
  assert.equal(path,'/rest/v1/rpc/ari_candidate_search_v3');
  assert.equal(init.method,'POST');queries.push(JSON.parse(init.body));return Response.json([]);
}});
async function call(input:any,status=200){
  const raw=JSON.stringify({scope:'ari-site-v1',action:'candidate_list',...input});
  const time=String(Math.floor(Date.now()/1000)),nonce=crypto.randomUUID().replaceAll('-','');
  const signature=Buffer.from(await crypto.subtle.sign('RSASSA-PKCS1-v1_5',pair.privateKey,new TextEncoder().encode(time+'\n'+nonce+'\n'+await hash(raw)))).toString('base64');
  const r=await handler(new Request('https://test.invalid',{method:'POST',body:raw,headers:{'X-ARI-Key':await hash(pem),'X-ARI-Time':time,'X-ARI-Nonce':nonce,'X-ARI-Signature':signature}}));
  assert.equal(r.status,status,await r.clone().text());
}
await call({});assert.equal(queries.at(-1).p_expertise,'');
await call({expertise:'  FINANCE  ',last_name:'Martin',first_name:'Camille',date_from:'2026-01-01',date_to:'2026-12-31',offset:50});
assert.deepEqual(queries.at(-1),{p_last:'Martin',p_first:'Camille',p_expertise:'FINANCE',p_from:'2026-01-01',p_to:'2026-12-31',p_offset:50});
await call({expertise:'%_'});assert.equal(queries.at(-1).p_expertise,'%_');
const count=queries.length;
for(const expertise of [[],{},42,'x'.repeat(181)])await call({expertise},400);
await call({expertise:'mine',date_from:'2026-02-31'},400);
await call({expertise:'mine',offset:-1},400);
assert.equal(queries.length,count);
assert.equal((await handler(new Request('https://test.invalid',{method:'POST',body:'{}'}))).status,401);
console.log('PASS: signed expertise filtering, existing filters and pagination, empty/default search, literal wildcard characters, input validation and authentication.');
