<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\PostApproval;
use App\Services\Publishing\PublishingManager;
use DomainException;
use Illuminate\Support\Facades\DB;

class ApprovalService
{
    public function __construct(private PublishingManager $publishing) {}

    public function submit(Post $post): void
    {
        DB::transaction(function () use ($post) {
            $post = Post::lockForUpdate()->findOrFail($post->id);

            if (! in_array($post->status, [PostStatus::Draft, PostStatus::Rejected], true)) {
                throw new DomainException('Only a draft or rejected post can be submitted.');
            }

            $targets = $post->targets()->with(['account', 'media', 'post'])->get();
            if ($targets->isEmpty()) {
                throw new DomainException('Select at least one social account before submitting.');
            }
            if (! $post->media()->exists()) {
                throw new DomainException('Upload an image before submitting.');
            }

            $errors = [];
            foreach ($targets as $target) {
                foreach ($this->publishing->publisherFor($target->account->platform)->validateTarget($target) as $error) {
                    $errors[] = "{$target->account->platform->label()}: {$error}";
                }
            }
            if ($errors) {
                throw new DomainException(implode(' ', $errors));
            }

            $post->update(['status' => PostStatus::PendingApproval, 'submitted_at' => now()]);
            AuditLog::record('post.submitted', $post, ['version' => $post->content_version]);
        });
    }

    /** @param int $version the content version the administrator actually reviewed */
    public function decide(Post $post, string $decision, int $version, ?string $comments = null): void
    {
        if (! in_array($decision, [PostApproval::APPROVED, PostApproval::REJECTED], true)) {
            throw new DomainException('Unknown decision.');
        }

        DB::transaction(function () use ($post, $decision, $version, $comments) {
            $post = Post::lockForUpdate()->findOrFail($post->id);

            if ($post->status !== PostStatus::PendingApproval) {
                throw new DomainException('This post is not waiting for approval.');
            }
            if ($post->content_version !== $version) {
                throw new DomainException('The post changed after you opened it. Review the latest version.');
            }

            $post->approvals()->create([
                'user_id' => auth()->id(),
                'content_version' => $version,
                'decision' => $decision,
                'comments' => $comments,
                'decided_at' => now(),
            ]);
            $post->update([
                'status' => $decision === PostApproval::APPROVED ? PostStatus::Approved : PostStatus::Rejected,
            ]);
            AuditLog::record("post.{$decision}", $post, ['version' => $version]);
        });
    }
}
