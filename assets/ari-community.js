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
    fetch('/testimonials.php',{credentials:'same-origin',cache:'no-store'}).then(async response=>{
      if(!response.ok)throw new Error('unavailable');
      const rows=await response.json();
      if(!Array.isArray(rows)||!rows.length)return;
      const grid=section.querySelector('.testimonials-grid');
      for(const row of rows){
        const card=document.createElement('figure');card.className='testimonial-card';
        if(row.is_fictional){
          const badge=document.createElement('p');badge.className='testimonial-fictional';
          badge.textContent=t('Exemple fictif — illustration uniquement','Fictional example — for illustration only');card.append(badge);
        }
        const quote=document.createElement('blockquote');
        quote.textContent=en && row.quote_en ? row.quote_en : row.quote_fr;
        const caption=document.createElement('figcaption');caption.textContent=row.label;
        card.append(quote,caption);grid.append(card);
      }
      section.hidden=false;
    }).catch(()=>{section.hidden=true;});
  }
})();
