@extends('layouts.app')
@section('title','Tulis artikel')
@section('main')
<form id="f" method="POST" enctype="multipart/form-data" action="{{ $article->exists?route('artikel.update',$article):route('artikel.store') }}">@csrf
<input type="hidden" name="_method" value="PUT" id="m" @disabled(!$article->exists)><input type="hidden" name="body" id="body">
<span class="lg-pill" id="sv">{{ $article->exists?'Draft tersimpan':'Draf baru' }}</span>
<div class="lg-tools" style="margin-top:12px">
@foreach([['bold','B'],['italic','I'],['formatBlock:h2','H2'],['formatBlock:blockquote','❝'],['insertUnorderedList','•'],['insertOrderedList','1.']] as $b)<button type="button" onmousedown="event.preventDefault()" onclick="fmt('{{ $b[0] }}')">{{ $b[1] }}</button>@endforeach
<button type="button" onmousedown="event.preventDefault()" onclick="let u=prompt('Alamat tautan (https://…)');u&&fmt('createLink:'+u)">🔗</button>
<button type="button" onclick="document.getElementById('img').click()">🖼</button><input type="file" id="img" accept="image/*" hidden></div>
<input class="lg-t" name="title" placeholder="Judul artikel" required maxlength="150" value="{{ old('title',$article->title==='Tanpa judul'?'':$article->title) }}">
<input class="lg-s" name="subtitle" placeholder="Subjudul" maxlength="250" value="{{ old('subtitle',$article->subtitle) }}">
<div class="lg-ed" id="ed" contenteditable>{!! \App\Support\Sanitizer::clean(old('body',$article->body??'')) ?: '<p><br></p>' !!}</div></form>
<div class="modal fade" id="pvm"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content p-4"><h1 id="pt"></h1><div id="pb" style="font:18px/1.8 Georgia,serif"></div></div></div></div>
@endsection
@section('panel')
<div class="lg-row"><button class="lg-o" form="f" name="aksi" value="draft">Simpan draf</button><button class="lg-k" form="f" name="aksi" value="publish">Terbitkan</button></div>
<button type="button" class="lg-o mt-2" id="pv">Pratinjau</button>
<h3 class="mt-3">Pengaturan artikel</h3>
<label>Kategori<select class="lg-f" name="category" form="f">@foreach($cats as $c)<option @selected(old('category',$article->category)===$c)>{{ $c }}</option>@endforeach</select></label>
<label>Tag (pisahkan koma, maks 5)<input class="lg-f" name="tags" form="f" value="{{ old('tags',implode(', ',$article->tags??[])) }}"></label>
<label>Akses<select class="lg-f" name="access" form="f"><option value="public" @selected(old('access',$article->access)==='public')>Publik</option><option value="premium" @selected(old('access',$article->access)==='premium')>Premium (Plus)</option></select></label>
<label class="d-block mb-3"><input type="checkbox" name="comments_on" value="1" form="f" @checked(old('comments_on',$article->exists?$article->comments_on:true))> Izinkan komentar</label>
<label>Sampul<input class="lg-f" type="file" name="cover" accept="image/*" form="f"></label>
<label>Jadwalkan terbit (lanjutan)<input class="lg-f" type="datetime-local" name="publish_at" form="f" value="{{ old('publish_at',$article->publish_at?->format('Y-m-d\TH:i')) }}"></label>
<button class="lg-o" form="f" name="aksi" value="schedule">Jadwalkan</button>
<p class="mt-3" id="rt">Perkiraan waktu baca: {{ $article->reading_time??1 }} menit</p>
@endsection
@push('js')<script>
const $=s=>document.querySelector(s),f=$('#f'),ed=$('#ed'),tok=$('meta[name=csrf-token]').content;
let id={{ $article->exists?$article->id:'null' }},canAuto={{ (!$article->exists||$article->status==='draft')?'true':'false' }},T;
const fmt=c=>{ed.focus();const[x,y]=c.split(/:(.+)/);document.execCommand(x==='createLink'?'createLink':x,false,y)};
const rt=()=>$('#rt').textContent='Perkiraan waktu baca: '+Math.max(1,Math.ceil(ed.innerText.trim().split(/\s+/).length/200))+' menit';
function auto(){rt();if(!canAuto)return;clearTimeout(T);$('#sv').textContent='Menyimpan…';
 T=setTimeout(async()=>{const r=await fetch('{{ route('autosave') }}',{method:'POST',headers:{'X-CSRF-TOKEN':tok,'Accept':'application/json','Content-Type':'application/json'},
  body:JSON.stringify({id,title:$('[name=title]').value,subtitle:$('[name=subtitle]').value,body:ed.innerHTML})});
  if(r.ok){const j=await r.json();id=j.id;f.action='/artikel/'+id;$('#m').disabled=false;$('#sv').textContent='Draft tersimpan '+j.at}else $('#sv').textContent='Gagal menyimpan otomatis'},900)}
ed.addEventListener('input',auto);f.addEventListener('input',auto);
f.addEventListener('submit',()=>$('#body').value=ed.innerHTML);
$('#img').onchange=async e=>{const fd=new FormData();fd.append('image',e.target.files[0]);
 const r=await fetch('{{ route('unggah') }}',{method:'POST',headers:{'X-CSRF-TOKEN':tok,'Accept':'application/json'},body:fd});
 if(r.ok){ed.focus();document.execCommand('insertImage',false,(await r.json()).url);auto()}else alert('Gambar gagal diunggah (JPG/PNG/WEBP/GIF, maks 2 MB)')};
$('#pv').onclick=()=>{$('#pt').textContent=$('[name=title]').value;$('#pb').innerHTML=ed.innerHTML;new bootstrap.Modal($('#pvm')).show()};
</script>@endpush
