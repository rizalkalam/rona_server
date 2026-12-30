<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AkunTest extends TestCase
{
    use RefreshDatabase;

    private array $isian = [
        'nama_panggilan' => 'Ais',
        'email' => 'ais@example.com',
        'password' => 'rahasia123',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');
    }

    public function test_daftar_memberi_token_dan_menyimpan_hash(): void
    {
        $this->postJson('/api/v1/auth/daftar', $this->isian)
            ->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'nama_panggilan', 'email']])
            ->assertJsonCount(3, 'user');

        $this->assertTrue(Hash::check('rahasia123', User::sole()->password));
    }

    public function test_email_yang_sama_dengan_huruf_besar_ditolak(): void
    {
        $this->postJson('/api/v1/auth/daftar', ['email' => 'Ais@Example.com'] + $this->isian)
            ->assertCreated()
            ->assertJsonPath('user.email', 'ais@example.com');

        $this->postJson('/api/v1/auth/daftar', $this->isian)
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email ini sudah terdaftar.');
    }

    public function test_daftar_dengan_isian_salah_berpesan_indonesia(): void
    {
        $this->postJson('/api/v1/auth/daftar', ['password' => 'pendek'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Nama panggilan wajib diisi. (dan 2 kesalahan lain)')
            ->assertJsonPath('errors.password.0', 'Kata sandi minimal 8 karakter.');
    }

    public function test_email_bukan_teks_ditolak_422(): void
    {
        foreach (['daftar', 'masuk'] as $aksi) {
            $this->postJson("/api/v1/auth/$aksi", ['email' => ['a']] + $this->isian)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('email');
        }
    }

    public function test_masuk_berhasil(): void
    {
        User::factory()->create(['email' => 'ais@example.com', 'password' => 'rahasia123']);

        $this->postJson('/api/v1/auth/masuk', ['email' => 'AIS@example.com', 'password' => 'rahasia123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_email_salah_dan_sandi_salah_jawabannya_sama(): void
    {
        User::factory()->create(['email' => 'ais@example.com', 'password' => 'rahasia123']);

        $sandi = $this->postJson('/api/v1/auth/masuk', ['email' => 'ais@example.com', 'password' => 'keliru123']);
        $email = $this->postJson('/api/v1/auth/masuk', ['email' => 'lain@example.com', 'password' => 'rahasia123']);

        $sandi->assertUnauthorized()->assertExactJson(['message' => 'Email atau kata sandi salah.']);
        $email->assertUnauthorized()->assertExactJson($sandi->json());
    }

    public function test_percobaan_masuk_keenam_ditolak(): void
    {
        $data = ['email' => 'ais@example.com', 'password' => 'keliru123'];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/masuk', $data)->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/masuk', $data)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi.');
    }

    public function test_percobaan_daftar_ke_21_ditolak(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/auth/daftar', [])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/daftar', [])->assertTooManyRequests();
    }

    public function test_keluar_hanya_menghapus_token_yang_dipakai(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('android')->plainTextToken;
        $user->createToken('android');

        $this->withToken($token)->postJson('/api/v1/auth/keluar')->assertNoContent();
        $this->assertSame(1, PersonalAccessToken::count());

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/auth/keluar')->assertUnauthorized();
    }

    public function test_keluar_tanpa_token_ditolak(): void
    {
        $this->post('/api/v1/auth/keluar')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Sesi tidak berlaku. Silakan masuk lagi.']);
    }

    public function test_token_kedaluwarsa_setelah_90_hari(): void
    {
        $token = User::factory()->create()->createToken('android')->plainTextToken;

        $this->travel(91)->days();

        $this->withToken($token)->postJson('/api/v1/auth/keluar')->assertUnauthorized();
    }
}
