{{-- Satu baris kartu komunitas yang bisa digeser ke kiri/kanan (tidak turun ke bawah). --}}
<section class="lg-csec">
 <div class="lg-sechead"><h2>{{ $title }}</h2>
  <div class="lg-crow-nav" hidden><button type="button" data-dir="-1" aria-label="{{ __('Geser ke kiri') }}">&lsaquo;</button><button type="button" data-dir="1" aria-label="{{ __('Geser ke kanan') }}">&rsaquo;</button></div></div>
 @isset($hint)<p class="lg-hint">{{ $hint }}</p>@endisset
 @if($items->isEmpty())<p class="lg-hint">{!! $empty ?? '' !!}</p>
 @else<div class="lg-crow"><div class="lg-crow-track" tabindex="0">@foreach($items as $c)@include('communities._card',['c'=>$c])@endforeach</div></div>@endif
</section>
