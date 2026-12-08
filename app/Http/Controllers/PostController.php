<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Brand;
use App\Models\Post;
use App\Models\PostApproval;
use App\Services\ApprovalService;
use App\Services\PostService;
use App\Services\Publishing\PublishingManager;
use App\Support\Time;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request): View
    {
        $posts = Post::with(['brand', 'targets.account'])
            ->when($request->integer('brand'), fn ($q, $id) => $q->where('brand_id', $id))
            ->when(PostStatus::tryFrom((string) $request->query('status')), fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('posts.index', ['posts' => $posts, 'brands' => Brand::orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('posts.editor', ['post' => null]);
    }

    public function edit(Post $post): View|RedirectResponse
    {
        if (! $post->isEditable()) {
            return redirect()->route('posts.show', $post)
                ->withErrors(['action' => 'This post has already been sent to a platform and can no longer be edited.']);
        }

        return view('posts.editor', ['post' => $post]);
    }

    public function show(Post $post): View
    {
        $post->load(['brand', 'media', 'targets.account', 'approvals']);

        return view('posts.show', ['post' => $post]);
    }

    public function submit(Post $post, ApprovalService $approvals): RedirectResponse
    {
        $approvals->submit($post);

        return back()->with('status', 'Submitted for approval.');
    }

    public function decide(Request $request, Post $post, ApprovalService $approvals): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in([PostApproval::APPROVED, PostApproval::REJECTED])],
            'content_version' => ['required', 'integer'],
            'comments' => ['nullable', 'string', 'max:2000'],
        ]);
        $approvals->decide($post, $data['decision'], (int) $data['content_version'], $data['comments'] ?? null);

        return back()->with('status', "Post {$data['decision']}.");
    }

    public function schedule(Request $request, Post $post, PublishingManager $publishing): RedirectResponse
    {
        $data = $request->validate(['scheduled_at' => ['required', 'date_format:Y-m-d\TH:i']]);
        $when = Time::fromInput($data['scheduled_at']);

        if ($when->isPast()) {
            return back()->withErrors(['scheduled_at' => 'Choose a time in the future.']);
        }
        $publishing->schedule($post, $when);

        return back()->with('status', 'Scheduled for '.Time::show($when).'.');
    }

    public function publish(Post $post, PublishingManager $publishing): RedirectResponse
    {
        $publishing->publishNow($post);

        return back()->with('status', 'Publishing attempted. Check each destination below for the real result.');
    }

    public function cancel(Post $post, PublishingManager $publishing): RedirectResponse
    {
        $publishing->cancel($post);

        return back()->with('status', 'Remaining destinations cancelled.');
    }

    public function destroy(Post $post, PostService $posts): RedirectResponse
    {
        $posts->delete($post);

        return redirect()->route('posts.index')->with('status', 'Post deleted.');
    }

    public function approvals(): View
    {
        return view('posts.approvals', [
            'posts' => Post::with(['brand', 'media', 'targets.account'])
                ->where('status', PostStatus::PendingApproval)
                ->oldest('submitted_at')
                ->paginate(20),
        ]);
    }
}
