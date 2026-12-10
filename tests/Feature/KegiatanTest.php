<?php

namespace Tests\Feature;

use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class KegiatanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_user_can_create_kegiatan()
    {
        $this->postJson('/api/kegiatan', [
            'judul' => 'Kerja Bakti',
            'tanggal' => '2026-12-20',
            'lokasi' => 'Balai Warga',
        ])->assertStatus(201);

        $this->assertDatabaseHas('kegiatans', ['judul' => 'Kerja Bakti']);
    }

    public function test_user_can_list_kegiatan()
    {
        Kegiatan::factory()->count(2)->create();

        $this->getJson('/api/kegiatan')->assertStatus(200)->assertJsonCount(2);
    }

    public function test_user_can_update_kegiatan()
    {
        $kegiatan = Kegiatan::factory()->create();

        $this->putJson("/api/kegiatan/{$kegiatan->id}", ['judul' => 'Judul Baru'])
            ->assertStatus(200);

        $this->assertDatabaseHas('kegiatans', ['id' => $kegiatan->id, 'judul' => 'Judul Baru']);
    }

    public function test_user_can_delete_kegiatan()
    {
        $kegiatan = Kegiatan::factory()->create();

        $this->deleteJson("/api/kegiatan/{$kegiatan->id}")->assertStatus(200);

        $this->assertDatabaseMissing('kegiatans', ['id' => $kegiatan->id]);
    }
}