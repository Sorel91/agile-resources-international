"""Local deterministic build host. It never opens admin sessions or real application data."""
from pathlib import Path
from http.server import SimpleHTTPRequestHandler,ThreadingHTTPServer
from urllib.parse import urlparse
import threading,subprocess
root=Path(__file__).resolve().parent.parent
class Handler(SimpleHTTPRequestHandler):
 def __init__(self,*args,**kwargs):super().__init__(*args,directory=str(root),**kwargs)
 def log_message(self,*args):pass
 def do_GET(self):
  p=urlparse(self.path).path
  stubs={'/admin/settings.php':('application/javascript',b'window.ARI_ADMIN_SETTINGS={};'),'/admin/styles.php':('text/css',b''),'/testimonials.php':('application/json',b'[]'),'/candidate-application.php':('application/json',b'{"csrf":"build-only"}'),'/assets/agent-tools.js':('application/javascript',b'')}
  if p in stubs:
   kind,body=stubs[p];self.send_response(200);self.send_header('Content-Type',kind);self.end_headers();self.wfile.write(body);return
  if not (root/p.lstrip('/')).is_file():
   self.send_response(200);self.send_header('Content-Type','text/html');self.end_headers();self.wfile.write((root/'index.html').read_bytes());return
  super().do_GET()
server=ThreadingHTTPServer(('127.0.0.1',0),Handler);threading.Thread(target=server.serve_forever,daemon=True).start()
try:subprocess.run(['node',str(root/'tools/build-public-content.cjs'),f'http://127.0.0.1:{server.server_port}'],check=True,cwd=root)
finally:server.shutdown();server.server_close()
