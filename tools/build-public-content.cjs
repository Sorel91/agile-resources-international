/** Compile the existing public page templates into HTML + Markdown for PHP delivery.
 * Run with: node tools/build-public-content.cjs http://127.0.0.1:4193
 * The local build server uses empty public form/testimonial responses, never private data.
 */
const {chromium}=require('playwright');const fs=require('node:fs');const path=require('node:path');const zlib=require('node:zlib');const crypto=require('node:crypto');const assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..');const origin='https://agileresources-intl.com';
(async()=>{
 const executable=process.env.ARI_CHROMIUM || chromium.executablePath();
 const b=await chromium.launch({executablePath:executable,headless:true,args:['--no-sandbox']});
 const page=await b.newPage({reducedMotion:'reduce'});const base=process.argv[2];assert.ok(/^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/.test(base),'Local build server required');
 const errors=[];page.on('pageerror',e=>errors.push(String(e)));
 await page.goto(base+'/');const courses=await page.evaluate(()=>window.ARI_TRAINING_COURSES);const routes=await page.evaluate(()=>Object.keys(pages));
 const pagesOut={};const manifest=[];
 for(const lang of ['fr','en'])for(const route of [...routes,...courses.map(c=>'/catalogue/'+c.id)]){
  const pathname=lang==='fr'?route:route==='/'?'/en':'/en'+route;
  await page.goto(base+pathname,{waitUntil:'load'});
  const item=await page.evaluate(({pathname,route,lang,origin})=>{
   const app=document.getElementById('app');const headings=app.querySelectorAll('h1');if(headings.length!==1)throw Error(pathname+' has '+headings.length+' H1s');
   const h1=headings[0].textContent.replace(/\s+/g,' ').trim();
   Object.entries(pageImageSlots[route]||{}).forEach(([selector,slot])=>app.querySelector(selector)?.setAttribute('data-ari-image-slot',slot));
   app.querySelectorAll('.reveal-ready,.reveal-cover').forEach(e=>{for(const c of ['reveal-ready','reveal-up','reveal-card','reveal-image','reveal-wide-image','reveal-cover','is-visible'])e.classList.remove(c);e.style.removeProperty('--reveal-delay');if(!e.getAttribute('class'))e.removeAttribute('class');if(!e.getAttribute('style'))e.removeAttribute('style');});
   app.querySelectorAll('input[name=csrf]').forEach(e=>e.value='');
   const candidate=app.querySelector('#candidate-form');if(candidate){candidate.querySelector('[type=submit]').disabled=true;candidate.querySelector('.candidate-feedback').textContent='';candidate.querySelector('.candidate-retry').hidden=true;}
   const section=app.querySelector('.testimonials-section');if(section){const marker=document.createComment('ARI_TESTIMONIAL_SECTION');section.replaceWith(marker);}
   const html=app.innerHTML;
   const clone=app.cloneNode(true);const walker=document.createTreeWalker(clone,NodeFilter.SHOW_COMMENT);let comment;const comments=[];while(comment=walker.nextNode())comments.push(comment);for(const c of comments)if(c.nodeValue==='ARI_TESTIMONIAL_SECTION')c.replaceWith(document.createTextNode('\nARI_DYNAMIC_TESTIMONIALS\n'));
   clone.querySelectorAll('.site-header,nav,.site-footer,form,button,script,[hidden]').forEach(e=>e.remove());
   const absolute=href=>href.startsWith('#')?origin+pathname+href:href.startsWith('/')?origin+href:href;
   function md(n){
    if(n.nodeType===Node.TEXT_NODE)return n.textContent.replace(/\s+/g,' ');
    if(n.nodeType!==Node.ELEMENT_NODE)return '';
    const tag=n.tagName.toLowerCase();const inner=()=>[...n.childNodes].map(md).join('');
    if(/^h[1-6]$/.test(tag))return '\n\n'+'#'.repeat(Number(tag[1]))+' '+inner().trim()+'\n\n';
    if(tag==='a'){const text=inner().trim(),href=n.getAttribute('href');return text&&href?'['+text+']('+absolute(href)+')':text;}
    if(tag==='img')return n.alt?'\n!['+n.alt+']('+absolute(n.getAttribute('src'))+')\n':'';
    if(tag==='li')return '\n- '+inner().trim();
    if(tag==='br')return ' ';
    if(['p','section','article','div','figure','blockquote','details','ul','ol'].includes(tag))return '\n\n'+inner().trim()+'\n\n';
    return inner();
   }
   let markdown=[...clone.childNodes].map(md).join('').replace(/\n[ \t]+/g,'\n').replace(/\n{3,}/g,'\n\n').trim();
   markdown=markdown.replace('ARI_DYNAMIC_TESTIMONIALS','<!--ARI_TESTIMONIAL_MARKDOWN-->');
   const paragraphs=[...app.querySelectorAll('main p')].filter(p=>!p.classList.contains('eyebrow')&&p.textContent.trim().length>70);
   const description=(paragraphs[0]?.textContent || h1).replace(/\s+/g,' ').trim();
   return {path:pathname,route,language:lang,h1,title:(route==='/'?'Agile Resources International | '+(lang==='fr'?'Recrutement, conseil RH et formation':'Recruitment, HR consulting and training'):h1+' | ARI'),description:description.length>165?description.slice(0,162).replace(/\s+\S*$/,'')+'…':description,html,markdown};
  },{pathname,route,lang,origin});
  item.canonical=origin+pathname;item.markdown_url=origin+(pathname==='/'?'/index':pathname==='/en'?'/en/index':pathname)+'.md';
  if(route==='/formations/techniques-recherche-emploi-bamako'){item.title=lang==='fr'?'Techniques de recherche d’emploi en 2027 · Bamako | ARI':'Job-search techniques for 2027 · Bamako | ARI';item.image=origin+'/assets/formation-uamsat-bamako-20261228.jpg';item.description=lang==='fr'?'Atelier UAMSAT × ARI à Bamako : réseau professionnel, CV, LinkedIn et entretien avec Alpha Touré. Session gratuite du 28 décembre 2026, de 9 h à 12 h.':'UAMSAT × ARI workshop in Bamako: networking, CV, LinkedIn and interviews with Alpha Touré. Free session on 28 December 2026, 9 am–12 noon.';}
  item.type=route==='/a-propos'?'AboutPage':route==='/contact'?'ContactPage':['/catalogue','/reseau-experts','/temoignages'].includes(route)?'CollectionPage':'WebPage';
  const course=courses.find(c=>route==='/catalogue/'+c.id);if(course)item.courseId=course.id;
  pagesOut[pathname]=item;const {html,markdown,...summary}=item;summary.content_sha256=crypto.createHash('sha256').update(html).digest('hex');manifest.push(summary);
 }
 await b.close();assert.deepEqual(errors,[]);const sources={};for(const f of ['assets/site.js','assets/formations-data.js','assets/formations.js','assets/sirexe.js','index.html','tools/build-public-content.cjs'])sources[f]=crypto.createHash('sha256').update(fs.readFileSync(path.join(root,f))).digest('hex');
 const data={version:1,courses,pages:pagesOut};fs.writeFileSync(path.join(root,'public-content/build-info.json'),JSON.stringify({version:1,sourceHashes:sources},null,2)+'\n');
 fs.writeFileSync(path.join(root,'public-content/pages.json.gz'),zlib.gzipSync(Buffer.from(JSON.stringify(data)),{level:9}));
 fs.writeFileSync(path.join(root,'public-content/manifest.json'),JSON.stringify(manifest,null,2)+'\n');
 const esc=s=>s.replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;');
 const xml=['<?xml version="1.0" encoding="UTF-8"?>','<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'];
 for(const p of manifest){const fr=origin+p.route,en=origin+(p.route==='/'?'/en':'/en'+p.route);xml.push('  <url><loc>'+esc(p.canonical)+'</loc><xhtml:link rel="alternate" hreflang="fr" href="'+esc(fr)+'"/><xhtml:link rel="alternate" hreflang="en" href="'+esc(en)+'"/><xhtml:link rel="alternate" hreflang="x-default" href="'+esc(fr)+'"/></url>');}xml.push('</urlset>');fs.writeFileSync(path.join(root,'sitemap.xml'),xml.join('\n')+'\n');
 const llms=['# Agile Resources International (ARI)','', '> Recruitment, human resources consulting and training in Côte d’Ivoire, West Africa and internationally. Public information is available in French and English.','', '## Key pages'];
 for(const p of manifest.filter(x=>x.language==='fr'&&!x.courseId))llms.push('- ['+p.h1+']('+p.canonical+'): '+p.description);
 llms.push('','## Training programmes');for(const p of manifest.filter(x=>x.language==='fr'&&x.courseId))llms.push('- ['+p.h1+']('+p.markdown_url+'): '+p.description);
 llms.push('','## English','- [English website]('+origin+'/en): English services and navigation.','', '## Agent interfaces','- [Sitemap]('+origin+'/sitemap.xml): All public canonical French and English pages.','- [MCP Server Card]('+origin+'/.well-known/mcp/server-card.json): Public read-only MCP connection details.','- [Homepage in Markdown]('+origin+'/index.md): A compact public homepage.','', '## Contact','- [Contact ARI](mailto:contact@agileresources-intl.com): General enquiries.','', 'Only public pages are exposed through agent tools. Applications, CVs and administration require authorised access. Markdown is also available by sending Accept: text/markdown to a public page URL.');
 fs.writeFileSync(path.join(root,'llms.txt'),llms.join('\n')+'\n');console.log('Built '+manifest.length+' public HTML/Markdown pages, sitemap and llms.txt.');
})().catch(e=>{console.error(e);process.exit(1)});
