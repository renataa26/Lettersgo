@if(config('lettersgo.demo_login'))
<div class="lg-demo">
 <h3>{{ __('Akun demo') }}</h3>
 
 @foreach(config('lettersgo.demo_accounts') as $k=>$d)
 <div class="lg-demo-row"><div class="t"><b>{{ $d['label'] }}</b><small>{{ $d['desc'] }}</small><small class="em">{{ $d['email'] }}</small></div>
 <form method="POST" action="{{ route('demo.masuk',$k) }}">@csrf<button class="lg-o">Masuk</button></form></div>
 @endforeach
</div>
@endif
