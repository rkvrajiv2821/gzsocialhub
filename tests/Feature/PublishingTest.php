<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\TargetStatus;
use App\Models\Post;
use App\Services\Publishing\PublishingManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublishingTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): PublishingManager
    {
        return app(PublishingManager::class);
    }

    private function approved(string $platform): Post
    {
        $this->admin();

        return $this->approve($this->makePost([$this->account($platform)]));
    }

    public function test_facebook_success_is_recorded_once(): void
    {
        $post = $this->approved('facebook');
        Http::fake(['graph.facebook.com/*' => Http::response(['id' => '1', 'post_id' => 'page_1'])]);

        $this->manager()->publishNow($post);
        $target = $post->targets()->first();
        $this->manager()->publishTarget($target->id);
        $this->manager()->publishDue();

        $this->assertSame(TargetStatus::Published, $target->status);
        $this->assertSame('page_1', $target->platform_post_id);
        $this->assertSame(PostStatus::Published, $post->fresh()->status);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer secret-token-facebook')
            && ! str_contains($r->url(), 'secret-token')
            && str_contains($r['url'], 'signature='));
    }

    public function test_instagram_waits_for_processing_then_publishes(): void
    {
        $post = $this->approved('instagram');
        Http::fake([
            '*/id_instagram/media' => Http::response(['id' => 'container1']),
            '*/container1*' => Http::sequence()
                ->push(['status_code' => 'IN_PROGRESS'])
                ->push(['status_code' => 'FINISHED']),
            '*/id_instagram/media_publish' => Http::response(['id' => 'ig_9']),
        ]);

        $this->manager()->publishNow($post);
        $this->assertSame(TargetStatus::Scheduled, $post->targets()->first()->status);

        $this->travel(2)->minutes();
        $this->manager()->publishDue();

        $this->assertSame('ig_9', $post->targets()->first()->platform_post_id);
        // The container is reused, not created twice.
        Http::assertSentCount(4);
    }

    public function test_threads_publishes_through_a_container(): void
    {
        $post = $this->approved('threads');
        Http::fake([
            '*/id_threads/threads' => Http::response(['id' => 'c2']),
            '*/c2*' => Http::response(['status' => 'FINISHED']),
            '*/id_threads/threads_publish' => Http::response(['id' => 'th_1']),
        ]);

        $this->manager()->publishNow($post);

        $this->assertSame('th_1', $post->targets()->first()->platform_post_id);
    }

    public function test_pinterest_sends_the_chosen_board(): void
    {
        $post = $this->approved('pinterest');
        Http::fake(['api.pinterest.com/*' => Http::response(['id' => 'pin1'], 201)]);

        $this->manager()->publishNow($post);

        $this->assertSame(TargetStatus::Published, $post->targets()->first()->status);
        Http::assertSent(fn (Request $r) => $r['board_id'] === '99' && $r['media_source']['source_type'] === 'image_url');
    }

    public function test_a_timeout_is_never_retried_automatically(): void
    {
        $post = $this->approved('facebook');
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            throw new ConnectionException('timed out');
        });

        $this->manager()->publishNow($post);
        $this->travel(1)->hours();
        $this->manager()->publishDue();

        $target = $post->targets()->first();
        $this->assertSame(TargetStatus::NeedsReconciliation, $target->status);
        $this->assertSame(1, $calls);
        $this->post("/history/{$target->id}/retry")->assertSessionHasErrors('action');
        $this->get('/history')->assertSee('It was not published');
        $this->get("/posts/{$post->id}/edit")->assertRedirect("/posts/{$post->id}");

        $this->post("/history/{$target->id}/reconcile", ['outcome' => 'published', 'platform_post_id' => 'abc']);
        $this->assertSame(TargetStatus::Published, $target->fresh()->status);
    }

    public function test_a_clear_rejection_fails_and_can_be_retried(): void
    {
        $post = $this->approved('facebook');
        Http::fake(['*' => Http::sequence()
            ->push(['error' => ['message' => 'Bad image']], 400)
            ->push(['post_id' => 'ok'])]);

        $this->manager()->publishNow($post);
        $target = $post->targets()->first();
        $this->assertSame(TargetStatus::Failed, $target->status);
        $this->assertSame('Bad image', $target->last_error);
        $this->assertNull($target->published_at);

        $this->post("/history/{$target->id}/retry")->assertSessionHasNoErrors();
        $this->manager()->publishDue();

        $this->assertSame(TargetStatus::Published, $target->fresh()->status);
    }

    public function test_scheduler_publishes_only_when_due(): void
    {
        $post = $this->approved('facebook');
        Http::fake(['*' => Http::response(['post_id' => 'p'])]);
        $this->manager()->schedule($post, now()->addHour());

        $this->artisan('social:publish-due')->assertSuccessful();
        Http::assertNothingSent();

        $this->travel(61)->minutes();
        $this->artisan('social:publish-due')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_withdrawn_approval_blocks_a_due_target(): void
    {
        $post = $this->approved('facebook');
        $this->manager()->schedule($post, now());
        // Simulate content changing underneath the schedule.
        $post->update(['content_version' => 2]);

        $this->manager()->publishDue();

        $this->assertSame(TargetStatus::Failed, $post->targets()->first()->status);
        Http::assertNothingSent();
    }

    public function test_disconnected_account_blocks_publishing(): void
    {
        $post = $this->approved('facebook');
        $post->targets()->first()->account->update(['connection_status' => 'disconnected', 'access_token' => null]);

        $this->manager()->publishNow($post);

        $this->assertSame(TargetStatus::Failed, $post->targets()->first()->status);
        Http::assertNothingSent();
    }

    public function test_an_interrupted_claim_is_flagged_not_resent(): void
    {
        $post = $this->approved('facebook');
        $post->targets()->update(['status' => TargetStatus::Publishing, 'claimed_at' => now()->subHour()]);

        $this->manager()->publishDue();

        $this->assertSame(TargetStatus::NeedsReconciliation, $post->targets()->first()->status);
        Http::assertNothingSent();
    }

    public function test_media_link_needs_a_valid_signature(): void
    {
        $post = $this->approved('facebook');
        $media = $post->media;
        auth()->logout();
        config(['app.url' => 'http://localhost']);

        $this->get("/media/public/{$media->id}")->assertForbidden();
        $this->get($media->publicUrl())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }
}
