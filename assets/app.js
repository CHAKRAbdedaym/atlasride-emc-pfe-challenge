import { Application, Controller } from '@hotwired/stimulus';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
const app = Application.start();
app.register('menu', class extends Controller { toggle() { const menu=this.element.querySelector('[data-menu]'); const open=menu.classList.toggle('open'); this.element.querySelector('button').setAttribute('aria-expanded',String(open)); } });
app.register('dismiss', class extends Controller { close() {this.element.remove();} });
app.register('confirm', class extends Controller { submit(e) { if(!window.confirm(this.element.dataset.message || 'Confirmer cette action ?')) e.preventDefault(); } });
app.register('tabs', class extends Controller {
  select(e) { const id=e.currentTarget.dataset.tab; this.element.querySelectorAll('[role=tab]').forEach(b=>{const active=b.dataset.tab===id;b.classList.toggle('active',active);b.setAttribute('aria-selected',String(active));});this.element.querySelectorAll('[role=tabpanel]').forEach(p=>p.hidden=p.id!==id); }
});
app.register('map', class extends Controller {
  connect() {
    const data=JSON.parse(this.element.dataset.route); const map=L.map(this.element,{scrollWheelZoom:false}); this.map=map;
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'}).addTo(map);
    const points=data.stops.map(s=>[Number(s.lat),Number(s.lon)]);
    data.stops.forEach(s=>L.circleMarker([Number(s.lat),Number(s.lon)],{radius:6,color:'#fff',weight:2,fillColor:'#17674c',fillOpacity:1}).addTo(map).bindPopup(document.createTextNode(s.name)));
    if(data.geometry) L.geoJSON(data.geometry,{style:{color:'#207254',weight:4}}).addTo(map);
    else L.polyline(points,{color:'#927850',weight:3,dashArray:'7 8'}).addTo(map);
    map.fitBounds(L.latLngBounds(points),{padding:[32,32]});
  }
  disconnect(){this.map?.remove();}
});
app.register('booking', class extends Controller {
  connect(){this.update();}
  update(){ const from=Number(this.element.querySelector('[name=from]').selectedOptions[0]?.dataset.position);const to=Number(this.element.querySelector('[name=to]').selectedOptions[0]?.dataset.position);const qty=Number(this.element.querySelector('[name=quantity]').value);const prices=JSON.parse(this.element.dataset.prices);const seats=JSON.parse(this.element.dataset.seats);const total=prices.slice(from,to).reduce((a,b)=>a+b,0)*qty; const valid=to>from&&qty>0&&Math.min(...seats.slice(from,to))>=qty;this.element.querySelector('[data-total]').textContent=valid?new Intl.NumberFormat('fr-MA',{style:'currency',currency:'MAD'}).format(total/100):'Portion indisponible';const submit=this.element.querySelector('button[type=submit]');if(submit)submit.disabled=!valid;}
});
app.register('stops', class extends Controller {
  connect(){this.index=Math.max(-1,...Array.from(this.element.querySelectorAll('[name]')).map(el=>{const match=el.name.match(/\[stops\]\[(\d+)\]/);return match?Number(match[1]):-1;}))+1;this.refresh();}
  refresh(){const stops=this.element.querySelectorAll('[data-stop]');stops.forEach((stop,i)=>{stop.querySelector('.step-title strong').textContent=`Étape ${i+1}`;stop.querySelector('[data-action="stops#remove"]').disabled=stops.length<=2;});this.element.querySelector('[data-action="stops#add"]').disabled=stops.length>=8;}
  add(){const target=this.element.querySelector('[data-stops-list]');if(target.children.length>=8)return; const el=document.createElement('div');el.className='step-card';el.dataset.stop='';el.innerHTML=`<div class="step-title"><strong>Nouvelle étape</strong><button type="button" class="text-link" data-action="stops#remove">Retirer</button></div><div class="step-grid">${this.element.dataset.prototype.replaceAll('__name__',String(this.index++))}</div>`;target.append(el);const price=el.querySelector('input[id$="_priceToNext"]');if(price)price.value='0';this.refresh();}
  remove(e){if(this.element.querySelectorAll('[data-stop]').length<=2)return;e.currentTarget.closest('[data-stop]').remove();this.refresh();}
  async preview(e){ const button=e.currentTarget;const output=this.element.querySelector('[data-route-result]');const data=new FormData();data.set('_token',this.element.dataset.token);this.element.querySelectorAll('select[id$="_city"]').forEach(s=>data.append('cities[]',s.value));button.disabled=true;output.textContent='Calcul de l’itinéraire…';try {const response=await fetch(this.element.dataset.url,{method:'POST',body:data});const route=await response.json();if(!response.ok)throw new Error(route.error||'Calcul indisponible');const distance=route.legs.reduce((a,l)=>a+l.distance,0);const price=route.suggestions.reduce((a,p)=>a+p,0);output.textContent=`${route.source==='osrm'?'Distance routière OSRM':'Estimation géographique — distance routière non vérifiée'} : ${(distance/1000).toFixed(0)} km · Prix suggéré : ${(price/100).toFixed(2)} MAD / place. Les prix des segments ont été préremplis ; vous pouvez les modifier.`;this.element.querySelectorAll('input[id$="_priceToNext"]').forEach((input,i)=>input.value=((route.suggestions[i]||0)/100).toFixed(2));}catch(error){output.textContent=error.message+'. Vous pouvez saisir les prix manuellement.';}finally{button.disabled=false;} }
});
app.register('loading', class extends Controller { submit(){const button=this.element.querySelector('button[type=submit]');if(button){button.disabled=true;button.textContent='Enregistrement…';}} });
