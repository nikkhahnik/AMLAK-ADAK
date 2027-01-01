(()=>{
'use strict';
const menu=document.getElementById('menu-toggle');
const nav=document.getElementById('main-nav');
if(menu&&nav){
  menu.addEventListener('click',()=>{
    const open=nav.classList.toggle('open');
    menu.setAttribute('aria-expanded',String(open));
  });
  nav.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{
    nav.classList.remove('open');
    menu.setAttribute('aria-expanded','false');
  }));
}
const fa=n=>String(n).replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);
document.querySelectorAll('#year').forEach(el=>{el.textContent=fa(new Date().getFullYear());});
const path=location.pathname.replace(/\/index\.html$/,'/')||'/';
document.querySelectorAll('.main-nav a, .footer-links a').forEach(a=>{
  const href=a.getAttribute('href')||'';
  if(href==='/'?path==='/':path===href||path.startsWith(href)) a.setAttribute('aria-current','page');
});
})();
