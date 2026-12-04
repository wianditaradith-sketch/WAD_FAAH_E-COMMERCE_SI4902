<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Pelanggan;
use App\Models\Produk;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RevisionFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_replaces_home_and_removes_sidebar_bottom_with_logout_confirmation(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Tel-Merce',
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Admin Tel-Merce')
            ->assertSee('Administrator')
            ->assertSee('id="logoutConfirmModal"', false)
            ->assertSee('Apakah Anda yakin ingin keluar dari akun')
            ->assertDontSee('class="sidebar-bottom"', false)
            ->assertDontSee('class="home-btn"', false);
    }

    public function test_authenticated_user_can_change_their_own_password_via_password_page_and_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Siti Pelanggan',
            'email' => 'siti@mail.com',
            'password' => 'user123',
            'role' => 'user',
        ]);

        $pelanggan = Pelanggan::create([
            'user_id' => $user->id,
            'nama' => 'Siti Pelanggan',
            'email' => 'siti@mail.com',
            'no_hp' => '08123456789',
            'member' => 'Silver',
        ]);

        // Wrong current password rejected
        $this->actingAs($user)
            ->from('/akun/password')
            ->put('/akun/password', [
                'current_password' => 'salah-pw',
                'password' => 'baru1234',
                'password_confirmation' => 'baru1234',
            ])
            ->assertRedirect('/akun/password')
            ->assertSessionHasErrors('current_password');

        // Correct current password updates user password
        $this->actingAs($user)
            ->put('/akun/password', [
                'current_password' => 'user123',
                'password' => 'baru1234',
                'password_confirmation' => 'baru1234',
            ])
            ->assertRedirect('/akun/password')
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('baru1234', $user->fresh()->password));

        // Update password via Edit Profil Pelanggan
        $this->actingAs($user)
            ->put("/pelanggan/{$pelanggan->id}", [
                'nama' => 'Siti Updated',
                'no_hp' => '0812999888',
                'member' => 'Gold',
                'current_password' => 'baru1234',
                'password' => 'profilpw99',
                'password_confirmation' => 'profilpw99',
            ])
            ->assertRedirect('/pelanggan');

        $this->assertSame('Siti Updated', $pelanggan->fresh()->nama);
        $this->assertTrue(Hash::check('profilpw99', $user->fresh()->password));
    }

    public function test_voucher_requires_valid_expiration_range_and_displays_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from('/vouchers/create')
            ->post('/vouchers', [
                'kode' => 'BADEXP',
                'jenis' => 'Persen (%)',
                'nilai' => 15,
                'syarat' => 50000,
                'berlaku_mulai' => '2026-12-10',
                'berlaku_sampai' => '2026-12-01',
            ])
            ->assertRedirect('/vouchers/create')
            ->assertSessionHasErrors('berlaku_sampai');

        $this->actingAs($admin)
            ->post('/vouchers', [
                'kode' => 'PROMO20',
                'jenis' => 'Persen (%)',
                'nilai' => 20,
                'syarat' => 50000,
                'berlaku_mulai' => today()->subDays(2)->format('Y-m-d'),
                'berlaku_sampai' => today()->addDays(5)->format('Y-m-d'),
            ])
            ->assertRedirect('/vouchers');

        $voucher = Voucher::where('kode', 'PROMO20')->first();
        $this->assertNotNull($voucher);
        $this->assertTrue($voucher->isValidOnDate());

        $this->actingAs($admin)
            ->get('/vouchers')
            ->assertOk()
            ->assertSee('PROMO20')
            ->assertSee('Aktif');
    }

    public function test_catalog_supports_search_category_filter_and_clickable_product_detail(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $batik = Produk::create([
            'nama' => 'Kemeja Batik Parang',
            'sku' => 'BTK-01',
            'merek' => 'LokalCraft',
            'kategori' => 'Fashion',
            'berat' => 250,
            'warna' => 'Cokelat',
            'ukuran' => 'L',
            'stok' => 10,
            'harga' => 150000,
        ]);

        $kopi = Produk::create([
            'nama' => 'Kopi Gayo Specialty',
            'sku' => 'KPI-02',
            'merek' => 'Nusantara',
            'kategori' => 'Makanan',
            'berat' => 250,
            'warna' => 'Hitam',
            'ukuran' => '-',
            'stok' => 8,
            'harga' => 85000,
        ]);

        $this->actingAs($customer)
            ->get('/produk?kategori=Makanan')
            ->assertOk()
            ->assertSee('class="cart-icon-btn"', false)
            ->assertSee('Kopi Gayo Specialty')
            ->assertDontSee('Kemeja Batik Parang');

        $this->actingAs($customer)
            ->get('/produk?q=Batik')
            ->assertOk()
            ->assertSee('Kemeja Batik Parang')
            ->assertDontSee('Kopi Gayo Specialty')
            ->assertSee(route('produk.show', $batik->id), false);

        $this->actingAs($customer)
            ->get(route('produk.show', $kopi->id))
            ->assertOk()
            ->assertSee('Kopi Gayo Specialty')
            ->assertSee('Nusantara')
            ->assertSee('KPI-02')
            ->assertSee('+ Tambah ke Keranjang');
    }

    public function test_shopping_cart_enforces_stock_voucher_expiration_and_checkout(): void
    {
        $customerA = User::factory()->create(['email' => 'a@mail.com', 'role' => 'user']);
        $customerB = User::factory()->create(['email' => 'b@mail.com', 'role' => 'user']);

        $produk = Produk::create([
            'nama' => 'Jaket Kampus',
            'sku' => 'JKT-11',
            'merek' => 'TelUWear',
            'kategori' => 'Fashion',
            'berat' => 400,
            'warna' => 'Ungu',
            'ukuran' => 'L',
            'stok' => 5,
            'harga' => 100000,
        ]);

        $expired = Voucher::create([
            'kode' => 'EXPIRED50',
            'jenis' => 'Nominal (Rp)',
            'nilai' => 50000,
            'syarat' => 50000,
            'berlaku_mulai' => today()->subDays(10),
            'berlaku_sampai' => today()->subDay(),
        ]);

        $active = Voucher::create([
            'kode' => 'DISKON10',
            'jenis' => 'Persen (%)',
            'nilai' => 10,
            'syarat' => 100000,
            'berlaku_mulai' => today()->subDay(),
            'berlaku_sampai' => today()->addDays(7),
        ]);

        // Add to cart
        $this->actingAs($customerA)
            ->post('/keranjang', ['produk_id' => $produk->id, 'qty' => 2])
            ->assertRedirect();

        $cartItem = CartItem::where('user_id', $customerA->id)->firstOrFail();
        $this->assertSame(2, $cartItem->qty);

        // Other user cannot modify customerA's cart item
        $this->actingAs($customerB)
            ->delete("/keranjang/{$cartItem->id}")
            ->assertForbidden();

        // Expired voucher rejected
        $this->actingAs($customerA)
            ->post('/keranjang/voucher', ['kode' => $expired->kode])
            ->assertSessionHasErrors('voucher');

        // Active voucher succeeds
        $this->actingAs($customerA)
            ->post('/keranjang/voucher', ['kode' => $active->kode])
            ->assertRedirect('/keranjang')
            ->assertSessionHasNoErrors();

        $this->actingAs($customerA)
            ->get('/keranjang')
            ->assertOk()
            ->assertSee('DISKON10')
            ->assertSee('Rp 180.000');

        // Checkout decrements stock and clears cart
        $this->actingAs($customerA)
            ->post('/keranjang/checkout')
            ->assertRedirect('/keranjang')
            ->assertSessionHas('success');

        $this->assertSame(3, $produk->fresh()->stok);
        $this->assertSame(0, CartItem::where('user_id', $customerA->id)->count());
    }

    public function test_alamat_textarea_disables_resize(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Pelanggan::create([
            'nama' => 'Tester',
            'email' => 'tester@mail.com',
            'no_hp' => '08111',
            'member' => 'Silver',
        ]);

        $this->actingAs($admin)
            ->get('/alamat/create')
            ->assertOk()
            ->assertSee('textarea-fixed', false)
            ->assertSee('resize: none;', false);
    }

    public function test_admin_does_not_have_shopping_cart_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $produk = Produk::create([
            'nama' => 'Produk Admin View',
            'sku' => 'ADM-01',
            'merek' => 'Test',
            'kategori' => 'Fashion',
            'berat' => 100,
            'warna' => 'Hitam',
            'ukuran' => 'M',
            'stok' => 5,
            'harga' => 50000,
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Keranjang');

        $this->actingAs($admin)
            ->get(route('produk.show', $produk->id))
            ->assertOk()
            ->assertDontSee('+ Tambah ke Keranjang')
            ->assertDontSee('Lihat Keranjang');

        $this->actingAs($admin)->get('/keranjang')->assertForbidden();
        $this->actingAs($admin)->post('/keranjang', ['produk_id' => $produk->id, 'qty' => 1])->assertForbidden();
    }

    public function test_user_without_pelanggan_row_auto_provisions_profile_for_profil_and_alamat(): void
    {
        $user = User::factory()->create([
            'name' => 'User',
            'email' => 'userbiasa@mail.com',
            'role' => 'user',
        ]);

        $this->actingAs($user)
            ->get('/pelanggan')
            ->assertOk()
            ->assertSee('User')
            ->assertSee('userbiasa@mail.com')
            ->assertSee('Edit');

        $this->assertDatabaseHas('daftar_pelanggan', [
            'user_id' => $user->id,
            'email' => 'userbiasa@mail.com',
        ]);

        $this->actingAs($user)
            ->get('/alamat/create')
            ->assertOk()
            ->assertSee('Alamat Lengkap');
    }

    public function test_customer_can_view_vouchers_in_menu_and_prefill_into_cart_but_cannot_mutate_vouchers(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $active = Voucher::create([
            'kode' => 'HEMAT15',
            'jenis' => 'Persen (%)',
            'nilai' => 15,
            'syarat' => 50000,
            'berlaku_mulai' => today()->subDay(),
            'berlaku_sampai' => today()->addDays(5),
        ]);

        $this->actingAs($user)
            ->get('/produk')
            ->assertOk()
            ->assertSee('href="'.route('vouchers.index').'"', false)
            ->assertSee('Voucher');

        $this->actingAs($user)
            ->get('/vouchers')
            ->assertOk()
            ->assertSee('HEMAT15')
            ->assertSee('Aktif')
            ->assertSee('Gunakan')
            ->assertDontSee('+ Tambah Voucher')
            ->assertDontSee('btn-danger-outline', false);

        $produk = Produk::create([
            'nama' => 'Tote Bag TelU',
            'sku' => 'TBG-01',
            'merek' => 'TelU',
            'kategori' => 'Fashion',
            'berat' => 150,
            'warna' => 'Putih',
            'ukuran' => 'M',
            'stok' => 5,
            'harga' => 75000,
        ]);

        CartItem::create([
            'user_id' => $user->id,
            'produk_id' => $produk->id,
            'qty' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('keranjang.index', ['kode' => $active->kode]))
            ->assertOk()
            ->assertSee('value="HEMAT15"', false);

        $this->actingAs($user)->get('/vouchers/create')->assertForbidden();
        $this->actingAs($user)->post('/vouchers', [])->assertForbidden();
        $this->actingAs($user)->delete("/vouchers/{$active->id}")->assertForbidden();
    }

    public function test_sidebar_logo_links_admin_to_dashboard_and_customer_to_catalog(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->get('/vouchers')
            ->assertOk()
            ->assertSee('<a href="'.route('dashboard').'"', false);

        $this->actingAs($user)
            ->get('/vouchers')
            ->assertOk()
            ->assertSee('<a href="'.route('produk.index').'"', false);
    }
}
