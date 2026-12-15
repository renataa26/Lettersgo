@extends('layouts.app')
@php $edit=(bool)$community; @endphp
@section('title',$edit?__('Ubah komunitas'):__('Buat komunitas'))
@section('bodyclass','lg-communities')
@section('main')
<h1>{{ $edit?__('Ubah komunitas'):__('Buat komunitas') }}</h1>
<p class="lg-sub">{{ __('Komunitas yang jelas tujuan dan aturannya akan lebih cepat tumbuh.') }}</p>
<form class="lg-cform" method="POST" enctype="multipart/form-data" action="{{ $edit?route('komunitas.perbarui',$community):route('komunitas.simpan') }}">
 @csrf @if($edit)@method('PUT')@endif

 <div class="lg-cmedia">
  <div class="lg-cmedia-cover">
   <span class="lg-cmedia-t">{{ __('Foto sampul') }}</span>
   <label class="lg-cmedia-box lg-cmedia-wide" id="cvprev" for="community-cover">@if($edit&&$community->cover)<img src="{{ url('/media/'.$community->cover) }}" alt="">@else<em>{{ __('Pilih foto sampul') }}</em>@endif<span class="lg-cmedia-camera" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.5"/></svg></span></label>
   <button type="button" class="lg-o lg-cmedia-trigger" id="cv-menu-toggle" aria-expanded="false">{{ $edit&&$community->cover?__('Ubah atau hapus sampul'):__('Pilih gambar') }}</button>
   <div class="lg-cmedia-actions" id="cv-actions" hidden><button type="button" class="lg-o" id="cv-pick">{{ $edit&&$community->cover?__('Ubah foto sampul'):__('Pilih foto sampul') }}</button><button type="button" class="lg-o" id="cv-del" @unless($edit&&$community->cover) hidden @endunless>{{ __('Hapus foto sampul') }}</button></div>
   <input class="visually-hidden" type="file" name="cover" id="community-cover" accept="image/jpeg,image/png,image/webp">
   <input type="hidden" name="remove_cover" id="remove-cover" value="0">
  </div>
  <div class="lg-cmedia-avatar">
   <span class="lg-cmedia-t">{{ __('Foto profil') }}</span>
   <div class="lg-cmedia-avatar-picker"><label class="lg-cmedia-box lg-cmedia-round" id="avprev" for="community-avatar">@if($edit&&($community->avatar??null))<img src="{{ url('/media/'.$community->avatar) }}" alt="">@else<em>{{ __('Pilih foto') }}</em>@endif</label><button type="button" class="lg-cmedia-camera" id="av-menu-toggle" aria-label="{{ __('Ubah atau hapus foto profil komunitas') }}" aria-expanded="false"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.5"/></svg></button></div>
   <div class="lg-cmedia-actions" id="av-actions" hidden><button type="button" class="lg-o" id="av-pick">{{ $edit&&($community->avatar??null)?__('Ubah foto'):__('Pilih foto') }}</button><button type="button" class="lg-o" id="av-del" @unless($edit&&($community->avatar??null)) hidden @endunless>{{ __('Hapus foto') }}</button></div>
   <input class="visually-hidden" type="file" name="avatar" id="community-avatar" accept="image/jpeg,image/png,image/webp">
   <input type="hidden" name="remove_avatar" id="remove-avatar" value="0">
  </div>
 </div>
 @error('cover')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
 @error('avatar')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
 <div class="text-danger small mb-2" id="mediaerr" hidden>{{ __('Ukuran gambar maksimal 5 MB.') }}</div>

 <label>{{ __('Nama komunitas') }}<input class="lg-f" name="name" value="{{ old('name',$community->name??'') }}" required maxlength="80"></label>
 @error('name')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
 <label>{{ __('Kategori') }}<select class="lg-f" name="category" required><option value="">{{ __('Pilih salah satu kategori.') }}</option>@foreach($cats as $k)<option value="{{ $k }}" @selected(old('category',$community->category??'')===$k)>{{ __($k) }}</option>@endforeach</select></label>
 @error('category')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
 <label>{{ __('Deskripsi') }}<textarea class="lg-f" name="description" rows="4" required maxlength="600" placeholder="{{ __('Ceritakan tentang apa komunitas ini dan siapa yang cocok bergabung.') }}">{{ old('description',$community->description??'') }}</textarea></label>
 @error('description')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
 <label>{{ __('Aturan komunitas') }}<textarea class="lg-f" name="rules" rows="4" maxlength="1500" placeholder="{{ __('Satu aturan per baris') }}">{{ old('rules',$community->rules??'') }}</textarea></label>
 @error('rules')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

 <button class="lg-k">{{ $edit?__('Simpan'):__('Buat komunitas') }}</button>
 <a class="lg-o" href="{{ $edit?route('komunitas.show',$community):route('komunitas') }}">{{ __('Batal') }}</a>
</form>
@endsection
@push('js')<script>
(function(){
 var err=document.getElementById('mediaerr');
 [
  {key:'cover',input:document.getElementById('community-cover'),box:document.getElementById('cvprev'),pick:document.getElementById('cv-pick'),del:document.getElementById('cv-del'),remove:document.getElementById('remove-cover'),saved:{{ $edit&&$community->cover?'true':'false' }},empty:'{{ __('Pilih foto sampul') }}',choose:@json(__('Pilih foto sampul')),change:@json(__('Ubah foto sampul'))},
  {key:'avatar',input:document.getElementById('community-avatar'),box:document.getElementById('avprev'),pick:document.getElementById('av-pick'),del:document.getElementById('av-del'),remove:document.getElementById('remove-avatar'),saved:{{ $edit&&($community->avatar??null)?'true':'false' }},empty:'{{ __('Pilih foto') }}',choose:@json(__('Pilih foto')),change:@json(__('Ubah foto'))}
 ].forEach(function(m){
  var actions=document.getElementById(m.key==='cover'?'cv-actions':'av-actions');
  var toggle=document.getElementById(m.key==='cover'?'cv-menu-toggle':'av-menu-toggle');
  function sync(has){if(m.key==='cover')toggle.textContent=has?@json(__('Ubah atau hapus sampul')):@json(__('Pilih gambar'))}
  toggle.addEventListener('click',function(){actions.hidden=!actions.hidden;toggle.setAttribute('aria-expanded',String(!actions.hidden))});
  var original=m.box.innerHTML;
  function clearImage(){var im=m.box.querySelector('img');if(im)im.remove();if(!m.box.querySelector('em')){var em=document.createElement('em');em.textContent=m.empty;var camera=m.box.querySelector('.lg-cmedia-camera');m.box.insertBefore(em,camera||null)}}
  m.pick.addEventListener('click',function(){actions.hidden=true;toggle.setAttribute('aria-expanded','false');m.input.click()});
  m.input.addEventListener('change',function(){var f=m.input.files&&m.input.files[0];if(!f)return;
   if(f.size>5*1024*1024){m.input.value='';err.hidden=false;return}err.hidden=true;m.remove.value='0';
   var placeholder=m.box.querySelector('em');if(placeholder)placeholder.remove();var im=m.box.querySelector('img');if(!im){im=document.createElement('img');im.alt='';var camera=m.box.querySelector('.lg-cmedia-camera');m.box.insertBefore(im,camera||null)}im.src=URL.createObjectURL(f);m.del.hidden=false;m.pick.textContent=m.change;sync(true);
  });
  m.del.addEventListener('click',function(){
   if(m.input.files&&m.input.files.length){m.input.value='';if(m.saved&&m.remove.value!=='1'){m.box.innerHTML=original;m.remove.value='0';m.del.hidden=false;m.pick.textContent=m.change;sync(true)}else{clearImage();m.del.hidden=true;m.pick.textContent=m.choose;sync(false)}err.hidden=true;actions.hidden=true;toggle.setAttribute('aria-expanded','false');return}
   if(m.saved&&m.remove.value!=='1'){m.remove.value='1';clearImage();m.del.hidden=true;m.pick.textContent=m.choose;sync(false)}actions.hidden=true;toggle.setAttribute('aria-expanded','false');
  });
 });
})();
</script>@endpush
