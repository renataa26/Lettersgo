@if($offerRead)
<div class="lg-offer">
 <span class="tag">{{ __('Baca hari ini') }}</span>
 <h3>{{ \Illuminate\Support\Str::limit($offerRead->title,60) }}</h3>
 <p>{{ $offerRead->user->name }} · {{ $offerRead->reading_time }} {{ __('menit baca') }}@if($offerRead->access==='premium') · <b>Plus</b>@endif</p>
 <a class="lg-k" href="{{ route('artikel',$offerRead) }}">{{ __('Baca artikel') }}</a>
</div>
@endif
@if($offerPlus)
<div class="lg-offer plus">
 <span class="tag">Plus</span>
 <h3>{{ __('Berlangganan Plus') }}</h3>
 <p>{{ __('Baca semua artikel premium dan dukung penulis favoritmu') }}, Rp{{ number_format(config('lettersgo.plus_price'),0,',','.') }}/{{ __('bulan') }}.</p>
 @auth<a class="lg-k" href="{{ route('pengaturan','pembayaran') }}">{{ __('Berlangganan sekarang') }}</a>
 @else<a class="lg-k" href="{{ route('register') }}">{{ __('Daftar untuk berlangganan') }}</a>@endauth
</div>
@endif
@if($offerFollow->count())
<div class="lg-offer">
 <span class="tag">{{ __('Ikuti penulis') }}</span>
 @foreach($offerFollow as $s)
 <div class="who"><a href="{{ route('profil.show',$s) }}">@include('partials.avatar',['u'=>$s])<span class="n">{{ $s->name }}</span></a>
 @auth<form method="POST" action="{{ route('ikuti',$s) }}">@csrf<button class="lg-o">{{ __('Ikuti') }}</button></form>
 @else<a class="lg-o" href="{{ route('login') }}">{{ __('Ikuti') }}</a>@endauth</div>
 @endforeach
</div>
@endif
