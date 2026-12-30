<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class FondasiTest extends TestCase
{
    public function test_path_api_yang_tidak_ada_menjawab_json(): void
    {
        $this->get('/api/v1/tidak-ada')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_tanpa_token_dan_tanpa_header_accept_menjawab_401(): void
    {
        Route::middleware('auth:sanctum')->get('/api/v1/coba-token', fn () => []);

        $this->get('/api/v1/coba-token')->assertUnauthorized();
    }

    public function test_pesan_validasi_berbahasa_indonesia(): void
    {
        app()->setLocale('id');

        $pesan = Validator::make(['password' => 'abc'], ['password' => 'min:8'])->errors()->first();

        $this->assertSame('Kata sandi minimal 8 karakter.', $pesan);
    }
}
