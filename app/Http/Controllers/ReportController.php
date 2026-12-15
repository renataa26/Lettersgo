<?php

namespace App\Http\Controllers;

use App\Models\{Article,Comment,Community,CommunityPost,CommunityPostComment,Report,User};
use App\Support\AutoModerator;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function store(Request $r)
    {
        $map = ['artikel' => Article::class,'komentar' => Comment::class,'akun' => User::class,
            'komunitas' => Community::class,'postingan' => CommunityPost::class,'pesan' => CommunityPostComment::class];
        $d = $r->validate(['type' => 'required|in:'.implode(',', array_keys($map)),'id' => 'required|integer','reason' => 'required|max:500']);
        $cls = $map[$d['type']];
        $subject = $cls::findOrFail($d['id']);
        // Konten komunitas milik sendiri tidak perlu dilaporkan.
        if ($subject instanceof Community) {
            abort_if($subject->owner_id === auth()->id(), 403);
        } elseif ($subject instanceof CommunityPost || $subject instanceof CommunityPostComment) {
            abort_if($subject->user_id === auth()->id(), 403);
        }
        // Batas laporan per akun per hari agar sistem laporan tidak disalahgunakan.
        abort_if(Report::where('reporter_id', auth()->id())->where('created_at', '>=', now()->subDay())->count() >= 10, 429, __('Batas laporan harian tercapai'));
        Report::firstOrCreate(['reporter_id' => auth()->id(),'reportable_type' => $cls,'reportable_id' => $d['id'],'status' => 'open'], ['reason' => $d['reason']]);
        // Moderasi otomatis: menyembunyikan sementara bila laporan dari cukup banyak pelapor berbeda.
        AutoModerator::onReport($subject);

        return back()->with('ok', __('Laporan terkirim. Sistem keamanan akan menyaring dan menindaklanjutinya secara otomatis.'));
    }
}
