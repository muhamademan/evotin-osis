<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vote;
use App\Models\VoterToken;
use App\Support\Csv;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ElectionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Setting::put(['is_open' => '1']);
    }

    private function token(): string
    {
        $plain = VoterToken::generatePlain();
        VoterToken::create(['token_hash' => VoterToken::hash($plain), 'batch' => 'T']);

        return $plain;
    }

    private function admin(): User
    {
        $u = User::factory()->create(['email' => 'admin@test.id', 'password' => 'Rahasia#2026Kuat']);
        $u->is_admin = true;
        $u->save();

        return $u;
    }

    public function test_full_vote_flow_and_token_single_use(): void
    {
        $plain = $this->token();
        $cand = Candidate::first();

        $this->post('/memilih', ['token' => strtolower($plain)])->assertRedirect(route('vote.ballot'));
        $this->get('/memilih/surat-suara')->assertOk()->assertSee($cand->chair_name);
        $this->post('/memilih/surat-suara', ['candidate_id' => $cand->id])->assertRedirect(route('vote.success'));

        $this->assertSame(1, Vote::count());
        $this->assertNotNull(VoterToken::first()->used_at);

        // Sesi pemilih sudah dihapus → tidak bisa memilih lagi
        $this->post('/memilih/surat-suara', ['candidate_id' => $cand->id])->assertRedirect(route('vote.token'));
        // Token yang sama ditolak
        $this->post('/memilih', ['token' => $plain])->assertSessionHasErrors('token');
        $this->assertSame(1, Vote::count());
    }

    public function test_token_cannot_be_reused_even_with_two_sessions(): void
    {
        $plain = $this->token();
        $cand = Candidate::first();

        // Dua perangkat memverifikasi token yang sama sebelum ada yang memilih
        $this->post('/memilih', ['token' => $plain]);
        $sessionA = session()->all();
        $this->flushSession();
        $this->post('/memilih', ['token' => $plain]);
        $sessionB = session()->all();

        $this->flushSession();
        $this->withSession($sessionA)->post('/memilih/surat-suara', ['candidate_id' => $cand->id]);
        $this->flushSession();
        $this->withSession($sessionB)->post('/memilih/surat-suara', ['candidate_id' => $cand->id])->assertSessionHasErrors('token');

        $this->assertSame(1, Vote::count());
    }

    public function test_invalid_token_and_brute_force_is_throttled(): void
    {
        for ($i = 0; $i < \App\Http\Controllers\VoteController::MAX_FAILS; $i++) {
            $this->post('/memilih', ['token' => 'AAAAAAAA'])->assertSessionHasErrors(['token' => 'Token tidak valid. Periksa kembali kodenya.']);
        }
        // Setelah batas, token yang BENAR pun ditolak dari IP ini
        $this->post('/memilih', ['token' => $this->token()])->assertSessionHasErrors('token');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('token'));
    }

    public function test_cannot_vote_without_token_or_for_invalid_candidate(): void
    {
        $this->post('/memilih/surat-suara', ['candidate_id' => 1])->assertRedirect(route('vote.token'));
        $this->post('/memilih', ['token' => $this->token()]);
        $this->post('/memilih/surat-suara', ['candidate_id' => 999])->assertSessionHasErrors('candidate_id');
        $this->assertSame(0, Vote::count());
    }

    public function test_voting_blocked_when_election_closed(): void
    {
        Setting::put(['is_open' => '0']);
        $this->get('/memilih')->assertRedirect(route('home'));
        $this->post('/memilih', ['token' => $this->token()])->assertRedirect(route('home'));
    }

    public function test_csrf_protection_is_active(): void
    {
        // Matikan bypass CSRF bawaan test runner
        $this->app->instance('env', 'production');
        $this->withMiddleware()->post('/memilih', ['token' => 'X'])->assertStatus(419);
    }

    public function test_ballot_secrecy_votes_table_has_no_link_to_voter(): void
    {
        $this->assertSame(['id', 'candidate_id'], Schema::getColumnListing('votes'));
        $plain = $this->token();
        $this->assertDatabaseMissing('voter_tokens', ['token_hash' => $plain]); // tidak disimpan plaintext
    }

    public function test_admin_pages_require_admin_login(): void
    {
        foreach (['/panitia', '/panitia/kandidat', '/panitia/token', '/panitia/pengaturan', '/panitia/hasil.json', '/panitia/hasil.csv'] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }
        $user = User::factory()->create(); // bukan admin
        $this->actingAs($user)->get('/panitia')->assertForbidden();
    }

    public function test_admin_login_locks_after_five_failures(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/panitia/masuk', ['email' => 'admin@test.id', 'password' => 'salah'])->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        }
        $this->post('/panitia/masuk', ['email' => 'admin@test.id', 'password' => 'Rahasia#2026Kuat'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_locked']);
    }

    public function test_non_admin_cannot_login_to_panel(): void
    {
        User::factory()->create(['email' => 'siswa@test.id', 'password' => 'Rahasia#2026Kuat']);
        $this->post('/panitia/masuk', ['email' => 'siswa@test.id', 'password' => 'Rahasia#2026Kuat'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_login_generate_tokens_and_see_results(): void
    {
        $this->admin();
        $this->post('/panitia/masuk', ['email' => 'admin@test.id', 'password' => 'Rahasia#2026Kuat'])->assertRedirect(route('admin.dashboard'));
        $this->post('/panitia/token', ['count' => 10])->assertRedirect(route('admin.tokens.index'));
        $this->assertSame(10, VoterToken::count());
        $codes = session('fresh_tokens.codes');
        $this->assertCount(10, $codes);
        $this->get('/panitia/token')->assertSee($codes[0]);
        $this->getJson('/panitia/hasil.json')->assertOk()->assertJsonPath('integrity', true);
    }

    public function test_xss_in_candidate_name_is_escaped(): void
    {
        $c = Candidate::first();
        $c->update(['chair_name' => '<script>alert(1)</script>']);
        $this->get('/')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_mass_assignment_cannot_grant_admin(): void
    {
        // Mode strict (dev) melempar exception; di produksi atribut dibuang diam-diam.
        $this->expectException(\Illuminate\Database\Eloquent\MassAssignmentException::class);
        User::create(['name' => 'x', 'email' => 'x@x.id', 'password' => 'secret', 'is_admin' => true]);
    }

    public function test_security_headers_present(): void
    {
        $r = $this->get('/');
        $r->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("script-src 'self'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
    }

    public function test_csv_formula_injection_is_neutralized(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", Csv::cell('=HYPERLINK("x")'));
        $this->assertSame('Budi', Csv::cell('Budi'));
    }

    public function test_reset_votes_requires_password_and_confirmation(): void
    {
        $admin = $this->admin();
        Vote::create(['candidate_id' => Candidate::first()->id]);
        $this->actingAs($admin)->delete('/panitia/pengaturan/suara', ['current_password' => 'salah', 'confirm_text' => 'RESET'])->assertSessionHasErrors('current_password');
        $this->assertSame(1, Vote::count());
        $this->actingAs($admin)->delete('/panitia/pengaturan/suara', ['current_password' => 'Rahasia#2026Kuat', 'confirm_text' => 'RESET'])->assertSessionHasNoErrors();
        $this->assertSame(0, Vote::count());
    }

    public function test_photo_upload_is_reencoded_and_non_images_rejected(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin = $this->admin();
        $base = ['number' => 9, 'chair_name' => 'A', 'vice_name' => 'B', 'vision' => 'V', 'missions' => "M1\nM2", 'color' => '#7c5cff'];

        $php = \Illuminate\Http\UploadedFile::fake()->createWithContent('shell.php.jpg', '<?php system($_GET["c"]); ?>');
        $this->actingAs($admin)->post('/panitia/kandidat', $base + ['photo' => $php])->assertSessionHasErrors('photo');

        $img = \Illuminate\Http\UploadedFile::fake()->image('foto.jpg', 1200, 900);
        $this->actingAs($admin)->post('/panitia/kandidat', $base + ['photo' => $img])->assertSessionHasNoErrors();
        $c = Candidate::where('number', 9)->first();
        $this->assertStringEndsWith('.webp', $c->photo_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($c->photo_path);
        $this->assertSame(['M1', 'M2'], $c->missions);

        $this->actingAs($admin)->get('/panitia/log-audit')->assertOk()->assertSee('candidate_create');
    }

    public function test_invalid_color_is_rejected(): void
    {
        $this->actingAs($this->admin())->post('/panitia/kandidat', ['number' => 8, 'chair_name' => 'A', 'vice_name' => 'B', 'vision' => 'V', 'missions' => 'M', 'color' => 'red;background:url(x)'])
            ->assertSessionHasErrors('color');
    }
}
