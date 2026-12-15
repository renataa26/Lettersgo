@extends('layouts.app')
@section('title', __('Tentang Lettersgo'))
@section('bodyclass', 'lg-about-page')
@section('main')
<article class="lg-card lg-about-card">
    <p class="text-uppercase small mb-2">LETTERSGO</p>
    <h1>{{ __('Tentang Lettersgo') }}</h1>
    <p class="lg-sub">{{ __('Ruang untuk membaca, menulis, dan berbagi cerita.') }}</p>

    <section class="mt-4">
        <h2>{{ __('Ruang untuk setiap cerita') }}</h2>
        <p>Lettersgo adalah platform untuk menemukan bacaan, menulis cerita, dan bertukar gagasan dengan pembaca lain. Setiap orang dapat menjelajahi tulisan dari beragam sudut pandang, lalu menemukan cerita yang terasa dekat dengan dirinya. Kami ingin membuat pengalaman membaca dan menulis terasa nyaman, hangat, serta mudah diakses oleh siapa pun.</p>
    </section>
    <section class="mt-4">
        <h2>{{ __('Baca, tulis, dan temukan komunitas') }}</h2>
        <p>Jelajahi artikel dari berbagai penulis, simpan tulisan yang ingin dibaca kembali, atau mulai menerbitkan cerita sendiri. Kamu juga dapat bergabung dengan komunitas berdasarkan minat, berbagi rekomendasi, dan berdiskusi dengan pembaca lain. Komunitas Lettersgo memberi ruang bagi orang-orang dengan minat serupa untuk saling mendukung dan bertumbuh bersama.</p>
    </section>
    <section class="mt-4">
        <h2>{{ __('Cerita tumbuh bersama pembacanya') }}</h2>
        <p>Setiap tulisan dapat menjadi awal percakapan dan membuka cara pandang baru. Melalui komentar dan tanggapan, pembaca dapat menyampaikan apresiasi maupun ide dengan santun. Lettersgo menyediakan ruang untuk berbagi, belajar, dan tumbuh bersama sambil menjaga suasana yang saling menghargai.</p>
    </section>
</article>
@endsection
