"""Local-only HTTP integration checks. Run against an isolated copy with a test signing key.
Never points at a public website. A real Supabase backend can be used with a temporary QA key.
"""
import argparse, datetime, hashlib, http.cookiejar, json, os, re, urllib.parse, urllib.request
p=argparse.ArgumentParser();p.add_argument('base');p.add_argument('--cv',required=True);args=p.parse_args()
assert urllib.parse.urlparse(args.base).hostname in ('localhost','127.0.0.1'), 'Local QA only'
base=args.base.rstrip('/');jar=http.cookiejar.CookieJar();opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
def request(path,data=None,headers=None):
    req=urllib.request.Request(base+path,data=data,headers=headers or {})
    try:
        with opener.open(req,timeout=100) as r:return r.status,r.read(),r.headers
    except urllib.error.HTTPError as e:return e.code,e.read(),e.headers

def post(path,values):return request(path,urllib.parse.urlencode(values).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
def multipart(fields,cv):
    boundary='ARI_QA_BOUNDARY_20261208';chunks=[]
    for key,value in fields.items():chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
    chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="cv"; filename="cv-fictif-ari.pdf"\r\nContent-Type: application/pdf\r\n\r\n'.encode()+cv+b'\r\n')
    chunks.append(f'--{boundary}--\r\n'.encode());return b''.join(chunks),{'Content-Type':'multipart/form-data; boundary='+boundary,'Origin':'https://agileresources-intl.com'}

for route in ['/admin/candidatures.php','/admin/candidatures.php?cv=1','/admin/temoignages.php']:
    status,body,_=request(route);assert b'Mot de passe' in body and b'CV (PDF)' not in body,route
print('PASS: anonymous visitors are redirected to login for list, CV and testimonials editor',flush=True)
status,body,_=request('/candidate-application.php');token=json.loads(body)['csrf']
fields={'first_name':'Camille','last_name':'Test-ARI-HTTP','email':'qa-http@example.invalid','expertise':'Fictif - test integration','message':'Aucune personne reelle.','consent':'yes','csrf':'invalid'}
cv=open(args.cv,'rb').read();body,headers=multipart(fields,cv)
assert request('/candidate-application.php',body,headers)[0]==403
fields['csrf']=token
# Allow the real minimum form completion time without changing production validation.
import time;time.sleep(2.1)
body,headers=multipart(fields,b'not a PDF');assert request('/candidate-application.php',body,headers)[0]==400
body,headers=multipart(fields,cv);status,response,_=request('/candidate-application.php',body,headers);assert status==200 and json.loads(response)['ok'],response
status,response,_=request('/candidate-application.php',body,headers);assert status==200,response
print('PASS: CSRF rejected, invalid PDF rejected, valid CV saved and retry accepted idempotently',flush=True)
# Authenticate the local test administrator through the unchanged login form.
_,login,_=request('/admin/');csrf=re.search(rb'name="csrf" value="([^"]+)"',login).group(1).decode()
status,body,_=post('/admin/',{'action':'login','csrf':csrf,'password':os.environ['ARI_QA_PASSWORD']});assert b'Personnalisation du site' in body or b'Inscriptions aux formations' in body,body[:200]
today=datetime.datetime.now(datetime.timezone.utc).date().isoformat()
query=urllib.parse.urlencode({'last_name':'Test-ARI-HTTP','first_name':'Camille','date_from':today,'date_to':today})
status,body,_=request('/admin/candidatures.php?'+query);assert b'Test-ARI-HTTP' in body,body[:500]
ids=re.findall(rb'href="\?cv=(\d+)"',body);assert len(ids)==1,ids
status,download,headers=request('/admin/candidatures.php?cv='+ids[0].decode());assert status==200 and hashlib.sha256(download).digest()==hashlib.sha256(cv).digest();assert 'attachment' in headers['Content-Disposition']
for filt in [{'last_name':'No-match-XYZ'},{'first_name':'No-match-XYZ'},{'date_from':'2000-01-01','date_to':'2000-01-02'}]:
    _,body,_=request('/admin/candidatures.php?'+urllib.parse.urlencode(filt));assert b'Test-ARI-HTTP' not in body
print('PASS: logged-in list, name/first-name/date filters, one row after retry, CV downloaded byte-for-byte',flush=True)
_,body,_=request('/admin/temoignages.php');csrf=re.search(rb'name="csrf" value="([^"]+)"',body).group(1).decode()
# Add a hidden QA testimonial so the three requested examples remain intact.
values={'csrf':csrf,'id':'0','label':'QA FICTIF - test only','quote_fr':'Exemple de test fictif remplaceable.','quote_en':'Fictional test example.','is_fictional':'on','sort_order':'99'}
_,body,_=post('/admin/temoignages.php',values);assert 'Témoignage enregistré'.encode() in body
_,public,public_headers=request('/testimonials.php');assert 'Set-Cookie' not in public_headers;assert b'QA FICTIF' not in public
# Resolve only our isolated test editor.
forms=re.findall(rb'<form method="post">(.*?)</form>',body,re.S)
qa=[f for f in forms if b'QA FICTIF' in f][0];tid=re.search(rb'name="id" value="(\d+)"',qa).group(1).decode()
values.update(id=tid,visible='on',quote_fr='Exemple fictif modifié.');post('/admin/temoignages.php',values)
_,public,_=request('/testimonials.php');rows=json.loads(public);r=[r for r in rows if r['label']=='QA FICTIF - test only'][0];assert r['is_fictional'] and r['quote_fr']==values['quote_fr']
values.pop('visible');post('/admin/temoignages.php',values);_,public,public_headers=request('/testimonials.php');assert 'Set-Cookie' not in public_headers;assert b'QA FICTIF' not in public
_,rejected,_=post('/admin/temoignages.php',dict(values,csrf='invalid'));assert 'La session a expiré'.encode() in rejected
print('PASS: testimonial edit/replacement, visible/hidden persistence, fictional flag and CSRF validation',flush=True)
print(json.dumps({'candidate_id':int(ids[0]),'qa_testimonial_id':int(tid),'cv_sha256':hashlib.sha256(cv).hexdigest()}),flush=True)
