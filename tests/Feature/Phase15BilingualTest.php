<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Phase15BilingualTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $migrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/2025_04_28_021747_create_categories_table.php',
            'database/migrations/2025_04_28_021806_create_products_table.php',
            'database/migrations/2025_04_28_021826_create_orders_table.php',
            'database/migrations/2025_04_28_021828_create_order_items_table.php',
            'database/migrations/2026_11_27_034900_add_image_to_categories_table.php',
            'database/migrations/2026_11_29_000001_add_pos_fields_to_users_table.php',
            'database/migrations/2026_11_29_000002_create_audit_logs_table.php',
            'database/migrations/2026_11_29_000003_add_phase1_tracking_to_orders_table.php',
            'database/migrations/2026_11_29_000004_add_locale_to_users_table.php',
            'database/migrations/2026_11_29_000005_create_personal_invoices_table.php',
            'database/migrations/2026_11_29_000006_create_complimentary_meals_table.php',
            'database/migrations/2026_11_29_000007_add_ticket_numbering_to_complimentary_meals_table.php',
            'database/migrations/2026_11_29_000008_create_cash_sessions_table.php',
            'database/migrations/2026_12_01_000001_add_payment_methods_to_orders_and_cash_sessions.php',
            'database/migrations/2026_12_01_000002_add_card_count_to_cash_sessions.php',
            'database/migrations/2026_12_02_000001_add_discount_platform_to_orders.php',
            'database/migrations/2026_12_02_000002_add_platform_commission_to_orders.php',
            'database/migrations/2026_11_29_000009_create_ingredients_and_recipes_tables.php',
            'database/migrations/2026_11_29_000010_create_stock_movements_and_print_logs_tables.php',
            'database/migrations/2026_11_29_000011_add_kitchen_print_status_to_complimentary_meals_table.php',
        ];

        foreach ($migrations as $path) {
            Artisan::call('migrate', ['--path' => $path, '--force' => true]);
        }

        if (! Schema::hasColumn('products', 'affichage_name')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('affichage_name')->nullable();
            });
        }

        config([
            'pos.caisse_pin' => '998877',
            'pos.require_auth' => true,
        ]);
    }

    public function test_new_employees_default_to_french(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'pin_hash' => Hash::make('123456'),
            'is_active' => true,
        ]);

        $user->refresh();
        $this->assertSame('fr', $user->locale);
        $this->assertSame('fr', $user->preferredLocale());
    }

    public function test_each_employee_has_independent_locale_persisting_across_logout_and_login(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'pin_hash' => Hash::make('111111'),
            'is_active' => true,
            'locale' => 'fr',
        ]);

        $cashier = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'pin_hash' => Hash::make('222222'),
            'is_active' => true,
            'locale' => 'fr',
        ]);

        // Admin switches to English
        $this->actingAs($admin)
            ->postJson('/pos/locale', ['locale' => 'en'])
            ->assertStatus(200)
            ->assertJsonPath('locale', 'en');

        $this->assertSame('en', $admin->fresh()->locale);
        $this->assertSame('fr', $cashier->fresh()->locale);

        // Admin logs out -> Cashier logs in -> Cashier sees French
        $this->actingAs($admin)->postJson('/pos/logout')->assertStatus(200);

        $this->postJson('/pos/login-pin', [
            'user_id' => $cashier->id,
            'pin' => '222222',
        ])->assertStatus(200)
            ->assertJsonPath('locale', 'fr');

        // Cashier logs out -> Admin logs back in -> Admin still sees English
        $this->actingAs($cashier)->postJson('/pos/logout')->assertStatus(200);

        $this->postJson('/pos/login-pin', [
            'user_id' => $admin->id,
            'pin' => '111111',
        ])->assertStatus(200)
            ->assertJsonPath('locale', 'en');
    }

    public function test_guest_can_switch_locale_and_unsupported_locales_are_rejected(): void
    {
        $this->postJson('/pos/locale', ['locale' => 'en'])
            ->assertStatus(200)
            ->assertJsonPath('locale', 'en');

        $this->postJson('/pos/locale', ['locale' => 'ar'])
            ->assertStatus(422);

        $this->postJson('/pos/locale', ['locale' => 'es'])
            ->assertStatus(422);
    }

    public function test_filament_set_locale_route_updates_authenticated_user_and_rejects_invalid_locales(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'pin_hash' => Hash::make('111111'),
            'is_active' => true,
            'locale' => 'fr',
        ]);

        $this->actingAs($admin)
            ->get('/set-locale/en')
            ->assertRedirect();

        $this->assertSame('en', $admin->fresh()->locale);

        $this->actingAs($admin)
            ->get('/set-locale/ar')
            ->assertRedirect();

        $this->assertSame('en', $admin->fresh()->locale);
    }

    public function test_backend_errors_and_validation_messages_respect_user_locale(): void
    {
        $cashierEn = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'pin_hash' => Hash::make('222222'),
            'is_active' => true,
            'locale' => 'en',
        ]);

        // Owner-only action returns English message when user locale is en
        $res = $this->actingAs($cashierEn)
            ->postJson('/customer-order/reset-daily-counter', ['pin' => '998877']);

        $res->assertStatus(403)
            ->assertJsonPath('message', 'Action restricted to the owner (admin).');

        // Validation error returns English message
        $valRes = $this->actingAs($cashierEn)
            ->postJson('/pos/locale', ['locale' => 'invalid']);

        $valRes->assertStatus(422);
        $this->assertStringContainsString('invalid', json_encode($valRes->json('errors')));
    }

    public function test_french_and_english_translation_files_have_identical_keys(): void
    {
        $frPos = array_keys(Arr::dot(require base_path('lang/fr/pos.php')));
        $enPos = array_keys(Arr::dot(require base_path('lang/en/pos.php')));
        sort($frPos);
        sort($enPos);
        $this->assertSame($frPos, $enPos);

        $frVal = array_keys(Arr::dot(require base_path('lang/fr/validation.php')));
        $enVal = array_keys(Arr::dot(require base_path('lang/en/validation.php')));
        sort($frVal);
        sort($enVal);
        $this->assertSame($frVal, $enVal);
    }

    public function test_receipt_data_keeps_french_database_names_even_when_ui_is_english(): void
    {
        $cashierEn = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'pin_hash' => Hash::make('222222'),
            'is_active' => true,
            'locale' => 'en',
        ]);

        $cat = Category::create(['name' => 'Salade']);
        $product = Product::create([
            'name' => 'Salade Poulet',
            'affichage_name' => 'Salade Poulet',
            'price' => 45.0,
            'earn' => 15.0,
            'available' => true,
            'category_id' => $cat->id,
        ]);

        $order = Order::create([
            'user_id' => $cashierEn->id,
            'total' => 45.0,
            'discount' => 0,
            'mnt_recu' => 50.0,
            'mnt_rendu' => 5.0,
            'status' => Order::STATUS_COMPLETED,
        ]);
        $order->orderItems()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 45.0,
            'subtotal' => 45.0,
        ]);

        $res = $this->actingAs($cashierEn)
            ->getJson("/customer-order/receipt/{$order->id}");

        $res->assertStatus(200)
            ->assertJsonPath('receipt.items.0.name', 'Salade Poulet');
    }

    public function test_inertia_shares_authenticated_employee_locale_and_fallback(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'pin_hash' => Hash::make('111111'),
            'is_active' => true,
            'locale' => 'en',
        ]);

        $this->actingAs($admin)
            ->get('/customer-order')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('locale', 'en')
                ->where('supportedLocales', ['fr', 'en'])
            );

        // Invalid locale fallback on User model
        $admin->locale = 'xx';
        $this->assertSame('fr', $admin->preferredLocale());
    }
}
