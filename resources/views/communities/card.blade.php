@php $tone=abs(crc32((string)$c->category))%4; @endphp
<a class="lg-com" href="{{ route('komunitas.show',$c) }}">
 <div class="lg-com-cover t{{ $tone }}" @if($c->coverUrl()) style="background-image:url('{{ $c->coverUrl() }}')" @endif></div>
 <div class="lg-com-body">
  <span class="lg-cat">{{ __($c->category) }}</span>
  <h3>{{ $c->name }}</h3>
  <p>{{ \Illuminate\Support\Str::limit($c->description,96) }}</p>
  <div class="lg-com-meta">
   <span class="lg-st">@include('partials.icon',['ic'=>'users','sz'=>16]) {{ \App\Support\Fmt::k($c->members_count) }} {{ __('anggota') }}</span>
   @if(!empty($showMatch)&&isset($c->rec_match)&&$c->rec_match>0)<span class="lg-match" title="{{ __('Kecocokan dengan minat bacamu') }}">{{ __('Cocok :p%',['p'=>$c->rec_match]) }}</span>@endif
  </div>
 </div>
</a>
