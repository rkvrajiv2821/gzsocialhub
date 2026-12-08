<?php

namespace Tests;

use App\Models\Brand;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\PostService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        // No test may ever reach a real platform.
        Http::preventStrayRequests();
        config(['app.url' => 'https://social.example.test']);
    }

    protected function admin(): User
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    protected function brand(string $slug = 'itsglymzo'): Brand
    {
        return Brand::where('slug', $slug)->firstOrFail();
    }

    /** A connected account that exists only inside the test database. */
    protected function account(string $platform, ?Brand $brand = null): SocialAccount
    {
        return SocialAccount::create([
            'brand_id' => ($brand ?? $this->brand())->id,
            'platform' => $platform,
            'account_name' => "test_{$platform}",
            'platform_account_id' => "id_{$platform}",
            'access_token' => "secret-token-{$platform}",
            'connection_status' => SocialAccount::CONNECTED,
            'meta' => $platform === 'pinterest' ? ['board_id' => '99', 'board_name' => 'Board'] : null,
        ]);
    }

    protected function image(string $name = 'poster.png', int $width = 1080, int $height = 1080): UploadedFile
    {
        return UploadedFile::fake()->image($name, $width, $height);
    }

    /** @param SocialAccount[] $accounts */
    protected function makePost(array $accounts, array $data = []): Post
    {
        return app(PostService::class)->save(new Post, $data + [
            'brand_id' => $this->brand()->id,
            'title' => 'Launch poster',
            'common_caption' => 'Hello world',
            'hashtags' => '#design',
            'destination_url' => null,
        ], collect($accounts)->mapWithKeys(fn ($a) => [$a->id => null])->all(), $this->image());
    }

    protected function approve(Post $post): Post
    {
        $approvals = app(ApprovalService::class);
        $approvals->submit($post);
        $approvals->decide($post, 'approved', $post->fresh()->content_version);

        return $post->fresh();
    }
}
