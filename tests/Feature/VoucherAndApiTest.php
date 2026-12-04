<?php

namespace Tests\Feature;

use App\Models\AlamatPengiriman;
use App\Models\CartItem;
use App\Models\Ekspedisi;
use App\Models\Pelanggan;
use App\Models\Produk;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherAndApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_voucher_enforces_exact_time_window_and_quota_limit_of_two(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customerA = User::factory()->create(['email' => 'cust-a@mail.com', 'role' => 'user']);
        $customerB = User::factory()->create(['email' => 'cust-b@mail.com', 'role' => 'user']);
        $customerC = User::factory()->create(['email' => 'cust-c@mail.com', 'role' => 'user']);

        $produk = Produk::create([
            'nama' => 'Hoodie Tel-Merce',
            'sku' => 'HDY-01',
            'merek' => 'TelUWear',
            'kategori' => 'Fashion',
            'berat' => 500,
            'warna' => 'Ungu',
            'ukuran' => 'L',
            'stok' => 10,
            'harga' => 100000,
        ]);

        // Admin creates time-based voucher with quota = 2 via datetime-local format
        $this->actingAs($admin)
            ->post('/vouchers', [
                'kode' => 'FLASH2',
                'jenis' => 'Nominal (Rp)',
                'nilai' => 20000,
                'syarat' => 50000,
                'berlaku_mulai' => now()->subHour()->format('Y-m-d\TH:i'),
                'berlaku_sampai' => now()->addHours(2)->format('Y-m-d\TH:i'),
                'kuota' => 2,
            ])
            ->assertRedirect('/vouchers');

        $voucher = Voucher::where('kode', 'FLASH2')->firstOrFail();
        $this->assertSame(2, $voucher->kuota);
        $this->assertSame(0, $voucher->terpakai);
        $this->assertSame(2, $voucher->sisaKuota());
        $this->assertSame('Aktif', $voucher->statusLabel());

        // Same-day expired by minute is rejected
        $expiredMinuteAgo = Voucher::create([
            'kode' => 'TELAT1M',
            'jenis' => 'Persen (%)',
            'nilai' => 10,
            'syarat' => 50000,
            'berlaku_mulai' => now()->subHours(2),
            'berlaku_sampai' => now()->subMinute(),
            'kuota' => 5,
        ]);
        $this->assertFalse($expiredMinuteAgo->isValidAt());
        $this->assertSame('Kadaluarsa', $expiredMinuteAgo->statusLabel());

        // Same-day upcoming by hour is rejected
        $upcoming = Voucher::create([
            'kode' => 'NANTI1J',
            'jenis' => 'Persen (%)',
            'nilai' => 10,
            'syarat' => 50000,
            'berlaku_mulai' => now()->addHour(),
            'berlaku_sampai' => now()->addHours(3),
            'kuota' => 5,
        ]);
        $this->assertFalse($upcoming->isValidAt());
        $this->assertSame('Belum Mulai', $upcoming->statusLabel());

        // Checkout #1 uses quota 1/2
        CartItem::create(['user_id' => $customerA->id, 'produk_id' => $produk->id, 'qty' => 1]);
        $this->actingAs($customerA)->post('/keranjang/voucher', ['kode' => 'FLASH2'])->assertRedirect('/keranjang');
        $this->actingAs($customerA)->post('/keranjang/checkout')->assertRedirect('/keranjang')->assertSessionHas('success');

        $voucher->refresh();
        $this->assertSame(1, $voucher->terpakai);
        $this->assertSame(1, $voucher->sisaKuota());
        $this->assertTrue($voucher->isAvailable());

        // Checkout #2 uses quota 2/2 -> Kuota Habis
        CartItem::create(['user_id' => $customerB->id, 'produk_id' => $produk->id, 'qty' => 1]);
        $this->actingAs($customerB)->post('/keranjang/voucher', ['kode' => 'FLASH2'])->assertRedirect('/keranjang');
        $this->actingAs($customerB)->post('/keranjang/checkout')->assertRedirect('/keranjang')->assertSessionHas('success');

        $voucher->refresh();
        $this->assertSame(2, $voucher->terpakai);
        $this->assertSame(0, $voucher->sisaKuota());
        $this->assertFalse($voucher->hasRemainingQuota());
        $this->assertSame('Kuota Habis', $voucher->statusLabel());

        // Customer C cannot apply exhausted voucher
        CartItem::create(['user_id' => $customerC->id, 'produk_id' => $produk->id, 'qty' => 1]);
        $this->actingAs($customerC)
            ->post('/keranjang/voucher', ['kode' => 'FLASH2'])
            ->assertSessionHasErrors('voucher');

        // Voucher index displays Kuota Habis & hides Gunakan button for customer
        $this->actingAs($customerC)
            ->get('/vouchers')
            ->assertOk()
            ->assertSee('2 / 2')
            ->assertSee('Kuota Habis');
    }

    public function test_restful_api_auth_and_crud_across_all_modules(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-api@mail.com',
            'password' => 'admin123',
            'role' => 'admin',
        ]);

        $customer = User::factory()->create([
            'email' => 'user-api@mail.com',
            'password' => 'user123',
            'role' => 'user',
        ]);

        // Unauthenticated access to protected route returns 401
        $this->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/produk', [])->assertUnauthorized();

        // Login Admin -> get Bearer token
        $adminLogin = $this->postJson('/api/login', [
            'email' => 'admin-api@mail.com',
            'password' => 'admin123',
        ])->assertOk()->assertJsonPath('status', 'success');

        $adminToken = $adminLogin->json('data.token');
        $this->assertNotEmpty($adminToken);

        $this->withToken($adminToken)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin-api@mail.com');

        // Login Customer -> get Bearer token
        $userToken = $this->postJson('/api/login', [
            'email' => 'user-api@mail.com',
            'password' => 'user123',
        ])->assertOk()->json('data.token');

        // Customer forbidden on admin-only write endpoints
        $this->withToken($userToken)->postJson('/api/produk', [])->assertForbidden();
        $this->withToken($userToken)->postJson('/api/vouchers', [])->assertForbidden();
        $this->withToken($userToken)->postJson('/api/ekspedisi', [])->assertForbidden();

        // 1. Produk API CRUD
        $produkRes = $this->withToken($adminToken)->postJson('/api/produk', [
            'nama' => 'Mouse Wireless',
            'sku' => 'MSW-01',
            'merek' => 'LogiTech',
            'kategori' => 'Elektronik',
            'berat' => 120,
            'warna' => 'Hitam',
            'ukuran' => '-',
            'stok' => 15,
            'harga' => 150000,
        ])->assertCreated()->assertJsonPath('data.sku', 'MSW-01');

        $produkId = $produkRes->json('data.id');

        $this->getJson('/api/produk?q=Mouse')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/produk/{$produkId}")->assertOk()->assertJsonPath('data.nama', 'Mouse Wireless');
        $this->withToken($adminToken)->patchJson("/api/produk/{$produkId}", ['stok' => 20])->assertOk()->assertJsonPath('data.stok', 20);

        // 2. Ekspedisi API CRUD
        $this->withToken($adminToken)->postJson('/api/ekspedisi', [
            'kode' => 'JNE-REG',
            'nama_ekspedisi' => 'JNE',
            'nomor_telepon' => '021-123456',
            'layanan' => 'Reguler',
            'zonasi' => 'Jawa',
        ])->assertCreated();

        $this->getJson('/api/ekspedisi')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/ekspedisi/JNE-REG')->assertOk()->assertJsonPath('data.nama_ekspedisi', 'JNE');
        $this->withToken($adminToken)->putJson('/api/ekspedisi/JNE-REG', [
            'nama_ekspedisi' => 'JNE Express',
            'nomor_telepon' => '021-999999',
            'layanan' => 'Express',
            'zonasi' => 'Nasional',
        ])->assertOk()->assertJsonPath('data.layanan', 'Express');

        // 3. Voucher API CRUD + Check + Redeem Quota
        $voucherRes = $this->withToken($adminToken)->postJson('/api/vouchers', [
            'kode' => 'API50',
            'jenis' => 'Nominal (Rp)',
            'nilai' => 25000,
            'syarat' => 100000,
            'berlaku_mulai' => now()->subMinutes(10)->toIso8601String(),
            'berlaku_sampai' => now()->addHours(2)->toIso8601String(),
            'kuota' => 2,
        ])->assertCreated()->assertJsonPath('data.sisa_kuota', 2);

        $voucherId = $voucherRes->json('data.id');

        $this->postJson('/api/vouchers/cek', ['kode' => 'API50', 'subtotal' => 150000])
            ->assertOk()
            ->assertJsonPath('data.diskon', 25000)
            ->assertJsonPath('data.total_bayar', 125000);

        // Redeem twice -> hits quota 2/2 -> 3rd redeem fails 422
        $this->withToken($userToken)->postJson("/api/vouchers/{$voucherId}/redeem", ['subtotal' => 150000])
            ->assertOk()
            ->assertJsonPath('data.voucher.terpakai', 1)
            ->assertJsonPath('data.voucher.sisa_kuota', 1);

        $this->withToken($userToken)->postJson("/api/vouchers/{$voucherId}/redeem", ['subtotal' => 150000])
            ->assertOk()
            ->assertJsonPath('data.voucher.terpakai', 2)
            ->assertJsonPath('data.voucher.status', 'Kuota Habis');

        $this->withToken($userToken)->postJson("/api/vouchers/{$voucherId}/redeem", ['subtotal' => 150000])
            ->assertStatus(422);

        $this->postJson('/api/vouchers/cek', ['kode' => 'API50', 'subtotal' => 150000])
            ->assertStatus(422);

        // 4. Pelanggan & Alamat API
        $pelangganRes = $this->withToken($adminToken)->postJson('/api/pelanggan', [
            'nama' => 'Budi API',
            'email' => 'budi-api@mail.com',
            'no_hp' => '0812345678',
            'member' => 'Gold',
        ])->assertCreated();

        $pelangganId = $pelangganRes->json('data.id');
        $this->withToken($adminToken)->getJson('/api/pelanggan')->assertOk();

        // Customer creates own alamat
        $alamatRes = $this->withToken($userToken)->postJson('/api/alamat', [
            'label' => 'Kos',
            'alamat' => 'Jl. Telekomunikasi No. 1',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'kode_pos' => '40257',
            'status' => 'Utama',
        ])->assertCreated();

        $alamatId = $alamatRes->json('data.id');
        $this->withToken($userToken)->getJson("/api/alamat/{$alamatId}")->assertOk()->assertJsonPath('data.label', 'Kos');

        // Delete resources via Admin token
        $this->withToken($adminToken)->deleteJson("/api/produk/{$produkId}")->assertOk();
        $this->withToken($adminToken)->deleteJson("/api/vouchers/{$voucherId}")->assertOk();
        $this->withToken($adminToken)->deleteJson('/api/ekspedisi/JNE-REG')->assertOk();
        $this->withToken($adminToken)->deleteJson("/api/pelanggan/{$pelangganId}")->assertOk();
        $this->withToken($userToken)->deleteJson("/api/alamat/{$alamatId}")->assertOk();

        // Logout revokes token
        $this->withToken($adminToken)->postJson('/api/logout')->assertOk();
        $this->assertNull($admin->fresh()->api_token);
        $this->withToken($adminToken)->getJson('/api/me')->assertUnauthorized();
    }
}
