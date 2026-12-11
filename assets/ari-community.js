(() => {
  const en = document.documentElement.lang === 'en';
  const t = (fr,english) => en ? english : fr;
  const form = document.getElementById('candidate-form');
  if (form) {
    const submit = form.querySelector('[type=submit]');
    const retry = form.querySelector('.candidate-retry');
    const feedback = form.querySelector('.candidate-feedback');
    let busy = false;
    async function prepare() {
      submit.disabled = true;
      retry.hidden = true;
      feedback.textContent = t('Préparation du formulaire…','Preparing the form…');
      try {
        const response = await fetch('/candidate-application.php?lang=' + (en ? 'en':'fr'), {credentials:'same-origin',cache:'no-store'});
        const data = await response.json();
        if (!response.ok || !data.csrf) throw new Error('unavailable');
        form.elements.csrf.value = data.csrf;
        feedback.textContent = '';
        submit.disabled = false;
      } catch {
        feedback.textContent = t('Le formulaire ne peut pas être chargé. Veuillez réessayer.','The form could not be loaded. Please try again.');
        retry.hidden = false;
      }
    }
    retry.addEventListener('click',prepare);
    form.addEventListener('submit',async event => {
      event.preventDefault();
      if(busy || submit.disabled) return;
      const file = form.elements.cv.files[0];
      if(!file || file.size > 5*1024*1024){feedback.textContent=t('Veuillez sélectionner un CV de 5 Mo maximum.','Please choose a CV no larger than 5 MB.');return;}
      busy=true;submit.disabled=true;
      feedback.textContent=t('Enregistrement de votre candidature…','Saving your application…');
      try {
        const response=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin'});
        const data=await response.json();
        feedback.textContent=data.message || t('Une erreur est survenue.','An error occurred.');
        if(response.ok && data.ok){
          for(const input of form.querySelectorAll('input,textarea,button'))input.disabled=true;
          feedback.classList.add('candidate-success');
          feedback.scrollIntoView({block:'center',behavior:'smooth'});
        } else {submit.disabled=false;}
      } catch {
        feedback.textContent=t('Connexion interrompue. Réessayez : vos champs sont conservés.','Connection interrupted. Please try again; your entries have been kept.');
        submit.disabled=false;
      } finally {busy=false;}
    });
    prepare();
  }
  const section = document.querySelector('.testimonials-section');
  if(section){
    const directory=section.classList.contains('testimonials-directory');
    const grid=section.querySelector('.testimonials-grid');
    const status=section.querySelector('.testimonials-status');
    const retry=section.querySelector('.testimonial-retry');
    const photoPattern=/^\/(?:assets\/testimonials\/[a-z0-9-]+\.webp|uploads\/testimonials\/[a-f0-9]{32}\.(?:jpg|png|webp))$/;
    const note=section.querySelector('.testimonial-note');
    function paragraph(className,content){
      const p=document.createElement('p');p.className=className;p.textContent=content;return p;
    }
    function card(row){
      const item=document.createElement('figure');item.className='testimonial-card';item.id='temoignage-'+row.id;
      const identity=document.createElement('figcaption');identity.className='testimonial-identity';
      if(photoPattern.test(row.photo_path || '')){
        const photo=document.createElement('img');photo.className='testimonial-portrait';photo.src=row.photo_path;
        photo.alt='';photo.width=112;photo.height=112;photo.loading='lazy';photo.decoding='async';
        photo.addEventListener('error',()=>photo.remove(),{once:true});identity.append(photo);
      }
      const person=document.createElement('div');person.className='testimonial-person';
      const name=document.createElement(directory?'h3':'p');name.className='testimonial-name';
      // Keep old data readable while the extended editor is being deployed.
      name.textContent=String(row.label || '').replace(/ — témoignage vidéo reformulé$/,'');person.append(name);
      const context=en && row.context_en ? row.context_en : row.context_fr;
      if(context)person.append(paragraph('testimonial-context',context));
      identity.append(person);item.append(identity);
      if(row.is_fictional)item.append(paragraph('testimonial-fictional',t('Exemple fictif — illustration uniquement','Fictional example — for illustration only')));
      const full=en && row.quote_en ? row.quote_en : row.quote_fr;
      const summary=en ? (row.summary_en || (row.quote_en ? '' : row.summary_fr)) : row.summary_fr;
      const quote=document.createElement('blockquote');quote.textContent=directory?full:(summary || full);item.append(quote);
      if(directory && row.video_reformulated)item.append(paragraph('testimonial-source',t('Recueilli en vidéo · Texte reformulé','Recorded on video · Edited for reading')));
      if(!directory){
        const link=document.createElement('a');link.className='testimonial-read';
        link.href=(en?'/en':'')+'/temoignages#temoignage-'+row.id;
        link.textContent=t('Lire ce témoignage →','Read this testimonial →');item.append(link);
      }
      return item;
    }
    async function loadTestimonials(){
      section.setAttribute('aria-busy','true');if(retry)retry.hidden=true;
      if(status){status.hidden=false;status.textContent=t('Chargement des témoignages…','Loading testimonials…');}
      try{
        const response=await fetch('/testimonials.php',{credentials:'same-origin',cache:'no-store'});
        if(!response.ok)throw new Error('unavailable');
        const rows=await response.json();if(!Array.isArray(rows))throw new Error('invalid');
        const displayed=directory?rows:rows.slice(0,3);
        grid.replaceChildren(...displayed.map(card));
        if(directory && /^#temoignage-\d+$/.test(location.hash)){
          requestAnimationFrame(()=>section.querySelector(location.hash)?.scrollIntoView({block:'center'}));
        }
        if(status){status.hidden=rows.length>0;status.textContent=t('Les prochains témoignages seront présentés ici.','Upcoming testimonials will appear here.');}
        if(note){note.hidden=!displayed.some(row=>row.video_reformulated);note.textContent=t('Témoignages recueillis en vidéo et reformulés pour la lecture, dans le respect des propos exprimés.','Testimonials recorded on video and edited for reading, remaining faithful to the speakers’ words.');}
        if(!directory)section.hidden=!rows.length;
      }catch{
        if(directory){status.hidden=false;status.textContent=t('Les témoignages sont temporairement indisponibles. Veuillez réessayer.','Testimonials are temporarily unavailable. Please try again.');retry.hidden=false;}
        else section.hidden=true;
      }finally{section.setAttribute('aria-busy','false');}
    }
    if(retry)retry.addEventListener('click',loadTestimonials);
    loadTestimonials();
  }
})();
