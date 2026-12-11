"""Isolate the public renderer and MCP server from all real databases and mailboxes."""
from pathlib import Path
import tempfile,shutil,json,subprocess,threading
from http.server import HTTPServer
root=Path(__file__).resolve().parent.parent
with tempfile.TemporaryDirectory(prefix='ari-public-qa-') as temp:
 site=Path(temp)/'site';site.mkdir();(site/'admin').mkdir()
 for name in ['index.html','index.php','ari-public.php','ari-agent-api.php','mcp.php','robots.txt','sitemap.xml','llms.txt']:shutil.copy2(root/name,site/name)
 for name in ['public-content','.well-known']:shutil.copytree(root/name,site/name)
 fixture=Path(temp)/'testimonials.json';rows=[{'id':i,'label':f'Public fixture {i}','quote_fr':'Un retour public de test détaillé sur la formation et les conseils reçus.','quote_en':'A detailed public test account of training and practical advice.','summary_fr':'Un retour de test.','summary_en':'A test account.','context_fr':'Test de formation','context_en':'Training test','is_fictional':True,'photo_path':'','visible':True} for i in range(1,5)];fixture.write_text(json.dumps(rows))
 (site/'admin/site-store.php').write_text('''<?php
function ari_site_db(){return new class {
 function request(array $p):array {if($p['action']!=='testimonials_public')throw new RuntimeException('Forbidden QA action');$f=dirname(__DIR__,2).'/testimonials.json';if(!is_readable($f))throw new RuntimeException('QA backend unavailable');return array_values(array_filter(json_decode(file_get_contents($f),true),static fn($r)=>$r['visible']));}
};}
''')
 (site/'router.php').write_text('''<?php
$p=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($p==='/mcp'||$p==='/mcp/'){require __DIR__.'/mcp.php';return true;}
if($p!=='/'&&(is_file(__DIR__.$p)||is_dir(__DIR__.$p)))return false;
require __DIR__.'/index.php';return true;
''')
 # Reserve a free local port. No production endpoints are ever changed by this runner.
 import socket,time,os
 with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
 php=os.environ.get('ARI_PHP','php');log=open(Path(temp)/'server.log','w');server=subprocess.Popen([php,'-S',f'127.0.0.1:{port}','router.php'],cwd=site,stdout=log,stderr=log)
 try:
  time.sleep(.25);base=f'http://127.0.0.1:{port}';subprocess.run(['python3',str(root/'tests/public-agent-http.py'),base],check=True)
  import urllib.request
  def read(path,accept='text/html'):
   with urllib.request.urlopen(urllib.request.Request(base+path,headers={'Accept':accept})) as r:return r.read().decode()
  before=read('/temoignages');assert 'Public fixture 1' in before
  rows[0]['visible']=False;rows[1]['quote_fr']='Contenu modifié depuis le back-office.';fixture.write_text(json.dumps(rows))
  for mime in ['text/html','text/markdown']:
   body=read('/temoignages',mime);assert 'Public fixture 1' not in body;assert 'Contenu modifié depuis le back-office.' in body
  hidden=fixture.with_suffix('.offline');fixture.rename(hidden)
  assert 'Public fixture' not in read('/temoignages');assert 'Public fixture' not in read('/');assert 'ARI_TESTIMONIAL' not in read('/');hidden.rename(fixture)
  print('PASS: no-JavaScript testimonials reflect editing/hiding immediately; backend failure never republishes stale cards.')
 finally:server.terminate();server.wait();log.close()
