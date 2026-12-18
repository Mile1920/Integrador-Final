(function(){
  'use strict';
  const THEME_KEY='mina-porco-theme';
  function getPreferredTheme(){
    const stored=localStorage.getItem(THEME_KEY);
    if(stored==='light'||stored==='dark') return stored;
    if(window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) return 'light';
    return 'dark';
  }
  function applyTheme(theme){
    const html=document.documentElement;
    const body=document.body;
    if(theme==='light'){
      html.setAttribute('data-theme','light');
      body.classList.remove('dark-edition');
      body.classList.add('light-edition');
      body.setAttribute('data-bs-theme','light');
    }else{
      html.setAttribute('data-theme','dark');
      body.classList.remove('light-edition');
      body.classList.add('dark-edition');
      body.setAttribute('data-bs-theme','dark');
    }
    const icon=document.getElementById('themeIcon');
    const text=document.getElementById('themeText');
    if(icon){
      if(theme==='light'){
        icon.innerHTML='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
      }else{
        icon.innerHTML='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
      }
    }
    if(text){
      text.textContent = theme==='light' ? 'Modo Claro' : 'Modo Oscuro';
    }
  }
  window.toggleTheme=function(){
    const current=document.documentElement.getAttribute('data-theme')||'dark';
    const next=current==='light'?'dark':'light';
    localStorage.setItem(THEME_KEY,next);
    applyTheme(next);
  };
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',function(){applyTheme(getPreferredTheme());});
  else applyTheme(getPreferredTheme());
})();
