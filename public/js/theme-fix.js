(function(){
  'use strict';
  const KEY='mina-porco-theme';
  const LEGACY_KEY='theme';

  window.getMinaPorcoChartColors=function(){
    var isLight=(document.documentElement.getAttribute('data-theme')==='light')
      ||(document.body&&document.body.classList.contains('light-edition'));
    return {
      isLight: isLight,
      text: isLight ? '#0B1220' : '#FFFFFF',
      muted: isLight ? '#52607A' : '#CBD5E1',
      grid: isLight ? 'rgba(11, 18, 32, 0.15)' : 'rgba(230, 237, 247, 0.20)'
    };
  };

  window.updateMinaPorcoCharts=function(){
    if(typeof window.Chart!=='undefined'){
      var c=window.getMinaPorcoChartColors();
      if(Chart.defaults){
        Chart.defaults.color=c.text;
        Chart.defaults.borderColor=c.grid;
        if(Chart.defaults.scale&&Chart.defaults.scale.ticks){
          Chart.defaults.scale.ticks.color=c.text;
        }
        if(Chart.defaults.plugins&&Chart.defaults.plugins.legend&&Chart.defaults.plugins.legend.labels){
          Chart.defaults.plugins.legend.labels.color=c.text;
        }
      }
    }

    if(typeof window.renderEstadisticasCharts==='function'){
      window.renderEstadisticasCharts();
      return;
    }
    if(typeof window.renderSensorDashboardCharts==='function'){
      window.renderSensorDashboardCharts();
      return;
    }
    if(typeof window.initChart==='function'&&document.getElementById('sensorChart')){
      window.initChart();
      return;
    }

    if(typeof window.Chart==='undefined') return;
    var c2=window.getMinaPorcoChartColors();
    var instances=Chart.instances ? Object.values(Chart.instances) : [];
    instances.forEach(function(chart){
      if(!chart||!chart.options) return;
      if(chart.options.plugins){
        if(chart.options.plugins.legend&&chart.options.plugins.legend.labels){
          chart.options.plugins.legend.labels.color=c2.text;
        }
        if(chart.options.plugins.title){
          chart.options.plugins.title.color=c2.text;
        }
      }
      if(chart.options.scales){
        Object.keys(chart.options.scales).forEach(function(axisKey){
          var axis=chart.options.scales[axisKey];
          if(!axis) return;
          axis.ticks=axis.ticks||{};
          axis.ticks.color=c2.text;
          axis.grid=axis.grid||{};
          axis.grid.color=c2.grid;
        });
      }
      try { chart.update(); } catch(e) {}
    });
  };

  function apply(t){
    var html=document.documentElement;
    var body=document.body;
    if(!body) return;
    if(t==='light'){
      html.setAttribute('data-theme','light');
      html.classList.remove('dark');
      html.classList.add('light');
      body.classList.remove('dark-edition');
      body.classList.add('light-edition');
      body.setAttribute('data-bs-theme','light');
      body.style.background='#F5F7FB';
      var wrapper=document.querySelector('.wrapper');
      var mainPanel=document.querySelector('.main-panel');
      var content=document.querySelector('.content');
      if(wrapper) wrapper.style.background='#F5F7FB';
      if(mainPanel) mainPanel.style.background='#F5F7FB';
      if(content) content.style.background='#F5F7FB';
    }else{
      html.setAttribute('data-theme','dark');
      html.classList.remove('light');
      html.classList.add('dark');
      body.classList.remove('light-edition');
      body.classList.add('dark-edition');
      body.setAttribute('data-bs-theme','dark');
      body.style.background='#0B1220';
      var wrapper=document.querySelector('.wrapper');
      var mainPanel=document.querySelector('.main-panel');
      var content=document.querySelector('.content');
      if(wrapper) wrapper.style.background='transparent';
      if(mainPanel) mainPanel.style.background='transparent';
      if(content) content.style.background='transparent';
    }
    var icon=document.getElementById('themeIcon');
    var text=document.getElementById('themeText');
    if(icon){
      if(t==='light') icon.innerHTML='<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
      else icon.innerHTML='<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
    }
    if(text) text.textContent=t==='light'?'Modo Claro':'Modo Oscuro';
    window.updateMinaPorcoCharts();
  }

  window.toggleTheme=function(){
    var cur=(document.body&&document.body.classList.contains('light-edition'))?'light':'dark';
    var nxt=cur==='light'?'dark':'light';
    localStorage.setItem(KEY,nxt);
    localStorage.setItem(LEGACY_KEY,nxt==='light'?'light-edition':'dark-edition');
    apply(nxt);
  };

  function resolveStoredTheme(){
    var t=localStorage.getItem(KEY);
    var leg=localStorage.getItem(LEGACY_KEY);
    if(t==='light'||t==='dark') return t;
    if(leg==='light-edition') return 'light';
    if(leg==='dark-edition') return 'dark';
    if(document.body&&document.body.classList.contains('light-edition')) return 'light';
    return 'dark';
  }

  function init(){
    var t=resolveStoredTheme();
    localStorage.setItem(KEY,t);
    localStorage.setItem(LEGACY_KEY,t==='light'?'light-edition':'dark-edition');
    apply(t);
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',init);
  else init();
})();
