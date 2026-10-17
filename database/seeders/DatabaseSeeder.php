<?php
namespace Database\Seeders;
use App\Models\{Article,Comment,Read,Subscription,User};
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder {
 public function run(): void {
  User::create(['name'=>'Admin Lettersgo','username'=>'admin','email'=>'admin@lettersgo.test','password'=>'password','role'=>'admin']);
  $c=User::create(['name'=>'Clara Santoro','username'=>'clara','email'=>'clara@lettersgo.test','password'=>'password','bio'=>'Menulis tentang tumbuh pelan-pelan.']);
  $r=User::create(['name'=>'Raka Pratama','username'=>'raka','email'=>'raka@lettersgo.test','password'=>'password','bio'=>'Developer dan penulis teknologi.']);
  $d=User::create(['name'=>'Dewi Lestari','username'=>'dewi','email'=>'dewi@lettersgo.test','password'=>'password','bio'=>'Cerita personal dan sastra.']);
  $rows=[[$c,'Berhenti mengukur hidup dengan penggaris orang lain','Perbandingan membunuh kejernihan.','Self-improvement','public',true],
   [$r,'Belajar Laravel dalam 30 hari tanpa burnout','Jadwal kecil mengalahkan maraton akhir pekan.','Teknologi','public',false],
   [$d,'Surat untuk diriku sepuluh tahun lalu','Cerita tentang kota kecil dan keberanian pindah.','Cerita personal','premium',false],
   [$c,'Rutinitas pagi yang sederhana','Tiga kebiasaan ringan yang bertahan.','Lifestyle','premium',false]];
  foreach($rows as [$u,$t,$s,$cat,$acc,$f]) Article::create(['user_id'=>$u->id,'title'=>$t,'subtitle'=>$s,'category'=>$cat,'access'=>$acc,'featured'=>$f,'status'=>'published','notified'=>true,
   'body'=>'<p>Kita menggulir layar dan melihat orang lain “menang”. Tetapi setiap orang berjalan di lintasan berbeda.</p><h2>Mulai dari yang kecil</h2><p>Pilih satu langkah yang bisa kamu ulangi besok.</p>','reading_time'=>4,'views_count'=>rand(300,2000)]);
  Comment::create(['user_id'=>$r->id,'article_id'=>1,'body'=>'Paragraf pembukanya langsung mengena. Terima kasih sudah menulis ini.']);
  Comment::create(['user_id'=>$d->id,'article_id'=>2,'body'=>'Jadwal kecilnya masuk akal, saya coba minggu ini.']);
  foreach([[$r,1],[$d,1],[$c,2],[$d,2],[$c,3],[$r,4]] as [$u,$a]) Read::create(['user_id'=>$u->id,'article_id'=>$a,'progress'=>rand(20,100)]);
  Subscription::create(['user_id'=>$r->id,'plan'=>'plus','price'=>39000,'started_at'=>now()->subDays(5),'ends_at'=>now()->addDays(25)]);
 }
}
