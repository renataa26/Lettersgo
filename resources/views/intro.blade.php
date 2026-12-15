@php $en=app()->getLocale()==='en'; @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Welcome To Lettersgo</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,500;1,600;1,700&display=swap" rel="stylesheet">
<style>
/* Halaman pembuka berlapis (animasi GSAP + Motion + Lenis) dan transisi menuju homepage. */
*{box-sizing:border-box;margin:0;padding:0}
:root{--ui:'Hanken Grotesk',system-ui,sans-serif}
html{scrollbar-width:none}
html::-webkit-scrollbar{display:none}
html.lenis,html.lenis body{height:auto}
.lenis.lenis-smooth{scroll-behavior:auto!important}
body{min-height:100vh;min-height:100dvh;font-family:var(--ui);-webkit-font-smoothing:antialiased;
 background:radial-gradient(ellipse at 28% 18%,#2d2017 0,#17110b 48%,#100c08 100%)}
.stage{position:fixed;inset:0;display:block;overflow:hidden;background:#fcf0d9;transition:transform .72s cubic-bezier(.76,0,.2,1),opacity .72s ease;will-change:transform,opacity;z-index:2}
.stage.leaving{transform:translateY(-100%);opacity:.25;pointer-events:none}
.scroll-space{height:300vh;pointer-events:none}
/* Kanvas 16:9: menutup layar penuh (cover), selalu terpusat. */
.canvas{position:absolute;left:50%;top:50%;width:max(100vw,calc(100vh*1672/941));width:max(100vw,calc(100dvh*1672/941));aspect-ratio:1672/941;transform:translate(-50%,-50%);container-type:inline-size}
.zoom,.pl{position:absolute;inset:0;transform-origin:50% 48%}
.bgimg{position:absolute;inset:0;width:100%;height:100%;display:block;transform:scale(1.06);user-select:none;-webkit-user-drag:none}
.ly{position:absolute;display:block;line-height:0;user-select:none}
.ly img,.fl{display:block;width:100%}
.ly img{height:auto;-webkit-user-drag:none}
.fl{position:relative}
.shine{position:absolute;inset:0;display:block;pointer-events:none;-webkit-mask-size:100% 100%;mask-size:100% 100%;-webkit-mask-repeat:no-repeat;mask-repeat:no-repeat;
 background:linear-gradient(105deg,transparent 38%,rgba(255,250,230,.95) 50%,transparent 62%);background-size:260% 100%;background-position:160% 0;mix-blend-mode:soft-light;opacity:.9}
.dust{position:absolute;inset:0;pointer-events:none}
.dust i{position:absolute;border-radius:50%;background:radial-gradient(circle,rgba(236,186,92,.95),rgba(236,186,92,0) 70%);opacity:0}
/* Sebelum animasi masuk dimulai, lapisan disembunyikan; bila skrip gagal, kelas .done menampilkannya. */
html.anim:not(.done) .ly,html.anim:not(.done) .go{opacity:0}
/* Tombol Start (HTML, bisa dianimasikan) tepat di posisi tombol pada gambar. */
.go{position:absolute;left:43.15%;top:77.15%;width:13.7%;height:6.7%}
.start{position:relative;display:flex;align-items:center;justify-content:center;gap:.5em;width:100%;height:100%;border:1px solid rgba(255,226,160,.55);border-radius:99px;cursor:pointer;color:#fff7e3;
 font:500 clamp(14px,1.62cqw,30px)/1 var(--ui);letter-spacing:.01em;background:linear-gradient(180deg,#85592f 0%,#6a4423 55%,#5d3a1c 100%);
 box-shadow:0 .5cqw 1.3cqw rgba(104,66,28,.38),0 0 0 .25cqw rgba(246,214,140,.28),inset 0 1px 0 rgba(255,238,200,.4);-webkit-tap-highlight-color:transparent}
.start .lbl,.start .arr{position:relative;z-index:1}
.start .arr{width:1.15em;height:1.15em;flex:none}
.start .ring{position:absolute;inset:-1px;border-radius:inherit;border:1.5px solid rgba(214,160,70,.8);pointer-events:none;opacity:0}
.start:focus-visible{outline:2px solid #8a5a2b;outline-offset:4px}
.start:disabled{cursor:default}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
/* Layar potret (ponsel): perbesar kanvas agar logo & tulisan tetap utuh, sisanya diisi warna krem. */
@media(max-aspect-ratio:1/1){.canvas{width:170vw}.bgimg{-webkit-mask-image:linear-gradient(to bottom,transparent 0,#000 14%,#000 86%,transparent 100%);mask-image:linear-gradient(to bottom,transparent 0,#000 14%,#000 86%,transparent 100%)}.go{width:16%;height:9%}.start{font-size:clamp(13px,2.3cqw,20px)}}
@media(prefers-reduced-motion:reduce){.stage{transition:opacity .15s ease}.stage.leaving{transform:none;opacity:0}.scroll-space{display:none}}
</style>
</head>
<body>
<main class="stage">
 <div class="canvas" id="canvas">
  <div class="zoom" id="zoom">
   <div class="pl" data-d="bg"><img class="bgimg" id="bgimg" src="{{ asset('img/opening/bg.jpg') }}" alt="" width="1672" height="941" decoding="async" fetchpriority="high" draggable="false"></div>
   <div class="pl" data-d="far"><span class="ly sp" id="ly-sp_a" style="left:16.029%;top:26.567%;width:6.758%"><img src="{{ asset('img/opening/sp_a.png') }}" alt="" draggable="false"></span><span class="ly sp" id="ly-sp_c" style="left:82.715%;top:19.554%;width:3.888%"><img src="{{ asset('img/opening/sp_c.png') }}" alt="" draggable="false"></span><span class="ly sp" id="ly-sp_d" style="left:80.084%;top:28.799%;width:2.333%"><img src="{{ asset('img/opening/sp_d.png') }}" alt="" draggable="false"></span><span class="ly sp" id="ly-sp_f" style="left:68.421%;top:53.454%;width:3.469%"><img src="{{ asset('img/opening/sp_f.png') }}" alt="" draggable="false"></span><span class="ly sp" id="ly-sp_g" style="left:9.928%;top:61.955%;width:3.469%"><img src="{{ asset('img/opening/sp_g.png') }}" alt="" draggable="false"></span><div class="dust" id="dust"></div></div>
   <div class="pl" data-d="front"><span class="ly" id="ly-logo" style="left:40.251%;top:16.047%;width:18.780%"><span class="fl"><img src="{{ asset('img/opening/logo.png') }}" alt="" draggable="false"><i class="shine" style="-webkit-mask-image:url({{ asset('img/opening/logo.png') }});mask-image:url({{ asset('img/opening/logo.png') }})"></i></span></span><span class="ly sp" id="ly-sp_e" style="left:41.148%;top:39.745%;width:3.110%"><img src="{{ asset('img/opening/sp_e.png') }}" alt="" draggable="false"></span><span class="ly " id="ly-line_l" style="left:29.306%;top:50.053%;width:10.526%"><img src="{{ asset('img/opening/line_l.png') }}" alt="" draggable="false"></span><span class="ly " id="ly-line_r" style="left:60.167%;top:50.053%;width:10.347%"><img src="{{ asset('img/opening/line_r.png') }}" alt="" draggable="false"></span><span class="ly " id="ly-welcome" style="left:41.866%;top:48.140%;width:16.507%"><img src="{{ asset('img/opening/welcome.png') }}" alt="" draggable="false"></span><span class="ly " id="ly-word" style="left:31.818%;top:51.860%;width:36.304%"><img src="{{ asset('img/opening/word.png') }}" alt="" draggable="false"></span><span class="ly " id="ly-tag" style="left:34.450%;top:68.969%;width:31.220%"><img src="{{ asset('img/opening/tag.png') }}" alt="" draggable="false"></span></div>
   <h1 class="sr">Welcome To Lettersgo</h1><p class="sr">Let&rsquo;s Explore Together</p>
   <form class="go" id="startForm" method="POST" action="{{ route('intro.mulai') }}">@csrf
    <button type="submit" class="start" id="startBtn" autofocus aria-label="Start"><i class="ring" aria-hidden="true"></i><span class="lbl">Start</span><svg class="arr" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15M13 6l6 6-6 6"/></svg></button>
   </form>
  </div>
 </div>
</main>
<div class="scroll-space" aria-hidden="true"></div>
<script src="{{ asset('js/vendor/gsap.min.js') }}"></script>
<script src="{{ asset('js/vendor/lenis.min.js') }}"></script>
<script src="{{ asset('js/vendor/motion.js') }}"></script>
<script>
(function(){
 var doc=document.documentElement,form=document.getElementById('startForm'),stage=document.querySelector('.stage'),
     btn=document.getElementById('startBtn'),canvas=document.getElementById('canvas'),sent=false,
     reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches,lenis=null;
 if(!form||!stage)return;

 /* ---- Transisi ke homepage (tidak diubah): panel naik lalu form dikirim ---- */
 form.addEventListener('submit',function(event){
  if(sent)return;
  if(reduce)return;
  event.preventDefault();sent=true;if(btn)btn.disabled=true;
  if(lenis)lenis.stop();
  stage.classList.add('leaving');
  window.setTimeout(function(){HTMLFormElement.prototype.submit.call(form)},720);
 });
 if(reduce||!window.gsap){doc.classList.add('done');return}
 try{history.scrollRestoration='manual'}catch(e){}
 window.scrollTo(0,0);

 var $=function(s,c){return (c||document).querySelector(s)},$$=function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};
 var M=window.Motion||{},motionOK=typeof M.animate==='function';
 doc.classList.add('anim');
 var safety=setTimeout(function(){doc.classList.add('done')},6500);

 function start(){
  try{
   /* ---------- GSAP: animasi masuk berurutan ---------- */
   var tl=gsap.timeline({defaults:{ease:'power3.out'},onComplete:function(){doc.classList.add('done');clearTimeout(safety);idle()}});
   tl.fromTo('#bgimg',{opacity:0,scale:1.26},{opacity:1,scale:1.06,duration:2.4,ease:'power3.out'},0)
     .fromTo('#ly-logo',{opacity:0,y:46,scale:.84,rotate:-3},{opacity:1,y:0,scale:1,rotate:0,duration:1.5,ease:'expo.out'},.35)
     .fromTo($$('.sp'),{opacity:0,scale:0,rotate:-120},{opacity:1,scale:1,rotate:0,duration:1,ease:'back.out(2.4)',stagger:{each:.12,from:'random'}},.7)
     .fromTo('#ly-welcome',{opacity:0,y:18},{opacity:1,y:0,duration:.9},1.15)
     .fromTo('#ly-line_l',{opacity:0,scaleX:0,transformOrigin:'100% 50%'},{opacity:1,scaleX:1,duration:1,ease:'power3.inOut'},1.1)
     .fromTo('#ly-line_r',{opacity:0,scaleX:0,transformOrigin:'0% 50%'},{opacity:1,scaleX:1,duration:1,ease:'power3.inOut'},1.1)
     .fromTo('#ly-word',{opacity:0,y:26,clipPath:'inset(0 100% 0 0)'},{opacity:1,y:0,clipPath:'inset(0 0% 0 0)',duration:1.35,ease:'power4.inOut'},1.3)
     .fromTo('#ly-tag',{opacity:0,y:12,scaleX:.9,clipPath:'inset(0 50% 0 50%)'},{opacity:1,y:0,scaleX:1,clipPath:'inset(0 0% 0 0%)',duration:1.1,ease:'power3.inOut'},2.1)
     .fromTo('.go',{opacity:0,y:30},{opacity:1,y:0,duration:.9,ease:'power3.out'},2.55);
   if(motionOK&&btn){
    M.animate(btn,{scale:[.7,1]},{type:'spring',stiffness:240,damping:13,delay:2.55});
   }
   /* kilau cahaya melintas di logo, berulang */
   gsap.fromTo('.shine',{backgroundPosition:'160% 0'},{backgroundPosition:'-60% 0',duration:1.9,ease:'power2.inOut',repeat:-1,repeatDelay:4.2,delay:2.2});
  }catch(e){doc.classList.add('done')}
 }

 /* ---------- Gerak tak berhenti: melayang, berkelip (Motion), debu emas ---------- */
 function idle(){
  gsap.to('#ly-logo .fl',{y:-7,rotate:.6,duration:3.6,ease:'sine.inOut',yoyo:true,repeat:-1});
  gsap.to('#ly-word',{y:-2.5,duration:4.4,ease:'sine.inOut',yoyo:true,repeat:-1,delay:.4});
  gsap.to('#bgimg',{scale:1.085,duration:14,ease:'sine.inOut',yoyo:true,repeat:-1});
  if(motionOK){
   $$('.sp img').forEach(function(el,i){
    M.animate(el,{scale:[.72,1.18,.72],opacity:[.55,1,.55],rotate:[-10,10,-10]},{duration:2.2+(i%4)*.55,repeat:Infinity,ease:'easeInOut',delay:i*.27});
   });
   if(btn){
    M.animate($('.ring',btn),{scale:[1,1.34],opacity:[.75,0]},{duration:2.1,repeat:Infinity,ease:'easeOut'});
    M.animate($('.arr',btn),{x:[0,5,0]},{duration:1.5,repeat:Infinity,ease:'easeInOut'});
   }
  }
  dust();
 }
 function dust(){
  var box=$('#dust');if(!box)return;
  for(var i=0;i<26;i++){
   var d=document.createElement('i'),s=.35+Math.random()*.7;
   d.style.cssText='left:'+(Math.random()*100)+'%;top:'+(40+Math.random()*58)+'%;width:'+s+'cqw;height:'+s+'cqw';
   box.appendChild(d);
   (function(el){
    function loop(){
     gsap.fromTo(el,{opacity:0,y:0,x:0,left:(Math.random()*100)+'%',top:(48+Math.random()*50)+'%'},
      {opacity:.5+Math.random()*.5,y:'-='+(60+Math.random()*120),x:(Math.random()-.5)*50,duration:3+Math.random()*3,ease:'sine.inOut',yoyo:true,repeat:1,repeatRefresh:false,onComplete:loop});
    }
    gsap.delayedCall(Math.random()*4,loop);
   })(d);
  }
 }

 /* ---------- Motion: respons tombol Start (hover / tekan) ---------- */
 if(motionOK&&btn){
  var spring={type:'spring',stiffness:420,damping:17};
  btn.addEventListener('pointerenter',function(){if(!btn.disabled)M.animate(btn,{scale:1.07},spring)});
  btn.addEventListener('pointerleave',function(){M.animate(btn,{scale:1},spring)});
  btn.addEventListener('pointerdown',function(){M.animate(btn,{scale:.94},{type:'spring',stiffness:600,damping:20})});
  btn.addEventListener('pointerup',function(){M.animate(btn,{scale:1.07},spring)});
 }

 /* ---------- GSAP: paralaks mengikuti kursor (hanya perangkat dengan mouse) ---------- */
 if(window.matchMedia&&window.matchMedia('(hover:hover) and (pointer:fine)').matches){
  var groups={bg:18,far:34,front:-11},q={};
  $$('.pl').forEach(function(el){var k=el.getAttribute('data-d');q[k]={x:gsap.quickTo(el,'x',{duration:1.3,ease:'power3.out'}),y:gsap.quickTo(el,'y',{duration:1.3,ease:'power3.out'}),a:groups[k]}});
  window.addEventListener('pointermove',function(e){
   var u=canvas.offsetWidth/1672,nx=e.clientX/window.innerWidth*2-1,ny=e.clientY/window.innerHeight*2-1;
   for(var k in q){q[k].x(nx*q[k].a*u);q[k].y(ny*q[k].a*u*.7)}
  },{passive:true});
 }

 /* ---------- Lenis: gulir halus; menggulir ke bawah memperbesar tampilan lalu masuk ke homepage ---------- */
 if(window.Lenis){
  lenis=new Lenis({lerp:.075,smoothWheel:true});
  gsap.ticker.add(function(t){lenis.raf(t*1000)});gsap.ticker.lagSmoothing(0);
  var zoom=$('#zoom'),fired=false,fadedGo=false;
  lenis.on('scroll',function(e){
   var p=Math.min(1,Math.max(0,e.progress||0));
   gsap.set(zoom,{scale:1+p*.32});
   if(p>.01||fadedGo){fadedGo=true;gsap.set('.go',{autoAlpha:Math.max(0,1-p*1.6)})}
   if(p>.965&&!fired&&!sent){fired=true;if(form.requestSubmit)form.requestSubmit();else btn.click()}
  });
 }
 /* mulai setelah gambar siap (maks 2,5 dtk) agar tidak berkedip */
 var imgs=$$('.stage img'),ready=false,go_=function(){if(ready)return;ready=true;start()};
 Promise.all(imgs.map(function(i){return i.decode?i.decode().catch(function(){}):Promise.resolve()})).then(go_);
 setTimeout(go_,2500);
})();
</script>
</body>
</html>
