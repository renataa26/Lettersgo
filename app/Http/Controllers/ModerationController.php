<?php

namespace App\Http\Controllers;

use App\Models\{Activity,Article,Comment,Feedback,Payment,Payout,Report,Subscription,User};
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    public function index(Request $r)
    {
        return view('admin.index', [
         'reports' => Report::with(['reporter','reportable'])->where('status', 'open')->latest()->get(),
         'articles' => Article::with('user')->latest()->take(30)->get(),
         'users' => User::when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('username', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))->latest()->take(30)->get(),
         'payouts' => Payout::where('status', 'pending')->latest()->get(),
         'payments' => Payment::with('user')->where('status', 'pending')->whereNull('order_id')->latest()->get(),'feedbacks' => Feedback::with('user')->latest()->take(20)->get()]);
    }
    public function hideArticle(Article $article)
    {
        $article->update(['hidden_at' => $article->hidden_at ? null : now(),'auto_hidden_until' => null,'auto_reason' => null]);
        return back();
    }
    public function feature(Article $article)
    {
        $article->update(['featured' => !$article->featured]);
        return back();
    }
    public function hideComment(Comment $comment)
    {
        $comment->update(['hidden_at' => $comment->hidden_at ? null : now(),'auto_hidden_until' => null,'auto_reason' => null]);
        return back();
    }
    public function blockUser(User $user)
    {
        abort_if($user->isAdmin(), 403);
        $user->update(['blocked_at' => $user->blocked_at ? null : now()]);
        return back();
    }
    public function payout(Request $r, Payout $payout)
    {
        abort_unless($payout->status === 'pending', 409);
        $payout->update(['status' => $r->status === 'paid' ? 'paid' : 'rejected']);
        return back();
    }
    public function payment(Request $r, Payment $payment)
    {
        abort_unless($payment->status === 'pending' && !$payment->isGateway(), 409);
        if ($r->status === 'approved') {
            $payment->activate();
            $payment->save();
            $msg = __('Pembayaran Plus disetujui. Langgananmu aktif.');
        } else {
            $payment->update(['status' => 'rejected','reviewed_at' => now(),'note' => (string)$r->note]);
            $msg = __('Pembayaran Plus ditolak').($r->note ? ': '.$r->note : '.');
        }
        if ($payment->user->wants('subscription')) {
            Activity::create(['user_id' => $payment->user_id,'type' => 'subscription','message' => $msg]);
        } return back();
    }
    public function feedback(Request $r, Feedback $feedback)
    {
        $feedback->update(['status' => in_array($r->status, ['baru','ditinjau','selesai']) ? $r->status : 'baru']);
        return back();
    }
    public function attachment(Feedback $feedback)
    {
        abort_unless($feedback->attachment, 404);
        return Storage::response($feedback->attachment);
    }
    public function resolve(Report $report)
    {
        $report->update(['status' => 'resolved']);
        return back();
    }
}
