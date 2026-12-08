<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\Brand;
use App\Models\SocialAccount;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse-battery']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse-battery']);
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery']);

        $this->assertGuest();
    }

    public function test_registration_and_reset_do_not_exist_and_guests_are_redirected(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        foreach (['/', '/brands', '/accounts', '/posts', '/posts/create', '/approvals', '/calendar', '/history'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_every_screen_renders_with_security_headers(): void
    {
        $this->admin();
        foreach (['/', '/brands', '/brands/create', '/brands/'.$this->brand()->id.'/edit', '/accounts', '/posts', '/posts/create', '/approvals', '/history'] as $path) {
            $this->get($path)->assertOk()->assertHeader('X-Frame-Options', 'DENY');
        }
        foreach (['month', 'week', 'day', 'list'] as $view) {
            $this->get("/calendar?view={$view}")->assertOk();
        }
    }

    public function test_three_brands_are_seeded_only_once(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Brand::count());
    }

    public function test_brand_create_update_and_delete(): void
    {
        $this->admin();

        $this->post('/brands', ['name' => 'New Brand', 'is_active' => '1', 'logo' => $this->image('logo.png', 200, 200)])
            ->assertRedirect('/brands');
        $brand = Brand::where('slug', 'new-brand')->firstOrFail();
        Storage::disk('local')->assertExists($brand->logo_path);
        $this->assertStringNotContainsString('logo.png', $brand->logo_path);

        $this->put("/brands/{$brand->id}", ['name' => 'Renamed', 'primary_color' => '#112233'])->assertRedirect('/brands');
        $this->assertSame('Renamed', $brand->fresh()->name);
        $this->assertFalse($brand->fresh()->is_active);

        $this->delete("/brands/{$brand->id}")->assertRedirect('/brands');
        $this->assertNull($brand->fresh());
        $this->assertDatabaseHas('audit_logs', ['action' => 'brand.deleted']);
    }

    public function test_brand_with_accounts_cannot_be_deleted(): void
    {
        $this->admin();
        $this->account('facebook');

        $this->delete('/brands/'.$this->brand()->id)->assertForbidden();
    }

    public function test_unsafe_logos_are_rejected(): void
    {
        $this->admin();
        $bad = [
            UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>'),
            UploadedFile::fake()->createWithContent('shell.png', '<?php echo 1;'),
            $this->image('big.png', 200, 200)->size(3000),
        ];

        foreach ($bad as $file) {
            $this->post('/brands', ['name' => 'X', 'logo' => $file])->assertSessionHasErrors('logo');
        }
        $this->assertSame(3, Brand::count());
    }

    public function test_dashboard_shows_real_counts(): void
    {
        $this->admin();
        Livewire::test(Dashboard::class)
            ->assertViewHas('cards', fn ($cards) => array_sum($cards) === 0)
            ->assertSee('No publishing activity yet.');

        $this->makePost([$this->account('facebook')]);

        Livewire::test(Dashboard::class)
            ->assertViewHas('cards', fn ($c) => $c['Total posts'] === 1 && $c['Drafts'] === 1 && $c['Connected accounts'] === 1)
            ->set('brand', (string) $this->brand('ai-with-rk')->id)
            ->assertViewHas('cards', fn ($c) => $c['Total posts'] === 0);
    }

    public function test_no_account_is_shown_as_connected_without_oauth(): void
    {
        $this->admin();

        $this->assertSame(0, SocialAccount::count());
        $this->get('/accounts')->assertSee('Not connected')->assertDontSee('badge bg-green-100', false);
    }

    public function test_tokens_are_encrypted_and_never_rendered(): void
    {
        $this->admin();
        $account = $this->account('facebook');

        $stored = DB::table('social_accounts')->value('access_token');
        $this->assertStringNotContainsString('secret-token', $stored);
        $this->assertArrayNotHasKey('access_token', $account->toArray());
        $this->get('/accounts')->assertSee('test_facebook')->assertDontSee('secret-token');
    }

    public function test_install_creates_one_admin_from_config(): void
    {
        config(['social.admin' => ['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'long-enough-password']]);

        $this->artisan('app:install')->assertSuccessful();
        $this->artisan('app:install')->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertSame(3, Brand::count());
    }
}
