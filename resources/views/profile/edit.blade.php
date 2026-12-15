@extends('layouts.app')
@section('title','Pengaturan profil')
@section('bodyclass','lg-profile-edit')
@section('main')<div class="lg-profile-edit-wrap"><h1>{{ __('Pengaturan profil') }}</h1>
<form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
<div class="lg-card mb-3"><h3>{{ __('Foto dan sampul') }}</h3>
<div class="lg-profile-media-grid"><div class="lg-profile-photo-block"><div class="lg-profile-avatar-picker" id="avpick">@include('partials.avatar',['u'=>$user,'cls'=>'lg-big','style'=>''])
<div class="dropdown"><button type="button" class="lg-profile-camera" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('Foto profil') }}" aria-label="{{ __('Foto profil') }}"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.5"/></svg></button>
<ul class="dropdown-menu lg-menu lg-avatar-menu">
<li><button type="button" class="dropdown-item" id="av-pick"><span id="av-pick-t">{{ $user->avatarUrl() ? __('Ubah foto profil') : __('Tambah foto profil') }}</span></button></li>
<li id="av-del-li" @unless($user->avatarUrl()) hidden @endunless><button type="button" class="dropdown-item text-danger" id="av-del">{{ __('Hapus foto profil') }}</button></li>
</ul></div>
<input class="visually-hidden" type="file" name="avatar" accept="image/*" aria-label="{{ __('Pilih foto profil') }}">
<input type="hidden" name="remove_avatar" id="rmav" value="0"></div>@error('avatar')<div class="text-danger small mt-2 text-center">{{ $message }}</div>@enderror<div class="text-danger small mt-2 text-center" id="av-err" hidden></div></div>
<div class="lg-profile-cover-block"><label class="lg-profile-cover-label">{{ __('Sampul profil') }}</label>
<div class="lg-cover" id="cvbox" style="height:112px;@if($user->cover)--cv:url('{{ route('media',['path'=>$user->cover]) }}')@endif"></div>
<div class="dropdown lg-cover-actions"><button type="button" class="lg-o" id="cv-btn" aria-expanded="false"><span id="cv-btn-t">{{ $user->cover ? __('Ubah atau hapus sampul') : __('Pilih gambar') }}</span></button>
<ul class="dropdown-menu lg-menu lg-avatar-menu">
<li><button type="button" class="dropdown-item" id="cv-pick">{{ __('Ubah gambar sampul') }}</button></li>
<li><button type="button" class="dropdown-item text-danger" id="cv-del">{{ __('Hapus gambar sampul') }}</button></li>
</ul></div>
<input class="visually-hidden" type="file" name="cover" accept="image/*" aria-label="{{ __('Pilih gambar sampul') }}">
<input type="hidden" name="remove_cover" id="rmcv" value="0">
@error('cover')<div class="text-danger small">{{ $message }}</div>@enderror<div class="text-danger small" id="cv-err" hidden></div></div></div></div>
<div class="lg-card mb-3"><h3>{{ __('Informasi dasar') }}</h3>
<label>{{ __('Nama') }}<input class="lg-f" name="name" value="{{ old('name',$user->name) }}" required maxlength="60"></label>
<label>{{ __('Username') }}<input class="lg-f" name="username" value="{{ old('username',$user->username) }}" required maxlength="30"></label>
<label>{{ __('Bio') }}<textarea class="lg-f mb-0" name="bio" rows="3" maxlength="300">{{ old('bio',$user->bio) }}</textarea></label></div>
<div class="lg-card mb-3"><h3>{{ __('URL profil') }}</h3>
<div class="d-flex gap-2"><input class="lg-f mb-0" id="purl" readonly value="{{ route('profil.show',$user) }}"><button type="button" class="lg-o lg-copy-btn" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('purl').value);this.textContent='{{ __('Tersalin') }}'">{{ __('Salin') }}</button></div></div>
<div class="lg-card mb-3"><h3>{{ __('Tautan sosial') }}</h3>
@foreach(config('lettersgo.socials') as $k=>$s)<label>{{ $s[0] }}<input class="lg-f @error("social.$k") is-invalid @enderror" type="url" name="social[{{ $k }}]" value="{{ old("social.$k",$user->social_links[$k]??'') }}" placeholder="https://{{ $s[1][0]??'contoh.com' }}/{{ $k==='buku'?'judul-bukumu':'namamu' }}" maxlength="200"></label>
@error("social.$k")<div class="text-danger small mb-2">{{ $message }}</div>@enderror @endforeach</div>

<button class="lg-k">{{ __('Simpan profil') }}</button> <a class="lg-o" href="{{ route('profil.show',$user) }}">{{ __('Batal') }}</a></form></div><script>
(function(){
 var av=document.querySelector('input[name=avatar]'),cv=document.querySelector('input[name=cover]'),box=document.getElementById('cvbox'),
  pick=document.getElementById('avpick'),rm=document.getElementById('rmav'),delLi=document.getElementById('av-del-li'),pt=document.getElementById('av-pick-t'),
  rmc=document.getElementById('rmcv'),cbtn=document.getElementById('cv-btn'),cbt=document.getElementById('cv-btn-t'),
  aerr=document.getElementById('av-err'),cerr=document.getElementById('cv-err'),MAX=5*1024*1024;
 var initials=@json($user->initials()),vcls='v{{ $user->id%2 }}',tAdd=@json(__('Tambah foto profil')),tEdit=@json(__('Ubah foto profil')),
  tCvAdd=@json(__('Pilih gambar')),tCvEdit=@json(__('Ubah atau hapus sampul')),tBig=@json(__('Ukuran gambar maksimal 5 MB.'));
 var hasCover={{ $user->cover ? 'true' : 'false' }};
 function cur(){return pick.querySelector('.lg-av')}
 function tooBig(inp,el){var f=inp.files[0];if(f&&f.size>MAX){inp.value='';el.textContent=tBig;el.hidden=false;return true}el.hidden=true;return false}
 document.getElementById('av-pick').addEventListener('click',function(){av.click()});
 document.getElementById('av-del').addEventListener('click',function(){
  av.value='';rm.value='1';var c=cur(),sp=document.createElement('span');sp.className='lg-av lg-big '+vcls;sp.textContent=initials;c.replaceWith(sp);
  delLi.hidden=true;pt.textContent=tAdd});
 av.addEventListener('change',function(){if(tooBig(av,aerr))return;var f=av.files[0];if(!f)return;var u=URL.createObjectURL(f),c=cur(),im;
  if(c.tagName==='IMG'){im=c}else{im=document.createElement('img');im.className='lg-av lg-big';im.alt='';c.replaceWith(im)}
  im.removeAttribute('onerror');im.src=u;rm.value='0';delLi.hidden=false;pt.textContent=tEdit});
 /* Sampul: belum ada -> langsung pilih berkas; sudah ada -> menu ubah / hapus */
 cbtn.addEventListener('click',function(){
  if(!hasCover){cv.click();return}
  window.bootstrap&&bootstrap.Dropdown.getOrCreateInstance(cbtn).toggle()});
 document.getElementById('cv-pick').addEventListener('click',function(){cv.click()});
 document.getElementById('cv-del').addEventListener('click',function(){
  cv.value='';rmc.value='1';box.style.removeProperty('--cv');box.classList.remove('has');hasCover=false;cbt.textContent=tCvAdd;cerr.hidden=true});
 cv.addEventListener('change',function(){if(tooBig(cv,cerr))return;var f=cv.files[0];if(!f)return;
  box.style.setProperty('--cv',"url('"+URL.createObjectURL(f)+"')");box.classList.add('has');rmc.value='0';hasCover=true;cbt.textContent=tCvEdit});
})();
</script>
@endsection
