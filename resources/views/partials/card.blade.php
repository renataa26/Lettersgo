@php
 $au=auth()->user();
 $likes=$a->likers_count??$a->likers()->count();
 $liked=$au?$a->likers()->where('users.id',$au->id)->exists():false;
 $coms=$a->comments_count??$a->comments()->whereNull('hidden_at')->where('is_feedback',false)->count();
 $saved=isset($a->saved)?(bool)$a->saved:($au?$au->saves()->whereKey($a->id)->exists():false);
 $why=null; $rm=$recMeta[$a->id]??null;
 if(!empty($showWhy)&&$rm){
  if($rm['why']==='follow') $why=__('Karena kamu mengikuti :name',['name'=>$a->user->name]);
  elseif($rm['why']==='interest') $why=filled($a->category)?__('Cocok :p% dengan minatmu di :name',['p'=>max(1,(int)$rm['match']),'name'=>$a->category]):__('Cocok :p% dengan topik pilihanmu',['p'=>max(1,(int)$rm['match'])]);
  elseif($rm['why']==='explore'&&filled($a->category)) $why=__('Untuk menjelajah topik baru: :name',['name'=>$a->category]);
  elseif($rm['why']==='popular'&&filled($a->category)) $why=__('Sedang ramai dibaca di :name',['name'=>$a->category]);
  elseif(filled($a->category)) $why=__('Terbaru di :name',['name'=>$a->category]);
 } elseif(!empty($showWhy)){
  if($au&&in_array($a->user_id,$fol??[])) $why=__('Because you follow :name',['name'=>$a->user->name]);
  elseif(filled($a->category)&&$au&&in_array($a->category,$ints??[])) $why=__('Because you follow :name',['name'=>$a->category]);
  elseif(filled($a->category)) $why=__('Latest in :name',['name'=>$a->category]);
 }
 if(!filled($a->category)&&!($rm&&($rm['why']??null)==='follow')) $why=null;
 $star=$a->requiresPlus();
@endphp
<article class="lg-art {{ !empty($hero)?'hero':'' }}">
 @if($why)<div class="lg-why">{{ $why }}</div>@endif
 <div class="lg-arttop">
  <div class="lg-by"><a href="{{ route('profil.show',$a->user) }}" tabindex="-1" aria-hidden="true">@include('partials.avatar',['u'=>$a->user])</a><a href="{{ route('profil.show',$a->user) }}">{{ $a->user->name }}</a></div>
  @if(filled($a->category))<a class="lg-cat" href="{{ route('home',['kategori'=>$a->category]) }}">{{ __($a->category) }}</a>@endif
 </div>
 <div class="lg-art-body {{ $a->coverUrl()?'has-cover':'' }}">
  <div class="lg-art-text"><h3><a href="{{ route('artikel',$a) }}">{{ $a->title }}</a></h3>@if($a->subtitle)<p>{{ $a->subtitle }}</p>@endif</div>
  @include('partials.thumb',['a'=>$a])
 </div>
 <div class="lg-foot">
  <div class="lg-stats">
   @if($a->pinned)<span class="lg-pin" title="{{ __('Disematkan') }}">@include('partials.icon',['ic'=>'pin','sz'=>16,'sw'=>1.9])</span>@endif
   @if($star)<span class="lg-premium-tag" title="{{ __('Artikel Premium · berlangganan Plus') }}"><span class="lg-star" aria-hidden="true">✦</span><span>{{ __('Premium') }}</span></span>@endif
   <span>{{ $a->created_at->format($a->created_at->isCurrentYear()?'M j':'M j, Y') }}</span>
   @auth<form method="POST" action="{{ route('suka',$a) }}" class="lg-like-wrap">@csrf<button type="submit" class="lg-st lg-like-ctl {{ $liked?'on':'' }}" aria-label="{{ $liked?__('Batal suka'):__('Suka') }}" title="{{ $liked?__('Batal suka'):__('Suka') }}" aria-pressed="{{ $liked?'true':'false' }}">@include('partials.icon',['ic'=>'like','sz'=>16,'cl'=>$liked?'fill':'']) {{ \App\Support\Fmt::k($likes) }}</button></form>
   @else<a class="lg-st lg-like-ctl" href="{{ route('login') }}" aria-label="{{ __('Masuk untuk menyukai') }}" title="{{ __('Masuk untuk menyukai') }}">@include('partials.icon',['ic'=>'like','sz'=>16]) {{ \App\Support\Fmt::k($likes) }}</a>@endauth
   <span class="lg-st" title="{{ __('Comments') }}">{{ \App\Support\Fmt::k($coms) }} {{ __('komentar') }}</span>
   @if($a->hidden_at)<b class="text-danger">{{ __('Disembunyikan') }}</b>@elseif($a->status!=='published')<b>{{ ucfirst($a->status) }}</b>@endif
  </div>
  <div class="lg-end">
   @auth<button type="button" class="lg-bm" data-save="{{ route('simpan',$a) }}" aria-pressed="{{ $saved?'true':'false' }}" aria-label="{{ __('Save') }}">@include('partials.icon',['ic'=>'bookmark','sz'=>20])</button>
   @else<a class="lg-bm" href="{{ route('login') }}" aria-label="{{ __('Save') }}">@include('partials.icon',['ic'=>'bookmark','sz'=>20])</a>@endauth
  </div>
 </div>
</article>
