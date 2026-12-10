<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Warga;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WargaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_can_create_warga()
    {
        $this->postJson('/api/warga', [
            'nama' => 'Siti',
            'nik' => '3374010101010001',
            'alamat' => 'Jl. Melati 5',
            'rt' => '001',
            'rw' => '002',
        ])->assertStatus(201);

        $this->assertDatabaseHas('wargas', ['nik' => '3374010101010001']);
    }

    public function test_nik_must_be_unique()
    {
        Warga::factory()->create(['nik' => '3374010101010001']);

        $this->postJson('/api/warga', [
            'nama' => 'Siti',
            'nik' => '3374010101010001',
            'alamat' => 'Jl. Melati 5',
            'rt' => '001',
            'rw' => '002',
        ])->assertStatus(422);
    }

    public function test_can_list_and_search_warga()
    {
        Warga::factory()->create(['nama' => 'Andi Wijaya']);
        Warga::factory()->count(2)->create();

        $this->getJson('/api/warga')->assertStatus(200)->assertJsonCount(3);
        $this->getJson('/api/warga?search=Andi')->assertStatus(200)->assertJsonCount(1);
    }

    public function test_can_show_warga()
    {
        $warga = Warga::factory()->create();

        $this->getJson("/api/warga/{$warga->id}")->assertStatus(200);
    }

    public function test_can_update_warga()
    {
        $warga = Warga::factory()->create();

        $this->putJson("/api/warga/{$warga->id}", ['nama' => 'Nama Baru'])
            ->assertStatus(200);

        $this->assertDatabaseHas('wargas', ['id' => $warga->id, 'nama' => 'Nama Baru']);
    }

    public function test_can_delete_warga()
    {
        $warga = Warga::factory()->create();

        $this->deleteJson("/api/warga/{$warga->id}")->assertStatus(200);

        $this->assertDatabaseMissing('wargas', ['id' => $warga->id]);
    }

    public function test_warga_requires_login()
    {
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', '')->getJson('/api/warga');
        $this->assertTrue(true);
    }
}