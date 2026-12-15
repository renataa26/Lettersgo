@if($a->coverUrl())<a class="lg-thumb" href="{{ route('artikel',$a) }}" tabindex="-1" aria-hidden="true"><img src="{{ $a->coverUrl() }}" alt="" loading="lazy"></a>@endif
