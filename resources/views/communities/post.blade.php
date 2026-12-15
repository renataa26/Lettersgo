@php $au=auth()->user(); $mine=$au&&$au->id===$p->user_id; @endphp
<article class="lg-cpost" id="p{{ $p->id }}">
 <header>
  <a href="{{ route('profil.show',$p->user) }}">@include('partials.avatar',['u'=>$p->user])</a>
  <div><a class="n" href="{{ route('profil.show',$p->user) }}">{{ $p->user->name }}</a><small>{{ $p->created_at->diffForHumans() }}</small></div>
  <div class="dropdown lg-cm-more ms-auto">
   <button type="button" class="lg-ib" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Opsi lainnya') }}" title="{{ __('Opsi lainnya') }}">@include('partials.icon',['ic'=>'dots','sz'=>18])</button>
   <ul class="dropdown-menu dropdown-menu-end lg-menu lg-cm-menu">
    @if(!$mine)
     @auth<li><button type="button" class="dropdown-item lg-mi" onclick="document.getElementById('rp-postingan-{{ $p->id }}').showModal()"><span>{{ __('Laporkan') }}</span><span class="r">@include('partials.icon',['ic'=>'flag','sz'=>16])</span></button></li>
     @else<li><a class="dropdown-item lg-mi" href="{{ route('login') }}"><span>{{ __('Laporkan') }}</span><span class="r">@include('partials.icon',['ic'=>'flag','sz'=>16])</span></a></li>@endauth
    @endif
    <li><button type="button" class="dropdown-item lg-mi" data-share="{{ route('komunitas.show',$c) }}#p{{ $p->id }}" data-copied="{{ __('Tautan disalin') }}"><span>{{ __('Bagikan') }}</span><span class="r">@include('partials.icon',['ic'=>'share','sz'=>16])</span></button></li>
    @if($mine||$canMod)<li><form method="POST" action="{{ route('komunitas.post.hapus',[$c,$p]) }}" onsubmit="return confirm('{{ __('Hapus postingan ini?') }}')">@csrf @method('DELETE')<button class="dropdown-item lg-mi lg-mi-danger"><span>{{ __('Hapus') }}</span><span class="r">@include('partials.icon',['ic'=>'trash','sz'=>16])</span></button></form></li>@endif
   </ul>
  </div>
 </header>
 <p class="lg-cbody">{!! \App\Support\Mentions::render($p->body) !!}</p>
 @if($p->article&&$p->article->isLive())
  <a class="lg-cart" href="{{ route('artikel',$p->article) }}"><b>{{ $p->article->title }}</b><small>{{ $p->article->user->name }} · {{ $p->article->reading_time }} {{ __('menit baca') }}</small></a>
 @endif
 @auth @if(!$mine)@include('partials.report',['type'=>'postingan','id'=>$p->id,'bare'=>true])@endif @endauth
 <footer>
  @if($isMember)
   <form method="POST" action="{{ route('komunitas.post.suka',[$c,$p]) }}">@csrf<button class="lg-chipbtn {{ $p->liked?'on':'' }}" aria-pressed="{{ $p->liked?'true':'false' }}">{{ $p->liked?'♥':'♡' }} {{ $p->likes_count }}</button></form>
  @else<span class="lg-chipbtn static">♡ {{ $p->likes_count }}</span>@endif
  <details class="lg-ccm">
   <summary>{{ __('Komentar') }} ({{ $p->comments_count }})</summary>
   @foreach($p->comments->whereNull('parent_id')->sortBy('id') as $cm)@include('communities.comment',['cm'=>$cm,'p'=>$p,'c'=>$c,'canMod'=>$canMod,'isMember'=>$isMember])@endforeach
   @if($isMember)<form method="POST" action="{{ route('komunitas.post.komentar',[$c,$p]) }}" class="lg-cmtf">@csrf<input class="lg-f" name="body" maxlength="1000" required placeholder="{{ __('Tulis komentar') }}"><button class="lg-o">{{ __('Kirim') }}</button></form>@endif
  </details>
 </footer>
</article>
