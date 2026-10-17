@auth<div class="dropdown d-inline"><button type="button" class="btn btn-link btn-sm p-0 text-muted" data-bs-toggle="dropdown">Laporkan</button>
<form method="POST" action="{{ route('laporan') }}" class="dropdown-menu p-3" style="width:260px">@csrf
<input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $id }}">
<textarea class="lg-f" name="reason" required maxlength="500" placeholder="Alasan laporan"></textarea><button class="lg-k">Kirim laporan</button></form></div>@endauth
