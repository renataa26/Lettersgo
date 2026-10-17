@extends('layouts.app')
@section('main')<h1>Aktivitas</h1>
<ul class="nav nav-pills my-3">@foreach(['Notifikasi','Disukai','Komentar','Disimpan','Mengikuti'] as $i=>$t)<li class="nav-item"><button class="nav-link {{ $i?'':'active' }}" data-bs-toggle="pill" data-bs-target="#a{{ $i }}">{{ $t }}</button></li>@endforeach</ul>
<div class="tab-content">
<div class="tab-pane show active" id="a0">@forelse($notifs as $n)<div class="lg-card mb-2 {{ $n->read_at?'':'border-warning' }}">@if($n->article)<a class="text-reset text-decoration-none" href="{{ route('artikel',$n->article) }}">{{ $n->text() }}</a>@else{{ $n->text() }}@endif<br><small class="text-muted">{{ $n->created_at->diffForHumans() }}</small></div>@empty<p>Belum ada notifikasi.</p>@endforelse</div>
<div class="tab-pane" id="a1">@forelse($likes as $a)<div class="lg-card mb-2"><a class="text-reset" href="{{ route('artikel',$a) }}">{{ $a->title }}</a><br><small class="text-muted">Disukai {{ $a->pivot->created_at?->diffForHumans() }}</small></div>@empty<p>Belum ada artikel disukai.</p>@endforelse</div>
<div class="tab-pane" id="a2">@forelse($comments as $c)<div class="lg-card mb-2">{{ $c->body }}<br><small class="text-muted">di <a href="{{ route('artikel',$c->article) }}">{{ $c->article->title }}</a> · {{ $c->created_at->diffForHumans() }}</small></div>@empty<p>Belum ada komentar.</p>@endforelse</div>
<div class="tab-pane" id="a3">@forelse($saves as $a)<div class="lg-card mb-2"><a class="text-reset" href="{{ route('artikel',$a) }}">{{ $a->title }}</a></div>@empty<p>Belum ada artikel tersimpan.</p>@endforelse</div>
<div class="tab-pane" id="a4">@forelse($follows as $p)<div class="lg-card mb-2"><a class="text-reset" href="{{ route('profil.show',$p) }}">{{ $p->name }}</a> <small class="text-muted">diikuti {{ $p->pivot->created_at?->diffForHumans() }}</small></div>@empty<p>Belum mengikuti siapa pun.</p>@endforelse</div>
</div>@endsection
