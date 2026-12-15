@extends('layouts.app')
@section('title',$c->name)
@section('main')
@php $tone=abs(crc32((string)$c->category))%4; $au=auth()->user(); $isOwner=$au&&($au->id===$c->owner_id); @endphp
<a class="lg-more" href="{{ route('komunitas') }}">&larr; {{ __('Komunitas') }}</a>
<div class="lg-chead mt-2">
 <div class="lg-ccover t{{ $tone }}" @if($c->coverUrl()) style="background-image:url('{{ $c->coverUrl() }}')" @endif></div>
 <div class="lg-cinfo">
  <div class="lg-ctitle"><span class="lg-cat">{{ __($c->category) }}</span><h1>{{ $c->name }}</h1>
   <div class="lg-meta"><span class="lg-st">@include('partials.icon',['ic'=>'users','sz'=>16]) {{ number_format($c->members_count,0,',','.') }} {{ __('anggota') }}</span><span>{{ number_format($c->posts_count,0,',','.') }} {{ __('postingan') }}</span></div></div>
  <div class="lg-cact">
   @auth
    @if($isMember)
     @if($role==='owner')<span class="lg-pill">{{ __('Pemilik') }}</span>
     @else<form method="POST" action="{{ route('komunitas.keluar',$c) }}" onsubmit="return confirm('{{ __('Keluar dari komunitas ini?') }}')">@csrf @method('DELETE')<button class="lg-o">{{ __('Keluar') }}</button></form>@endif
    @else<form method="POST" action="{{ route('komunitas.gabung',$c) }}">@csrf<button class="lg-k">{{ __('Bergabung') }}</button></form>@endif
    @if($isOwner)<a class="lg-o" href="{{ route('komunitas.ubah',$c) }}">{{ __('Ubah') }}</a>@endif
   @else<a class="lg-k" href="{{ route('login') }}">{{ __('Bergabung') }}</a>@endauth
  </div>
 </div>
 <p class="lg-cdesc">{{ $c->description }}</p>
</div>

<ul class="nav nav-pills my-3">
 <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#cfeed">{{ __('Feed') }}</button></li>
 <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#cmembers">{{ __('Anggota') }} ({{ $members->count() }})</button></li>
</ul>
<div class="tab-content">
 <div class="tab-pane show active" id="cfeed">
  @if($isMember)
   <form method="POST" action="{{ route('komunitas.post',$c) }}" class="lg-composer">@csrf
    <textarea class="lg-f" name="body" rows="3" maxlength="2000" required placeholder="{{ __('Bagikan sesuatu dengan komunitas...') }}"></textarea>
    <div class="lg-composer-row">
     @if($myArticles->count())<select class="lg-f" name="article_id" aria-label="{{ __('Lampirkan artikelmu') }}"><option value="">{{ __('Lampirkan artikelmu (opsional)') }}</option>@foreach($myArticles as $a)<option value="{{ $a->id }}">{{ \Illuminate\Support\Str::limit($a->title,60) }}</option>@endforeach</select>@endif
     <button class="lg-k">{{ __('Kirim') }}</button>
    </div>
   </form>
  @else
   <div class="lg-card lg-joinnote mb-3">{{ __('Bergabung untuk memposting, menyukai, dan berkomentar di komunitas ini.') }}</div>
  @endif
  @forelse($posts as $p)@include('communities.post',['p'=>$p,'c'=>$c,'canMod'=>$canMod,'isMember'=>$isMember])
  @empty<p class="lg-empty">{{ __('Belum ada postingan. Mulai percakapan pertama.') }}</p>@endforelse
 </div>
 <div class="tab-pane" id="cmembers">
  @foreach($members as $m)
   @php $mr=$m->pivot->role; @endphp
   <div class="lg-mem">
    <a href="{{ route('profil.show',$m) }}">@include('partials.avatar',['u'=>$m])</a>
    <div class="t"><a class="n" href="{{ route('profil.show',$m) }}">{{ $m->name }}</a><small>&#64;{{ $m->username }} · {{ __('bergabung') }} {{ $m->pivot->created_at?->diffForHumans() }}</small></div>
    @if($mr!=='member')<span class="lg-pill">{{ $mr==='owner'?__('Pemilik'):__('Moderator') }}</span>@endif
    <div class="lg-memact">
     @if($au&&$mr==='moderator'&&$au->id===$m->id)<form method="POST" action="{{ route('komunitas.lepas',$c) }}" onsubmit="return confirm('{{ __('Lepas peran moderator?') }}')">@csrf @method('PUT')<button class="lg-ghost">{{ __('Lepas peran moderator') }}</button></form>@endif
     @if($isOwner&&$mr!=='owner')<form method="POST" action="{{ route('komunitas.peran',[$c,$m]) }}">@csrf @method('PUT')<input type="hidden" name="role" value="{{ $mr==='moderator'?'member':'moderator' }}"><button class="lg-ghost">{{ $mr==='moderator'?__('Cabut moderator'):__('Jadikan moderator') }}</button></form>@endif
     @if($canMod&&$mr!=='owner'&&($mr==='member'||$isOwner))<form method="POST" action="{{ route('komunitas.keluarkan',[$c,$m]) }}" onsubmit="return confirm('{{ __('Keluarkan anggota ini?') }}')">@csrf @method('DELETE')<button class="lg-ghost danger">{{ __('Keluarkan') }}</button></form>@endif
    </div>
   </div>
  @endforeach
 </div>
</div>
@endsection
@section('panel')
<section class="lg-sec"><h4 class="lg-sh">{{ __('Aturan komunitas') }}</h4>
 @if(count($c->ruleList()))<ol class="lg-rules">@foreach($c->ruleList() as $r)<li>{{ $r }}</li>@endforeach</ol>
 @else<p class="text-muted">{{ __('Pemilik belum menulis aturan khusus. Tetap saling menghormati.') }}</p>@endif
</section>
<section class="lg-sec"><h4 class="lg-sh">{{ __('Pemilik dan moderator') }}</h4>
 @foreach($staff as $m)
  <div class="lg-who"><a href="{{ route('profil.show',$m) }}">@include('partials.avatar',['u'=>$m])</a>
   <div><a class="n" href="{{ route('profil.show',$m) }}">{{ $m->name }}</a><p>{{ $m->pivot->role==='owner'?__('Pemilik'):__('Moderator') }}</p></div></div>
 @endforeach
</section>
<section class="lg-sec"><h4 class="lg-sh">{{ __('Tentang') }}</h4>
 <p class="text-muted mb-1">{{ __('Dibuat') }} {{ $c->created_at->translatedFormat('d F Y') }}</p>
 <p class="text-muted">{{ __('Aktivitas terakhir') }} {{ ($c->last_activity_at??$c->created_at)->diffForHumans() }}</p>
</section>
@endsection
@push('js')<script>
(function(){
 /* Tautan #cmID / #pID: buka daftar komentar yang menampung lalu gulir ke sana. */
 function openHash(){var h=location.hash;if(!/^#(cm|p)\d+$/.test(h))return;var el=document.querySelector(h);if(!el)return;
  var d=el.closest('details');while(d){d.open=true;d=d.parentElement?d.parentElement.closest('details'):null}
  el.scrollIntoView({block:'center'})}
 openHash();addEventListener('hashchange',openHash);
})();
</script>@endpush
