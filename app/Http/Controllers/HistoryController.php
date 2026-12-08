<?php

namespace App\Http\Controllers;

use App\Enums\TargetStatus;
use App\Models\Brand;
use App\Models\PostTarget;
use App\Services\Publishing\PublishingManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $targets = PostTarget::with(['post.brand', 'account', 'logs'])
            ->where(fn ($q) => $q->whereHas('logs')->orWhere('status', TargetStatus::Scheduled))
            ->when($request->integer('brand'), fn ($q, $id) => $q->whereHas('post', fn ($p) => $p->where('brand_id', $id)))
            ->when(TargetStatus::tryFrom((string) $request->query('status')), fn ($q, $status) => $q->where('status', $status))
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('history', ['targets' => $targets, 'brands' => Brand::orderBy('id')->get()]);
    }

    public function retry(PostTarget $target, PublishingManager $publishing): RedirectResponse
    {
        $publishing->retry($target);

        return back()->with('status', 'Queued. It will be sent by the next scheduler run.');
    }

    public function reconcile(Request $request, PostTarget $target, PublishingManager $publishing): RedirectResponse
    {
        $data = $request->validate([
            'outcome' => ['required', 'in:published,not_published'],
            'platform_post_id' => ['nullable', 'string', 'max:255'],
        ]);
        $publishing->reconcile($target, $data['outcome'] === 'published', $data['platform_post_id'] ?? null);

        return back()->with('status', 'Recorded.');
    }
}
