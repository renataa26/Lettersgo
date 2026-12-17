<h2>{{ __('Kelola Minat') }}</h2>
@php
 $selectedTopics = array_values((array)$u->setting('minat.interests', []));
 $customTopics = array_values(array_diff($selectedTopics, $cats));
@endphp
<form method="POST" action="{{ route('pengaturan.simpan') }}" id="interestForm">@csrf @method('PUT')<input type="hidden" name="section" value="minat">
<div class="lg-card mb-3"><h3>{{ __('Kategori favorit') }}</h3><div class="lg-row" id="interestChips">@foreach($cats as $c)<input type="checkbox" class="btn-check" name="interests[]" value="{{ $c }}" id="i{{ $loop->index }}" @checked(in_array($c,$selectedTopics,true))><label class="lg-chip" for="i{{ $loop->index }}">{{ __($c) }}</label>@endforeach
@foreach($customTopics as $c)<input type="checkbox" class="btn-check" name="interests[]" value="{{ $c }}" id="ic{{ $loop->index }}" checked><label class="lg-chip" for="ic{{ $loop->index }}">{{ $c }}</label>@endforeach</div>
<div class="lg-topic-add"><label for="customInterestInput">{{ __('Tambah topik sendiri') }}</label><div class="lg-topic-add-controls"><input id="customInterestInput" type="text" maxlength="40" autocomplete="off" placeholder="{{ __('Ketik topik yang kamu minati') }}"><button id="addInterestTopic" type="button" aria-label="{{ __('Tambah topik') }}" title="{{ __('Tambah topik') }}">@include('partials.icon',['ic'=>'plus','sz'=>20])</button></div><small>{{ __('Tekan plus untuk menambahkan topik. Pilih ulang topik untuk menghapusnya.') }} <span id="interestSaveStatus" role="status" aria-live="polite"></span></small></div>
</div>
<div class="lg-card mb-3"><h3>{{ __('Minat yang dipelajari dari bacaanmu') }}</h3>
 
 @php $pc=$profile['category']??[]; $top=$pc?max($pc):1; @endphp
 @forelse(array_slice($pc,0,7,true) as $name=>$p)
  <div class="lg-interest"><div class="d-flex justify-content-between"><span>{{ $name }}</span><small class="text-muted">{{ \App\Support\Recommender::level($p/$top) }} · {{ round($p*100) }}%</small></div><div class="lg-bar"><i style="width:{{ max(3,round(100*$p/$top)) }}%"></i></div></div>
 @empty<p class="text-muted mb-0">{{ __('Belum ada data. Mulai baca, suka, atau simpan artikel agar rekomendasi makin pas.') }}</p>@endforelse
</div>
<button class="lg-k">{{ __('Simpan') }}</button></form>

@push('js')
<script>
(function(){
 var form=document.getElementById('interestForm');if(!form)return;
 var row=document.getElementById('interestChips'),field=document.getElementById('customInterestInput'),button=document.getElementById('addInterestTopic'),status=document.getElementById('interestSaveStatus'),serial=0,timer=null,saving=false,pending=false;
 function saveTopics(){
  if(saving){pending=true;return}
  saving=true;pending=false;status.textContent='{{ __('Menyimpan…') }}';
  var data=new FormData(form);
  fetch(form.action,{method:'POST',body:data,credentials:'same-origin',headers:{'X-CSRF-TOKEN':form.querySelector('[name="_token"]').value,'X-Requested-With':'XMLHttpRequest','Accept':'text/html'}})
   .then(function(response){if(!response.ok)throw new Error('save failed');status.textContent='{{ __('Topik tersimpan') }}'})
   .catch(function(){status.textContent='{{ __('Gagal menyimpan. Tekan tombol Simpan lalu coba lagi.') }}'})
   .then(function(){saving=false;if(pending)saveTopics()});
 }
 function queueSave(){clearTimeout(timer);timer=setTimeout(saveTopics,250)}
 function addTopic(){
  var topic=field.value.replace(/\s+/g,' ').trim();if(!topic)return;
  var existing=Array.from(row.querySelectorAll('input[name="interests[]"]')).find(function(input){return input.value.toLocaleLowerCase()===topic.toLocaleLowerCase()});
  if(existing){existing.checked=true;field.value='';queueSave();return}
  if(row.querySelectorAll('input[name="interests[]"]:checked').length>=40){field.setCustomValidity('{{ __("Maksimal 40 topik.") }}');field.reportValidity();field.setCustomValidity('');return}
  var id='customInterest'+(++serial),input=document.createElement('input'),label=document.createElement('label');
  input.type='checkbox';input.className='btn-check';input.name='interests[]';input.value=topic;input.id=id;input.checked=true;
  label.className='lg-chip';label.htmlFor=id;label.textContent=topic;
  row.appendChild(input);row.appendChild(label);field.value='';field.focus();saveTopics();
 }
 button.addEventListener('click',addTopic);
 field.addEventListener('keydown',function(event){if(event.key==='Enter'){event.preventDefault();addTopic()}});
 row.addEventListener('change',function(event){if(event.target.matches('input[name="interests[]"]'))queueSave()});
})();
</script>
@endpush
