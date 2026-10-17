<a href="{{ route('artikel',$a) }}" class="lg-art text-decoration-none text-reset">
<div class="lg-ph" @if($a->coverUrl()) style="background:url('{{ $a->coverUrl() }}') center/cover" @endif></div>
<div><h3>{{ $a->title }}</h3><p>{{ $a->subtitle }}</p>
<div class="lg-meta"><span>{{ $a->user->name }}</span><span>{{ $a->category }}</span><span>{{ $a->reading_time }} menit baca</span>@if($a->access==='premium')<b>Plus</b>@endif
@if($a->hidden_at)<b class="text-danger">Disembunyikan</b>@elseif($a->status!=='published')<b>{{ ucfirst($a->status) }}</b>@endif</div></div></a>
