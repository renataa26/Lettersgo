<div class="mb-3"><b>{{ $c->user->name }}</b> <small class="text-muted">{{ $c->created_at->diffForHumans() }}</small><br>{{ $c->body }}
@auth<div class="small d-flex gap-3 align-items-center">
@if($article->comments_on)<a data-bs-toggle="collapse" href="#r{{ $c->id }}" class="text-muted">Balas</a>@endif
@if(auth()->id()===$c->user_id||auth()->id()===$article->user_id||auth()->user()->isAdmin())
<form method="POST" action="{{ route('komentar.hapus',$c) }}" onsubmit="return confirm('Hapus komentar ini?')">@csrf @method('DELETE')<button class="btn btn-link btn-sm p-0 text-muted">Hapus</button></form>@endif
@include('partials.report',['type'=>'komentar','id'=>$c->id])</div>
<form id="r{{ $c->id }}" class="collapse mt-1" method="POST" action="{{ route('komentar',$article) }}">@csrf<input type="hidden" name="parent_id" value="{{ $c->id }}">
<input class="lg-f" name="body" required maxlength="2000" placeholder="Tulis balasan"><button class="lg-o">Kirim balasan</button></form>@endauth
@unless($c->parent_id)@foreach($c->replies->whereNull('hidden_at') as $rp)<div class="ms-4 mt-2">@include('partials.comment',['c'=>$rp,'article'=>$article])</div>@endforeach @endunless</div>
