<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\TargetStatus;
use App\Livewire\ContentStudio;
use App\Models\Post;
use App\Services\ApprovalService;
use App\Services\PostService;
use App\Services\Publishing\PublishingManager;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ContentApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function edit(Post $post, array $data): Post
    {
        $targets = $post->targets()->pluck('platform_caption', 'social_account_id')->all();

        return app(PostService::class)->save($post, $data + $post->only([
            'brand_id', 'title', 'common_caption', 'hashtags', 'destination_url',
        ]), $targets);
    }

    public function test_studio_saves_a_post_and_submits_it(): void
    {
        $this->admin();
        $account = $this->account('facebook');

        Livewire::test(ContentStudio::class)
            ->set('brandId', (string) $this->brand()->id)
            ->set('title', 'From the studio')
            ->set('caption', 'Caption')
            ->set('image', $this->image())
            ->set('selected', [(string) $account->id])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $post = Post::firstOrFail();
        $this->assertSame(PostStatus::PendingApproval, $post->status);
        $this->assertSame(1, $post->targets()->count());
        Storage::disk('local')->assertExists($post->media->jpeg_path);
        $this->get("/posts/{$post->id}")->assertOk();
        $this->get("/posts/{$post->id}/edit")->assertOk();
        $this->get('/approvals')->assertSee('From the studio');
    }

    public function test_a_disguised_file_is_not_accepted_as_an_image(): void
    {
        $this->admin();

        $this->expectException(ValidationException::class);
        app(PostService::class)->save(new Post, [
            'brand_id' => $this->brand()->id, 'title' => 'x',
            'common_caption' => null, 'hashtags' => null, 'destination_url' => null,
        ], [], UploadedFile::fake()->createWithContent('photo.jpg', 'not an image'));
    }

    public function test_accounts_of_another_brand_cannot_be_targeted(): void
    {
        $this->admin();
        $other = $this->account('facebook', $this->brand('ai-with-rk'));

        $this->expectException(DomainException::class);
        $this->makePost([$other]);
    }

    public function test_editing_an_approved_post_invalidates_the_approval(): void
    {
        $this->admin();
        $post = $this->approve($this->makePost([$this->account('facebook')]));
        app(PublishingManager::class)->schedule($post, now()->addDay());

        $this->edit($post, ['common_caption' => 'Changed after approval']);
        $post->refresh();

        $this->assertSame(2, $post->content_version);
        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertFalse($post->hasCurrentApproval());
        $this->assertSame(TargetStatus::Pending, $post->targets()->first()->status);
        $this->expectException(DomainException::class);
        app(PublishingManager::class)->schedule($post, now()->addDay());
    }

    public function test_saving_without_changes_keeps_the_approval(): void
    {
        $this->admin();
        $post = $this->approve($this->makePost([$this->account('facebook')]));

        $this->edit($post, []);

        $this->assertSame(1, $post->fresh()->content_version);
        $this->assertTrue($post->fresh()->hasCurrentApproval());
    }

    public function test_approving_a_stale_version_is_refused(): void
    {
        $this->admin();
        $post = $this->makePost([$this->account('facebook')]);
        $this->edit($post, ['title' => 'Version two']);
        app(ApprovalService::class)->submit($post);

        $this->post("/posts/{$post->id}/decide", ['decision' => 'approved', 'content_version' => 1])
            ->assertSessionHasErrors('action');

        $this->assertSame(PostStatus::PendingApproval, $post->fresh()->status);
    }

    public function test_unapproved_posts_cannot_be_published_or_scheduled(): void
    {
        $this->admin();
        $post = $this->makePost([$this->account('facebook')]);

        $this->post("/posts/{$post->id}/publish")->assertSessionHasErrors('action');
        $this->post("/posts/{$post->id}/schedule", ['scheduled_at' => now()->addDays(2)->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('action');
        // Http::preventStrayRequests() would fail the test if anything had been sent.
        $this->assertSame(0, $post->targets()->first()->logs()->count());
    }

    public function test_scheduled_time_is_entered_in_ist_and_stored_in_utc(): void
    {
        $this->admin();
        $post = $this->approve($this->makePost([$this->account('facebook')]));

        $this->post("/posts/{$post->id}/schedule", ['scheduled_at' => '2030-01-15T18:30'])->assertSessionHasNoErrors();

        $this->assertSame('2030-01-15 13:00:00', $post->targets()->first()->scheduled_at->format('Y-m-d H:i:s'));
        $this->get('/calendar?view=day&date=2030-01-15')->assertSee('06:30 PM');
    }

    public function test_instagram_rejects_an_unsupported_shape_before_approval(): void
    {
        $this->admin();
        $account = $this->account('instagram');
        $post = app(PostService::class)->save(new Post, [
            'brand_id' => $this->brand()->id, 'title' => 'Tall',
            'common_caption' => 'x', 'hashtags' => null, 'destination_url' => null,
        ], [$account->id => null], $this->image('tall.png', 500, 1000));

        $this->expectException(DomainException::class);
        app(ApprovalService::class)->submit($post);
    }
}
