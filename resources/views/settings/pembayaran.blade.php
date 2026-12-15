<h2>{{ __('Pembayaran dan Langganan') }}</h2>

@php
    $mt = \App\Support\Midtrans::configured();
    $prod = \App\Support\Midtrans::production();
    $price = number_format(config('lettersgo.plus_price'), 0, ',', '.');
@endphp

<div class="lg-card mb-3">
    <h3>{{ __('Status langganan') }}</h3>

    @if($sub)
        <span class="lg-pill">{{ __('Plus aktif') }}</span>
        <p class="mt-2 mb-1">
            {{ __('Aktif sampai') }}
            <b>{{ $sub->ends_at->format('d M Y') }}</b>.
        </p>

        <form method="POST"
              action="{{ route('plus.batal') }}"
              onsubmit="return confirm(@json(__('Batalkan langganan sekarang? Akses Plus akan dihentikan saat ini dan pembayaran tidak dikembalikan.')))">
            @csrf
            <button class="lg-o">{{ __('Batalkan langganan') }}</button>
        </form>
    @else
        <span class="lg-pill">{{ __('Free') }}</span>
    @endif
</div>

<div class="lg-grid mb-3">
    <div class="lg-card">
        <h3>{{ __('Free') }}</h3>
        <p>{{ __('Rp0 per bulan') }}</p>
        <ul class="small mb-0">
            <li>{{ __('Baca semua artikel publik') }}</li>
            <li>{{ __('Menulis dan menerbitkan artikel') }}</li>
            <li>{{ __('Ikuti penulis, komentar, dan koleksi') }}</li>
        </ul>
    </div>

    <div class="lg-card lg-plus">
        <h3>Plus</h3>
        <p>Rp{{ $price }} {{ __('per bulan') }}</p>
        <ul class="small mb-0">
            <li>{{ __('Baca artikel premium') }}</li>
            <li>{{ __('70% pembayaran dibagi ke penulis berdasarkan pembaca') }}</li>
            <li>{{ __('Mendukung penulis favoritmu') }}</li>
        </ul>
    </div>
</div>

<div class="lg-card mb-3">
    <h3>{{ __('Bayar langganan Plus') }}</h3>

    <p>
        {{ __('Bayar Plus') }}
        <b>Rp{{ $price }}</b>
        {{ __('untuk 1 bulan lewat kartu, transfer bank/Virtual Account, GoPay, QRIS, dan metode lain yang tersedia. Langganan aktif otomatis begitu pembayaran berhasil.') }}
    </p>

    @unless($mt)
        <div class="alert alert-warning">
            {{ __('Layanan pembayaran belum dikonfigurasi. Hubungi pengelola.') }}
        </div>
    @endunless

    @if($sub)
        <div class="alert alert-warning">{{ __('Masa berlangganan Anda masih aktif.') }}</div>
    @else
    @if($pending)
        <div class="alert alert-warning">
            {{ __('Ada transaksi yang belum selesai. Tekan tombol di bawah untuk melanjutkannya atau cek statusnya.') }}
        </div>
    @endif

    <button type="button"
            class="lg-k"
            id="paybtn"
            @disabled(!$mt)>
        {{ $pending ? __('Lanjutkan pembayaran') : 'Bayar Plus sekarang' }}
    </button>

    <div id="paymsg" class="small mt-2" role="status"></div>
    @endif
</div>

<div class="lg-card">
    <h3>{{ __('Riwayat transaksi') }}</h3>

    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th>{{ __('Tanggal') }}</th>
                    <th>{{ __('Jenis') }}</th>
                    <th>{{ __('Nominal') }}</th>
                    <th>{{ __('Metode') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Bukti') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $p)
                    <tr>
                        <td>{{ $p->created_at->format('d/m/Y') }}</td>
                        <td>
                            {{ __('Langganan Plus 1 bulan') }}
                            @if($p->order_id)
                                <br>
                                <small class="text-muted">{{ $p->order_id }}</small>
                            @endif
                        </td>
                        <td>Rp{{ number_format($p->amount, 0, ',', '.') }}</td>
                        <td>
                            {{ $p->method }}
                            @if($p->payment_type)
                                <br>
                                <small class="text-muted">
                                    {{ str_replace('_', ' ', $p->payment_type) }}
                                </small>
                            @endif
                        </td>
                        <td>
                            {{ $p->label() }}
                            @if($p->note)
                                <br>
                                <small class="text-muted">{{ $p->note }}</small>
                            @endif
                        </td>
                        <td>
                            @if($p->proof)
                                <a href="{{ route('pembayaran.bukti', $p) }}" target="_blank">
                                    {{ __('Bukti') }}
                                </a>
                            @endif

                            @if($p->status === 'approved')
                                @if($p->proof) · @endif
                                <a href="{{ route('pembayaran.kwitansi', $p) }}" target="_blank">
                                    {{ __('Kwitansi') }}
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">{{ __('Belum ada transaksi.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="lg-pay"
     id="lgPay"
     hidden
     role="dialog"
     aria-modal="true"
     aria-labelledby="lgPayT">

    <div class="lg-pay-card">
        <div class="lg-pay-head">
            <div class="lg-pay-brand">
                <img class="lg-pay-mark lg-pay-mark-l"
                     src="{{ asset('img/logo-mark-light.png') }}"
                     alt=""
                     width="34"
                     height="30"
                     aria-hidden="true">

                <img class="lg-pay-mark lg-pay-mark-d"
                     src="{{ asset('img/logo-mark-dark.png') }}"
                     alt=""
                     width="34"
                     height="30"
                     aria-hidden="true">

                <span>lettersgo</span>
            </div>

            <button type="button"
                    class="lg-pay-x"
                    id="lgPayX"
                    aria-label="{{ __('Tutup') }}">
                <svg viewBox="0 0 24 24"
                     width="20"
                     height="20"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2.2"
                     stroke-linecap="round"
                     aria-hidden="true">
                    <path d="M6 6l12 12M18 6 6 18"/>
                </svg>
            </button>
        </div>

        <div class="lg-pay-sum">
            <div>
                <small>{{ __('Langganan Plus 1 bulan') }}</small>
                <b id="lgPayT">Rp{{ $price }}</b>
            </div>
            <span class="lg-pill">Plus</span>
        </div>

        <div class="lg-pay-body">
            <div class="lg-pay-load">
                {{ __('Menyiapkan pembayaran…') }}
            </div>
            <div id="lg-snap" class="lg-pay-embed"></div>
        </div>

        <p class="lg-pay-note">
            <svg viewBox="0 0 24 24"
                 width="14"
                 height="14"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">
                <rect x="5" y="11" width="14" height="9" rx="2"/>
                <path d="M8 11V8a4 4 0 0 1 8 0v3"/>
            </svg>
            {{ __('Pembayaran diproses dengan aman oleh Midtrans.') }}
        </p>
    </div>
</div>

@push('js')
    @if($mt)
        <script src="{{ \App\Support\Midtrans::snapJs() }}"
                data-client-key="{{ config('services.midtrans.client_key') }}">
        </script>
    @endif

    <script>
    (function () {
        const b = document.getElementById('paybtn');
        const m = document.getElementById('paymsg');

        if (!b) return;

        const csrf = document.querySelector('meta[name=csrf-token]').content;

        const H = {
            'X-CSRF-TOKEN': csrf,
            'Accept': 'application/json'
        };

        const say = (message, color) => {
            m.textContent = message;
            m.className = 'small mt-2 ' + (color || '');
        };

        const modal = document.getElementById('lgPay');
        const box = document.getElementById('lg-snap');
        const root = document.documentElement;

        if (modal) {
            document.body.appendChild(modal);
        }

        async function sync(id) {
            say('Memeriksa status pembayaran…');

            try {
                const response = await fetch('/pembayaran/' + id + '/status', {
                    method: 'POST',
                    headers: H
                });

                const data = await response.json();

                if (data.status === 'approved') {
                    say(
                        @json(__('Pembayaran berhasil. Plus aktif!')),
                        'text-success'
                    );

                    setTimeout(() => location.reload(), 900);

                } else if (data.status === 'rejected') {
                    say(
                        @json(__('Pembayaran tidak berhasil:')) + ' ' + data.label,
                        'text-danger'
                    );

                    b.disabled = false;
                    setTimeout(() => location.reload(), 1500);

                } else {
                    say(
                        @json(__('Menunggu pembayaran selesai. Muat ulang halaman ini setelah membayar.'))
                    );

                    b.disabled = false;
                }

            } catch (error) {
                say(
                    @json(__('Gagal memeriksa status.')),
                    'text-danger'
                );

                b.disabled = false;
            }
        }

        function closePay(doSync, payment) {
            if (!modal || modal.hidden) return;

            try {
                if (window.snap && window.snap.hide) {
                    window.snap.hide();
                }
            } catch (error) {}

            if (box) box.innerHTML = '';

            modal.hidden = true;
            root.classList.remove('lg-pay-open');
            b.disabled = false;

            if (doSync && payment) {
                sync(payment.payment);
            }
        }

        function openPay(j) {
            const fail = () => {
                say(
                    @json(__('Pembayaran gagal.')),
                    'text-danger'
                );

                sync(j.payment);
            };

            const isMobile = /Android|iPhone|iPad|iPod/i.test(
                navigator.userAgent
            );

            // HP: gunakan Snap deeplink untuk GoPay.
            if (isMobile) {
                window.snap.pay(j.token, {
                    uiMode: 'deeplink',
                    onSuccess: () => sync(j.payment),
                    onPending: () => sync(j.payment),
                    onError: fail,
                    onClose: () => sync(j.payment)
                });

                return;
            }

            // Komputer: gunakan modal embed Lettersgo.
            if (!modal || !box || typeof window.snap.embed !== 'function') {
                window.snap.pay(j.token, {
                    onSuccess: () => sync(j.payment),
                    onPending: () => sync(j.payment),
                    onError: fail,
                    onClose: () => sync(j.payment)
                });

                return;
            }

            box.innerHTML = '';
            modal.hidden = false;
            root.classList.add('lg-pay-open');

            const x = document.getElementById('lgPayX');

            x.onclick = () => closePay(true, j);

            modal.onkeydown = (event) => {
                if (event.key === 'Escape') {
                    closePay(true, j);
                }
            };

            x.focus();

            try {
                window.snap.embed(j.token, {
                    embedId: 'lg-snap',

                    onSuccess: () => {
                        closePay(false, j);
                        sync(j.payment);
                    },

                    onPending: () => sync(j.payment),
                    onError: fail,
                    onClose: () => closePay(true, j)
                });

            } catch (error) {
                closePay(false, j);

                say(
                    @json(__('Jendela pembayaran gagal dimuat. Periksa koneksi lalu coba lagi.')),
                    'text-danger'
                );
            }
        }

        // Tombol pembayaran.
        b.onclick = async () => {
            b.disabled = true;
            say('Menyiapkan pembayaran…');

            try {
                const response = await fetch(
                    '{{ route('pembayaran.midtrans') }}',
                    {
                        method: 'POST',
                        headers: H
                    }
                );

                const data = await response.json();

                if (!response.ok) {
                    say(
                        data.message || @json(__('Gagal memulai pembayaran.')),
                        'text-danger'
                    );

                    b.disabled = false;
                    return;
                }

                if (data.paid) {
                    location.reload();
                    return;
                }

                if (!window.snap) {
                    say(
                        @json(__('Jendela pembayaran gagal dimuat. Periksa koneksi lalu coba lagi.')),
                        'text-danger'
                    );

                    b.disabled = false;
                    return;
                }

                openPay(data);

            } catch (error) {
                say('Terjadi kesalahan jaringan.', 'text-danger');
                b.disabled = false;
            }
        };
    })();
    </script>
@endpush
