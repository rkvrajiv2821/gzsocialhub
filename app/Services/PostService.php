<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Enums\TargetStatus;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\SocialAccount;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PostService
{
    public function __construct(private MediaService $media) {}

    /**
     * Create or update a post.
     *
     * @param  array{brand_id:int,title:string,common_caption:?string,hashtags:?string,destination_url:?string}  $data
     * @param  array<int, ?string>  $targets  social account id => platform caption (null = common caption)
     */
    public function save(Post $post, array $data, array $targets, ?UploadedFile $image = null): Post
    {
        return DB::transaction(function () use ($post, $data, $targets, $image) {
            $creating = ! $post->exists;

            if (! $creating) {
                $post = Post::lockForUpdate()->findOrFail($post->id);
                if (! $post->isEditable()) {
                    throw new DomainException('This post has already been sent to a platform and can no longer be edited.');
                }
                // The brand of an existing post never changes.
                $data['brand_id'] = $post->brand_id;
            }

            // Only accounts belonging to the post's own brand can be targeted.
            $allowed = SocialAccount::where('brand_id', $data['brand_id'])
                ->whereIn('id', array_keys($targets))
                ->pluck('id')->all();
            if (count($allowed) !== count($targets)) {
                throw new DomainException('A selected account does not belong to this brand.');
            }

            $post->fill([
                'brand_id' => $data['brand_id'],
                'title' => $data['title'],
                'common_caption' => $this->blankToNull($data['common_caption'] ?? null),
                'hashtags' => $this->blankToNull($data['hashtags'] ?? null),
                'destination_url' => $this->blankToNull($data['destination_url'] ?? null),
            ]);

            $contentChanged = $creating || $post->isDirty() || $image !== null
                || $this->targetsChanged($post, $targets);

            if ($creating) {
                $post->user_id = auth()->id();
            }
            $post->save();

            if ($image) {
                $old = $post->mediaAssets()->get();
                $this->media->store($image, $post);
                $old->each(fn ($asset) => $this->media->delete($asset));
            }

            if (! $contentChanged) {
                return $post;
            }

            $mediaId = $post->media()->first()?->id;
            $removed = $post->targets()->whereNotIn('social_account_id', array_keys($targets))->with('logs')->get();
            foreach ($removed as $target) {
                // Removing a destination deletes its attempt log, so keep a copy in the audit trail.
                if ($target->logs->isNotEmpty()) {
                    AuditLog::record('target.removed', $post, [
                        'social_account_id' => $target->social_account_id,
                        'attempts' => $target->logs->map->only(['status', 'response_code', 'response_summary'])->all(),
                    ]);
                }
                $target->delete();
            }
            foreach ($targets as $accountId => $caption) {
                $post->targets()->updateOrCreate(['social_account_id' => $accountId], [
                    'media_asset_id' => $mediaId,
                    'platform_caption' => $this->blankToNull($caption),
                    'status' => TargetStatus::Pending,
                    'scheduled_at' => null,
                    'platform_container_id' => null,
                    'attempts' => 0,
                    'last_error' => null,
                ]);
            }

            if (! $creating) {
                // Any content change creates a new version, which invalidates earlier approval.
                $post->update([
                    'content_version' => $post->content_version + 1,
                    'status' => PostStatus::Draft,
                    'submitted_at' => null,
                ]);
            }

            AuditLog::record($creating ? 'post.created' : 'post.updated', $post, ['version' => $post->content_version]);

            return $post;
        });
    }

    public function delete(Post $post): void
    {
        DB::transaction(function () use ($post) {
            $post = Post::lockForUpdate()->findOrFail($post->id);
            $everSent = ! $post->isEditable()
                || $post->targets()->whereHas('logs')->exists();
            if ($everSent) {
                throw new DomainException('Posts with publishing history are kept. Cancel it instead.');
            }

            AuditLog::record('post.deleted', $post, ['title' => $post->title]);
            $post->mediaAssets()->get()->each(fn ($asset) => $this->media->delete($asset));
            $post->delete();
        });
    }

    private function targetsChanged(Post $post, array $targets): bool
    {
        $current = $post->targets()->pluck('platform_caption', 'social_account_id')->all();
        $next = array_map($this->blankToNull(...), $targets);
        ksort($current);
        ksort($next);

        return $current !== $next;
    }

    private function blankToNull(?string $value): ?string
    {
        // Browsers send CRLF; normalise so an unchanged caption does not look edited.
        $value = $value === null ? '' : trim(str_replace("\r\n", "\n", $value));

        return $value === '' ? null : $value;
    }
}
