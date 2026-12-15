@php
 $rpId='rp-'.$type.'-'.$id;
 $bare=$bare??false;
 $what=['akun'=>__('akun'),'artikel'=>__('artikel'),'komentar'=>__('komentar'),'postingan'=>__('postingan'),'komunitas'=>__('komunitas'),'pesan'=>__('pesan')][$type]??$type;
@endphp
{{-- Tombol: memakai gaya .lg-o agar sama persis dengan tombol di sebelahnya (oval butter).
     Dengan 'bare'=>true hanya dialognya yang dibuat; buka dari pemicu lain: document.getElementById('rp-TIPE-ID').showModal() --}}
@unless($bare)@if($link??false)<button type="button" class="lg-rep-link" onclick="document.getElementById('{{ $rpId }}').showModal()">{{ __('Laporkan') }}</button>@else<button type="button" class="lg-o lg-rep-btn" onclick="document.getElementById('{{ $rpId }}').showModal()">{{ __('Laporkan') }}</button>@endif @endunless
@push('js')
<dialog class="lg-rep-dlg" id="{{ $rpId }}" aria-labelledby="{{ $rpId }}-t" onclick="if(event.target===this)this.close()">
 <form class="lg-rep-card" method="POST" action="{{ route('laporan') }}">
  @csrf<input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $id }}">
  <div class="lg-rep-head">
   <span class="lg-rep-ic" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg></span>
   <h3 id="{{ $rpId }}-t">{{ __('Laporkan :x',['x'=>$what]) }}</h3>
   <button type="button" class="lg-rep-x" aria-label="{{ __('Tutup') }}" onclick="this.closest('dialog').close()">&times;</button>
  </div>
  <p class="lg-rep-sub">{{ __('Ceritakan singkat apa yang tidak sesuai. Laporanmu akan kami tinjau.') }}</p>
  <textarea class="lg-rep-text" name="reason" rows="4" autofocus required maxlength="500" placeholder="{{ __('Alasan laporan') }}" oninput="this.form.querySelector('.lg-rep-count').textContent=this.value.length+'/500'"></textarea>
  <div class="lg-rep-foot"><span class="lg-rep-count">0/500</span>
   <button type="button" class="lg-o" onclick="this.closest('dialog').close()">{{ __('Batal') }}</button>
   <button class="lg-k">{{ __('Kirim laporan') }}</button></div>
 </form>
</dialog>
@endpush
