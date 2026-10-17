<?php
return [
 'categories'=>['Lifestyle','Pendidikan','Teknologi','Sastra','Opini','Self-improvement','Cerita personal'],
 'plus_price'=>39000, 'author_share'=>0.70, 'platform_share'=>0.30, 'min_withdraw'=>50000,
 // Rekening e-wallet admin tempat pengguna mentransfer biaya Plus. Isi EWALLET_NAME di .env (atas nama).
 'ewallet'=>['number'=>env('EWALLET_NUMBER','085755207358'),'name'=>env('EWALLET_NAME'),'methods'=>['GoPay','DANA','OVO']],
 // [label, domain yang diizinkan]. Domain kosong = bebas (mis. tautan buku).
 'socials'=>['facebook'=>['Facebook',['facebook.com','fb.com']],'instagram'=>['Instagram',['instagram.com']],'tiktok'=>['TikTok',['tiktok.com']],
  'youtube'=>['YouTube',['youtube.com','youtu.be']],'linkedin'=>['LinkedIn',['linkedin.com']],'bluesky'=>['Bluesky',['bsky.app']],
  'reddit'=>['Reddit',['reddit.com']],'soundcloud'=>['SoundCloud',['soundcloud.com']],'bandcamp'=>['Bandcamp',['bandcamp.com']],
  'buku'=>['Buku',[]],'x'=>['X',['x.com','twitter.com']]],
];
