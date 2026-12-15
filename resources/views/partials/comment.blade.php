@php $liked=in_array($c->id,$likedIds??[],true); $isReply=(bool)$c->parent_id; @endphp
<div class="lg-cm {{ $isReply?'is-reply':'' }}" id="c{{ $c->id }}">
 <div class="lg-cm-head"><b>{{ $c->user->name }}</b> <small>{{ $c->created_at->diffForHumans() }}</small></div>
 <div class="lg-cm-body">{!! \App\Support\Mentions::render($c->body) !!}</div>
 <div class="lg-cm-actions">
  @auth
  <form method="POST" action="{{ route('komentar.suka',$c) }}">@csrf<button class="lg-ib {{ $liked?'on':'' }}" aria-label="{{ $liked?__('Batal suka'):__('Suka') }}" title="{{ $liked?__('Batal suka'):__('Suka') }}">@include('partials.icon',['ic'=>'heart','sz'=>18,'cl'=>$liked?'fill':''])<span>{{ $c->likers_count?:'' }}</span></button></form>
  @if($article->comments_on)<button type="button" class="lg-ib" data-bs-toggle="collapse" data-bs-target="#r{{ $c->id }}" aria-label="{{ __('Balas') }}" title="{{ __('Balas') }}">@include('partials.icon',['ic'=>'comment','sz'=>18])</button>@endif
  @else
  <a class="lg-ib" href="{{ route('login') }}" aria-label="{{ __('Suka') }}" title="{{ __('Suka') }}">@include('partials.icon',['ic'=>'heart','sz'=>18])<span>{{ $c->likers_count?:'' }}</span></a>
  @endauth
  <button type="button" class="lg-ib" data-share="{{ route('komentar.halaman',$article) }}#c{{ $c->id }}" data-copied="{{ __('Tautan disalin') }}" aria-label="{{ __('Bagikan') }}" title="{{ __('Bagikan') }}">@include('partials.icon',['ic'=>'share','sz'=>18])</button>
  @php $canDel=auth()->check()&&(auth()->id()===$c->user_id||auth()->id()===$article->user_id); $canRep=!auth()->check()||auth()->id()!==$c->user_id; @endphp
  @if($canDel||$canRep)
  <div class="dropdown lg-cm-more">
   <button type="button" class="lg-ib" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Opsi lainnya') }}" title="{{ __('Opsi lainnya') }}">@include('partials.icon',['ic'=>'dots','sz'=>18])</button>
   <ul class="dropdown-menu lg-menu lg-cm-menu">
    @auth
    @if($canRep)<li><button type="button" class="dropdown-item lg-mi" onclick="document.getElementById('rp-komentar-{{ $c->id }}').showModal()"><span>{{ __('Laporkan') }}</span><span class="r">@include('partials.icon',['ic'=>'flag','sz'=>16])</span></button></li>@endif
    @if($canDel)<li><form method="POST" action="{{ route('komentar.hapus',$c) }}" onsubmit="return confirm('{{ __('Hapus komentar ini?') }}')">@csrf @method('DELETE')<button class="dropdown-item lg-mi lg-mi-danger"><span>{{ __('Hapus') }}</span><span class="r">@include('partials.icon',['ic'=>'trash','sz'=>16])</span></button></form></li>@endif
    @else
    <li><a class="dropdown-item lg-mi" href="{{ route('login') }}"><span>{{ __('Laporkan') }}</span><span class="r">@include('partials.icon',['ic'=>'flag','sz'=>16])</span></a></li>
    @endauth
   </ul>
  </div>
  @endif
 </div>
@auth @if(auth()->id()!==$c->user_id)@include('partials.report',['type'=>'komentar','id'=>$c->id,'bare'=>true])@endif @endauth
 @auth @if($article->comments_on)
 <form id="r{{ $c->id }}" class="collapse lg-cm-reply" method="POST" action="{{ route('komentar',$article) }}">@csrf<input type="hidden" name="parent_id" value="{{ $c->id }}">
  <textarea class="lg-f" name="body" rows="3" required maxlength="2000" placeholder="{{ __('Tulis balasan') }}"></textarea><button class="lg-k">{{ __('Kirim balasan') }}</button></form>
 @endif @endauth
 @unless($isReply)@foreach($c->replies->whereNull('hidden_at') as $rp)@include('partials.comment',['c'=>$rp,'article'=>$article,'likedIds'=>$likedIds??[]])@endforeach @endunless
</div>
