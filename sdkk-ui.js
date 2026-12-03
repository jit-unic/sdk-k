// No Google Analytics, Google Tag Manager or cookieless pings are loaded.
const photoDialog=document.getElementById('photo-dialog');
document.querySelectorAll('.examples-grid figure').forEach((figure)=>{
 const media=figure.querySelector('img,svg');if(!media)return;
 const source=media.tagName.toLowerCase()==='svg'?media.querySelector('image')?.getAttribute('href'):media.getAttribute('src');
 const title=figure.querySelector('strong')?.textContent||'Fotografie realizace';
 const button=document.createElement('button');button.type='button';button.className='gallery-open';button.setAttribute('aria-label','Zvětšit fotografii: '+title);
 media.before(button);button.append(media);
 button.addEventListener('click',()=>{document.getElementById('photo-title').textContent=title;const img=document.getElementById('photo-full');img.src=source;img.alt=title;document.getElementById('photo-caption').textContent=figure.querySelector('figcaption span')?.textContent||'';photoDialog.showModal()});
});
document.querySelectorAll('[data-open-cookies]').forEach(button=>button.addEventListener('click',()=>document.getElementById('cookies-dialog').showModal()));
const notice=document.getElementById('cookie-notice');
try{notice.hidden=sessionStorage.getItem('sdkk-cookie-info-v1')==='seen'}catch(e){}
document.getElementById('cookie-dismiss')?.addEventListener('click',()=>{notice.hidden=true;try{sessionStorage.setItem('sdkk-cookie-info-v1','seen')}catch(e){}});
