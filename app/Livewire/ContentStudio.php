<?php

namespace App\Livewire;

use App\Enums\Platform;
use App\Models\Brand;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Services\ApprovalService;
use App\Services\PostService;
use App\Services\Publishing\CaptionBuilder;
use DomainException;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class ContentStudio extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $postId = null;

    public string $brandId = '';

    public string $title = '';

    public string $caption = '';

    public string $hashtags = '';

    public string $url = '';

    /** @var array<int, string> */
    public array $selected = [];

    /** @var array<int, string> account id => custom caption */
    public array $captions = [];

    public $image = null;

    public function mount(?Post $post = null): void
    {
        if (! $post?->exists) {
            return;
        }
        $this->postId = $post->id;
        $this->brandId = (string) $post->brand_id;
        $this->title = $post->title;
        $this->caption = (string) $post->common_caption;
        $this->hashtags = (string) $post->hashtags;
        $this->url = (string) $post->destination_url;
        foreach ($post->targets as $target) {
            $this->selected[] = (string) $target->social_account_id;
            $this->captions[$target->social_account_id] = (string) $target->platform_caption;
        }
    }

    public function updatedBrandId(): void
    {
        $this->selected = [];
        $this->captions = [];
        $this->hashtags = (string) Brand::find((int) $this->brandId)?->default_hashtags;
    }

    public function save(PostService $posts)
    {
        $post = $this->persist($posts);

        return redirect()->route('posts.show', $post)->with('status', 'Draft saved.');
    }

    public function submit(PostService $posts, ApprovalService $approvals)
    {
        $post = $this->persist($posts);

        try {
            $approvals->submit($post);
        } catch (DomainException $e) {
            return redirect()->route('posts.show', $post)->withErrors(['action' => 'Saved as draft. '.$e->getMessage()]);
        }

        return redirect()->route('posts.show', $post)->with('status', 'Submitted for approval.');
    }

    private function persist(PostService $posts): Post
    {
        $this->validate([
            'brandId' => ['required', 'exists:brands,id'],
            'title' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:63206'],
            'hashtags' => ['nullable', 'string', 'max:2000'],
            'url' => ['nullable', 'url:http,https', 'max:2000'],
            'selected' => ['array', 'max:12'],
            'captions.*' => ['nullable', 'string', 'max:63206'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('social.media.max_kilobytes')],
        ], attributes: ['brandId' => 'brand', 'url' => 'destination URL']);

        $targets = [];
        foreach ($this->selected as $id) {
            $targets[(int) $id] = $this->captions[(int) $id] ?? null;
        }

        try {
            $post = $posts->save($this->postId ? Post::findOrFail($this->postId) : new Post, [
                'brand_id' => (int) $this->brandId,
                'title' => $this->title,
                'common_caption' => $this->caption,
                'hashtags' => $this->hashtags,
                'destination_url' => $this->url,
            ], $targets, $this->image);
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['title' => $e->getMessage()]);
        }
        $this->postId = $post->id;

        return $post;
    }

    public function render()
    {
        $accounts = $this->brandId === '' ? collect() : SocialAccount::where('brand_id', (int) $this->brandId)
            ->where('connection_status', SocialAccount::CONNECTED)
            ->orderBy('platform')->get();

        $draft = new Post(['common_caption' => $this->caption, 'hashtags' => $this->hashtags, 'destination_url' => $this->url]);
        $previews = $accounts->whereIn('id', array_map('intval', $this->selected))->map(fn (SocialAccount $a) => [
            'account' => $a,
            'text' => $text = CaptionBuilder::build($draft, $a->platform, $this->captions[$a->id] ?? null),
            'length' => mb_strlen($text),
            'limit' => $a->platform->captionLimit(),
        ]);

        $imageUrl = null;
        if ($this->image && in_array(strtolower($this->image->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $imageUrl = $this->image->temporaryUrl();
        } elseif ($this->postId && ($media = Post::find($this->postId)?->media)) {
            $imageUrl = route('media.show', $media);
        }

        return view('livewire.content-studio', [
            'brands' => Brand::where('is_active', true)->orWhere('id', (int) $this->brandId)->orderBy('id')->get(),
            'accounts' => $accounts,
            'previews' => $previews,
            'imageUrl' => $imageUrl,
            'platforms' => Platform::cases(),
        ]);
    }
}
