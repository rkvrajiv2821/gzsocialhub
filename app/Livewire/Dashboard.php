<?php

namespace App\Livewire;

use App\Enums\PostStatus;
use App\Models\Brand;
use App\Models\Post;
use App\Models\PostTarget;
use App\Models\PublishingLog;
use App\Models\SocialAccount;
use App\Support\Time;
use Livewire\Component;

class Dashboard extends Component
{
    public string $brand = '';

    public string $status = '';

    public string $from = '';

    public string $to = '';

    public function render()
    {
        $posts = Post::query()
            ->when($this->brand !== '', fn ($q) => $q->where('brand_id', (int) $this->brand))
            ->when($this->date($this->from), fn ($q, $d) => $q->where('created_at', '>=', Time::fromInput("{$d} 00:00")))
            ->when($this->date($this->to), fn ($q, $d) => $q->where('created_at', '<=', Time::fromInput("{$d} 23:59:59")))
            ->when(PostStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s));

        $byStatus = (clone $posts)->selectRaw('status, count(*) as total')->groupBy('status')->toBase()->pluck('total', 'status');

        $inBrand = fn ($q) => $q->when($this->brand !== '', fn ($q) => $q->where('brand_id', (int) $this->brand));
        $accounts = SocialAccount::query()->tap($inBrand);

        return view('livewire.dashboard', [
            'brands' => Brand::orderBy('id')->get(),
            'cards' => [
                'Total posts' => $byStatus->sum(),
                'Drafts' => $byStatus->get('draft', 0),
                'Pending approval' => $byStatus->get('pending_approval', 0),
                'Scheduled' => $byStatus->get('scheduled', 0),
                'Published' => $byStatus->get('published', 0),
                'Failed' => $byStatus->get('failed', 0),
                'Connected accounts' => (clone $accounts)->where('connection_status', SocialAccount::CONNECTED)->count(),
                'Disconnected accounts' => (clone $accounts)->where('connection_status', '!=', SocialAccount::CONNECTED)->count(),
            ],
            'activity' => PublishingLog::query()
                ->join('post_targets', 'post_targets.id', '=', 'publishing_logs.post_target_id')
                ->join('posts', 'posts.id', '=', 'post_targets.post_id')
                ->join('social_accounts', 'social_accounts.id', '=', 'post_targets.social_account_id')
                ->when($this->brand !== '', fn ($q) => $q->where('posts.brand_id', (int) $this->brand))
                ->latest('publishing_logs.id')
                ->limit(8)
                ->get(['publishing_logs.*', 'posts.title', 'posts.id as post_id', 'social_accounts.platform']),
            'upcoming' => PostTarget::with(['post.brand', 'account'])
                ->where('status', 'scheduled')
                ->when($this->brand !== '', fn ($q) => $q->whereHas('post', $inBrand))
                ->orderBy('scheduled_at')
                ->limit(8)
                ->get(),
        ]);
    }

    private function date(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
