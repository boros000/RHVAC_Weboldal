const button=document.querySelector('.menu');const nav=document.querySelector('nav');if(button&&nav){button.addEventListener('click',()=>{const open=nav.classList.toggle('open');button.setAttribute('aria-expanded',String(open));});nav.querySelectorAll('a').forEach(link=>link.addEventListener('click',()=>{nav.classList.remove('open');button.setAttribute('aria-expanded','false');}));}
(async()=>{
 const root='/images/';
 const imageUrl=photo=>/^https?:\/\//i.test(photo)?photo:root+encodeURIComponent(photo);
 try{
  const response=await fetch('/content-feed.php',{cache:'no-store'});
  if(!response.ok)return;
  const content=await response.json();
  if(content.logo){document.querySelectorAll('.brand').forEach(brand=>{const mark=brand.querySelector('b');if(mark){const img=document.createElement('img');img.className='brand-logo';img.src=imageUrl(content.logo);img.alt='RHVAC';mark.replaceWith(img);}});}
  if(content.hero){const hero=document.querySelector('.heroimg');if(hero)hero.style.backgroundImage='url("'+imageUrl(content.hero)+'")';}
  if(Array.isArray(content.projects)){
   const grid=document.querySelector('.projects');
   if(grid){
    grid.classList.add('projects-slider');
    grid.replaceChildren();
    const track=document.createElement('div');track.className='project-track';
    const cards=[];
    content.projects.forEach(project=>{
     const photos=Array.isArray(project.photos)?project.photos:[];
     if(!photos.length)return;
     const mainPhoto=photos.includes(project.main_photo)?project.main_photo:photos[0];
     const card=document.createElement('article');card.className='project';
     const photo=document.createElement('button');photo.type='button';photo.className='photo project-photo';photo.style.backgroundImage='url("'+imageUrl(mainPhoto)+'")';photo.setAttribute('aria-label','Fotók megnyitása: '+(project.title||'Projekt'));
     const label=document.createElement('span');label.textContent=project.location||'RHVAC · REFERINȚĂ';photo.append(label);
     const title=document.createElement('h3');title.textContent=project.title||'Proiect RHVAC';card.append(photo,title);
     if(project.meta||project.system){const meta=document.createElement('p');meta.className='project-meta';meta.textContent=project.meta||project.system;card.append(meta);}
     if(project.description){const desc=document.createElement('p');desc.className='project-description';desc.textContent=project.description;card.append(desc);}
     const gallery=document.createElement('button');gallery.type='button';gallery.className='project-gallery-link';gallery.textContent='Faceți clic pentru a vizualiza galeria foto';gallery.addEventListener('click',()=>openGallery(photos,0,project.title||'Proiect RHVAC'));card.append(gallery);
     photo.addEventListener('click',()=>openGallery(photos,0,project.title||'Proiect RHVAC'));
     track.append(card);cards.push(card);
    });
    grid.append(track);
    const controls=document.createElement('div');controls.className='project-slider-controls';
    const prev=document.createElement('button');prev.type='button';prev.className='project-slider-arrow';prev.setAttribute('aria-label','Proiectele anterioare');prev.textContent='←';
    const next=document.createElement('button');next.type='button';next.className='project-slider-arrow';next.setAttribute('aria-label','Următoarele proiecte');next.textContent='→';
    controls.append(prev,next);grid.append(controls);
    let current=0;
    const visibleCount=()=>window.matchMedia('(max-width: 650px)').matches?1:3;
    const updateSlider=()=>{
     const visible=visibleCount();
     const max=Math.max(0,cards.length-visible);
     current=Math.min(current,max);
     const first=cards[0];
     if(first){const step=first.getBoundingClientRect().width+parseFloat(getComputedStyle(track).columnGap||getComputedStyle(track).gap||0);track.style.transform='translateX(-'+(current*step)+'px)';}
     prev.disabled=current===0;next.disabled=current>=max;
     controls.hidden=cards.length<=visible;
    };
    prev.addEventListener('click',()=>{current=Math.max(0,current-1);updateSlider();});
    next.addEventListener('click',()=>{current=Math.min(Math.max(0,cards.length-visibleCount()),current+1);updateSlider();});
    window.addEventListener('resize',updateSlider);
    updateSlider();
   }
  }
 }catch(error){/* Site-ul rămâne funcțional și fără conținut dinamic. */}
})();
function openGallery(photos,start,title){
 let index=start;
 const overlay=document.createElement('div');overlay.className='gallery-overlay';overlay.setAttribute('role','dialog');overlay.setAttribute('aria-modal','true');overlay.setAttribute('aria-label',title);
 overlay.innerHTML='<div class="gallery-box"><button class="gallery-close" aria-label="Închidere">×</button><button class="gallery-prev" aria-label="Fotografia precedentă">‹</button><img class="gallery-image" alt=""><button class="gallery-next" aria-label="Fotografia următoare">›</button><div class="gallery-caption"></div></div>';
 document.body.append(overlay);
 const img=overlay.querySelector('.gallery-image'),caption=overlay.querySelector('.gallery-caption');
 const imageUrl=photo=>/^https?:\/\//i.test(photo)?photo:'/images/'+encodeURIComponent(photo);
 const render=()=>{img.src=imageUrl(photos[index]);caption.textContent=title+' · '+(index+1)+' / '+photos.length;overlay.querySelector('.gallery-prev').disabled=photos.length<2;overlay.querySelector('.gallery-next').disabled=photos.length<2;};
 const close=()=>{document.removeEventListener('keydown',keys);overlay.remove();};
 const keys=e=>{if(e.key==='Escape')close();if(e.key==='ArrowLeft')move(-1);if(e.key==='ArrowRight')move(1);};
 const move=step=>{index=(index+step+photos.length)%photos.length;render();};
 overlay.querySelector('.gallery-close').addEventListener('click',close);
 overlay.querySelector('.gallery-prev').addEventListener('click',()=>move(-1));
 overlay.querySelector('.gallery-next').addEventListener('click',()=>move(1));
 overlay.addEventListener('click',e=>{if(e.target===overlay)close();});
 document.addEventListener('keydown',keys);render();
}
/* Contact form submission feedback */
(()=>{const el=document.querySelector('.process-feedback');if(!el)return;const status=new URLSearchParams(location.search).get('contact');const messages={sent:'Mulțumim! Solicitarea a fost trimisă cu succes.',saved:'Solicitarea a fost salvată. E-mailul nu a putut fi trimis automat, dar datele au ajuns în CRM.',invalid:'Verifică datele introduse și completează un număr de telefon sau o adresă de e-mail validă.',limit:'Ai trimis prea multe solicitări într-un interval scurt. Încearcă mai târziu.',error:'A apărut o eroare. Te rugăm să ne contactezi telefonic.'};if(status&&messages[status]){el.textContent=messages[status];if(status==='sent'||status==='saved')document.querySelector('.process-contact form')?.reset();}});
