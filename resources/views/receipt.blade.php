<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kwitansi #{{ $p->id }}</title>
<style>body{font:15px/1.6 system-ui,sans-serif;max-width:520px;margin:40px auto;padding:0 16px;color:#1b1b1b}h1{font:700 22px Georgia,serif;color:#493512}table{width:100%;border-collapse:collapse}td{padding:6px 0;border-bottom:1px solid #ddd}@media print{button{display:none}}</style></head><body>
<h1>Lettersgo: Kwitansi Pembayaran</h1><table>
<tr><td>Nomor</td><td>#{{ $p->id }}</td></tr><tr><td>Tanggal</td><td>{{ $p->created_at->format('d/m/Y') }}</td></tr>
<tr><td>Nama</td><td>{{ $p->user->name }} (&#64;{{ $p->user->username }})</td></tr><tr><td>Layanan</td><td>Langganan Plus 1 bulan</td></tr>
<tr><td>Metode</td><td>{{ $p->method }}</td></tr><tr><td>Jumlah</td><td><b>Rp{{ number_format($p->amount,0,',','.') }}</b></td></tr>
<tr><td>Status</td><td>{{ $p->label() }} ({{ $p->reviewed_at?->format('d/m/Y') }})</td></tr></table>
<p><button onclick="print()">Cetak</button></p></body></html>
