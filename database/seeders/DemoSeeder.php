<?php

namespace Database\Seeders;

use App\Models\{Activity,Article,Comment,Read,Subscription,User};
use Illuminate\Database\Seeder;

/**
 * Data demo: akun, artikel, like, komentar, follow, simpanan, dan notifikasi.
 * Aman dijalankan berulang (tidak menggandakan data):  php artisan db:seed --class=DemoSeeder
 * Semua akun demo memakai kata sandi "password". Hanya untuk lokal; hapus/ganti sebelum dipublikasikan.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026); // hasil acak selalu sama

        // ---------- Akun ----------
        $mk = function (string $name, string $username, string $email, string $bio, string $role = 'user', ?array $settings = null): User {
            $u = User::firstOrCreate(['email' => $email], ['name' => $name, 'username' => $username, 'password' => 'password', 'bio' => $bio, 'role' => $role, 'settings' => $settings]);
            if (!$u->email_verified_at) {
                $u->forceFill(['email_verified_at' => now()])->save();
            }
            return $u;
        };
        $demo   = $mk('Demo Pembaca', 'demo', 'demo@lettersgo.test', 'Akun demo dengan langganan Plus aktif.', 'user', ['minat' => ['interests' => ['Teknologi', 'Opini']]]);
        $free   = $mk('Pengguna Gratis', 'gratis', 'gratis@lettersgo.test', 'Akun demo tanpa langganan.');
        $nadia  = $mk('Nadia Kusuma', 'nadia', 'nadia@lettersgo.test', 'Essayist & editor exploring slow media, books, and digital culture.');
        $raka   = $mk('Raka Mahendra', 'rakamahendra', 'raka.mahendra@lettersgo.test', 'Editorial designer writing about typography and warm interfaces.');
        $alya   = $mk('Alya Putri', 'alya', 'alya@lettersgo.test', 'Software architect sharing notes on calm work and clear thinking.');
        $dimas  = $mk('Dimas Setiawan', 'dimas', 'dimas@lettersgo.test', 'Pustakawan yang menulis tentang buku, catatan, dan kota kecil.');
        $people = [$demo, $free, $nadia, $raka, $alya, $dimas];

        // Langganan Plus untuk akun demo
        if (!$demo->hasPlus()) {
            Subscription::create(['user_id' => $demo->id, 'plan' => 'plus', 'price' => config('lettersgo.plus_price', 39000), 'started_at' => now()->subDays(5), 'ends_at' => now()->addDays(25), 'status' => 'active']);
        }

        // ---------- Artikel ----------
        // [penulis, judul, subjudul, kategori, akses, unggulan, hari lalu, menit baca, paragraf...]
        $rows = [
         [$dimas, 'Surat dari Kota Kecil', 'Catatan tentang perpustakaan tua dan keberanian pulang.', 'Cerita personal', 'public', false, 20, 4,
          'Di kota kecil tempat saya tumbuh, perpustakaan hanya buka tiga hari seminggu. Rak-raknya berderit, tetapi setiap buku di sana terasa dipilih dengan sengaja.',
          'Saya belajar bahwa membaca pelan-pelan bukan kemunduran. Ia cara paling jujur untuk benar-benar tinggal di dalam sebuah cerita.',
          'Sekarang, setiap kali kota besar terasa terlalu bising, saya mengingat bunyi lantai kayu itu dan menarik napas lebih dalam.'],
         [$nadia, 'Menulis Pelan-Pelan di Era Serba Cepat', 'Mengapa esai panjang justru terasa seperti istirahat.', 'Opini', 'public', false, 18, 5,
          'Linimasa bergerak cepat, tetapi pikiran yang baik jarang terburu-buru. Esai panjang memberi ruang bagi keraguan, koreksi, dan kejernihan.',
          'Saya mulai menulis satu surat setiap minggu tanpa target pembaca. Anehnya, justru di situ suara saya paling terdengar.',
          'Jika kamu lelah dengan kebisingan, coba menulis sesuatu yang tidak perlu diunggah hari ini.'],
         [$alya, 'Learning in Public Without the Noise', 'A calmer way to share what you are studying.', 'Pendidikan', 'public', false, 16, 4,
          'Learning in public does not require a performance. A simple notebook, shared weekly, is often enough to attract the right readers.',
          'I keep three rules: write what I actually understood, admit what I did not, and link to the people who taught me.',
          'Progress becomes visible without turning into a contest, and that has made studying far more enjoyable.'],
         [$dimas, 'The Quiet Joy of Unfinished Drafts', 'Why leaving a page half-written can be a kindness to your future self.', 'Sastra', 'public', false, 14, 4,
          'An unfinished draft is a promise with no deadline. It waits patiently, and it often returns better than you left it.',
          'I keep a folder of beginnings. Some will never grow up, but each one taught me how a sentence wants to start.',
          'Finishing matters, yet so does the permission to wander before you arrive.'],
         [$nadia, 'Why Slow Essays Are Replacing Algorithmic Feeds in 2026', 'Readers are growing tired of frantic micro-updates. Here is why long-form letters and thoughtful digital magazines are experiencing a quiet renaissance.', 'Opini', 'public', true, 4, 6,
          'For years, feeds rewarded whatever was fastest to consume. In 2026, a growing group of readers is choosing the opposite: a single thoughtful letter over a hundred fragments.',
          'Slow essays work because they respect attention. They state a question, wander a little, and trust the reader to arrive at the end.',
          'Publishers are noticing. Newsletters, small magazines, and personal sites are growing without chasing the algorithm at all.',
          'If you write, this is a good moment to slow down. The audience that stays is the audience that reads.'],
         [$dimas, 'The Art of Keeping a Commonplace Book in a Digital Age', 'Collecting quotes, ideas, and small observations still pays off.', 'Sastra', 'public', true, 11, 4,
          'A commonplace book is a notebook for things worth keeping: a line from a novel, a half-formed idea, a recipe, a name.',
          'Digital tools make capturing effortless, but they also make forgetting effortless. The habit that matters is returning to what you saved.',
          'Once a month I reread my notes and copy a few favorites by hand. That small ritual turns storage into memory.'],
         [$raka, 'Designing With Warm Palettes: Lessons From Print Books', 'Pure white screens cause visual fatigue. By borrowing cream paper tones and warm espresso ink from classic publishing, digital interfaces feel human again.', 'Lifestyle', 'public', true, 6, 5,
          'Old paperbacks are easy on the eyes for a reason. Cream paper and brown-black ink reduce harsh contrast while keeping text crisp.',
          'On screen, the same idea works: replace pure white with a soft cream, and pure black with deep brown. Hierarchy comes from size and weight, not from shouting.',
          'Pair a serif headline with a quiet sans for interface text, and the page starts to feel like a well-made book.'],
         [$alya, '7 Calm Digital Habits That Reclaimed Ten Hours of My Week', 'You do not need another complex productivity app to stay focused. Sometimes the highest-leverage tool is removing half of your notifications.', 'Self-improvement', 'public', false, 8, 6,
          'I audited my week and found ten hours lost to small interruptions. None of them required a new app to fix.',
          'The habits: batch notifications, one inbox check at noon, a single task list, a phone that sleeps outside the bedroom, and a weekly review.',
          'The result is not a perfect schedule. It is a calmer mind, which turned out to be the real productivity gain.'],
         [$raka, 'What Typography Teaches Us About Kindness', 'Spacing, rhythm, and restraint are ways of caring for a reader.', 'Opini', 'premium', false, 9, 5,
          'Good typography is invisible care. Generous line spacing, sensible measure, and honest contrast all say: I want you to finish this page.',
          'Kindness in writing works the same way. Short sentences when the idea is hard, space when the reader needs to breathe.',
          'Before you publish, read your work as a tired stranger would. Fix whatever makes them squint.'],
         [$nadia, 'Morning Pages After Ten Years', 'What a decade of unedited writing quietly changed.', 'Self-improvement', 'premium', false, 10, 5,
          'Ten years ago I started writing three pages every morning, no editing allowed. Most of those pages are forgettable, and that is the point.',
          'The practice clears the mental attic. By the time I sit down to write for real, the loudest worries have already been said out loud.',
          'I did not become a better writer overnight, but I became a calmer one, and the work followed.'],
         [$alya, 'Building Small, Humane Tools That Respect Your Readers', 'Why independent publications and thoughtful software studios are choosing simplicity, fast load times, and clear typography over growth hacks.', 'Teknologi', 'public', false, 14, 5,
          'The best small tools do one thing well and get out of the way. They load fast, work offline when they can, and never guilt you into returning.',
          'Respect shows up in details: no dark patterns, honest defaults, and data that stays with the person who owns it.',
          'Smaller teams are proving that you can build something durable without chasing every metric.'],
         [$dimas, 'Notes From a Small Town Library', 'Three afternoons, forty books, and a very patient librarian.', 'Cerita personal', 'premium', false, 12, 4,
          'I spent three afternoons cataloguing a donated collection. Every book had a name written inside the cover, and I started to wonder about the hands that held them.',
          'Libraries are the last public rooms where nobody asks you to buy anything. They remind me what a shared space can feel like.',
          'By the end of the week I had forty books sorted and one new habit: leaving a note for the next reader.'],
         [$raka, 'Why I Stopped Optimizing My Weekends', 'A small experiment in doing less on purpose.', 'Lifestyle', 'public', false, 5, 4,
          'For a year I scheduled my weekends like projects. They were productive and strangely joyless.',
          'This season I tried the opposite: one plan per weekend, everything else open. Some hours were wasted, and they were my favorites.',
          'Rest is not the absence of productivity. It is the soil it grows in.'],
         [$demo, 'My First Letter on Lettersgo', 'Hello, a quick introduction from the demo account.', 'Cerita personal', 'public', false, 2, 2,
          'This is a sample article written from the demo account so you can try editing, pinning, and publishing.',
          'Open the editor from the menu, change this text, and watch autosave keep your draft safe.'],
        ];
        usort($rows, fn ($a, $b) => $b[6] <=> $a[6]); // terlama dibuat lebih dulu agar urutan feed sesuai tanggal

        $arts = [];
        foreach ($rows as $r) {
            [$author, $title, $sub, $cat, $access, $feat, $days, $min] = $r;
            $paras = array_slice($r, 8);
            $body = '<p>'.$paras[0].'</p><h2>'.(in_array($title, ['Surat dari Kota Kecil', 'Menulis Pelan-Pelan di Era Serba Cepat'], true) ? 'Mulai dari yang kecil' : ($cat === 'Teknologi' ? 'Details that matter' : 'Start small')).'</h2><p>'.implode('</p><p>', array_slice($paras, 1)).'</p>';
            $at = now()->subDays($days)->setTime(mt_rand(7, 20), mt_rand(0, 59));
            $arts[$title] = Article::unguarded(fn () => Article::firstOrCreate(['user_id' => $author->id, 'title' => $title], [
                'subtitle' => $sub, 'body' => $body, 'category' => $cat, 'tags' => [], 'access' => $access, 'featured' => $feat,
                'status' => 'published', 'notified' => true, 'reading_time' => $min, 'views_count' => mt_rand(400, 5200),
                'created_at' => $at, 'updated_at' => $at]));
        }
        $first = $arts['My First Letter on Lettersgo'];

        // ---------- Like, simpan, baca ----------
        foreach ($people as $u) {
            $ids = [];
            foreach ($arts as $a) {
                if ($a->user_id !== $u->id && mt_rand(0, 100) < 55) {
                    $ids[] = $a->id;
                }
            }
            $u->likes()->syncWithoutDetaching($ids);
        }
        $demo->saves()->syncWithoutDetaching([$arts['The Art of Keeping a Commonplace Book in a Digital Age']->id, $arts['Designing With Warm Palettes: Lessons From Print Books']->id]);
        $free->saves()->syncWithoutDetaching([$arts['Why Slow Essays Are Replacing Algorithmic Feeds in 2026']->id]);
        foreach (['Why Slow Essays Are Replacing Algorithmic Feeds in 2026' => 100, '7 Calm Digital Habits That Reclaimed Ten Hours of My Week' => 60, 'Building Small, Humane Tools That Respect Your Readers' => 35] as $t => $p) {
            Read::firstOrCreate(['user_id' => $demo->id, 'article_id' => $arts[$t]->id], ['progress' => $p]);
        }

        // ---------- Follow ----------
        $follow = [[$demo, [$nadia, $raka, $alya]], [$free, [$nadia]], [$nadia, [$raka, $dimas, $demo]], [$raka, [$nadia, $alya]], [$alya, [$nadia, $dimas]], [$dimas, [$nadia, $raka, $demo]]];
        foreach ($follow as [$f, $targets]) {
            $f->following()->syncWithoutDetaching(collect($targets)->pluck('id')->all());
        }

        // ---------- Komentar ----------
        $comments = [
         ['Why Slow Essays Are Replacing Algorithmic Feeds in 2026', $alya, 'This matches what I see with my own readers. Fewer posts, much better conversations.'],
         ['Why Slow Essays Are Replacing Algorithmic Feeds in 2026', $dimas, 'Thank you for writing this. I printed it and read it on the train.'],
         ['Why Slow Essays Are Replacing Algorithmic Feeds in 2026', $demo, 'The point about respecting attention is exactly right.'],
         ['Designing With Warm Palettes: Lessons From Print Books', $nadia, 'The cream-and-espresso pairing is lovely. Trying it on my newsletter this week.'],
         ['Designing With Warm Palettes: Lessons From Print Books', $demo, 'Great tip about pairing a serif headline with a quiet sans.'],
         ['7 Calm Digital Habits That Reclaimed Ten Hours of My Week', $raka, 'The weekly review habit changed my Sundays. Thanks for sharing.'],
         ['The Art of Keeping a Commonplace Book in a Digital Age', $nadia, 'Copying favorites by hand is a beautiful ritual.'],
         ['Menulis Pelan-Pelan di Era Serba Cepat', $demo, 'Tulisan yang menenangkan. Terima kasih, Nadia.'],
         ['Building Small, Humane Tools That Respect Your Readers', $dimas, 'Short, honest, and useful. More of this please.'],
         ['My First Letter on Lettersgo', $nadia, 'Welcome to lettersgo! Looking forward to your next letter.'],
        ];
        foreach ($comments as [$t, $u, $body]) {
            Comment::firstOrCreate(['user_id' => $u->id, 'article_id' => $arts[$t]->id, 'body' => $body]);
        }

        // ---------- Notifikasi untuk akun demo ----------
        $notifs = [
         ['like', $nadia, $first->id], ['comment', $nadia, $first->id], ['follow', $nadia, null], ['follow', $dimas, null],
        ];
        foreach ($notifs as [$type, $actor, $articleId]) {
            Activity::firstOrCreate(['user_id' => $demo->id, 'actor_id' => $actor->id, 'type' => $type, 'article_id' => $articleId]);
        }

        if ($this->command) {
            $this->command->info('Akun demo siap. Kata sandi semua akun: password');
            $this->command->table(['Peran', 'Email', 'Username'], [
                ['Pembaca Plus', 'demo@lettersgo.test', 'demo'],
                ['Pembaca gratis', 'gratis@lettersgo.test', 'gratis'],
                ['Penulis', 'nadia@lettersgo.test', 'nadia'],
                ['Penulis', 'raka.mahendra@lettersgo.test', 'rakamahendra'],
                ['Penulis', 'alya@lettersgo.test', 'alya'],
                ['Penulis', 'dimas@lettersgo.test', 'dimas'],
            ]);
        }
    }
}
