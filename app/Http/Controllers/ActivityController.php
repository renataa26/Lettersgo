<?php
namespace App\Http\Controllers;

use App\Models\{Comment,CommunityPost,User};
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class ActivityController extends Controller
{
    /**
     * Menampilkan halaman aktivitas pengguna.
     *
     * Mengambil notifikasi, artikel yang disukai,
     * komentar, artikel tersimpan, dan akun yang diikuti.
     */
    public function index(Request $request): View
    {
        // Mengambil pengguna yang sedang login.
        $user = $request->user();

        // Memastikan pengguna sudah login dan merupakan model User.
        abort_unless($user instanceof User, 403);

        // Mengambil seluruh data aktivitas pengguna.
        $data = [

            // Mengambil maksimal 40 notifikasi terbaru.
            'notifs' => $user->activities()
                ->with(['actor', 'article'])
                ->latest()
                ->take(40)
                ->get(),

            // Mengambil maksimal 20 artikel yang disukai.
            'likes' => $user->likes()
                ->with('user')
                ->latest('likes.created_at')
                ->take(20)
                ->get(),

            // Komentar yang disukai ditampilkan bersama artikel di tab Disukai.
            'likedComments' => Comment::query()
                ->select('comments.*')
                ->join('comment_likes', 'comment_likes.comment_id', '=', 'comments.id')
                ->where('comment_likes.user_id', $user->id)
                ->whereNull('comments.hidden_at')
                ->where('comments.is_feedback', false)
                ->whereHas('article', fn ($query) => $query->visibleTo($user))
                ->with('article')
                ->addSelect('comment_likes.created_at as liked_at')
                ->orderByDesc('comment_likes.created_at')
                ->take(20)
                ->get(),

            // Postingan komunitas yang disukai juga termasuk dalam tab Disukai.
            'likedPosts' => CommunityPost::query()
                ->select('community_posts.*')
                ->join('community_post_likes', 'community_post_likes.community_post_id', '=', 'community_posts.id')
                ->where('community_post_likes.user_id', $user->id)
                ->with('community')
                ->addSelect('community_post_likes.created_at as liked_at')
                ->orderByDesc('community_post_likes.created_at')
                ->take(20)
                ->get(),

            // Mengambil maksimal 20 komentar terbaru.
            'comments' => $user->comments()
                ->with('article')
                ->latest()
                ->take(20)
                ->get(),

            // Mengambil maksimal 20 artikel yang disimpan.
            'saves' => $user->saves()
                ->with('user')
                ->latest('saves.created_at')
                ->take(20)
                ->get(),

            // Mengambil maksimal 20 akun yang diikuti.
            'follows' => $user->following()
                ->latest('follows.created_at')
                ->take(20)
                ->get(),
        ];

        // Menandai seluruh notifikasi yang belum dibaca sebagai sudah dibaca.
        $user->activities()
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        // Mengirim data ke halaman activity.blade.php.
        return view('activity', $data);
    }
}
