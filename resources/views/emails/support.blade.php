Pesan baru dari pengguna Lettersgo

Nomor    : #{{ $feedback->id }}
Jenis    : {{ $feedback->type }}
Dari     : {{ $feedback->user?->name }} <{{ $feedback->user?->email }}>
Waktu    : {{ $feedback->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
Lampiran : {{ $feedback->attachment ? 'ada (terlampir di email ini)' : 'tidak ada' }}

Judul:
{{ $feedback->title }}

Pesan:
{{ $feedback->message }}
