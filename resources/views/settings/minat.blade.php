<h2>{{ __('Kelola Minat') }}</h2>
<form method="POST" action="{{ route('pengaturan.simpan') }}">@csrf @method('PUT')<input type="hidden" name="section" value="minat">
<div class="lg-card mb-3"><h3>{{ __('Kategori favorit') }}</h3><div class="lg-row">@foreach($cats as $c)<input type="checkbox" class="btn-check" name="interests[]" value="{{ $c }}" id="i{{ $loop->index }}" @checked(in_array($c,$u->setting('minat.interests',[])))><label class="lg-chip" for="i{{ $loop->index }}">{{ __($c) }}</label>@endforeach</div></div>
<div class="lg-card mb-3"><h3>{{ __('Minat yang dipelajari dari bacaanmu') }}</h3>
 
 @php $pc=$profile['category']??[]; $top=$pc?max($pc):1; @endphp
 @forelse(array_slice($pc,0,7,true) as $name=>$p)
  <div class="lg-interest"><div class="d-flex justify-content-between"><span>{{ $name }}</span><small class="text-muted">{{ \App\Support\Recommender::level($p/$top) }} · {{ round($p*100) }}%</small></div><div class="lg-bar"><i style="width:{{ max(3,round(100*$p/$top)) }}%"></i></div></div>
 @empty<p class="text-muted mb-0">{{ __('Belum ada data. Mulai baca, suka, atau simpan artikel agar rekomendasi makin pas.') }}</p>@endforelse
</div>
<button class="lg-k">{{ __('Simpan') }}</button></form>
