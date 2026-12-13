<?php
declare(strict_types=1);
?><!doctype html>
<html lang="sw">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#f7f8f6">
<title>BajajiConnect — Pata safari, okoa muda</title>
<meta name="description" content="BajajiConnect inaunganisha madereva wa bajaji na abiria Dodoma kwa kuzingatia eneo na wanakoelekea.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
:root{--ink:#17231e;--muted:#68756e;--paper:#f7f8f6;--card:#fff;--line:#e4e9e5;--green:#176b4b;--green2:#e8f4ed;--lime:#c9ed79;--orange:#f4a340;--shadow:0 16px 45px rgba(20,44,31,.07)}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--paper);color:var(--ink);font-family:'DM Sans',sans-serif}a{text-decoration:none;color:inherit}.navbar{height:74px;background:rgba(255,255,255,.9);backdrop-filter:blur(14px);border-bottom:1px solid var(--line)}.brand{display:flex;align-items:center;gap:10px;font-weight:800;letter-spacing:-.04em;font-size:1.12rem}.brand-icon{width:38px;height:38px;border-radius:12px;background:var(--green);color:#fff;display:grid;place-items:center;font-size:19px}.nav-link{font-size:.88rem;font-weight:700;color:#5c6a62}.btn-primaryx{background:var(--green);color:#fff;border:0;border-radius:12px;padding:11px 17px;font-weight:800;box-shadow:0 7px 16px rgba(23,107,75,.15)}.btn-primaryx:hover{background:#10583d;color:#fff}.btn-soft{background:var(--green2);color:var(--green);border:1px solid #d5e9dc;border-radius:12px;padding:10px 15px;font-weight:800}.btn-outlinex{background:#fff;border:1px solid var(--line);border-radius:12px;padding:10px 14px;font-weight:700;color:var(--ink)}.hero{padding:62px 0 34px;background:radial-gradient(circle at 88% 15%,#e5f2e9 0,transparent 28%),linear-gradient(180deg,#fff 0%,var(--paper) 100%)}.eyebrow{display:inline-flex;align-items:center;gap:8px;color:var(--green);font-size:.72rem;font-weight:800;letter-spacing:.13em;text-transform:uppercase}.live-dot{width:8px;height:8px;border-radius:50%;background:#2aab69;box-shadow:0 0 0 4px #dff2e6}.hero h1{font-size:clamp(2.45rem,5vw,4.8rem);line-height:1.02;letter-spacing:-.065em;font-weight:800;max-width:760px;margin:18px 0}.hero h1 span{color:var(--green)}.hero p{font-size:1.04rem;color:var(--muted);line-height:1.8;max-width:650px}.hero-pills{display:flex;gap:9px;flex-wrap:wrap;margin-top:23px}.pill{background:#fff;border:1px solid var(--line);border-radius:999px;padding:8px 12px;font-size:.78rem;font-weight:700;color:#506057}.app-shell{padding:18px 0 70px}.app-card{background:var(--card);border:1px solid var(--line);border-radius:22px;box-shadow:var(--shadow);overflow:hidden}.app-head{padding:19px 22px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:15px}.app-title{font-weight:800;letter-spacing:-.03em}.app-sub{font-size:.78rem;color:var(--muted);margin-top:3px}.demo-badge{font-size:.68rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;background:#fff5df;color:#94600e;border:1px solid #f5e4bd;padding:7px 10px;border-radius:999px}.workspace{display:grid;grid-template-columns:360px minmax(0,1fr);min-height:650px}.panel{padding:21px;border-right:1px solid var(--line);background:#fff}.role-switch{display:grid;grid-template-columns:1fr 1fr;gap:5px;background:#f1f4f1;border-radius:13px;padding:5px}.role-btn{border:0;background:transparent;border-radius:10px;padding:11px 8px;font-size:.83rem;font-weight:800;color:#758078}.role-btn.active{background:#fff;color:var(--green);box-shadow:0 2px 8px #17231e0d}.field-label{font-size:.73rem;font-weight:800;color:#526159;margin:18px 0 7px;display:block}.field{width:100%;border:1px solid #dfe6e1;border-radius:11px;padding:12px 13px;background:#fbfcfb;color:var(--ink);font:inherit;font-size:.9rem;outline:none}.field:focus{border-color:#79ad8d;box-shadow:0 0 0 3px #e8f4ed}.helper{font-size:.72rem;color:#87928b;line-height:1.5;margin-top:7px}.online-row{display:flex;align-items:center;justify-content:space-between;padding:13px 0;margin-top:12px;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}.online-label{font-weight:800;font-size:.86rem}.online-sub{font-size:.7rem;color:var(--muted);margin-top:2px}.switch{position:relative;width:47px;height:27px;appearance:none;background:#dce3de;border-radius:30px;cursor:pointer;transition:.2s}.switch:checked{background:#299362}.switch:before{content:'';position:absolute;width:21px;height:21px;top:3px;left:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 3px #0002}.switch:checked:before{left:23px}.stats{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin:17px 0}.stat{background:#f6f9f6;border:1px solid #e8eee9;border-radius:13px;padding:12px}.stat strong{font-size:1.35rem;display:block;letter-spacing:-.04em}.stat span{font-size:.68rem;color:var(--muted);font-weight:700}.request-list{display:flex;flex-direction:column;gap:9px;margin-top:11px}.request{border:1px solid var(--line);border-radius:14px;padding:12px}.request-top{display:flex;align-items:center;justify-content:space-between;gap:8px}.request-name{font-size:.84rem;font-weight:800}.request-distance{font-size:.68rem;font-weight:800;color:var(--green);background:var(--green2);padding:5px 8px;border-radius:99px}.request-route{font-size:.76rem;color:#5d6b62;margin:8px 0}.request-meta{font-size:.68rem;color:#87928b;display:flex;gap:12px;flex-wrap:wrap}.request-actions{display:flex;gap:7px;margin-top:10px}.request-actions button{flex:1;font-size:.72rem;padding:8px}.map-panel{min-width:0;position:relative;background:#edf2ed}.map-top{position:absolute;z-index:500;top:16px;left:16px;right:16px;display:flex;justify-content:space-between;gap:10px;pointer-events:none}.map-chip{pointer-events:auto;background:rgba(255,255,255,.95);border:1px solid #e1e8e2;border-radius:12px;padding:10px 13px;box-shadow:0 6px 20px #18332212;font-size:.75rem;font-weight:800}.map-chip small{display:block;color:var(--muted);font-weight:600;margin-top:2px}.map-actions{display:flex;gap:7px;pointer-events:auto}.map-actions button{border:1px solid #e1e8e2;background:#fff;border-radius:11px;padding:9px 11px;font-size:.74rem;font-weight:800}.map-area{position:absolute;inset:0;min-height:650px}.map-legend{position:absolute;z-index:500;bottom:17px;left:17px;background:rgba(255,255,255,.96);border:1px solid #e1e8e2;border-radius:13px;padding:11px 13px;box-shadow:0 6px 20px #18332212;font-size:.7rem;color:#5f6d64}.legend-item{display:flex;align-items:center;gap:7px;margin:3px 0}.legend-dot{width:9px;height:9px;border-radius:50%;background:#238a5a}.legend-dot.orange{background:#f3a13b}.legend-dot.blue{background:#3477b9}.section{padding:70px 0}.section h2{font-size:clamp(1.8rem,3.2vw,2.8rem);font-weight:800;letter-spacing:-.055em}.section-copy{color:var(--muted);line-height:1.8;max-width:640px}.feature-card{height:100%;padding:21px;background:#fff;border:1px solid var(--line);border-radius:17px}.feature-icon{width:43px;height:43px;border-radius:13px;background:var(--green2);color:var(--green);display:grid;place-items:center;font-size:1.2rem;margin-bottom:15px}.feature-card h3{font-size:1rem;font-weight:800}.feature-card p{font-size:.83rem;color:var(--muted);line-height:1.7;margin:8px 0 0}.how-step{display:flex;gap:14px;padding:16px 0;border-bottom:1px solid var(--line)}.step-no{width:32px;height:32px;border-radius:10px;background:var(--green2);color:var(--green);font-weight:800;display:grid;place-items:center;flex:none}.how-step strong{font-size:.9rem}.how-step p{font-size:.78rem;color:var(--muted);margin:4px 0 0;line-height:1.6}.footer{padding:25px 0;border-top:1px solid var(--line);color:var(--muted);font-size:.75rem}.toast-box{position:fixed;z-index:2000;bottom:20px;left:50%;transform:translateX(-50%);background:#17231e;color:#fff;border-radius:12px;padding:12px 17px;font-size:.82rem;box-shadow:0 10px 30px #0003;display:none;max-width:calc(100% - 30px)}.leaflet-container{font-family:'DM Sans',sans-serif}.leaflet-popup-content-wrapper{border-radius:12px}.leaflet-popup-content{font-size:12px;line-height:1.6}
@media(max-width:900px){.workspace{grid-template-columns:320px minmax(0,1fr)}}
@media(max-width:720px){.navbar{height:65px}.hero{padding:42px 0 22px}.hero p{font-size:.92rem}.app-head{padding:15px;align-items:flex-start}.workspace{grid-template-columns:1fr}.panel{border-right:0;border-bottom:1px solid var(--line)}.map-panel{min-height:440px}.map-area{min-height:440px}.map-top{top:10px;left:10px;right:10px}.map-chip{padding:8px 10px}.map-actions button{padding:8px}.app-card{border-radius:17px}.section{padding:48px 0}.stats{margin:13px 0}.map-legend{bottom:10px;left:10px}}
</style>
</head>
<body>
<nav class="navbar sticky-top">
 <div class="container d-flex align-items-center justify-content-between">
  <a class="brand" href="#"><span class="brand-icon">↗</span><span>BAJAJI<span style="color:var(--green)">CONNECT</span></span></a>
  <div class="d-none d-md-flex align-items-center gap-4"><a class="nav-link" href="#jinsi">Jinsi inavyofanya kazi</a><a class="nav-link" href="#faida">Faida</a><a class="nav-link" href="#app">Jaribu mfumo</a></div>
  <a href="#app" class="btn-primaryx btn-sm">Fungua mfumo</a>
 </div>
</nav>
<header class="hero">
 <div class="container">
  <div class="eyebrow"><span class="live-dot"></span> Dodoma • Safari zilizounganishwa kwa akili</div>
  <h1>Usizunguke kutafuta abiria. <span>Waone kabla hujaondoka.</span></h1>
  <p>BajajiConnect inaunganisha madereva na abiria kwa kuzingatia walipo na wanakoelekea. Punguza muda wa kusubiri stendi, pata safari zinazolingana na route yako, na msaidie abiria kupata usafiri kwa urahisi.</p>
  <div class="hero-pills"><span class="pill">⌖ GPS location</span><span class="pill">↗ Route matching</span><span class="pill">◉ Booking requests</span><span class="pill">Dodoma kwanza</span></div>
 </div>
</header>
<main>
<section class="app-shell" id="app">
 <div class="container">
  <div class="app-card">
   <div class="app-head">
    <div><div class="app-title">Safari karibu nawe</div><div class="app-sub">Chagua aina ya akaunti na jaribu dashboard ya BajajiConnect.</div></div>
    <span class="demo-badge">Prototype • Demo data</span>
   </div>
   <div class="workspace">
    <aside class="panel">
     <div class="role-switch" role="tablist" aria-label="Aina ya mtumiaji">
      <button class="role-btn active" id="driverTab" type="button">🛺 Dereva</button>
      <button class="role-btn" id="passengerTab" type="button">👤 Abiria</button>
     </div>
     <div id="driverPanel">
      <div class="online-row"><div><div class="online-label">Niko tayari kupokea safari</div><div class="online-sub" id="onlineText">Uko Offline</div></div><input class="switch" id="onlineSwitch" type="checkbox" aria-label="Washa au zima hali ya online"></div>
      <label class="field-label" for="driverDestination">Unaelekea wapi?</label>
      <select class="field" id="driverDestination"><option value="">Chagua destination yako</option><option>UDOM</option><option>Area C</option><option>Area D</option><option>Nkuhungu</option><option>Majengo</option><option>Stendi Kuu</option><option>Makole</option><option>Kikuyu</option><option>Mlimwa</option><option>Medeli</option><option>Other</option></select>
      <div class="helper">Weka unakoelekea ili mfumo ulinganishe maombi ya abiria yaliyo njiani au karibu na route yako.</div>
      <button class="btn-soft w-100 mt-3" id="locateDriver">⌖ Tumia location yangu</button>
      <div class="stats"><div class="stat"><strong id="matchingCount">2</strong><span>Maombi yanayoweza kulingana</span></div><div class="stat"><strong id="nearbyCount">5</strong><span>Abiria karibu (demo)</span></div></div>
      <div class="d-flex align-items-center justify-content-between"><strong style="font-size:.85rem">Maombi ya safari</strong><span class="helper mt-0">Yamepangwa kwa ukaribu</span></div>
      <div class="request-list" id="driverRequests">
       <article class="request"><div class="request-top"><span class="request-name">Abiria A</span><span class="request-distance">0.8 km</span></div><div class="request-route">Area C <b>→</b> UDOM</div><div class="request-meta"><span>◷ Dakika 4</span><span>● Abiria 1</span></div><div class="request-actions"><button class="btn-primaryx" data-request="A">Kubali ombi</button><button class="btn-outlinex" data-detail="A">Maelezo</button></div></article>
       <article class="request"><div class="request-top"><span class="request-name">Abiria B</span><span class="request-distance">1.6 km</span></div><div class="request-route">Area D <b>→</b> UDOM</div><div class="request-meta"><span>◷ Dakika 7</span><span>● Abiria 2</span></div><div class="request-actions"><button class="btn-primaryx" data-request="B">Kubali ombi</button><button class="btn-outlinex" data-detail="B">Maelezo</button></div></article>
       <article class="request"><div class="request-top"><span class="request-name">Abiria C</span><span class="request-distance">2.1 km</span></div><div class="request-route">Area C <b>→</b> Nkuhungu</div><div class="request-meta"><span>◷ Dakika 9</span><span>● Abiria 1</span></div><div class="request-actions"><button class="btn-primaryx" data-request="C">Kubali ombi</button><button class="btn-outlinex" data-detail="C">Maelezo</button></div></article>
      </div>
     </div>
     <div id="passengerPanel" hidden>
      <div class="online-row"><div><div class="online-label">Tafuta bajaji iliyo karibu</div><div class="online-sub">Dodoma, Tanzania</div></div><span style="font-size:1.25rem">🛺</span></div>
      <label class="field-label" for="pickup">Unapopandia</label><input class="field" id="pickup" placeholder="Mfano: Area C">
      <label class="field-label" for="destination">Unaenda wapi?</label>
      <select class="field" id="destination"><option value="">Chagua destination</option><option>UDOM</option><option>Area C</option><option>Area D</option><option>Nkuhungu</option><option>Majengo</option><option>Stendi Kuu</option><option>Makole</option><option>Kikuyu</option><option>Mlimwa</option><option>Medeli</option></select>
      <label class="field-label" for="passengerCount">Idadi ya abiria</label><select class="field" id="passengerCount"><option>1</option><option>2</option><option>3</option><option>4</option></select>
      <button class="btn-soft w-100 mt-3" id="locatePassenger">⌖ Tambua nilipo kwa GPS</button>
      <button class="btn-primaryx w-100 mt-3" id="sendRequest">Tuma ombi la bajaji →</button>
      <p class="helper">Hii ni demo ya muonekano. Maombi hayajatumwa kwa dereva halisi bado.</p>
      <div class="mt-4 p-3 rounded-4" style="background:#f6f9f6;border:1px solid #e8eee9"><strong style="font-size:.84rem">Madereva karibu nawe</strong><div class="d-flex align-items-center justify-content-between mt-2"><span class="helper mt-0">Madereva walio online (demo)</span><b style="color:var(--green)">3</b></div></div>
     </div>
     <div class="helper mt-3">🔒 Eneo lako halitaonyeshwa hadharani. Location sahihi itashirikishwa kwa hatua zinazohitajika tu.</div>
    </aside>
    <div class="map-panel">
     <div class="map-top"><div class="map-chip">📍 Ramani ya Dodoma<small id="mapStatus">Inaonyesha maeneo ya mfano</small></div><div class="map-actions"><button id="mapLocate">⌖ Location</button><button id="zoomReset">↺ Reset</button></div></div>
     <div id="map" class="map-area" aria-label="Ramani ya Dodoma"></div>
     <div class="map-legend"><div class="legend-item"><span class="legend-dot"></span> Dereva wa bajaji</div><div class="legend-item"><span class="legend-dot orange"></span> Abiria anayetafuta safari</div><div class="legend-item"><span class="legend-dot blue"></span> Eneo lako</div></div>
    </div>
   </div>
  </div>
 </div>
</section>
<section class="section" id="faida"><div class="container">
 <div class="row align-items-end mb-4"><div class="col-lg-7"><div class="eyebrow">Kwa nini BajajiConnect?</div><h2 class="mt-2">Muda ni pesa. Tumia route yako vizuri.</h2></div><div class="col-lg-5"><p class="section-copy mb-0">Badala ya dereva kusubiri bila kujua kama kuna abiria, mfumo unaonyesha mahitaji ya safari kulingana na eneo na mwelekeo.</p></div></div>
 <div class="row g-3">
  <div class="col-md-6 col-lg-3"><div class="feature-card"><div class="feature-icon">⌖</div><h3>Location ya karibu</h3><p>Abiria na madereva wanaweza kushirikisha location yao kwa ruhusa ya mtumiaji.</p></div></div>
  <div class="col-md-6 col-lg-3"><div class="feature-card"><div class="feature-icon">↗</div><h3>Route matching</h3><p>Linganisheni pickup, destination na njia inayoweza kutumiwa na dereva.</p></div></div>
  <div class="col-md-6 col-lg-3"><div class="feature-card"><div class="feature-icon">◷</div><h3>Okoa muda</h3><p>Dereva anaweza kuona maombi kabla ya kuamua kwenda stendi au kuanza safari.</p></div></div>
  <div class="col-md-6 col-lg-3"><div class="feature-card"><div class="feature-icon">✓</div><h3>Booking request</h3><p>Abiria anatuma ombi, dereva anakubali, kisha taarifa za safari zinathibitishwa.</p></div></div>
 </div>
</div></section>
<section class="section pt-0" id="jinsi"><div class="container"><div class="row g-5"><div class="col-lg-5"><div class="eyebrow">Hatua kwa hatua</div><h2 class="mt-2">Safari inaanza kabla ya kupanda bajaji.</h2><p class="section-copy">BajajiConnect inarahisisha mawasiliano kati ya dereva na abiria kwa kutumia taarifa za safari.</p></div><div class="col-lg-7"><div class="how-step"><span class="step-no">1</span><div><strong>Dereva anaweka online na destination</strong><p>Anaruhusu GPS na kuchagua anakokwenda.</p></div></div><div class="how-step"><span class="step-no">2</span><div><strong>Abiria anaweka pickup na destination</strong><p>Anatuma ombi la safari kwa taarifa sahihi.</p></div></div><div class="how-step"><span class="step-no">3</span><div><strong>System inatafuta route inayofanana</strong><p>Inapima umbali, mwelekeo na uwezekano wa kupita karibu na pickup.</p></div></div><div class="how-step"><span class="step-no">4</span><div><strong>Dereva anakubali booking</strong><p>Abiria anapata uthibitisho na mawasiliano ya safari.</p></div></div></div></div></div></section>
</main>
<footer class="footer"><div class="container d-flex flex-wrap justify-content-between gap-2"><span><b>BAJAJICONNECT</b> · Dodoma, Tanzania</span><span>Prototype ya majaribio — si huduma ya booking halisi bado.</span></div></footer>
<div class="toast-box" id="toast" role="status" aria-live="polite"></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function(){
 const $=id=>document.getElementById(id);
 const toast=(msg)=>{const t=$('toast');t.textContent=msg;t.style.display='block';clearTimeout(window.toastTimer);window.toastTimer=setTimeout(()=>t.style.display='none',3200)};
 const center=[-6.1630,35.7516];
 const map=L.map('map',{zoomControl:true}).setView(center,13);
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap contributors'}).addTo(map);
 const drivers=[[-6.157,35.744],[-6.171,35.761],[-6.146,35.768]];
 const passengers=[[-6.164,35.739],[-6.151,35.755],[-6.178,35.747]];
 const driverIcon=L.divIcon({className:'',html:'<div style="width:32px;height:32px;border:3px solid #fff;border-radius:50%;background:#238a5a;box-shadow:0 3px 12px #0003;display:grid;place-items:center;color:#fff;font-size:15px">🛺</div>',iconSize:[32,32],iconAnchor:[16,16]});
 const passengerIcon=L.divIcon({className:'',html:'<div style="width:28px;height:28px;border:3px solid #fff;border-radius:50%;background:#f3a13b;box-shadow:0 3px 12px #0003"></div>',iconSize:[28,28],iconAnchor:[14,14]});
 drivers.forEach((p,i)=>L.marker(p,{icon:driverIcon}).addTo(map).bindPopup('<b>Dereva wa bajaji '+(i+1)+'</b><br>Online · Mfano wa eneo'));
 passengers.forEach((p,i)=>L.marker(p,{icon:passengerIcon}).addTo(map).bindPopup('<b>Ombi la abiria '+(i+1)+'</b><br>Pickup point · Demo data'));
 let userMarker=null,userCircle=null;
 function showUser(pos){const p=[pos.coords.latitude,pos.coords.longitude];if(userMarker)map.removeLayer(userMarker);if(userCircle)map.removeLayer(userCircle);const blue=L.divIcon({className:'',html:'<div style="width:17px;height:17px;border:4px solid #fff;border-radius:50%;background:#3477b9;box-shadow:0 0 0 7px #3477b933"></div>',iconSize:[17,17],iconAnchor:[8,8]});userMarker=L.marker(p,{icon:blue}).addTo(map).bindPopup('Location yako');userCircle=L.circle(p,{radius:100,color:'#3477b9',weight:1,fillOpacity:.06}).addTo(map);map.setView(p,15);$('mapStatus').textContent='Location yako imepatikana';toast('Location imepatikana kwenye ramani.');}
 function locate(){if(!navigator.geolocation){toast('Browser yako haitumii GPS.');return} $('mapStatus').textContent='Inatafuta location...';navigator.geolocation.getCurrentPosition(showUser,err=>{ $('mapStatus').textContent='Location haikupatikana';toast(err.code===1?'Ruhusu location kwenye browser yako.':'Imeshindikana kupata location. Jaribu tena.');},{enableHighAccuracy:true,timeout:12000,maximumAge:30000});}
 $('locateDriver').addEventListener('click',locate);$('locatePassenger').addEventListener('click',locate);$('mapLocate').addEventListener('click',locate);$('zoomReset').addEventListener('click',()=>map.setView(center,13));
 $('onlineSwitch').addEventListener('change',e=>{$('onlineText').textContent=e.target.checked?'Uko Online — tayari kupokea maombi':'Uko Offline';toast(e.target.checked?'Demo: umeingia Online.':'Umezima hali ya Online.');});
 function setRole(role){const d=role==='driver';$('driverTab').classList.toggle('active',d);$('passengerTab').classList.toggle('active',!d);$('driverPanel').hidden=!d;$('passengerPanel').hidden=d;setTimeout(()=>map.invalidateSize(),100);}
 $('driverTab').addEventListener('click',()=>setRole('driver'));$('passengerTab').addEventListener('click',()=>setRole('passenger'));
 $('driverDestination').addEventListener('change',e=>{if(e.target.value){$('mapStatus').textContent='Route ya dereva: '+e.target.value;toast('Destination imewekwa: '+e.target.value);}});
 document.querySelectorAll('[data-request]').forEach(b=>b.addEventListener('click',()=>toast('Demo tu: booking ya Abiria '+b.dataset.request+' haijatumwa. Backend itaunganishwa hatua inayofuata.')));
 document.querySelectorAll('[data-detail]').forEach(b=>b.addEventListener('click',()=>toast('Ombi '+b.dataset.detail+': taarifa za mfano.')));
 $('sendRequest').addEventListener('click',()=>{const p=$('pickup').value.trim(),d=$('destination').value;if(!p||!d){toast('Jaza pickup location na destination kwanza.');return}toast('Demo: ombi la safari '+p+' → '+d+' limeandaliwa. Halijatumwa kwa dereva.');});
 window.addEventListener('resize',()=>map.invalidateSize());
 setTimeout(()=>map.invalidateSize(),300);
})();
</script>
</body>
</html>