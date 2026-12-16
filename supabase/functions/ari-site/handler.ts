type Options = { url: string; secret: string; fetch?: typeof fetch; now?: () => number };
class Failure extends Error { status: number; constructor(status: number, message: string) { super(message); this.status = status; } }
const encoder = new TextEncoder();
const hex = (bytes: ArrayBuffer) => Array.from(new Uint8Array(bytes), x => x.toString(16).padStart(2, "0")).join("");
const statusValues = ["pending", "confirmed", "cancelled", "waitlist"];
const topics = ["network", "profile", "interview"];
function text(x: unknown, max: number): string {
  if (typeof x !== "string" || x.length > max) throw new Failure(400, "Valeur invalide.");
  return x.trim();
}
function id(x: unknown): number {
  const n = Number(x);
  if (!Number.isSafeInteger(n) || n < 1) throw new Failure(400, "Identifiant invalide.");
  return n;
}
function decoded(s: string): Uint8Array {
  try { return Uint8Array.from(atob(s), c => c.charCodeAt(0)); }
  catch { throw new Failure(400, "Encodage invalide."); }
}
function encoded(data: Uint8Array): string {
  let s = "";
  for (let i = 0; i < data.length; i += 8192) s += String.fromCharCode(...data.subarray(i, i + 8192));
  return btoa(s);
}
async function limitedBody(req: Request): Promise<string> {
  if (!req.body) throw new Failure(400, "Requête vide.");
  const reader = req.body.getReader();
  const chunks: Uint8Array[] = []; let length = 0;
  for (;;) {
    const { done, value } = await reader.read();
    if (done) break;
    length += value.length;
    if (length > 8 * 1024 * 1024) { await reader.cancel(); throw new Failure(413, "Requête trop volumineuse."); }
    chunks.push(value);
  }
  const all = new Uint8Array(length); let cursor = 0;
  for (const chunk of chunks) { all.set(chunk, cursor); cursor += chunk.length; }
  return new TextDecoder("utf-8", { fatal: true }).decode(all);
}
export function createHandler(options: Options): (req: Request) => Promise<Response> {
  const send = options.fetch ?? fetch;
  const now = options.now ?? (() => Math.floor(Date.now() / 1000));
  const headers: Record<string,string> = { apikey: options.secret };
  if (!options.secret.startsWith("sb_secret_")) headers.Authorization = "Bearer " + options.secret;
  async function api(path: string, method = "GET", value?: unknown, extra: Record<string,string> = {}): Promise<Response> {
    const response = await send(options.url + path, {
      method, headers: { ...headers, ...extra, ...(value === undefined ? {} : { "Content-Type": "application/json" }) },
      body: value === undefined ? undefined : JSON.stringify(value)
    });
    if (!response.ok) {
      if (response.status === 409) throw new Failure(409, "Cette demande existe déjà.");
      if (response.status === 404) throw new Failure(404, "Élément introuvable.");
      throw new Failure(502, "Le stockage est momentanément indisponible.");
    }
    return response;
  }
  const db = async (path: string, method = "GET", value?: unknown, extra?: Record<string,string>) =>
    (await api("/rest/v1/" + path, method, value, extra)).json();
  return async (req: Request): Promise<Response> => {
    try {
      if (req.method !== "POST") throw new Failure(405, "Méthode non autorisée.");
      const keyId = req.headers.get("X-ARI-Key") ?? "";
      const timestamp = req.headers.get("X-ARI-Time") ?? "";
      const nonce = req.headers.get("X-ARI-Nonce") ?? "";
      const signature = req.headers.get("X-ARI-Signature") ?? "";
      if (!/^[a-f0-9]{64}$/.test(keyId) || !/^[0-9]{10}$/.test(timestamp)
          || Math.abs(now() - Number(timestamp)) > 90 || !/^[a-f0-9]{32}$/.test(nonce)
          || signature.length > 1024 || signature.length < 100) throw new Failure(401, "Authentification requise.");
      const raw = await limitedBody(req);
      const keys = await db("ari_training_admin_keys?key_id=eq." + keyId + "&enabled=eq.true&select=public_key");
      if (keys.length !== 1) throw new Failure(401, "Serveur non autorisé.");
      const pem = String(keys[0].public_key).replace(/-----BEGIN PUBLIC KEY-----|-----END PUBLIC KEY-----|\s/g, "");
      let valid = false;
      try {
        const key = await crypto.subtle.importKey("spki", decoded(pem), { name: "RSASSA-PKCS1-v1_5", hash: "SHA-256" }, false, ["verify"]);
        const digest = hex(await crypto.subtle.digest("SHA-256", encoder.encode(raw)));
        valid = await crypto.subtle.verify("RSASSA-PKCS1-v1_5", key, decoded(signature), encoder.encode(timestamp + "\n" + nonce + "\n" + digest));
      } catch { /* An invalid key or signature is always an authentication failure. */ }
      if (!valid) throw new Failure(401, "Signature invalide.");
      // A signed request can be used only once. Cleanup is restricted to expired nonces.
      await api("/rest/v1/ari_site_nonces?created_at=lt." + encodeURIComponent(new Date((now() - 300) * 1000).toISOString()), "DELETE");
      try { await api("/rest/v1/ari_site_nonces", "POST", { key_id: keyId, nonce }); }
      catch (e) { if (e instanceof Failure && e.status === 409) throw new Failure(401, "Requête déjà utilisée."); throw e; }
      let input: Record<string,unknown>;
      try { input = JSON.parse(raw); } catch { throw new Failure(400, "Requête invalide."); }
      if (!input || typeof input !== "object" || Array.isArray(input)) throw new Failure(400, "Requête invalide.");
      // A separate protocol prevents a signed training request from being repurposed here.
      if (input.scope !== 'ari-site-v1') throw new Failure(400, 'Requête invalide.');
      let data: unknown;
      switch (input.action) {
        case 'health': data = {ok:true}; break;
        case 'candidate_rate': {
          const fingerprint=text(input.fingerprint,64);
          if (!/^[a-f0-9]{64}$/.test(fingerprint)) throw new Failure(400,'Requête invalide.');
          data={allowed:await db('rpc/ari_site_rate_limit','POST',{p_fingerprint:fingerprint})}; break;
        }
        case 'candidate_submit': {
          const first_name=text(input.first_name,80), last_name=text(input.last_name,80);
          const email=text(input.email,254).toLowerCase(), phone=text(input.phone ?? '',40);
          const expertise=text(input.expertise ?? '',180), message=text(input.message ?? '',4000);
          const submission_key=text(input.submission_key,36);
          const extension=text(input.cv_extension,4);
          const types:Record<string,string>={pdf:'application/pdf',doc:'application/msword',docx:'application/vnd.openxmlformats-officedocument.wordprocessingml.document'};
          if (!first_name || !last_name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)
            || /[\x00-\x1f\x7f]/.test(first_name+last_name+email+phone+expertise)
            || !/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/.test(submission_key)
            || !types[extension] || input.consent!==true) throw new Failure(400,'Candidature invalide.');
          const base64=text(input.cv_base64,6990508), bytes=decoded(base64);
          if(bytes.length<5 || bytes.length>5*1024*1024)throw new Failure(400,'CV invalide.');
          const magic=Array.from(bytes.slice(0,8)).map(b=>b.toString(16).padStart(2,'0')).join('');
          if((extension==='pdf' && !magic.startsWith('255044462d')) || (extension==='doc' && magic!=='d0cf11e0a1b11ae1')
            || (extension==='docx' && !magic.startsWith('504b0304'))) throw new Failure(400,'Format de CV invalide.');
          const existing=await db('ari_candidate_applications?submission_key=eq.'+submission_key+'&select=id');
          if(existing.length){data={ok:true,id:existing[0].id};break;}
          const rows=await db('ari_candidate_applications?select=id','POST',{first_name,last_name,email,phone,expertise,message,
            cv_base64:base64,cv_extension:extension,cv_mime:types[extension],submission_key,consent_version:'candidate-2026-12-08-v1'},
            {Prefer:'return=representation','Accept':'application/json'});
          data={ok:true,id:rows[0].id}; break;
        }
        case 'candidate_list': {
          const last=text(input.last_name ?? '',80),first=text(input.first_name ?? '',80);
          const expertise=text(input.expertise ?? '',180);
          const date=(v:unknown)=>{const s=text(v ?? '',10); if(s && (!/^\d{4}-\d{2}-\d{2}$/.test(s)||Number.isNaN(Date.parse(s))||new Date(s).toISOString().slice(0,10)!==s))throw new Failure(400,'Date invalide.');return s||null;};
          const from=date(input.date_from),to=date(input.date_to),offset=Number(input.offset ?? 0);
          if(!Number.isSafeInteger(offset)||offset<0||(from&&to&&from>to))throw new Failure(400,'Filtres invalides.');
          data=await db('rpc/ari_candidate_search_v3','POST',{p_last:last,p_first:first,p_expertise:expertise,p_from:from,p_to:to,p_offset:offset});break;
        }
        case 'candidate_notification_claim': {
          const token=text(input.token,32);
          if(!/^[a-f0-9]{32}$/.test(token))throw new Failure(400,'Jeton invalide.');
          data=await db('rpc/ari_candidate_notification_claim','POST',{p_id:id(input.id),p_token:token});break;
        }
        case 'candidate_notification_result': {
          const token=text(input.token,32);
          if(!/^[a-f0-9]{32}$/.test(token)||typeof input.sent!=='boolean')throw new Failure(400,'Résultat invalide.');
          data={ok:await db('rpc/ari_candidate_notification_result','POST',{p_id:id(input.id),p_token:token,p_sent:input.sent})};break;
        }
        case 'candidate_notifications_pending':
          data=await db('ari_candidate_notifications?sent_at=is.null&attempts=lt.10&next_attempt_at=lte.'+encodeURIComponent(new Date().toISOString())+'&select=candidate_id&order=created_at.asc&limit=3');break;
        case 'candidate_cv': {
          const rows=await db('ari_candidate_applications?id=eq.'+id(input.id)+'&select=cv_base64,cv_extension,cv_mime');
          if(!rows.length)throw new Failure(404,'CV introuvable.');
          data={base64:rows[0].cv_base64,extension:rows[0].cv_extension,mime:rows[0].cv_mime};break;
        }
        case 'testimonials_public':
          data=await db('ari_testimonials?visible=eq.true&select=id,label,quote_fr,quote_en,is_fictional,photo_path,context_fr,context_en,summary_fr,summary_en,video_reformulated&order=sort_order.asc,id.asc&limit=100');break;
        case 'testimonials_list':
          data=await db('ari_testimonials?select=*&order=sort_order.asc,id.asc&limit=100');break;
        case 'testimonial_save': {
          const label=text(input.label,120),quote_fr=text(input.quote_fr,1200),quote_en=text(input.quote_en ?? '',1200);
          const photo_path=text(input.photo_path ?? '',200),context_fr=text(input.context_fr ?? '',180),context_en=text(input.context_en ?? '',180);
          const summary_fr=text(input.summary_fr ?? '',400),summary_en=text(input.summary_en ?? '',400);
          const video_reformulated=input.video_reformulated ?? false;
          if((photo_path && !/^\/(?:assets\/testimonials\/[a-z0-9-]+\.webp|uploads\/testimonials\/[a-f0-9]{32}\.(?:jpg|png|webp))$/.test(photo_path)) || typeof video_reformulated!=='boolean')throw new Failure(400,'Portrait ou source invalide.');
          const order=Number(input.sort_order ?? 0);
          if(!label||!quote_fr||!Number.isInteger(order)||order<0||order>999||typeof input.visible!=='boolean'||typeof input.is_fictional!=='boolean')throw new Failure(400,'Témoignage invalide.');
          const extra=input.photo_path===undefined?{}:{photo_path,context_fr,context_en,summary_fr,summary_en,video_reformulated};
          const row={label,quote_fr,quote_en,...extra,is_fictional:input.is_fictional,visible:input.visible,sort_order:order,updated_at:new Date().toISOString()};
          if(input.id){
            const rows=await db('ari_testimonials?id=eq.'+id(input.id),'PATCH',row,{Prefer:'return=representation'});
            if(!rows.length)throw new Failure(404,'Témoignage introuvable.');
          } else await api('/rest/v1/ari_testimonials','POST',row);
          data={ok:true};break;
        }
        default: throw new Failure(400,'Action inconnue.');
      }
      return Response.json(data,{headers:{'Cache-Control':'no-store','X-Content-Type-Options':'nosniff'}});
    } catch(e) {
      return Response.json({error:e instanceof Failure?e.message:'Service momentanément indisponible.'},
        {status:e instanceof Failure?e.status:500,headers:{'Cache-Control':'no-store'}});
    }
  };
}
