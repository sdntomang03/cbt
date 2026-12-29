<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BarangTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_search_items_by_year(): void
    {
        $user = User::factory()->create();
        Barang::create(['year' => 2026, 'arkas_id' => '1.1.01', 'name' => 'Komputer']);

        $response = $this->actingAs($user)->get('/barang?year=2026&search=1.1.01');

        $response->assertOk();
        $response->assertSee('Komputer');
    }

    public function test_authenticated_user_can_download_barang_template(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/barang/template');

        $response->assertOk();
        $response->assertDownload('template_barang.xlsx');
    }

    public function test_admin_can_upload_items_and_admin_can_delete_items_by_year(): void
    {
        $admin = User::factory()->create();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $admin->assignRole('admin');

        $file = UploadedFile::fake()->createWithContent(
            'barang.csv',
            "id_barang,nama_barang\n1.1.01,Komputer\n"
        );

        $this->actingAs($admin)
            ->post('/barang', ['year' => 2026, 'file' => $file])
            ->assertRedirect('/barang?year=2026');

        $this->assertDatabaseHas('barangs', [
            'year' => 2026,
            'arkas_id' => '1.1.01',
            'name' => 'Komputer',
        ]);

        $this->actingAs($admin)
            ->delete('/barang/tahun', ['year' => 2026])
            ->assertRedirect('/barang');

        $this->assertDatabaseMissing('barangs', ['year' => 2026]);
    }
}
