@extends('layouts.app')
@section('title','lettersgo')
@section('bodyclass','lg-home feed-'.$tab)
@section('hero')
@unless($searching)<section class="lg-hero"><small>{{ __('RUANG BACA LETTERSGO') }}</small><h1>{{ __('Cerita yang tinggal lebih lama.') }}</h1><p>{{ __('Temukan tulisan, sudut pandang, dan suara yang dekat denganmu.') }}</p></section>@endunless
@endsection
@section('main')
<style>
html[data-theme="light"] body.lg-home.feed-for-you .lg-main article.lg-art{background:#FFFFFF!important;border:1px solid #D3D3D3!important;color:#5E442E!important}
html[data-theme="light"] body.lg-home.feed-for-you .lg-main article.lg-art *{color:#5E442E!important}
html[data-theme="light"] body.lg-home.feed-for-you .lg-main article.lg-art :is(.lg-cat,.lg-av){background:#FFEFB9!important;border-color:#FFEFB9!important;color:#5E442E!important}
html[data-theme="light"] body.lg-home.feed-for-you .lg-main article.lg-art .lg-foot{border-color:#D3D3D3!important}
</style>
@if($searching)
<div class="lg-tabs"><span class="lg-tab on">{{ $q!==''?__('Results for “:q”',['q'=>$q]):__('Topic: :name',['name'=>__($cat)]) }}</span><a class="lg-tab clear" href="{{ route('home') }}">{{ __('Clear') }}</a></div>
@foreach($authors as $s)@include('partials.who',['s'=>$s,'fol'=>$fol,'searchResult'=>true])@endforeach
@else
<nav class="lg-tabs" aria-label="{{ __('Feed') }}">
 <a class="lg-tab {{ $tab==='for-you'?'on':'' }}" href="{{ route('home') }}">{{ __('For you') }}</a>
 <a class="lg-tab {{ $tab==='featured'?'on':'' }}" href="{{ route('home',['tab'=>'featured']) }}">{{ __('Featured') }}</a>
 @auth<a class="lg-tab {{ $tab==='saved'?'on':'' }}" href="{{ route('home',['tab'=>'saved']) }}">{{ __('Saved') }}<span class="lg-badge" id="savedCount" data-n="{{ $savedCount }}">{{ $savedCount }}</span></a>@endauth
</nav>
@endif
@forelse($feed as $a)@include('partials.card',['hero'=>false,'a'=>$a,'showWhy'=>!$searching&&$tab==='for-you','fol'=>$fol,'ints'=>$ints])
@empty
<p class="lg-empty">@if($searching){{ __('No articles match your search.') }}@elseif($tab==='saved'){{ __('Nothing saved yet. Tap the bookmark on any article to keep it here.') }}@elseif($tab==='featured'){{ __('No featured articles yet.') }}@else{{ __('No articles yet.') }} @auth<a href="{{ route('tulis') }}">{{ __('Write the first one') }}</a>@endauth @endif</p>
@endforelse
<div class="mt-4">{{ $feed->links('pagination::bootstrap-5') }}</div>
@endsection
@section('panel')
<div class="lg-promo">
 <div class="top"><span class="ico">@include('partials.icon',['ic'=>'pen','sz'=>28,'sw'=>1.8])</span><span class="lbl">{{ __('Lettersgo Studio') }}</span></div>
 <h2>{{ __('Writing on lettersgo') }}</h2>
 <p>{{ __('Share thoughtful essays, field notes, and quiet reflections with readers who value depth over noise.') }}</p>
 <ul><li>{{ __('Clean, distraction-free editorial typography') }}</li><li>{{ __('Build a loyal readership around your ideas') }}</li></ul>
 <a class="lg-k big" href="{{ auth()->check()?route('tulis'):route('register') }}">{{ __('Start writing') }}</a>
</div>

@if($staff->count())
<section class="lg-sec"><h4 class="lg-sh"><i class="lg-bullet"></i>{{ __('Staff Picks') }}</h4>
 @foreach($staff as $p)
 <div class="lg-pk"><a class="au" href="{{ route('profil.show',$p->user) }}">@include('partials.avatar',['u'=>$p->user,'cls'=>'sm']){{ $p->user->name }}</a>
  <h5><a href="{{ route('artikel',$p) }}">{{ $p->title }}</a></h5>
  <small>{{ $p->created_at->format($p->created_at->isCurrentYear()?'M j':'M j, Y') }} · {{ $p->reading_time }} {{ __('min read') }}</small></div>
 @endforeach
 <a class="lg-more" href="{{ route('home',['tab'=>'featured']) }}">{{ __('See the full list') }}</a>
</section>
@endif

@if($trending->count())
<section class="lg-sec"><h4 class="lg-sh">@include('partials.icon',['ic'=>'trend','sz'=>20]){{ __('Trending on lettersgo') }}</h4>
 @foreach($trending as $i=>$p)
 <div class="lg-trending-row"><span class="no">{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span>
  <div><div class="by"><a href="{{ route('profil.show',$p->user) }}">{{ $p->user->name }}</a> <span>{{ __('in') }}</span> <a href="{{ route('home',['kategori'=>$p->category]) }}">{{ __($p->category) }}</a></div>
  <h5><a href="{{ route('artikel',$p) }}">{{ $p->title }}</a></h5></div></div>
 @endforeach
</section>
@endif

<section class="lg-sec"><h4 class="lg-sh">{{ __('Recommended topics') }}</h4>
 <div class="lg-topics">@foreach($cats as $c)<a class="lg-topic {{ $cat===$c?'on':'' }}" href="{{ in_array($c,config('lettersgo.categories'),true)?route('home',['kategori'=>$c]):route('home',['q'=>$c]) }}">{{ in_array($c,config('lettersgo.categories'),true)?__($c):$c }}</a>@endforeach</div>
</section>

@if($who->count())
<section class="lg-sec"><h4 class="lg-sh">{{ __('Who to follow') }}</h4>
 @foreach($who as $s)@include('partials.who',['s'=>$s,'fol'=>$fol])@endforeach
</section>
@endif
@endsection
