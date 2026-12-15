@extends('layouts.app')
@section('title',__('Komentar').' · '.$article->title)
@section('bodyclass','lg-reading lg-commentpage')
@section('main')
<div class="lg-crumb"><a href="{{ route('artikel',$article) }}">&lsaquo; {{ __('Kembali ke artikel') }}</a><span>/</span><b>{{ __('Komentar') }}</b></div>
<div class="lg-cp-title"><small>{{ __('Komentar untuk') }}</small><h1><a href="{{ route('artikel',$article) }}">{{ $article->title }}</a></h1></div>
<div class="lg-discussion lg-one">
<section class="lg-cbox blue"><h3>{{ __('Komentar') }}<span class="n">{{ $total }}</span></h3>
@auth @if($article->comments_on)<form method="POST" action="{{ route('komentar',$article) }}">@csrf<textarea class="lg-f" name="body" rows="3" required maxlength="2000" placeholder="{{ __('Tulis komentar') }}"></textarea><button class="lg-k">{{ __('Kirim') }}</button></form>@else<p class="mb-0">{{ __('Komentar dinonaktifkan penulis.') }}</p>@endif
@else<p class="mb-0"><a href="{{ route('login') }}">{{ __('Masuk') }}</a> {{ __('untuk berkomentar.') }}</p>@endauth
<div class="lg-cm-list">@forelse($comments as $c)@include('partials.comment',['c'=>$c,'article'=>$article,'likedIds'=>$likedIds])@empty<p class="lg-cm-empty">{{ __('Belum ada komentar. Jadilah yang pertama.') }}</p>@endforelse</div></section>
</div>
@endsection
@push('js')<script>
if(location.hash){var el=document.querySelector(location.hash);if(el)el.scrollIntoView({block:'center'})}
</script>@endpush
