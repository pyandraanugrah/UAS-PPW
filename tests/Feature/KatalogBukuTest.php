<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KatalogBukuTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@lab.test')->firstOrFail();
    }

    private function pembaca(): User
    {
        return User::where('email', 'pembaca@lab.test')->firstOrFail();
    }

    private function kategori(string $nama): Kategori
    {
        return Kategori::where('nama', $nama)->firstOrFail();
    }

    public function test_data_awal_relasi_dan_tampilan_admin(): void
    {
        $this->actingAs($this->admin())
            ->get(route('buku.index'))
            ->assertOk()
            ->assertSee('BK001')
            ->assertSee('Dasar PHP')
            ->assertSee('Pemrograman')
            ->assertSee('BK002')
            ->assertSee('Belajar Laravel')
            ->assertSee('Framework')
            ->assertSee('Tambah Buku')
            ->assertSee('Ubah')
            ->assertSee('Hapus');

        $this->assertSame(
            'Framework',
            Buku::where('kode', 'BK002')->firstOrFail()->kategori->nama
        );
        $this->assertSame(
            1,
            $this->kategori('Framework')->bukus()->count()
        );
    }

    public function test_pembaca_mencari_laravel_hanya_mendapat_bk002_tanpa_aksi_tulis(): void
    {
        $this->actingAs($this->pembaca())
            ->get(route('buku.index', ['q' => 'Laravel']))
            ->assertOk()
            ->assertSee('BK002')
            ->assertSee('Belajar Laravel')
            ->assertDontSee('BK001')
            ->assertDontSee('Dasar PHP')
            ->assertDontSee('Tambah Buku')
            ->assertDontSee('Ubah')
            ->assertDontSee('Hapus');
    }

    public function test_admin_filter_framework_dan_kombinasi_pencarian_filter(): void
    {
        $frameworkId = $this->kategori('Framework')->id;

        $this->actingAs($this->admin())
            ->get(route('buku.index', ['kategori_id' => $frameworkId]))
            ->assertOk()
            ->assertSee('BK002')
            ->assertSee('Belajar Laravel')
            ->assertDontSee('BK001')
            ->assertSee('Ubah');

        $this->actingAs($this->admin())
            ->get(route('buku.index', ['kategori' => 'Framework']))
            ->assertOk()
            ->assertSee('BK002')
            ->assertDontSee('BK001');

        // Pencarian "PHP" hanya cocok dengan BK001 (Pemrograman),
        // filter Framework hanya cocok dengan BK002; gabungan keduanya harus kosong.
        $this->actingAs($this->admin())
            ->get(route('buku.index', [
                'q' => 'PHP',
                'kategori_id' => $frameworkId,
            ]))
            ->assertOk()
            ->assertDontSee('BK001')
            ->assertDontSee('BK002')
            ->assertSee('Tidak ada buku yang cocok.');

        // Pencarian "Laravel" + filter Framework harus menyisakan tepat BK002.
        $this->actingAs($this->admin())
            ->get(route('buku.index', [
                'q' => 'Laravel',
                'kategori_id' => $frameworkId,
            ]))
            ->assertOk()
            ->assertSee('BK002')
            ->assertSee('Belajar Laravel')
            ->assertDontSee('BK001')
            ->assertDontSee('Dasar PHP')
            ->assertSee('Ubah');
    }

    public function test_admin_menambah_mengubah_dan_menghapus_bk003(): void
    {
        $admin = $this->admin();
        $pemrogramanId = $this->kategori('Pemrograman')->id;

        $this->actingAs($admin)
            ->post(route('buku.store'), [
                'kode' => 'BK003',
                'judul' => 'Pengantar MVC',
                'kategori_id' => $pemrogramanId,
            ])
            ->assertRedirect(route('buku.index'));

        $buku = Buku::where('kode', 'BK003')->firstOrFail();
        $this->assertSame('Pengantar MVC', $buku->judul);
        $this->assertSame('Pemrograman', $buku->kategori->nama);

        $this->actingAs($admin)
            ->put(route('buku.update', $buku), [
                'kode' => 'BK003',
                'judul' => 'Pengantar MVC Revisi',
                'kategori_id' => $this->kategori('Framework')->id,
            ])
            ->assertRedirect(route('buku.index'));

        $this->assertSame('Pengantar MVC Revisi', $buku->fresh()->judul);
        $this->assertSame('Framework', $buku->fresh()->kategori->nama);

        $this->actingAs($admin)
            ->delete(route('buku.destroy', $buku))
            ->assertRedirect(route('buku.index'));

        $this->assertDatabaseMissing('bukus', ['kode' => 'BK003']);
        $this->actingAs($admin)
            ->get(route('buku.index'))
            ->assertDontSee('BK003');
    }

    public function test_validasi_menolak_kode_duplikat_dan_data_tidak_berubah(): void
    {
        $this->actingAs($this->admin())
            ->post(route('buku.store'), [
                'kode' => 'BK001',
                'judul' => 'Buku Duplikat',
                'kategori_id' => $this->kategori('Pemrograman')->id,
            ])
            ->assertSessionHasErrors('kode');

        $this->assertSame(2, Buku::count());
        $this->assertSame('Dasar PHP', Buku::where('kode', 'BK001')->firstOrFail()->judul);

        $this->actingAs($this->admin())
            ->post(route('buku.store'), [
                'kode' => 'BK004',
                'judul' => '',
                'kategori_id' => 9999,
            ])
            ->assertSessionHasErrors(['judul', 'kategori_id']);

        $this->assertSame(2, Buku::count());
    }

    public function test_pembaca_ditolak_server_pada_semua_route_tulis(): void
    {
        $pembaca = $this->pembaca();
        $bk001 = Buku::where('kode', 'BK001')->firstOrFail();
        $data = [
            'kode' => 'BK999',
            'judul' => 'Buku Ilegal',
            'kategori_id' => $this->kategori('Pemrograman')->id,
        ];

        $this->actingAs($pembaca)->get(route('buku.create'))->assertForbidden();
        $this->actingAs($pembaca)->post(route('buku.store'), $data)->assertForbidden();
        $this->actingAs($pembaca)->get(route('buku.edit', $bk001))->assertForbidden();
        $this->actingAs($pembaca)->put(route('buku.update', $bk001), $data)->assertForbidden();
        $this->actingAs($pembaca)->delete(route('buku.destroy', $bk001))->assertForbidden();

        $this->assertSame(2, Buku::count());
        $this->assertSame('Dasar PHP', $bk001->fresh()->judul);
    }

    public function test_tamu_diarahkan_login_serta_login_logout_dan_password_hash(): void
    {
        $this->get(route('buku.index'))->assertRedirect(route('login'));
        $this->get(route('buku.create'))->assertRedirect(route('login'));

        $this->assertFalse(Hash::isHashed('admin123'));
        $this->assertTrue(Hash::isHashed($this->admin()->password));
        $this->assertTrue(Hash::isHashed($this->pembaca()->password));

        // Redirect intended: setelah login, pengguna diarahkan ke halaman tulis yang diminta sebelumnya.
        $this->post(route('login.proses'), [
            'email' => 'admin@lab.test',
            'password' => 'admin123',
        ])->assertRedirect(route('buku.create'));
        $this->assertAuthenticatedAs($this->admin());

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_csrf_dan_keamanan_keluaran_data(): void
    {
        $admin = $this->admin();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        $this->actingAs($admin)
            ->get(route('buku.index'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false);

        $this->actingAs($admin)
            ->get(route('buku.create'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        $this->actingAs($admin)
            ->post(route('buku.store'), [
                'kode' => 'BK005',
                'judul' => '<script>alert(1)</script>',
                'kategori_id' => $this->kategori('Pemrograman')->id,
            ]);

        $this->actingAs($admin)
            ->get(route('buku.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
