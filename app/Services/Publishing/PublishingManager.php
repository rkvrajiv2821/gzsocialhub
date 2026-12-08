<?php

namespace App\Services\Publishing;

use App\Enums\Platform;
use App\Enums\PostStatus;
use App\Enums\TargetStatus;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\PostTarget;
use App\Services\Publishing\Platforms\FacebookPublisher;
use App\Services\Publishing\Platforms\InstagramPublisher;
use App\Services\Publishing\Platforms\PinterestPublisher;
use App\Services\Publishing\Platforms\ThreadsPublisher;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;
use Throwable;

/** The single route by which anything reaches a social platform. */
class PublishingManager
{
    /** Container uploads are re-checked this many times before giving up. */
    private const MAX_PROCESSING_CHECKS = 10;

    /** A claim older than this means the process died mid-request. */
    private const STALE_MINUTES = 10;

    public function publisherFor(Platform $platform): SocialPublisher
    {
        return app(match ($platform) {
            Platform::Facebook => FacebookPublisher::class,
            Platform::Instagram => InstagramPublisher::class,
            Platform::Threads => ThreadsPublisher::class,
            Platform::Pinterest => PinterestPublisher::class,
        });
    }

    public function schedule(Post $post, CarbonInterface $when): void
    {
        DB::transaction(function () use ($post, $when) {
            $post = Post::lockForUpdate()->findOrFail($post->id);
            $this->assertApproved($post);

            $moved = $post->targets()
                ->whereIn('status', [TargetStatus::Pending, TargetStatus::Scheduled, TargetStatus::Cancelled])
                ->update(['status' => TargetStatus::Scheduled, 'scheduled_at' => $when, 'last_error' => null]);

            if ($moved === 0) {
                throw new DomainException('There is nothing left to schedule for this post.');
            }

            $this->syncPostStatus($post);
            AuditLog::record('post.scheduled', $post, ['at' => $when->toIso8601String()]);
        });
    }

    public function publishNow(Post $post): void
    {
        $this->schedule($post, now());

        foreach ($post->targets()->where('status', TargetStatus::Scheduled)->pluck('id') as $id) {
            $this->publishTarget($id);
        }
    }

    public function cancel(Post $post): void
    {
        DB::transaction(function () use ($post) {
            $post = Post::lockForUpdate()->findOrFail($post->id);

            if ($post->targets()->where('status', TargetStatus::Publishing)->exists()) {
                throw new DomainException('Publishing is in progress. Wait for it to finish.');
            }

            $post->targets()
                ->whereIn('status', [TargetStatus::Pending, TargetStatus::Scheduled, TargetStatus::Failed])
                ->update(['status' => TargetStatus::Cancelled, 'scheduled_at' => null]);

            if ($post->targets()->whereIn('status', [TargetStatus::Published, TargetStatus::NeedsReconciliation])->exists()) {
                $this->syncPostStatus($post);
            } else {
                $post->update(['status' => PostStatus::Cancelled]);
            }
            AuditLog::record('post.cancelled', $post);
        });
    }

    /** Publish everything that is due. Called by the scheduler every minute. */
    public function publishDue(int $limit = 10): int
    {
        $this->flagStaleClaims();

        $ids = PostTarget::where('status', TargetStatus::Scheduled)
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->limit($limit)
            ->pluck('id');

        foreach ($ids as $id) {
            $this->publishTarget($id);
        }

        return $ids->count();
    }

    public function publishTarget(int $targetId): void
    {
        $target = $this->claim($targetId);
        if ($target === null) {
            return;
        }

        try {
            $result = $this->publisherFor($target->account->platform)->publish($target);
        } catch (Throwable $e) {
            report($e);
            // We cannot know how far the request got.
            $result = PublishingResult::unknown('An unexpected error interrupted publishing. Check the account.');
        }

        $this->record($target, $result);
    }

    /** Re-queue a target that definitely did not publish. */
    public function retry(PostTarget $target): void
    {
        DB::transaction(function () use ($target) {
            $post = Post::lockForUpdate()->findOrFail($target->post_id);
            $target = PostTarget::lockForUpdate()->findOrFail($target->id);

            if ($target->status !== TargetStatus::Failed) {
                throw new DomainException('Only a failed destination can be retried.');
            }
            $this->assertApproved($post);

            $target->update(['status' => TargetStatus::Scheduled, 'scheduled_at' => now(), 'attempts' => 0, 'last_error' => null]);
            $this->syncPostStatus($post);
            AuditLog::record('target.retried', $target);
        });
    }

    /** The administrator checked the platform and tells us what really happened. */
    public function reconcile(PostTarget $target, bool $wasPublished, ?string $platformPostId = null): void
    {
        DB::transaction(function () use ($target, $wasPublished, $platformPostId) {
            $post = Post::lockForUpdate()->findOrFail($target->post_id);
            $target = PostTarget::lockForUpdate()->findOrFail($target->id);

            if ($target->status !== TargetStatus::NeedsReconciliation) {
                throw new DomainException('This destination does not need reconciliation.');
            }

            $target->update($wasPublished
                ? [
                    'status' => TargetStatus::Published,
                    'published_at' => $target->claimed_at ?? now(),
                    'platform_post_id' => $platformPostId,
                    'last_error' => null,
                ]
                : [
                    'status' => TargetStatus::Failed,
                    'platform_container_id' => null,
                    'last_error' => 'Confirmed not published. It is safe to retry.',
                ]);

            $target->logs()->create([
                'attempt_number' => $target->attempts,
                'status' => $wasPublished ? 'reconciled_published' : 'reconciled_not_published',
                'response_summary' => 'Set manually by the administrator.',
            ]);
            $this->syncPostStatus($post);
            AuditLog::record('target.reconciled', $target, ['published' => $wasPublished]);
        });
    }

    /**
     * Run every safety check under a row lock and mark the target as in progress,
     * so overlapping runs can never send the same target twice.
     */
    private function claim(int $targetId): ?PostTarget
    {
        return DB::transaction(function () use ($targetId) {
            $postId = PostTarget::whereKey($targetId)->value('post_id');
            if ($postId === null) {
                return null;
            }

            // Lock order is always post, then target.
            $post = Post::lockForUpdate()->find($postId);
            $target = PostTarget::lockForUpdate()->find($targetId);

            if ($target === null || $target->status !== TargetStatus::Scheduled
                || $target->platform_post_id !== null || $target->published_at !== null
                || $target->scheduled_at === null || $target->scheduled_at->isFuture()) {
                return null;
            }

            $target->load(['account.brand', 'media']);
            $target->setRelation('post', $post);

            $problem = match (true) {
                ! $post->hasCurrentApproval() => 'The current version of this post is not approved.',
                ! $target->account->brand->is_active => 'This brand is deactivated.',
                ! $target->account->isUsable() => 'The social account is disconnected or its token has expired.',
                default => $this->publisherFor($target->account->platform)->validateTarget($target)[0]
                    ?? $this->mediaUrlProblem(),
            };

            if ($problem !== null) {
                $target->update(['status' => TargetStatus::Failed, 'last_error' => $problem]);
                $target->logs()->create([
                    'attempt_number' => $target->attempts,
                    'status' => 'blocked',
                    'response_summary' => $problem,
                ]);
                $this->syncPostStatus($post);

                return null;
            }

            $target->update([
                'status' => TargetStatus::Publishing,
                'claimed_at' => now(),
                'attempts' => $target->attempts + 1,
            ]);
            $post->update(['status' => PostStatus::Publishing]);

            return $target;
        });
    }

    private function record(PostTarget $target, PublishingResult $result): void
    {
        DB::transaction(function () use ($target, $result) {
            $post = Post::lockForUpdate()->findOrFail($target->post_id);

            $changes = match ($result->outcome) {
                PublishingResult::SUCCESS => [
                    'status' => TargetStatus::Published,
                    'published_at' => now(),
                    'platform_post_id' => $result->platformPostId,
                    'last_error' => null,
                ],
                PublishingResult::FAILED => [
                    'status' => TargetStatus::Failed,
                    'last_error' => $result->summary,
                ],
                PublishingResult::UNKNOWN => [
                    'status' => TargetStatus::NeedsReconciliation,
                    'last_error' => $result->summary,
                ],
                PublishingResult::PROCESSING => $target->attempts < self::MAX_PROCESSING_CHECKS
                    ? ['status' => TargetStatus::Scheduled, 'scheduled_at' => now()->addMinute()]
                    : ['status' => TargetStatus::Failed, 'last_error' => 'The platform did not finish processing the image.'],
            };

            PostTarget::findOrFail($target->id)->update($changes + ['platform_container_id' => $result->containerId]);

            $target->logs()->create([
                'attempt_number' => $target->attempts,
                'status' => $result->outcome,
                'response_code' => $result->responseCode,
                'request_summary' => "Publish image to {$target->account->platform->label()} account {$target->account->account_name}",
                'response_summary' => $result->summary,
            ]);

            $this->syncPostStatus($post);
        });
    }

    private function flagStaleClaims(): void
    {
        $stale = PostTarget::where('status', TargetStatus::Publishing)
            ->where('claimed_at', '<', now()->subMinutes(self::STALE_MINUTES))
            ->get();

        foreach ($stale as $target) {
            $target->update([
                'status' => TargetStatus::NeedsReconciliation,
                'last_error' => 'Publishing was interrupted. Check the account before doing anything else.',
            ]);
            $this->syncPostStatus($target->post);
        }
    }

    private function syncPostStatus(Post $post): void
    {
        $statuses = $post->targets()->get()->pluck('status')
            ->reject(fn (TargetStatus $status) => $status === TargetStatus::Cancelled);

        $post->update(['status' => match (true) {
            $statuses->isEmpty() => PostStatus::Cancelled,
            $statuses->contains(TargetStatus::Publishing) => PostStatus::Publishing,
            $statuses->contains(TargetStatus::Scheduled) => PostStatus::Scheduled,
            $statuses->contains(TargetStatus::Failed),
            $statuses->contains(TargetStatus::NeedsReconciliation) => PostStatus::Failed,
            $statuses->every(fn ($status) => $status === TargetStatus::Published) => PostStatus::Published,
            default => PostStatus::Approved,
        }]);
    }

    private function assertApproved(Post $post): void
    {
        $blocked = [PostStatus::Draft, PostStatus::PendingApproval, PostStatus::Rejected];

        if (in_array($post->status, $blocked, true) || ! $post->hasCurrentApproval()) {
            throw new DomainException('The current version of this post must be approved first.');
        }
    }

    /** Platforms download the image from us, which needs a public HTTPS address. */
    private function mediaUrlProblem(): ?string
    {
        return str_starts_with((string) config('app.url'), 'https://')
            ? null
            : 'APP_URL must be a public https:// address so platforms can fetch the image.';
    }
}
