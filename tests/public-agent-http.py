"""Read-only checks against a local or published ARI public site; never submit forms."""
import argparse,json,re,urllib.request,urllib.error,xml.etree.ElementTree as ET,concurrent.futures,time
p=argparse.ArgumentParser();p.add_argument('base');a=p.parse_args();base=a.base.rstrip('/');canonical='https://agileresources-intl.com'
def get(path,headers=None,method='GET',data=None):
 for attempt in range(3):
  try:
   r=urllib.request.urlopen(urllib.request.Request(base+path,data=data,headers=headers or {},method=method),timeout=40);return r.status,r.read().decode(),r.headers
  except urllib.error.HTTPError as e:
   body=e.read().decode()
   if e.code not in [502,503,504] or attempt==2:return e.code,body,e.headers
  except (TimeoutError,urllib.error.URLError):
   if attempt==2:raise
  print('Retrying transient response:',method,path,flush=True);time.sleep(1)
s,robots,h=get('/robots.txt');assert s==200 and 'text/plain' in h['Content-Type'];assert 'Content-Signal: search=yes, ai-train=no' in robots;assert 'Sitemap: '+canonical+'/sitemap.xml' in robots
s,xml,h=get('/sitemap.xml');assert s==200;ns={'s':'http://www.sitemaps.org/schemas/sitemap/0.9'};urls=[x.text for x in ET.fromstring(xml).findall('s:url/s:loc',ns)];assert len(urls)==46 and len(set(urls))==46
all_types=set()
def check_page(url):
 path=url.removeprefix(canonical);s,html,h=get(path);assert s==200,(path,s);assert h.get('X-ARI-Public-Version','').startswith('20261211-agent-');assert len(re.findall(r'<h1(?:\s|>)',html,re.I))==1,path
 assert re.search(r'<title>[^<]+</title>',html);assert re.search(r'<meta name="description" content="[^"]+"',html);assert '<link rel="canonical" href="'+url+'">' in html
 ld=json.loads(re.search(r'<script type="application/ld\+json">(.*?)</script>',html,re.S)[1]);types={n['@type'] for n in ld['@graph']};assert {'Organization','WebSite'}<=types
 assert 'mailto:contact@agileresources-intl.com' in html;assert 'Set-Cookie' not in h,path;assert len(re.sub('<[^>]+>',' ',html))>500,path
 if path not in ['/','/en']:assert 'BreadcrumbList' in types
 if '/catalogue/' in path:assert 'Course' in types
 s,md,mh=get(path,{'Accept':'text/markdown'});assert s==200 and mh['Content-Type'].startswith('text/markdown'),(path,s,mh.get('Content-Type'));assert re.search(r'^# ',md,re.M);assert '<!doctype' not in md.lower();assert 'Accept' in mh.get('Vary','');assert 'text/markdown' in mh.get('Link','') and '/llms.txt' in mh.get('Link','')
 mdpath=('/index' if path=='/' else '/en/index' if path=='/en' else path)+'.md';assert get(mdpath)[0]==200
 return types
with concurrent.futures.ThreadPoolExecutor(max_workers=4) as pool:
 for types in pool.map(check_page,urls):all_types|=types
print('PASS: 46 sitemap URLs; substantive raw HTML; one H1; title/description/canonical; JSON-LD; contact links; no public sessions; Markdown negotiation and alternates.')
for path in ['/agent-missing-test-20261211','/en/agent-missing-test-20261211','/not-real.txt','/not-real.md']:
 s,body,h=get(path);assert s==404,(path,s);assert 'noindex' in h.get('X-Robots-Tag','')
s,home,headers=get('/');etag=headers['ETag'];assert get('/',{'If-None-Match':etag})[0]==304;assert get('/',{'If-None-Match':'W/'+etag.removeprefix('W/')})[0]==304
assert get('/',{'Accept':'text/markdown;q=0,text/html;q=1'})[2]['Content-Type'].startswith('text/html')
assert get('/',{'Accept':'text/markdown;q=0.5,text/html;q=1'})[2]['Content-Type'].startswith('text/html')
assert get('/',{'Accept':'text/markdown;q=1,text/html;q=0.5'})[2]['Content-Type'].startswith('text/markdown')
assert get('/',method='HEAD')[1]==''
s,txt,h=get('/llms.txt');assert s==200 and h['Content-Type'].startswith('text/plain') and txt.startswith('# ');assert '\n> ' in txt and re.search(r'\[[^\]]+\]\(https://',txt)
assert '/a-propos' in home and '/contact' in home and '/conditions-utilisation' in home
s,card,h=get('/.well-known/mcp/server-card.json');assert s==200 and 'application/json' in h['Content-Type'];card=json.loads(card);assert card['transport']['endpoint']==canonical+'/mcp';assert set(card['capabilities'])=={'tools','resources'}
for alias in ['/mcp/server-card','/.well-known/mcp/server-card']:assert json.loads(get(alias)[1])==card
print('PASS: real 404s, conditional requests, Accept quality, HEAD, plain llms.txt, legal links and truthful MCP discovery aliases.')
seq=0
def rpc(method,params=None,extra=None):
 global seq;seq+=1
 request={'jsonrpc':'2.0','id':seq,'method':method,'params':params or {}}
 return get('/mcp',{'Content-Type':'application/json','Accept':'application/json, text/event-stream',**(extra or {})},'POST',json.dumps(request).encode())
s,body,h=rpc('initialize',{'protocolVersion':'2025-11-25','clientInfo':{'name':'ARI QA','version':'1'},'capabilities':{}});assert s==200;init=json.loads(body)['result'];assert init['serverInfo']['name']==card['name'] and init['serverInfo']['version']==card['version'];assert set(init['capabilities'])=={'tools','resources'}
s,body,h=rpc('tools/list');tools=json.loads(body)['result']['tools'];assert len(tools)==4;assert all(isinstance(t['inputSchema']['properties'],dict) for t in tools);assert all(t['annotations']['readOnlyHint'] for t in tools)
s,body,h=rpc('tools/call',{'name':'ari_search_pages','arguments':{'query':'formation','language':'fr','limit':3}});results=json.loads(body)['result']['structuredContent']['results'];assert 1<=len(results)<=3
s,body,h=rpc('tools/call',{'name':'ari_read_page','arguments':{'path':'/a-propos'}});assert '# ' in json.loads(body)['result']['structuredContent']['markdown']
s,body,h=rpc('tools/call',{'name':'ari_list_training','arguments':{'language':'en'}});assert len(json.loads(body)['result']['structuredContent']['programmes'])==7
s,body,h=rpc('tools/call',{'name':'ari_contact_details','arguments':{}});assert json.loads(body)['result']['structuredContent']['email']=='contact@agileresources-intl.com'
s,body,h=rpc('resources/list');resources=json.loads(body)['result']['resources'];assert len(resources)==47
s,body,h=rpc('resources/read',{'uri':resources[1]['uri']});assert 'text' in json.loads(body)['result']['contents'][0]
for path in ['/admin/candidatures.php','/admin/formations.php','/../admin','https://example.com','/candidate-application.php']:
 s,body,h=rpc('tools/call',{'name':'ari_read_page','arguments':{'path':path}});assert json.loads(body)['error']['code']==-32602
for args in [{'query':'x'},{'query':'formation','limit':1000},{'query':'formation','language':'es'},{'query':'formation','action':'candidate_cv'}]:
 s,body,h=rpc('tools/call',{'name':'ari_search_pages','arguments':args});assert json.loads(body)['error']['code']==-32602
s,body,h=rpc('candidate_cv',{'id':1});assert json.loads(body)['error']['code']==-32601
assert rpc('tools/list',extra={'Origin':'https://attacker.example'})[0]==403
assert rpc('tools/list',extra={'MCP-Protocol-Version':'invalid'})[0]==400
assert get('/mcp')[0]==405
s,body,h=get('/mcp',{'Content-Type':'application/json','Accept':'application/json, text/event-stream'},'POST',b'{"jsonrpc":"2.0","method":"notifications/initialized"}');assert s==202 and body==''
assert get('/mcp',{'Content-Type':'application/json'},'POST',b'{bad')[0]==400
print('PASS: MCP initialize, tools, resources, search/read/catalogue/contact, notification acknowledgement, input validation, origin restrictions and exclusion of private routes.')
print(json.dumps({'public_pages':len(urls),'schema_types':sorted(all_types),'mcp_tools':len(tools),'private_access_blocked':True}))
