@php
 $img=$c->cover?url('/media/'.$c->cover):null;
 $av=($c->avatar??null)?url('/media/'.$c->avatar):null;
 $m=null;
 foreach(['match','match_percent','match_pct','percent','persen','cocok'] as $k){$v=$c->getAttribute($k);if(is_numeric($v)){$m=(int)round(($v>0&&$v<=1&&!is_int($v))?$v*100:$v);break;}}
 $init=mb_strtoupper(mb_substr($c->name,0,1));
@endphp
<a class="lg-com" href="{{ route('komunitas.show',$c) }}">
 <div class="lg-com-top">
  <div class="lg-com-cover t{{ $c->id%4 }}">@if($img)<img src="{{ $img }}" alt="" loading="lazy" onerror="this.remove()">@endif</div>
  <span class="lg-com-av">@if($av)<img src="{{ $av }}" alt="" loading="lazy" onerror="this.replaceWith(document.createTextNode('{{ $init }}'))">@else{{ $init }}@endif</span>
 </div>
 <div class="lg-com-body">
  <span class="lg-cat">{{ __($c->category) }}</span>
  <h3>{{ $c->name }}</h3>
  <p>{{ \Illuminate\Support\Str::limit($c->description,110) }}</p>
  <div class="lg-com-meta"><span class="d-inline-flex align-items-center gap-2">@include('partials.icon',['ic'=>'users','sz'=>17]){{ number_format((int)$c->members_count,0,',','.') }} {{ __('anggota') }}</span>@if($m!==null)<span class="lg-match">{{ __('Cocok :p%',['p'=>$m]) }}</span>@endif</div>
 </div>
</a>
