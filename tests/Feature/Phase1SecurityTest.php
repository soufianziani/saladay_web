<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase1SecurityTest extends TestCase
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
            'database/migrations/2026_11_29_000012_add_local_display_time_to_orders_table.php',
            'database/migrations/2026_11_29_000013_convert_ingredient_units_to_kg_l_pcs_and_french_categories.php',
            'database/migrations/2026_11_29_000014_create_cash_registers_table.php',
        ];

        foreach ($migrations as $path) {
            Artisan::call('migrate', ['--path' => $path, '--force' => true]);
        }

        if (!Schema::hasColumn('products', 'affichage_name')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('affichage_name')->nullable();
            });
        }

        config([
            'pos.caisse_pin' => '998877',
            'pos.require_auth' => false,
            'pos.allow_transitional_cancel' => false,
        ]);
    }

    private function makeEmployee(string $role = User::ROLE_CASHIER, string $pin = '123456', bool $active = true): User
    {
        return User::factory()->create([
            'role' => $role,
            'pin_hash' => Hash::make($pin),
            'is_active' => $active,
        ]);
    }

    private function makeProduct(float $price = 45.0): Product
    {
        $category = Category::create([
            'name' => 'Bowls',
        ]);

        return Product::create([
            'name' => 'Bowl Poulet',
            'affichage_name' => 'Bowl Poulet',
            'price' => $price,
            'earn' => 15.0,
            'available' => true,
            'category_id' => $category->id,
        ]);
    }

    public function test_personal_pin_login_succeeds_hides_pin_hash_and_survives_app_key_change(): void
    {
        $cashier = $this->makeEmployee(User::ROLE_CASHIER, '246810', true);

        $this->assertArrayNotHasKey('pin_hash', $cashier->toArray());

        // Simulate APP_KEY rotation: bcrypt pin_hash must still verify
        config(['app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=']);

        $response = $this->postJson('/pos/login-pin', [
            'user_id' => $cashier->id,
            'pin' => '246810',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.id', $cashier->id)
            ->assertJsonPath('user.role', User::ROLE_CASHIER);

        $this->assertAuthenticatedAs($cashier);

        $log = AuditLog::where('action', 'pin.login.success')->first();
        $this->assertNotNull($log);
        $this->assertSame($cashier->id, $log->user_id);
        $this->assertStringNotContainsString('246810', json_encode($log->metadata));
    }

    public function test_inactive_employee_cannot_login_and_active_middleware_logs_them_out(): void
    {
        $inactive = $this->makeEmployee(User::ROLE_CASHIER, '112233', false);

        $loginResponse = $this->postJson('/pos/login-pin', [
            'user_id' => $inactive->id,
            'pin' => '112233',
        ]);

        $loginResponse->assertStatus(403);
        $this->assertGuest();

        // Active user gets deactivated mid-session
        $active = $this->makeEmployee(User::ROLE_CASHIER, '445566', true);
        $this->actingAs($active);
        $active->update(['is_active' => false]);

        $blockedResponse = $this->getJson('/customer-order');
        $blockedResponse->assertStatus(403);
        $this->assertGuest();
    }

    public function test_personal_pin_is_rate_limited_after_five_failures(): void
    {
        $cashier = $this->makeEmployee(User::ROLE_CASHIER, '654321', true);
        RateLimiter::clear('pos-pin-user:' . $cashier->id);
        RateLimiter::clear('pos-pin-ip:127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/pos/login-pin', [
                'user_id' => $cashier->id,
                'pin' => '000000',
            ])->assertStatus(403);
        }

        $this->postJson('/pos/login-pin', [
            'user_id' => $cashier->id,
            'pin' => '654321',
        ])->assertStatus(429);

        $this->assertGreaterThanOrEqual(5, AuditLog::where('action', 'pin.login.failed')->count());
    }

    public function test_caisse_pin_alone_never_grants_owner_privileges_to_cashier(): void
    {
        $cashier = $this->makeEmployee(User::ROLE_CASHIER, '111111', true);
        $product = $this->makeProduct(50.0);

        // Cashier tries owner-only reset-daily-counter with valid CAISSE_PIN
        $this->actingAs($cashier)
            ->postJson('/customer-order/reset-daily-counter', [
                'pin' => '998877',
            ])
            ->assertStatus(403);

        // Cashier tries owner-only verify-pin for test mode (save_order) with valid CAISSE_PIN
        $this->actingAs($cashier)
            ->postJson('/customer-order/verify-pin', [
                'pin' => '998877',
                'action' => 'save_order',
            ])
            ->assertStatus(403);

        // Cashier tries submitting order with save_order=false (test mode)
        $this->actingAs($cashier)
            ->postJson('/customer-order', [
                'client_request_id' => (string) Str::uuid(),
                'save_order' => false,
                'mnt_recu' => 50,
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'unit_price' => 50,
                        'total_price' => 50,
                    ],
                ],
            ])
            ->assertStatus(403);

        $this->assertNotNull(AuditLog::where('action', 'order.test_mode_denied')->first());
    }

    public function test_admin_can_execute_owner_only_actions_and_audit_is_recorded(): void
    {
        $admin = $this->makeEmployee(User::ROLE_ADMIN, '777777', true);
        $product = $this->makeProduct(40.0);

        $this->actingAs($admin)
            ->postJson('/customer-order/reset-daily-counter')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertNotNull(AuditLog::where('action', 'pos.reset_daily_counter')->first());

        $this->actingAs($admin)
            ->postJson('/customer-order/verify-pin', [
                'action' => 'save_order',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->actingAs($admin)
            ->postJson('/customer-order', [
                'client_request_id' => (string) Str::uuid(),
                'save_order' => false,
                'mnt_recu' => 40,
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'unit_price' => 40,
                        'total_price' => 40,
                    ],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true);

        $this->assertNotNull(AuditLog::where('action', 'order.test_mode_used')->first());

        $this->postJson('/customer-order/open-drawer')->assertOk();
        $cashier = $this->makeEmployee(User::ROLE_CASHIER, '333333', true);
        $this->actingAs($cashier)->postJson('/customer-order/open-drawer')->assertForbidden();
        $this->postJson('/customer-order/open-drawer', ['pin' => '998877'])->assertOk();
    }

    public function test_pos_auth_middleware_blocks_unauthenticated_api_when_enabled(): void
    {
        config(['pos.require_auth' => true]);

        $this->postJson('/customer-order/open-drawer', [
            'pin' => '998877',
        ])->assertStatus(401);

        // /customer-order page itself stays accessible so PIN overlay can render
        $this->get('/customer-order')->assertStatus(200);
    }

    public function test_order_store_is_idempotent_on_client_request_id(): void
    {
        $cashier = $this->makeEmployee(User::ROLE_CASHIER, '123123', true);
        $product = $this->makeProduct(35.0);
        $requestId = (string) Str::uuid();

        $payload = [
            'client_request_id' => $requestId,
            'save_order' => true,
            'mnt_recu' => 50,
            'discount' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'unit_price' => 35,
                    'total_price' => 35,
                ],
            ],
        ];

        $first = $this->actingAs($cashier)->postJson('/customer-order', $payload);
        $first->assertStatus(201)->assertJsonPath('success', true);
        $orderId = $first->json('order.id');

        $second = $this->actingAs($cashier)->postJson('/customer-order', $payload);
        $second->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('deduplicated', true)
            ->assertJsonPath('order.id', $orderId);

        $this->assertSame(1, Order::where('client_request_id', $requestId)->count());
    }

    public function test_physical_order_deletion_is_blocked_and_transitional_cancel_is_disabled(): void
    {
        $admin = $this->makeEmployee(User::ROLE_ADMIN, '888888', true);
        $cashier = $this->makeEmployee(User::ROLE_CASHIER, '222222', true);

        $order = Order::create([
            'user_id' => $cashier->id,
            'total' => 50,
            'discount' => 0,
            'mnt_recu' => 50,
            'mnt_rendu' => 0,
            'status' => Order::STATUS_COMPLETED,
        ]);

        // Policy blocks delete even for admin
        $this->assertFalse($admin->can('delete', $order));
        $this->assertFalse($admin->can('deleteAny', Order::class));
        $this->assertFalse($admin->can('forceDelete', $order));

        // DELETE endpoint returns 403 and preserves row
        $this->actingAs($admin)
            ->deleteJson("/customer-order/{$order->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('orders', ['id' => $order->id]);
        $this->assertNotNull(AuditLog::where('action', 'order.physical_delete_blocked')->first());

        // Transitional cancel endpoint is disabled (501) by default for admin and 403 for cashier
        $this->actingAs($cashier)
            ->postJson("/customer-order/{$order->id}/cancel", ['reason' => 'test'])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->postJson("/customer-order/{$order->id}/cancel", ['reason' => 'test'])
            ->assertStatus(501);
    }

    public function test_audit_log_service_never_stores_raw_pins_or_secrets(): void
    {
        $admin = $this->makeEmployee(User::ROLE_ADMIN, '987654', true);
        $service = app(AuditLogService::class);

        $log = $service->log('security.test', $admin, null, 'User', $admin->id, [
            'pin' => '987654',
            'caisse_pin' => '998877',
            'pin_hash' => 'secret-hash',
            'safe_field' => 'ok',
        ]);

        $this->assertArrayNotHasKey('pin', $log->metadata);
        $this->assertArrayNotHasKey('caisse_pin', $log->metadata);
        $this->assertArrayNotHasKey('pin_hash', $log->metadata);
        $this->assertSame('ok', $log->metadata['safe_field']);
    }
}
