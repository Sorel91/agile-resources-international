from pathlib import Path
import gzip,json,hashlib,re,xml.etree.ElementTree as ET
root=Path(__file__).resolve().parent.parent
for name,sha in json.loads((root/'public-content/build-info.json').read_text())['sourceHashes'].items():assert hashlib.sha256((root/name).read_bytes()).hexdigest()==sha,'Rebuild public content after changing '+name
bundle=json.loads(gzip.decompress((root/'public-content/pages.json.gz').read_bytes()));manifest=json.loads((root/'public-content/manifest.json').read_text());assert len(bundle['pages'])==len(manifest)==46
for row in manifest:
 p=bundle['pages'][row['path']];assert len(re.findall(r'<h1(?:\s|>)',p['html']))==1;assert re.search(r'^# ',p['markdown'],re.M);assert hashlib.sha256(p['html'].encode()).hexdigest()==row['content_sha256'];assert not p['path'].startswith('/admin');assert 'build-only' not in p['html'];assert 'reveal-ready' not in p['html'] and 'reveal-cover' not in p['html']
xml=ET.fromstring((root/'sitemap.xml').read_bytes());urls=[e.text for e in xml.findall('{http://www.sitemaps.org/schemas/sitemap/0.9}url/{http://www.sitemaps.org/schemas/sitemap/0.9}loc')];assert set(urls)=={p['canonical'] for p in manifest}
assert (root/'assets/site.js').read_bytes()==(root/'assets/site-20261123-sirexe.js').read_bytes()
print('PASS: source fingerprints, 46 HTML/Markdown snapshots, sitemap consistency, one H1 and no build tokens or JavaScript visibility dependencies.')
