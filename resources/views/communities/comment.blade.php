@php
 $au=auth()->user();
 $isReply=(bool)$cm->parent_id;
 $mineC=$au&&$au->id===$cm->user_id;
 $canDelC=$au&&($mineC||$canMod);
@endphp
<div class="lg-cm {{ $isReply?'is-reply':'' }}" id="cm{{ $cm->id }}">
 <div class="lg-cm-head"><b>{{ $cm->user->name }}</b> <small>{{ $cm->created_at->diffForHumans() }}</small></div>
 <div class="lg-cm-body">{!! \App\Support\Mentions::render($cm->body) !!}</div>
 <div class="lg-cm-actions">
  @if($isMember)<button type="button" class="lg-ib" data-bs-toggle="collapse" data-bs-target="#cr{{ $cm->id }}" aria-label="{{ __('Balas') }}" title="{{ __('Balas') }}">@include('partials.icon',['ic'=>'comment','sz'=>18])</button>@endif
  <button type="button" class="lg-ib" data-share="{{ route('komunitas.show',$c) }}#cm{{ $cm->id }}" data-copied="{{ __('Tautan disalin') }}" aria-label="{{ __('Bagikan') }}" title="{{ __('Bagikan') }}">@include('partials.icon',['ic'=>'share','sz'=>18])</button>
  @if($canDelC||!$mineC)
  <div class="dropdown lg-cm-more">
   <button type="button" class="lg-ib" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Opsi lainnya') }}" title="{{ __('Opsi lainnya') }}">@include('partials.icon',['ic'=>'dots','sz'=>18])</button>
   <ul class="dropdown-menu lg-menu lg-cm-menu">
    @if(!$mineC)
     @auth<li><button type="button" class="dropdown-item lg-mi" onclick="document.getElementById('rp-pesan-{{ $cm->id }}').showModal()"><span>{{ __('Laporkan') }}</span><span class="r">@include('partials.icon',['ic'=>'flag','sz'=>16])</span></button></li>
     @else<li><a class="dropdown-item lg-mi" href="{{ route('login') }}"><span>{{ __('Laporkan') }}</span><span class="r">@include('partials.icon',['ic'=>'flag','sz'=>16])</span></a></li>@endauth
    @endif
    @if($canDelC)<li><form method="POST" action="{{ route('komunitas.komentar.hapus',[$c,$cm]) }}" onsubmit="return confirm('{{ __('Hapus komentar ini?') }}')">@csrf @method('DELETE')<button class="dropdown-item lg-mi lg-mi-danger"><span>{{ __('Hapus') }}</span><span class="r">@include('partials.icon',['ic'=>'trash','sz'=>16])</span></button></form></li>@endif
   </ul>
  </div>
  @endif
 </div>
 @auth @if(!$mineC)@include('partials.report',['type'=>'pesan','id'=>$cm->id,'bare'=>true])@endif @endauth
 @if($isMember)
 <form id="cr{{ $cm->id }}" class="collapse lg-cm-reply" method="POST" action="{{ route('komunitas.post.komentar',[$c,$p]) }}">@csrf<input type="hidden" name="parent_id" value="{{ $cm->id }}">
  <textarea class="lg-f" name="body" rows="3" required maxlength="1000" placeholder="{{ __('Tulis balasan') }}"></textarea><button class="lg-k">{{ __('Kirim balasan') }}</button></form>
 @endif
 @unless($isReply)@foreach($p->comments->where('parent_id',$cm->id)->sortBy('id') as $rp)@include('communities.comment',['cm'=>$rp,'p'=>$p,'c'=>$c,'canMod'=>$canMod,'isMember'=>$isMember])@endforeach @endunless
</div>
