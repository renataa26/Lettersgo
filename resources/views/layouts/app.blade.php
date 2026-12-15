@php
 $au=auth()->user(); $th=$au?->setting('tampilan.theme','light')??'light';
 $isPlus=$au&&$au->hasPlus();
 $unread=$au?$au->activities()->whereNull('read_at')->count():0;
 $hasSaved=$au?$au->saves()->exists():false;
 $discount=(int)config('lettersgo.promo_discount',0);
 $pick=fn($k,$ok,$def)=>in_array($v=$au?->setting('tampilan.'.$k,$def)??$def,$ok,true)?$v:$def;
 $dText=$pick('text',['sm','md','lg'],'md'); $dWidth=$pick('width',['narrow','medium','wide'],'wide'); $dCard=$pick('card',['small','large'],'small');
 $dMotion=($au?->setting('tampilan.motion',true)??true)?'on':'off';
 $lastAct=$au?(int)$au->activities()->max('id'):0;
@endphp
<!doctype html><html lang="{{ app()->getLocale() }}" data-text="{{ $dText }}" data-width="{{ $dWidth }}" data-card="{{ $dCard }}" data-motion="{{ $dMotion }}"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','lettersgo')</title>
<script>(function(){var t='{{ $th }}',d=t==='dark'||(t==='system'&&matchMedia('(prefers-color-scheme: dark)').matches),e=document.documentElement;e.dataset.theme=d?'dark':'light';e.dataset.bsTheme=d?'dark':'light'})()</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=Lora:wght@400;500&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="{{ asset('css/lettersgo.css') }}?v={{ @filemtime(public_path('css/lettersgo.css')) }}" rel="stylesheet"></head>
<body class="lg @yield('bodyclass')" data-text="{{ $dText }}" data-width="{{ $dWidth }}" data-card="{{ $dCard }}" data-motion="{{ $dMotion }}">
<header class="lg-top"><div class="lg-wrap lg-topin">
 <div class="lg-brand">
 @auth
 <a class="lg-settings-top" href="{{ route('pengaturan') }}" aria-label="{{ __('Pengaturan') }}" title="{{ __('Pengaturan') }}">@include('partials.icon',['ic'=>'gear','sz'=>22])</a>
 <button type="button" class="lg-burger" id="lgBurger" aria-controls="lgSide" aria-label="{{ __('Menu') }}" aria-expanded="false">@include('partials.icon',['ic'=>'menu','sz'=>26,'sw'=>1.9])<i class="lg-dot red" data-unread-dot @if(!$unread) hidden @endif></i></button>
 @endauth
 <a class="lg-logo" href="{{ route('home') }}"><img class="lg-mark lg-mark-l" src="{{ asset('img/logo-mark-light.png') }}" alt="" width="34" height="30" aria-hidden="true"><img class="lg-mark lg-mark-d" src="{{ asset('img/logo-mark-dark.png') }}" alt="" width="34" height="30" aria-hidden="true"><span>lettersgo</span></a>
 </div>
 <nav class="lg-nav" aria-label="{{ __('Navigasi utama') }}"><a href="{{ route('home') }}" class="{{ request()->routeIs('home')?'on':'' }}">{{ __('Beranda') }}</a><a href="{{ route('komunitas') }}" class="{{ request()->routeIs('komunitas*')?'on':'' }}">{{ __('Komunitas') }}</a></nav>
 @if(request()->routeIs('home','tulis','artikel.edit','komunitas'))<form action="{{ route('home') }}" class="lg-searchf lg-header-search" role="search">@include('partials.icon',['ic'=>'search','sz'=>20])<input name="q" value="{{ request()->routeIs('komunitas')?'':request('q') }}" placeholder="{{ request()->routeIs('home','komunitas')?__('Search lettersgo...'):__('Cari cerita, penulis, atau inspirasi...') }}" aria-label="{{ request()->routeIs('home','komunitas')?__('Search lettersgo...'):__('Cari cerita, penulis, atau inspirasi...') }}" autocomplete="off"></form>@endif
 <div class="lg-actions">
 @auth
  <a class="lg-paytop" href="{{ route('pengaturan',['menu'=>'pembayaran']) }}" aria-label="{{ __('Pembayaran') }}" title="{{ __('Pembayaran') }}">@include('partials.icon',['ic'=>'star','sz'=>18])<span>{{ __('Pembayaran') }}</span></a>
  <a class="lg-write" href="{{ route('tulis') }}">@include('partials.icon',['ic'=>'edit','sz'=>20])<span>{{ __('Write') }}</span></a>
  <a class="lg-iconbtn" href="{{ route('bacaan') }}" aria-label="{{ __('Saved') }}" title="{{ __('Saved') }}">@include('partials.icon',['ic'=>'bookmark','sz'=>26,'sw'=>1.8])@if($hasSaved)<i class="lg-dot"></i>@endif</a>
  <div class="dropdown"><button class="lg-avbtn" data-bs-toggle="dropdown" aria-label="{{ __('Account') }}" aria-expanded="false">@include('partials.avatar',['u'=>$au])</button>
  <ul class="dropdown-menu dropdown-menu-end lg-menu">
   <li class="lg-menuhead"><b>{{ $au->name }}</b><small>&#64;{{ $au->username }}</small></li>
   <li><a class="dropdown-item" href="{{ route('profil') }}">{{ __('Profil') }}</a></li>
   <li><a class="dropdown-item" href="{{ route('profil.edit') }}">{{ __('Ubah profil') }}</a></li>
  </ul></div>
 @else
  <a class="lg-lang" href="{{ request()->fullUrlWithQuery(['lang'=>app()->getLocale()==='en'?'id':'en']) }}">{{ app()->getLocale()==='en'?'ID':'EN' }}</a>
  <a class="lg-k" href="{{ route('login') }}">{{ __('Log in') }}</a><a class="lg-k" href="{{ route('register') }}">{{ __('Sign up') }}</a>
 @endauth
 </div>
</div></header>
@auth
<aside class="lg-side" id="lgSide" aria-label="{{ __('Menu') }}" aria-hidden="true">
 <nav class="lg-side-nav">
  <a class="lg-si {{ request()->routeIs('home')?'on':'' }}" href="{{ route('home') }}">@include('partials.icon',['ic'=>'home','sz'=>22])<span>{{ __('Beranda') }}</span></a>
  <a class="lg-si {{ request()->routeIs('bacaan')?'on':'' }}" href="{{ route('bacaan') }}">@include('partials.icon',['ic'=>'book','sz'=>22])<span>{{ __('Bacaan') }}</span></a>
  <a class="lg-si {{ request()->routeIs('aktivitas')?'on':'' }}" href="{{ route('aktivitas') }}">@include('partials.icon',['ic'=>'bell','sz'=>22])<span>{{ __('Aktivitas') }}</span><span class="badge rounded-pill text-bg-danger ms-auto" data-unread @if(!$unread) hidden @endif>{{ $unread }}</span></a>
  <a class="lg-si {{ request()->routeIs('komunitas*')?'on':'' }}" href="{{ route('komunitas') }}">@include('partials.icon',['ic'=>'users','sz'=>22])<span>{{ __('Komunitas') }}</span></a>
  <a class="lg-si {{ request()->routeIs('langganan')?'on':'' }}" href="{{ route('langganan') }}">@include('partials.icon',['ic'=>'star','sz'=>22])<span>{{ __('Langganan') }}</span></a>
  <a class="lg-si" href="{{ route('tulis') }}">@include('partials.icon',['ic'=>'edit','sz'=>22])<span>{{ __('Tulis') }}</span></a>
  <a class="lg-si {{ request()->routeIs('pengaturan')?'on':'' }}" href="{{ route('pengaturan') }}">@include('partials.icon',['ic'=>'gear','sz'=>22])<span>{{ __('Pengaturan') }}</span></a>
  <hr class="lg-side-hr">
  <form method="POST" action="{{ route('logout') }}">@csrf<button class="lg-si">@include('partials.icon',['ic'=>'logout','sz'=>22])<span>{{ __('Keluar') }}</span></button></form>
 </nav>
</aside>
<div class="lg-side-scrim" id="lgScrim" hidden></div>
@endauth
@if(!$isPlus && !$au)
<div class="lg-banner" id="lgb"><span class="tag">{{ __('Welcome offer') }}</span>
 <span class="txt">{{ __('Access to everything on lettersgo.') }}@if($discount>0) {{ __('Now :n% off.',['n'=>$discount]) }}@endif <a href="{{ $au?route('pengaturan','pembayaran'):route('register') }}">{{ __('Upgrade now') }}</a></span>
 <button type="button" class="lg-bx" aria-label="{{ __('Close') }}">@include('partials.icon',['ic'=>'x','sz'=>22])</button></div>
<script>(function(){var b=document.getElementById('lgb');try{if(localStorage.getItem('lg-banner')==='1'){b.remove();return}}catch(e){}b.querySelector('.lg-bx').onclick=function(){b.remove();try{localStorage.setItem('lg-banner','1')}catch(e){}}})()</script>
@endif
@hasSection('hero')<div class="lg-wrap lg-herowrap">@yield('hero')</div>@endif
<div class="lg-wrap lg-body @hasSection('panel')has-panel @endif"><main class="lg-main">
@if(session('ok') && !str_contains($__env->yieldContent('bodyclass'),'lg-auth-page'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif
@if($errors->any() && !str_contains($__env->yieldContent('bodyclass'),'lg-auth-page'))<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
@yield('main')</main>@hasSection('panel')<aside class="lg-panel">@yield('panel')</aside>@endif</div>
<footer class="lg-footer"><div class="lg-wrap lg-footer-in"><div class="lg-footer-brand"><a class="lg-logo sm" href="{{ route('home') }}">lettersgo</a><span>{{ __('Ruang untuk membaca. Ruang untuk bercerita.') }}</span></div><nav class="lg-footer-links" aria-label="{{ __('Informasi') }}"><a href="{{ route('tentang') }}">{{ __('Tentang') }}</a><a href="{{ route('pengaturan',['menu'=>'dukungan']) }}">{{ __('Bantuan') }}</a><a href="{{ route('pengaturan',['menu'=>'umpan-balik']) }}">{{ __('Kontak') }}</a></nav></div></footer>
@auth
<nav class="lg-bottomnav" aria-label="{{ __('Navigasi utama') }}">
 <a href="{{ route('home') }}" class="{{ request()->routeIs('home')?'on':'' }}">@include('partials.icon',['ic'=>'home','sz'=>21])<span>{{ __('Beranda') }}</span></a>
 <a href="{{ route('bacaan') }}" class="{{ request()->routeIs('bacaan')?'on':'' }}">@include('partials.icon',['ic'=>'book','sz'=>21])<span>{{ __('Bacaan') }}</span></a>
 <a class="write" href="{{ route('tulis') }}">@include('partials.icon',['ic'=>'edit','sz'=>22])<span>{{ __('Tulis') }}</span></a>
 <a href="{{ route('komunitas') }}" class="{{ request()->routeIs('komunitas*')?'on':'' }}">@include('partials.icon',['ic'=>'users','sz'=>21])<span>{{ __('Komunitas') }}</span></a>
 <a href="{{ route('aktivitas') }}" class="{{ request()->routeIs('aktivitas')?'on':'' }}">@include('partials.icon',['ic'=>'bell','sz'=>21])<span>{{ __('Aktivitas') }}@if($unread)<i class="lg-bottomdot"></i>@endif</span></a>
</nav>
@endauth
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* Menu samping (garis tiga), model Medium */
(function(){var b=document.getElementById('lgBurger'),sd=document.getElementById('lgSide'),sc=document.getElementById('lgScrim'),h=document.querySelector('.lg-top');if(!b||!sd)return;
 function top(){document.documentElement.style.setProperty('--side-top',(h?h.getBoundingClientRect().bottom:0)+'px')}
 function set(o){top();document.body.classList.toggle('lg-side-open',o);b.setAttribute('aria-expanded',o);sd.setAttribute('aria-hidden',!o);sc.hidden=!o}
 b.addEventListener('click',function(){set(!document.body.classList.contains('lg-side-open'))});
 sc.addEventListener('click',function(){set(false)});
 document.addEventListener('keydown',function(e){if(e.key==='Escape'&&document.body.classList.contains('lg-side-open')){set(false);b.focus()}});
 window.addEventListener('resize',top);window.addEventListener('scroll',top,{passive:true});
})();
</script>
<script>
/* Simpan artikel dan ikuti penulis tanpa memuat ulang halaman */
(function(){var T=document.querySelector('meta[name=csrf-token]').content;
 function post(u){return fetch(u,{method:'POST',headers:{'X-CSRF-TOKEN':T,'X-Requested-With':'XMLHttpRequest'},redirect:'manual'}).then(function(r){return r.type==='opaqueredirect'||r.ok})}
 document.addEventListener('click',function(e){
  var b=e.target.closest('[data-save],[data-follow]');if(!b||b.disabled)return;e.preventDefault();
  var url=b.dataset.save||b.dataset.follow,on=b.getAttribute('aria-pressed')==='true';b.disabled=true;
  post(url).then(function(ok){b.disabled=false;if(!ok)return;on=!on;
   if(b.dataset.follow){document.querySelectorAll('[data-follow="'+url+'"]').forEach(function(x){x.setAttribute('aria-pressed',on);x.classList.toggle('on',on);x.textContent=on?(x.dataset.followingLabel||'Following'):(x.dataset.followLabel||'Follow')})}
   else{document.querySelectorAll('[data-save="'+url+'"]').forEach(function(x){x.setAttribute('aria-pressed',on)});
    var c=document.getElementById('savedCount');if(c){var n=Math.max(0,(parseInt(c.dataset.n,10)||0)+(on?1:-1));c.dataset.n=n;c.textContent=n}}
  }).catch(function(){b.disabled=false})});
})();
</script>
<script>
/* Tombol tampilkan/sembunyikan kata sandi untuk semua kolom kata sandi (login, daftar, pengaturan akun). */
(function(){var en=document.documentElement.lang==='en',T=en?['Show password','Hide password']:['Tampilkan kata sandi','Sembunyikan kata sandi'],
 A='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">',
 EYE=A+'<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>',
 OFF=A+'<path d="M17.9 17.9A10.9 10.9 0 0 1 12 19c-6.4 0-10-7-10-7a18 18 0 0 1 4.1-5M9.9 5.2A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a18 18 0 0 1-2.2 3.2M1 1l22 22"/><path d="M14.1 14.1A3 3 0 0 1 9.9 9.9"/></svg>';
 document.querySelectorAll('input[type=password]').forEach(function(i){
  if(i.closest('.lg-pw'))return;
  var w=document.createElement('span');w.className='lg-pw';i.parentNode.insertBefore(w,i);w.appendChild(i);
  var b=document.createElement('button');b.type='button';b.className='lg-pwb';b.title=T[0];b.setAttribute('aria-label',T[0]);b.setAttribute('aria-pressed','false');b.innerHTML=EYE;w.appendChild(b);
  b.addEventListener('click',function(){var show=i.type==='password';i.type=show?'text':'password';b.innerHTML=show?OFF:EYE;b.title=b.getAttribute('aria-label')=== T[0]?T[1]:T[0];b.setAttribute('aria-label',show?T[1]:T[0]);b.setAttribute('aria-pressed',show?'true':'false');i.focus()});
 });
})();
</script>
@auth
<div id="lgLive" data-last="{{ $lastAct }}" data-url="{{ route('notifikasi.segar') }}" hidden></div>
<div class="lg-ntfs" id="lgNtfs" role="status" aria-live="polite"></div>
<script>
/* Notifikasi hampir realtime: cek server berkala, tampilkan toast, dan putar bunyi (dibuat dengan Web Audio, tanpa file). */
(function(){var cfg=document.getElementById('lgLive');if(!cfg)return;
 var last=parseInt(cfg.dataset.last,10)||0,url=cfg.dataset.url,box=document.getElementById('lgNtfs'),ctx=null,busy=false,base=document.title,timer=null;
 function ac(){if(!ctx){var C=window.AudioContext||window.webkitAudioContext;if(C){try{ctx=new C()}catch(e){}}}return ctx}
 /* Browser baru mengizinkan bunyi setelah pengguna berinteraksi (klik/ketuk/tombol) sekali di halaman. */
 ['pointerdown','keydown','touchstart'].forEach(function(ev){addEventListener(ev,function(){var c=ac();if(c&&c.state==='suspended')c.resume()},{passive:true})});
 function tone(f,at,d,g){var c=ctx,o=c.createOscillator(),n=c.createGain(),t=c.currentTime+at;o.type='sine';o.frequency.value=f;
  n.gain.setValueAtTime(0.0001,t);n.gain.exponentialRampToValueAtTime(g,t+0.02);n.gain.exponentialRampToValueAtTime(0.0001,t+d);o.connect(n);n.connect(c.destination);o.start(t);o.stop(t+d+0.05)}
 var SEQ={like:[[784,0],[1047,.11]],c_like:[[784,0],[1047,.11]],comment:[[659,0],[784,.1],[988,.2]],c_comment:[[659,0],[784,.1],[988,.2]],reply:[[659,0],[784,.1],[988,.2]],
  follow:[[523,0],[659,.1],[784,.2],[1047,.3]],c_join:[[523,0],[659,.1],[784,.2],[1047,.3]]};
 function chime(type){var c=ac();if(!c||c.state!=='running')return;(SEQ[type]||[[880,0],[1175,.12]]).forEach(function(n){tone(n[0],n[1],.35,.12)})}
 function toast(it){var a=document.createElement('a');a.className='lg-ntf';a.href=it.url;var b=document.createElement('b');b.textContent=it.text;a.appendChild(b);
  var s=document.createElement('small');s.textContent=document.documentElement.lang==='en'?'just now':'baru saja';a.appendChild(s);box.appendChild(a);
  requestAnimationFrame(function(){a.classList.add('in')});setTimeout(function(){a.classList.remove('in');setTimeout(function(){a.remove()},300)},7000)}
 function badge(n){document.querySelectorAll('[data-unread]').forEach(function(e){e.textContent=n;e.hidden=!n});document.querySelectorAll('[data-unread-dot]').forEach(function(e){e.hidden=!n});
  document.title=(n>0?'('+n+') ':'')+base}
 function tick(){if(busy)return;busy=true;
  fetch(url+'?after='+last,{credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}}).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){
   last=j.last||last;badge(j.unread||0);
   if(j.items&&j.items.length){j.items.slice(-3).forEach(toast);if(j.sound)chime(j.items[j.items.length-1].type)}
  }).catch(function(){}).then(function(){busy=false;schedule()})}
 function schedule(){clearTimeout(timer);timer=setTimeout(tick,document.hidden?20000:4000)}
 document.addEventListener('visibilitychange',function(){if(!document.hidden){clearTimeout(timer);tick()}});
 schedule();
})();
</script>
@endauth
@php $rc=request()->routeIs('komunitas.show')?request()->route('community'):null; @endphp
@if($rc)
{{-- Menu titik tiga di kepala komunitas (dipindahkan ke .lg-chead oleh skrip di bawah) --}}
<div class="lg-chead-more" id="lgCheadMore" hidden>
 <button type="button" class="lg-chead-dots" id="lgCheadDots" aria-haspopup="true" aria-expanded="false" aria-label="{{ __('Opsi lainnya') }}" title="{{ __('Opsi lainnya') }}">@include('partials.icon',['ic'=>'dots','sz'=>20])</button>
 <div class="lg-chead-menu" role="menu" hidden>
  @php $isCO=auth()->check()&&auth()->id()===$rc->owner_id; @endphp
  @unless($isCO)
  @auth
  <button type="button" class="lg-chead-mi" role="menuitem" onclick="document.getElementById('rp-komunitas-{{ $rc->id }}').showModal()"><span>{{ __('Laporkan') }}</span><span class="r">@include('partials.icon',['ic'=>'flag','sz'=>16])</span></button>
  @else
  <a class="lg-chead-mi" role="menuitem" href="{{ route('login') }}"><span>{{ __('Laporkan') }}</span><span class="r">@include('partials.icon',['ic'=>'flag','sz'=>16])</span></a>
  @endauth
  @endunless
  <button type="button" class="lg-chead-mi" role="menuitem" data-share="{{ route('komunitas.show',$rc) }}" data-copied="{{ __('Tautan disalin') }}"><span>{{ __('Bagikan') }}</span><span class="r">@include('partials.icon',['ic'=>'share','sz'=>16])</span></button>
  @if($isCO)
  <form method="POST" action="{{ route('komunitas.hapus',$rc) }}" onsubmit="return confirm('{{ __('Hapus komunitas ini? Semua postingan, komentar, dan keanggotaan akan ikut terhapus permanen.') }}')">@csrf @method('DELETE')<button class="lg-chead-mi lg-mi-danger" role="menuitem"><span>{{ __('Hapus komunitas') }}</span><span class="r">@include('partials.icon',['ic'=>'trash','sz'=>16])</span></button></form>
  @endif
 </div>
</div>
@auth @include('partials.report',['type'=>'komunitas','id'=>$rc->id,'bare'=>true]) @endauth
<script>
(function(){var m=document.getElementById('lgCheadMore'),h=document.querySelector('.lg-chead');if(!m||!h)return;
 h.style.position='relative';h.appendChild(m);m.hidden=false;
 var b=document.getElementById('lgCheadDots'),menu=m.querySelector('.lg-chead-menu');
 function close(){menu.hidden=true;b.setAttribute('aria-expanded','false')}
 b.addEventListener('click',function(e){e.stopPropagation();var open=menu.hidden;menu.hidden=!open;b.setAttribute('aria-expanded',open?'true':'false')});
 menu.addEventListener('click',close);document.addEventListener('click',function(e){if(!m.contains(e.target))close()});
 document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});})();
</script>
@endif
<script>
/* Halaman komunitas: kotak kolom kanan dirata-atas dengan kotak kepala komunitas di sebelah kirinya */
(function(){var p=document.querySelector('.lg-body.has-panel .lg-panel'),h=document.querySelector('.lg-body.has-panel .lg-main .lg-chead');if(!p||!h)return;
 function fit(){p.style.marginTop='';if(innerWidth<961)return;var f=p.firstElementChild;if(!f)return;var d=h.getBoundingClientRect().top-f.getBoundingClientRect().top;if(Math.abs(d)>1)p.style.marginTop=d+'px'}
 fit();addEventListener('resize',fit);addEventListener('load',fit);if(document.fonts&&document.fonts.ready)document.fonts.ready.then(fit)})();
</script>
<script>
(function(){
 document.querySelectorAll('input[type="file"].lg-f[name="attachment"]').forEach(function(input){
  var row=document.createElement('span');row.className='lg-file-picked';row.hidden=true;
  var name=document.createElement('span');name.className='lg-file-name';
  var change=document.createElement('button');change.type='button';change.className='lg-o lg-file-change';change.textContent=@json(__('Ganti file'));
  var clear=document.createElement('button');clear.type='button';clear.className='lg-o lg-file-clear';clear.textContent=@json(__('Hapus file'));
  row.append(name,change,clear);input.insertAdjacentElement('afterend',row);
  input.addEventListener('change',function(){var file=input.files&&input.files[0];name.textContent=file?file.name:'';row.hidden=!file});
  change.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();input.click()});
  clear.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();input.value='';name.textContent='';row.hidden=true});
 });
})();
</script><script>
/* Bagikan (semua halaman): lembar bagikan bawaan perangkat (WhatsApp, Telegram, dll. sesuai aplikasi terpasang);
   bila browser tidak mendukung, tampil lembar bagikan bawaan situs. Tidak pernah langsung membuka satu aplikasi. */
(function(){
 var T={close:@json(__('Tutup')),title:@json(__('Bagikan ke')),copy:@json(__('Salin tautan')),copied:@json(__('Tautan disalin'))};
 var enc=encodeURIComponent;
 function toast(msg){var t=document.createElement('div');t.className='lg-toast';t.setAttribute('role','status');t.textContent=msg;document.body.appendChild(t);setTimeout(function(){t.remove()},1800)}
 function legacy(url,done){var i=document.createElement('input');i.value=url;i.style.cssText='position:fixed;opacity:0';document.body.appendChild(i);i.select();try{document.execCommand('copy')}catch(e){}i.remove();done()}
 function copy(url,done){if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(url).then(done,function(){legacy(url,done)})}else{legacy(url,done)}}
 function el(tag,cls,txt){var n=document.createElement(tag);if(cls)n.className=cls;if(txt!=null)n.textContent=txt;return n}
 function sheet(url,title){
  var d=document.getElementById('lgShare');if(d)d.remove();
  d=el('dialog','lg-sd');d.id='lgShare';d.setAttribute('aria-labelledby','lgShareT');
  var card=el('div','lg-sd-card'),head=el('div','lg-sd-head'),h=el('h3',null,T.title);h.id='lgShareT';
  var x=el('button','lg-sd-x','\u00d7');x.type='button';x.setAttribute('aria-label',T.close);x.onclick=function(){d.close()};
  head.append(h,x);
  var grid=el('div','lg-sd-grid');
  [['wa','WhatsApp','W','https://wa.me/?text='+enc(title+' '+url)],
   ['tg','Telegram','T','https://t.me/share/url?url='+enc(url)+'&text='+enc(title)],
   ['fb','Facebook','f','https://www.facebook.com/sharer/sharer.php?u='+enc(url)],
   ['x','X','X','https://twitter.com/intent/tweet?url='+enc(url)+'&text='+enc(title)],
   ['mail','Email','\u2709','mailto:?subject='+enc(title)+'&body='+enc(url)]
  ].forEach(function(r){var a=el('a','lg-sd-i s-'+r[0]);a.href=r[3];a.target='_blank';a.rel='noopener';a.append(el('i',null,r[2]),el('span',null,r[1]));a.onclick=function(){setTimeout(function(){d.close()},50)};grid.append(a)});
  var row=el('div','lg-sd-link'),inp=el('input');inp.readOnly=true;inp.value=url;inp.setAttribute('aria-label',T.copy);inp.onfocus=function(){inp.select()};
  var cb=el('button','lg-o',T.copy);cb.type='button';cb.onclick=function(){copy(url,function(){cb.textContent=T.copied;setTimeout(function(){cb.textContent=T.copy},1600)})};
  row.append(inp,cb);card.append(head,grid,row);d.append(card);
  d.addEventListener('click',function(e){if(e.target===d)d.close()});d.addEventListener('close',function(){d.remove()});
  document.body.appendChild(d);d.showModal();
 }
 document.addEventListener('click',function(e){var b=e.target.closest('[data-share]');if(!b)return;e.preventDefault();
  var url=new URL(b.dataset.share||location.href,location.href).href,title=b.dataset.title||document.title;
  if(navigator.share){navigator.share({title:title,url:url}).catch(function(err){if(!err||err.name!=='AbortError')sheet(url,title)});return}
  sheet(url,title);
 });
})();
</script>
<script>
/* Interaksi tanpa lompat ke atas halaman:
   1) Suka / ikuti / bisukan diproses di latar belakang lalu hanya tombolnya yang diperbarui (halaman tidak dimuat ulang).
   2) Formulir lain tetap dikirim seperti biasa, tetapi posisi gulir diingat dan dikembalikan setelah halaman kembali. */
(function(){
 var KEY='lg-scrolly';
 function here(){return location.pathname+location.search}
 function remember(){try{sessionStorage.setItem(KEY,JSON.stringify({u:here(),y:window.pageYOffset||document.documentElement.scrollTop||0,t:Date.now()}))}catch(e){}}
 /* kembalikan posisi gulir setelah pengiriman formulir yang memuat ulang halaman yang sama */
 try{
  var raw=sessionStorage.getItem(KEY);sessionStorage.removeItem(KEY);
  var s=raw&&JSON.parse(raw);
  if(s&&s.u===here()&&Date.now()-s.t<20000&&!location.hash){
   if('scrollRestoration' in history)history.scrollRestoration='manual';
   var go=function(){window.scrollTo(0,s.y)};
   go();document.addEventListener('DOMContentLoaded',go);window.addEventListener('load',function(){go();setTimeout(function(){go();if('scrollRestoration' in history)history.scrollRestoration='auto'},300)});
  }
 }catch(e){}

 function isSoft(f){
  var a=f.getAttribute('action')||'';
  try{a=new URL(a,location.href).pathname}catch(e){return false}
  return /\/(suka)$/.test(a)||/\/(ikuti|bisukan)\/[^\/]+$/.test(a);
 }
 function sameAction(root,act){return [].slice.call(root.querySelectorAll('form')).filter(function(x){return x.getAttribute('action')===act})}
 function soft(f){
  if(f.dataset.busy==='1')return;
  f.dataset.busy='1';
  var btn=f.querySelector('button');if(btn)btn.disabled=true;
  var act=f.getAttribute('action'),idx=sameAction(document,act).indexOf(f);
  fetch(f.action,{method:'POST',body:new FormData(f),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'text/html'}})
  .then(function(r){if(!r.ok)throw new Error('http');return r.text()})
  .then(function(html){
   var doc=new DOMParser().parseFromString(html,'text/html'),olds=sameAction(document,act),news=sameAction(doc,act);
   if(!news.length||idx<0)throw new Error('nomatch');
   if(olds.length===news.length){olds.forEach(function(o,i){o.replaceWith(document.importNode(news[i],true))})}
   else if(news[idx]){f.replaceWith(document.importNode(news[idx],true))}
   else throw new Error('nomatch');
  })
  .catch(function(){f.dataset.busy='';if(btn)btn.disabled=false;remember();location.reload()});
 }
 document.addEventListener('submit',function(e){
  var f=e.target;if(!f||f.tagName!=='FORM'||e.defaultPrevented)return;
  var m=((f.getAttribute('method')||'get')+'').toLowerCase();
  if(m!=='post'||f.target==='_blank')return;
  if(isSoft(f)){e.preventDefault();soft(f);return}
  remember();
 },true);
})();
</script>@stack('js')</body></html>
