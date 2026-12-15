<?php

namespace Database\Seeders;

use App\Models\{Community, CommunityPost, CommunityPostComment, User};
use Illuminate\Database\Seeder;

/** Data demo komunitas. Aman dijalankan berulang:  php artisan db:seed --class=CommunitySeeder */
class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        $u = fn (string $name) => User::where('username', $name)->first();
        $nadia = $u('nadia');
        $raka = $u('rakamahendra');
        $alya = $u('alya');
        $dimas = $u('dimas');
        if (!$nadia || !$raka || !$alya || !$dimas) {
            return; // jalankan ArticleSeeder lebih dulu
        }

        $rows = [
            [$nadia, 'Klub Esai Pelan', 'Opini', 'Ruang untuk menulis dan membahas esai panjang tanpa terburu-buru.', "Saling menghormati\nKritik tulisan, bukan penulisnya\nTanpa promosi tanpa izin moderator", [$raka, $dimas]],
            [$alya, 'Teknologi Tenang', 'Teknologi', 'Diskusi tentang alat, kode, dan kebiasaan digital yang membuat kerja lebih jernih.', "Sertakan konteks saat bertanya\nJangan menyebar informasi keliru", [$raka, $nadia]],
            [$dimas, 'Pencinta Buku Kota Kecil', 'Sastra', 'Berbagi bacaan, catatan perpustakaan, dan cerita tentang buku yang menemani kita.', "Tandai spoiler\nHargai selera bacaan orang lain", [$nadia, $alya]],
            [$raka, 'Desain Hangat', 'Lifestyle', 'Tipografi, palet warna hangat, dan antarmuka yang terasa manusiawi.', "Beri kredit pada karya orang lain", [$nadia, $alya]],
            [$nadia, 'Jurnal Pagi', 'Self-improvement', 'Menulis halaman pagi, refleksi harian, dan kebiasaan kecil yang bertahan lama.', "Cerita pribadi dijaga di dalam komunitas\nTanpa menghakimi", [$dimas, $raka, $alya]],
            [$dimas, 'Cerita dari Rumah', 'Cerita personal', 'Tempat berbagi cerita pendek tentang keluarga, kampung halaman, dan hal-hal yang membuat kita pulang.', "Tulis dengan jujur dan sopan\nTanpa menyebut nama orang tanpa izin", [$nadia, $raka]],
            [$alya, 'Belajar Bersama', 'Pendidikan', 'Catatan belajar mingguan, berbagi sumber, dan saling menyemangati tanpa kompetisi.', "Bagikan sumber yang kamu pakai\nBertanya itu boleh", [$dimas, $nadia, $raka]],
            [$raka, 'Fotografi Santai', 'Lifestyle', 'Foto sehari-hari, cerita di balik bidikan, dan saran sederhana untuk pemula.', "Hanya unggah foto milik sendiri\nBeri masukan dengan ramah", [$alya, $dimas]],
            [$alya, 'Produktif Tanpa Berisik', 'Self-improvement', 'Kebiasaan fokus, alat sederhana, dan cara menjaga energi tanpa aplikasi yang rumit.', "Bagikan yang sudah kamu coba sendiri\nTanpa menjual produk", [$nadia, $raka]],
            [$dimas, 'Puisi dan Prosa Pendek', 'Sastra', 'Ruang untuk karya pendek: puisi, prosa mini, dan fragmen cerita yang masih mentah.', "Karya orisinal milik sendiri\nKritik dengan santun", [$raka, $nadia, $alya]],
        ];
        $topics = [
            ['Apa yang sedang kamu baca atau kerjakan minggu ini?', 'Saya baru mulai membiasakan diri menulis dua puluh menit sebelum membuka ponsel. Hasilnya belum rapi, tetapi pikiran terasa jauh lebih tenang.'],
            ['Satu kebiasaan kecil yang diam-diam mengubah hari-hariku', 'Menyiapkan teh sebelum mulai bekerja. Sederhana, tetapi jadi penanda bahwa waktu fokus sudah dimulai. Kalau kamu, apa kebiasaanmu?'],
        ];

        foreach ($rows as [$owner, $name, $cat, $desc, $rules, $members]) {
            $c = Community::firstOrCreate(['name' => $name], [
                'owner_id' => $owner->id, 'slug' => Community::uniqueSlug($name), 'description' => $desc,
                'category' => $cat, 'rules' => $rules, 'last_activity_at' => now()->subHours(random_int(1, 48)),
            ]);
            $c->members()->syncWithoutDetaching([$owner->id => ['role' => 'owner']]);
            foreach ($members as $i => $m) {
                $c->members()->syncWithoutDetaching([$m->id => ['role' => $i === 0 ? 'moderator' : 'member']]);
            }
            if (!$c->posts()->exists()) {
                $first = $c->posts()->create(['user_id' => $owner->id, 'body' => 'Selamat datang di '.$name.'! Perkenalkan dirimu dan ceritakan apa yang sedang kamu baca atau kerjakan minggu ini.']);
                foreach ($topics as $ti => $tp) {
                    $tm = $members[$ti % count($members)];
                    $tpost = $c->posts()->create(['user_id' => $tm->id, 'body' => $tp[0]."\n\n".$tp[1]]);
                    $tpost->likers()->syncWithoutDetaching([$owner->id]);
                    $tpost->update(['likes_count' => 1]);
                }
                $reply = $c->posts()->create(['user_id' => $members[0]->id, 'body' => 'Senang bergabung. Minggu ini saya sedang mencoba kebiasaan baru dan ingin berbagi hasilnya nanti.']);
                CommunityPostComment::create(['community_post_id' => $first->id, 'user_id' => $members[0]->id, 'body' => 'Terima kasih sudah membuka ruang ini!']);
                $first->update(['comments_count' => 1]);
                $reply->likers()->syncWithoutDetaching([$owner->id]);
                $reply->update(['likes_count' => 1]);
            }
            $c->refreshCounts();
        }
    }
}
