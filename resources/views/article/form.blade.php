@extends('layouts.app')
@section('title',__('Tulis artikel'))
@section('bodyclass','lg-editor')
@section('hero')
<div class="lg-edtop">
 <div class="crumb"><a href="{{ route('profil') }}">&lsaquo; {{ __('Artikel saya') }}</a><span>/</span><b>{{ $article->exists?__('Ubah artikel'):__('Tulis artikel') }}</b><span class="st">{{ $article->exists&&$article->status==='published'?__('Terbit'):__('Draf') }}</span><span class="lg-pill" id="sv" hidden></span></div>
 <div class="btns"><button type="button" class="lg-o" id="previewBtn">{{ __('Pratinjau') }}</button><button type="submit" form="f" name="aksi" value="draft" class="lg-o">{{ __('Simpan draf') }}</button><button type="submit" form="f" name="aksi" value="publish" class="lg-k">{{ __('Terbitkan') }} &rarr;</button></div>
</div>
@endsection
@section('main')
<form id="f" method="POST" enctype="multipart/form-data" action="{{ $article->exists?route('artikel.update',$article):route('artikel.store') }}">@csrf
<input type="hidden" name="_method" value="PUT" id="m" @disabled(!$article->exists)><input type="hidden" name="body" id="body">
<div class="lg-ecard">
<div class="lg-tools" id="tools"><button type="button" data-cmd="undo" title="{{ __('Urungkan') }}" aria-label="{{ __('Urungkan') }}" aria-pressed="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-15-6.7L3 13"/></svg></button><button type="button" data-cmd="redo" title="{{ __('Ulangi') }}" aria-label="{{ __('Ulangi') }}" aria-pressed="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 7v6h-6"/><path d="M3 17a9 9 0 0 1 15-6.7L21 13"/></svg></button><span class="sep"></span><button type="button" data-cmd="formatBlock:p" title="{{ __('Paragraf') }}" aria-label="{{ __('Paragraf') }}">{{ __('Paragraf') }} <span aria-hidden="true">⌄</span></button><button type="button" data-cmd="bold" title="{{ __('Tebal') }}" aria-label="{{ __('Tebal') }}" aria-pressed="false"><b>B</b></button><button type="button" data-cmd="italic" title="{{ __('Miring') }}" aria-label="{{ __('Miring') }}" aria-pressed="false"><i style="font-family:Georgia,serif">I</i></button><button type="button" data-cmd="underline" title="{{ __('Garis bawah') }}" aria-label="{{ __('Garis bawah') }}" aria-pressed="false"><u>U</u></button><button type="button" data-cmd="formatBlock:h2" title="{{ __('Judul bagian') }}" aria-label="{{ __('Judul bagian') }}" aria-pressed="false">H2</button><button type="button" data-cmd="formatBlock:blockquote" title="{{ __('Kutipan') }}" aria-label="{{ __('Kutipan') }}" aria-pressed="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M7 7h4v6H8.5C8.5 14.7 9.3 15.6 11 16v2c-3 0-5-1.8-5-5V7zm8 0h4v6h-2.5c0 1.7.8 2.6 2.5 3v2c-3 0-5-1.8-5-5V7z"/></svg></button><button type="button" data-cmd="insertUnorderedList" title="{{ __('Daftar poin') }}" aria-label="{{ __('Daftar poin') }}" aria-pressed="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1" fill="currentColor"/><circle cx="4.5" cy="12" r="1" fill="currentColor"/><circle cx="4.5" cy="18" r="1" fill="currentColor"/></svg></button><button type="button" data-cmd="insertOrderedList" title="{{ __('Daftar bernomor') }}" aria-label="{{ __('Daftar bernomor') }}" aria-pressed="false">1.</button><button type="button" data-cmd="link" title="{{ __('Tautan') }}" aria-label="{{ __('Tautan') }}" aria-pressed="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></button><span class="sep"></span><button type="button" data-cmd="image" title="{{ __('Sisipkan gambar') }}" aria-label="{{ __('Sisipkan gambar') }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>&nbsp;{{ __('Gambar') }}</button><button type="button" class="lg-tool-more" aria-label="{{ __('Lebih banyak opsi') }}">&hellip;</button><span class="tool-spacer"></span><button type="button" class="lg-tool-settings" id="settingsFocus" title="{{ __('Pengaturan cerita') }}" aria-label="{{ __('Pengaturan cerita') }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2" fill="currentColor"/><circle cx="15" cy="12" r="2" fill="currentColor"/><circle cx="8" cy="18" r="2" fill="currentColor"/></svg></button><input type="file" id="img" accept="image/*" hidden></div>
<div class="lg-cover {{ $article->cover?'has':'' }}" id="coverBox"><div class="prev" id="coverPrev" @if(!$article->cover) hidden @endif><img id="coverImg" alt="" @if($article->cover) src="{{ $article->coverUrl() }}" @endif></div><span class="ic"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></span>
 <div class="tx"><b id="coverTitle">{{ $article->cover?__('Gambar sampul'):__('Tambahkan gambar sampul') }}</b><small id="coverName">{{ $article->cover?__('Sampul sudah ada. Pilih gambar untuk menggantinya.'):__('Beri cerita Anda kesan pertama yang berkesan.').' JPG, PNG, atau WEBP · '.__('Rekomendasi 1600 × 900 px') }}</small></div>
 <button type="button" id="coverBtn">{{ $article->cover?__('Ganti gambar'):'+ '.__('Pilih gambar') }}</button><button type="button" id="coverRemove" @unless($article->cover) hidden @endunless>{{ __('Hapus gambar') }}</button><input type="file" name="cover" id="coverIn" accept="image/*" hidden><input type="hidden" name="remove_cover" id="removeCover" value="0"></div>
<input class="lg-t" name="title" placeholder="{{ __('Judul artikel') }}" required maxlength="150" value="{{ old('title',$article->title===__('Tanpa judul')?'':$article->title) }}">
<input class="lg-s" name="subtitle" placeholder="{{ __('Subjudul') }}" maxlength="250" value="{{ old('subtitle',$article->subtitle) }}">
<div class="lg-edstart"><button type="button" class="lg-edhint" id="startWriting">{{ __('Ketik di sini...') }}</button></div>
<div class="lg-ed" id="ed" contenteditable>{!! \App\Support\Sanitizer::clean(old('body',$article->body??'')) ?: '<p><br></p>' !!}</div>
 <div class="lg-inline-image-actions" id="inlineImageActions" hidden><button type="button" class="lg-o" id="replaceInlineImage">{{ __('Ganti gambar') }}</button><button type="button" class="lg-o" id="removeInlineImage">{{ __('Hapus gambar') }}</button></div>
<div class="lg-efoot"><span id="wc"></span><span>&middot;</span><span id="rt"></span></div>
</div></form>
<div class="lg-preview-overlay" id="previewOverlay" hidden><section class="lg-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="previewHeading"><div class="lg-preview-head"><b id="previewHeading">{{ __('Pratinjau cerita') }}</b><button type="button" id="closePreview" aria-label="{{ __('Tutup pratinjau') }}">&times;</button></div><span class="lg-preview-cat">{{ __('Cerita personal') }}</span><h1 id="previewTitle"></h1><p id="previewSubtitle"></p><div id="previewBody" class="lg-preview-content"></div></section></div>
@endsection
@section('panel')
<div class="lg-setcard">
 <h3><span class="ic"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/><circle cx="9" cy="7" r="1.6" fill="currentColor"/><circle cx="15" cy="12" r="1.6" fill="currentColor"/><circle cx="8" cy="17" r="1.6" fill="currentColor"/></svg></span>{{ __('Pengaturan artikel') }}</h3>
 <p class="lg-setdesc">{{ __('Siapkan cerita untuk pembaca.') }}</p><div class="sec">{{ __('Detail artikel') }}</div>
 <label>{{ __('Kategori') }}<select class="lg-f" name="category" form="f">@foreach($cats as $c)<option value="{{ $c }}" @selected(old('category',$article->category)===$c)>{{ __($c) }}</option>@endforeach</select></label>
 <label>{{ __('Tag') }}<input class="lg-f" name="tags" form="f" autocomplete="off" placeholder="{{ __('Tambahkan tag cerita...') }}" value="{{ old('tags',implode(' ',$article->tags??[])) }}"><small class="lg-help">{{ __('Tekan enter setiap ingin menambah tag.') }}</small></label>
 <hr><div class="sec">{{ __('Akses & diskusi') }}</div>
 <label>{{ __('Siapa yang bisa membaca?') }}<select class="lg-f" name="access" form="f"><option value="public" @selected(old('access',$article->access)==='public')>{{ __('Publik') }}</option><option value="premium" @selected(old('access',$article->access)==='premium')>{{ __('Premium (Plus)') }}</option></select></label>
 <label class="lg-switch"><span>{{ __('Izinkan komentar') }}</span><input type="checkbox" name="comments_on" value="1" form="f" @checked(old('comments_on',$article->exists?$article->comments_on:true))></label><small class="lg-help lg-switch-help">{{ __('Buka ruang diskusi untuk pembaca.') }}</small>
 <hr><div class="sec">{{ __('Jadwal terbit') }}</div><small class="lg-help lg-schedule-help">{{ __('Publikasikan di waktu terbaik Anda.') }}</small>
 <input class="lg-f" type="datetime-local" name="publish_at" form="f" aria-label="{{ __('Jadwal terbit') }}" value="{{ old('publish_at',$article->publish_at?->format('Y-m-d\TH:i')) }}">
 <button class="lg-o lg-sched" form="f" name="aksi" value="schedule">{{ __('Jadwalkan') }}</button>
 <div class="lg-autosafe"><span class="ic">✓</span><div><b>{{ __('Cerita Anda aman di sini.') }}</b><small>{{ __('Setiap perubahan tersimpan otomatis.') }}</small></div></div>
</div>
@endsection
@push('js')<script>
const $=s=>document.querySelector(s),f=$('#f'),ed=$('#ed'),sv=$('#sv'),tok=$('meta[name=csrf-token]').content;
let id={{ $article->exists?$article->id:'null' }},canAuto={{ (!$article->exists||$article->status==='draft')?'true':'false' }},T,dirty=false,busy=false,again=false,fails=0;
const LK='lg-draft-'+(id||'baru'),snap=()=>({title:$('[name=title]').value,subtitle:$('[name=subtitle]').value,body:ed.innerHTML});
const blockIs=t=>{let n=getSelection().anchorNode;n=n&&(n.nodeType===3?n.parentElement:n);const h=n&&n.closest?n.closest(t):null;return !!(h&&ed.contains(h))};
const state={bold:()=>document.queryCommandState('bold'),underline:()=>document.queryCommandState('underline'),italic:()=>document.queryCommandState('italic'),'formatBlock:h2':()=>blockIs('h2'),'formatBlock:blockquote':()=>blockIs('blockquote'),
 insertUnorderedList:()=>document.queryCommandState('insertUnorderedList'),insertOrderedList:()=>document.queryCommandState('insertOrderedList'),link:()=>blockIs('a')};
function sync(){const sel=getSelection();if(!sel.anchorNode||!ed.contains(sel.anchorNode))return;
 document.querySelectorAll('#tools [data-cmd]').forEach(b=>{const f=state[b.dataset.cmd];if(!f)return;let on=false;try{on=!!f()}catch(e){}b.classList.toggle('on',on);b.setAttribute('aria-pressed',on)})}
const fmt=c=>{ed.focus();const[x,y]=c.split(/:(.+)/);
 if(x==='formatBlock')document.execCommand('formatBlock',false,blockIs(y)?'p':y);
 else if(x==='link'){if(blockIs('a'))document.execCommand('unlink');else{const u=prompt(@json(__('Alamat tautan (https://…)')));if(u)document.execCommand('createLink',false,u)}}
 else document.execCommand(x,false,y);
 sync();auto()};
$('#tools').addEventListener('mousedown',e=>{if(e.target.closest('[data-cmd]'))e.preventDefault()});
$('#tools').addEventListener('click',e=>{const b=e.target.closest('[data-cmd]');if(!b)return;b.dataset.cmd==='image'?$('#img').click():fmt(b.dataset.cmd)});
$('#startWriting').onclick=()=>ed.focus();
document.addEventListener('selectionchange',sync);ed.addEventListener('keyup',sync);ed.addEventListener('mouseup',sync);
const rt=()=>{const content=ed.innerText.trim(),w=content.split(/\s+/).filter(Boolean).length;$('#wc').textContent=w+' '+@json(__('kata'));$('#rt').textContent=Math.max(1,Math.ceil(w/200))+' '+@json(__('menit baca'));$('.lg-edstart').hidden=!!(content||ed.querySelector('img'))};rt();
const previewOverlay=$('#previewOverlay'),previewBody=$('#previewBody');
const inlineImageActions=$('#inlineImageActions');let selectedInlineImage=null;
function placeInlineImageActions(){if(!selectedInlineImage||!ed.contains(selectedInlineImage)){inlineImageActions.hidden=true;selectedInlineImage=null;return}const r=selectedInlineImage.getBoundingClientRect();inlineImageActions.style.left=Math.max(8,Math.min(r.left,innerWidth-inlineImageActions.offsetWidth-8))+'px';inlineImageActions.style.top=Math.max(8,Math.min(r.bottom+8,innerHeight-inlineImageActions.offsetHeight-8))+'px'}
ed.addEventListener('click',e=>{const im=e.target.closest('img');if(im&&ed.contains(im)){selectedInlineImage=im;inlineImageActions.hidden=false;placeInlineImageActions()}else if(!inlineImageActions.contains(e.target)){inlineImageActions.hidden=true;selectedInlineImage=null}});
addEventListener('scroll',placeInlineImageActions,true);addEventListener('resize',placeInlineImageActions);
$('#replaceInlineImage').onclick=()=>$('#img').click();$('#removeInlineImage').onclick=()=>{if(selectedInlineImage&&ed.contains(selectedInlineImage)){selectedInlineImage.remove();selectedInlineImage=null;inlineImageActions.hidden=true;auto()}};
function closePreview(){previewOverlay.hidden=true;document.body.style.overflow='';$('#previewBtn').focus()}
$('#previewBtn').onclick=()=>{const d=new DOMParser().parseFromString(ed.innerHTML,'text/html');d.querySelectorAll('script,style,iframe,object,embed,link').forEach(n=>n.remove());d.querySelectorAll('*').forEach(n=>Array.from(n.attributes).forEach(a=>{if(/^on/i.test(a.name)||(['href','src','xlink:href'].includes(a.name.toLowerCase())&&/^\s*javascript:/i.test(a.value)))n.removeAttribute(a.name)}));$('#previewTitle').textContent=$('[name=title]').value||@json(__('Tanpa judul'));$('#previewSubtitle').textContent=$('[name=subtitle]').value;$('#previewSubtitle').hidden=!$('[name=subtitle]').value;previewBody.innerHTML=d.body.innerHTML;previewOverlay.hidden=false;document.body.style.overflow='hidden';$('#closePreview').focus()};
$('#closePreview').onclick=closePreview;previewOverlay.onclick=e=>{if(e.target===previewOverlay)closePreview()};
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!previewOverlay.hidden)closePreview()});
$('#settingsFocus').onclick=()=>document.querySelector('.lg-setcard')?.scrollIntoView({behavior:'smooth',block:'nearest'});
let coverUrl=null,coverDirty=false,coverRemoved=false,hasSavedCover={{ $article->cover?'true':'false' }},savedCoverUrl=@json($article->coverUrl());
$('#coverBtn').onclick=()=>$('#coverIn').click();
function clearCoverPreview(){$('#coverImg').removeAttribute('src');$('#coverPrev').hidden=true;$('#coverBox').classList.remove('has');$('#coverTitle').textContent=@json(__('Tambahkan gambar sampul'));$('#coverName').textContent=@json(__('Beri cerita Anda kesan pertama yang berkesan.').' JPG, PNG, atau WEBP · '.__('Rekomendasi 1600 × 900 px'));$('#coverBtn').textContent='+ '+@json(__('Pilih gambar'));$('#coverRemove').hidden=true}
function showSavedCover(){if(savedCoverUrl){$('#coverImg').src=savedCoverUrl;$('#coverPrev').hidden=false;$('#coverBox').classList.add('has');$('#coverTitle').textContent=@json(__('Gambar sampul'));$('#coverName').textContent=@json(__('Sampul sudah ada. Pilih gambar untuk menggantinya.'));$('#coverBtn').textContent=@json(__('Ganti gambar'));$('#coverRemove').hidden=false}else{clearCoverPreview()}}
$('#coverRemove').onclick=()=>{if(coverUrl){URL.revokeObjectURL(coverUrl);coverUrl=null}if(coverDirty){$('#coverIn').value='';coverDirty=false;if(hasSavedCover&&!coverRemoved)showSavedCover();else clearCoverPreview();auto();return}if(hasSavedCover&&!coverRemoved){coverRemoved=true;$('#removeCover').value='1';clearCoverPreview();auto()}};
$('#coverIn').onchange=e=>{const fl=e.target.files[0];if(!fl)return;if(coverUrl)URL.revokeObjectURL(coverUrl);coverUrl=URL.createObjectURL(fl);coverDirty=true;coverRemoved=false;$('#removeCover').value='0';$('#coverName').textContent=fl.name;$('#coverImg').src=coverUrl;$('#coverPrev').hidden=false;$('#coverBox').classList.add('has');$('#coverTitle').textContent=@json(__('Gambar sampul'));$('#coverBtn').textContent=@json(__('Ganti gambar'));$('#coverRemove').hidden=false;auto()};const mark=(t,c)=>{sv.textContent=t;sv.className='lg-pill '+(c||'');sv.hidden=c!=='err'};
const keep=()=>{try{localStorage.setItem(LK,JSON.stringify({...snap(),t:Date.now()}))}catch(e){}};
const drop=()=>{try{localStorage.removeItem(LK);localStorage.removeItem('lg-draft-baru')}catch(e){}};

// Simpan ke server. Satu permintaan pada satu waktu supaya tidak terbentuk draf ganda.
async function save(){
 if(!canAuto||!dirty)return; if(busy){again=true;return}
 busy=true;again=false;mark(@json(__('Menyimpan…')),'wait');const d=snap();
 try{
  const fd=new FormData();if(id)fd.append('id',id);fd.append('title',d.title);fd.append('subtitle',d.subtitle);fd.append('body',d.body);
  const coverFile=coverDirty?$('#coverIn').files[0]:null;if(coverFile)fd.append('cover',coverFile);if(coverRemoved)fd.append('remove_cover','1');
  const r=await fetch('{{ route('autosave') }}',{method:'POST',headers:{'X-CSRF-TOKEN':tok,'Accept':'application/json'},body:fd});
  if(!r.ok)throw new Error(r.status);
  const j=await r.json();id=j.id;f.action='/artikel/'+id;$('#m').disabled=false;fails=0;
  if(coverFile){savedCoverUrl=j.cover_url||savedCoverUrl;hasSavedCover=true;if($('#coverIn').files[0]===coverFile){coverDirty=false;$('#coverIn').value=''}}
  if(coverRemoved){hasSavedCover=false;savedCoverUrl=null;coverRemoved=false;$('#removeCover').value='0'}
  if(JSON.stringify(d)===JSON.stringify(snap()))dirty=false;
  mark(@json(__('Tersimpan otomatis').' ')+j.at);drop();
 }catch(e){fails++;mark(@json(__('Gagal menyimpan, mencoba lagi…')),'err');clearTimeout(T);T=setTimeout(save,Math.min(30000,3000*fails))}
 finally{busy=false;if(again||dirty&&!fails)queue(900)}
}
function queue(ms){clearTimeout(T);T=setTimeout(save,ms)}
function auto(){rt();dirty=true;keep();if(!canAuto){mark(@json(__('Salinan lokal tersimpan di perangkat ini')));return}mark(@json(__('Perubahan belum tersimpan')),'wait');queue(900)}
ed.addEventListener('input',auto);f.addEventListener('input',auto);
setInterval(()=>{if(dirty&&!busy&&canAuto)save()},20000);                       // cadangan berkala
document.addEventListener('visibilitychange',()=>{if(document.hidden&&dirty)save()}); // saat tab ditinggalkan
addEventListener('online',()=>{if(dirty)save()});
addEventListener('beforeunload',e=>{if(dirty){keep();e.preventDefault();e.returnValue=''}});
addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){e.preventDefault();dirty=true;save()}});
f.addEventListener('submit',()=>{$('#body').value=ed.innerHTML;dirty=false;drop()});

// Pulihkan salinan lokal bila lebih baru/berbeda dari yang dimuat halaman (mis. browser tertutup atau koneksi putus).
try{const x=JSON.parse(localStorage.getItem(LK)||'null');
 if(x&&x.body&&x.body!==ed.innerHTML&&Date.now()-x.t<7*864e5&&confirm(@json(__('Ditemukan perubahan yang belum tersimpan dari sesi sebelumnya. Pulihkan?')))){
  $('[name=title]').value=x.title||'';$('[name=subtitle]').value=x.subtitle||'';ed.innerHTML=x.body;auto()}
 else if(x)drop()}catch(e){}

$('#img').onchange=async e=>{const inp=e.target,file=inp.files[0];if(!file)return;
 const fd=new FormData();fd.append('image',file);
 let r,j={};
 try{r=await fetch('{{ route('unggah') }}',{method:'POST',headers:{'X-CSRF-TOKEN':tok,'Accept':'application/json'},body:fd});j=await r.json().catch(()=>({}))}
 catch(err){alert(@json(__('Gambar gagal diunggah. Periksa koneksi ke server.')));inp.value='';return}
 if(!r.ok){const m=(j.errors&&j.errors.image&&j.errors.image[0])||j.message||@json(__('Gambar gagal diunggah (JPG/PNG/WEBP/GIF, maks 5 MB)'));alert(m);inp.value='';return}
 /* pastikan gambar bisa dimuat dulu, baru disisipkan ke tulisan */
 const probe=new Image();
 probe.onload=()=>{if(selectedInlineImage&&ed.contains(selectedInlineImage)){selectedInlineImage.src=j.url;selectedInlineImage=null;inlineImageActions.hidden=true}else{ed.focus();
  const ok=document.execCommand('insertImage',false,j.url);
  if(!ok){const im=document.createElement('img');im.src=j.url;im.alt='';const p=document.createElement('p');p.appendChild(im);ed.appendChild(p)}}
  auto()};
 probe.onerror=()=>alert(@json(__('Gambar terunggah tetapi tidak bisa ditampilkan dari alamat ini:')).concat(' ',j.url));
 probe.src=j.url;inp.value=''};
</script>@endpush
