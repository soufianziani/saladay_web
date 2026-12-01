<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\ComplimentaryMeal;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\PrintLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderPrintService;
use Database\Seeders\SaladayRecipeSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class CompleteSpecTest extends TestCase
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
            'pos.allow_transitional_cancel' => true,
        ]);
    }

    private function makeUser(string $role, string $name = 'Test User'): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => $role,
            'pin_hash' => Hash::make('123456'),
            'is_active' => true,
            'locale' => 'fr',
        ]);
    }

    private function seedBurgerAndSauces(): array
    {
        $cat = Category::create(['name' => 'Burger', 'available' => true]);
        $burger = Product::create([
            'name' => 'Big Smokey',
            'affichage_name' => 'Burger - Big Smokey',
            'price' => 55.00,
            'earn' => 15.00,
            'available' => true,
            'category_id' => $cat->id,
        ]);

        (new SaladayRecipeSeeder())->run();

        $tomato = Ingredient::where('slug', 'tomate')->firstOrFail();
        $onion = Ingredient::where('slug', 'oignon')->firstOrFail();
        $cheddar = Ingredient::where('slug', 'cheddar')->firstOrFail();
        $beef = Ingredient::where('slug', 'steak-burger')->firstOrFail();
        $ketchup = Ingredient::where('slug', 'sauce-ketchup')->firstOrFail();
        $mayo = Ingredient::where('slug', 'sauce-mayonnaise')->firstOrFail();
        $andalouse = Ingredient::where('slug', 'sauce-andalouse')->firstOrFail();
        $biggy = Ingredient::where('slug', 'sauce-biggy')->firstOrFail();

        return compact('cat', 'burger', 'tomato', 'onion', 'cheddar', 'beef', 'ketchup', 'mayo', 'andalouse', 'biggy');
    }

    public function test_customizations_pricing_mutual_exclusion_sauces_and_dual_tickets(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER, 'Youssef');
        $d = $this->seedBurgerAndSauces();
        $burger = $d['burger'];

        // Open shift
        $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 1000])->assertStatus(201);

        // 1. Mutual exclusion: SANS FROMAGE + SUPPLÉMENT CHEDDAR -> 422
        $this->actingAs($cashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [[
                'product_id' => $burger->id,
                'quantity' => 1,
                'customizations' => [
                    'removed_ingredient_ids' => [$d['cheddar']->id],
                    'extra_cheddar' => true,
                ],
            ]],
        ])->assertStatus(422);

        // 2. Mutual exclusion: SANS SAUCE + selected_sauce_ids -> 422
        $this->actingAs($cashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [[
                'product_id' => $burger->id,
                'quantity' => 1,
                'customizations' => [
                    'remove_all_sauces' => true,
                    'selected_sauce_ids' => [$d['ketchup']->id],
                ],
            ]],
        ])->assertStatus(422);

        // 3. Valid order with TWO separate lines of same burger:
        // Line 1: removals (tomato + onion) -> price remains 55.00
        // Line 2: 4 sauces (3 free + 1 extra = +3 DH) -> price = 58.00
        $res = $this->actingAs($cashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 120,
            'items' => [
                [
                    'product_id' => $burger->id,
                    'quantity' => 1,
                    'customizations' => [
                        'removed_ingredient_ids' => [$d['tomato']->id, $d['onion']->id],
                    ],
                ],
                [
                    'product_id' => $burger->id,
                    'quantity' => 1,
                    'customizations' => [
                        'selected_sauce_ids' => [$d['ketchup']->id, $d['mayo']->id, $d['andalouse']->id, $d['biggy']->id],
                    ],
                ],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('order.total', '113.00') // 55 + 58
            ->assertJsonPath('print_result.customer_status', 'mock')
            ->assertJsonPath('print_result.kitchen_status', 'mock');

        $order = Order::with('orderItems')->findOrFail($res->json('order.id'));
        $this->assertCount(2, $order->orderItems);

        // Customer ticket MUST NOT contain customization notes or cashier name
        $printer = app(OrderPrintService::class);
        $custPayload = $printer->formatCustomerPayload($order, false);
        $custJson = json_encode($custPayload);
        $this->assertStringNotContainsString('SANS TOMATE', $custJson);
        $this->assertStringNotContainsString('Youssef', $custJson);

        // Kitchen ticket MUST contain customization notes and NO prices
        $kitchenText = $res->json('print_result.kitchen_text');
        $this->assertStringContainsString('BON DE CUISINE', $kitchenText);
        $this->assertStringContainsString('SANS TOMATE', $kitchenText);
        $this->assertStringContainsString('SANS OIGNON', $kitchenText);
        $this->assertStringContainsString('SAUCES CHOISIES: KETCHUP, MAYONNAISE, ANDALOUSE, BIGGY', $kitchenText);
        $this->assertStringNotContainsString('55.00', $kitchenText);
        $this->assertStringNotContainsString('DH', $kitchenText);

        // Both print logs recorded in order: customer first, kitchen second
        $logs = PrintLog::where('printable_id', $order->id)->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame('customer', $logs[0]->ticket_type);
        $this->assertSame('kitchen', $logs[1]->ticket_type);
    }

    public function test_stock_activation_deduction_negative_allowed_and_prep_reversal_rules(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'ZACK Admin');
        $cashier = $this->makeUser(User::ROLE_CASHIER, 'Youssef');
        $d = $this->seedBurgerAndSauces();

        // Initially NON CONFIGURÉ
        $this->assertFalse($d['beef']->fresh()->is_configured);

        // Initialize beef = 100g, tomato = 0g (zero is valid!), leave onion NON CONFIGURÉ
        $this->actingAs($admin)->postJson("/stock-management/ingredients/{$d['beef']->id}/initialize", [
            'initial_quantity' => 100,
            'alert_threshold' => 50,
        ])->assertStatus(200);

        $this->actingAs($admin)->postJson("/stock-management/ingredients/{$d['tomato']->id}/initialize", [
            'initial_quantity' => 0,
            'alert_threshold' => 10,
        ])->assertStatus(200);

        $this->assertTrue($d['beef']->fresh()->is_configured);
        $this->assertTrue($d['tomato']->fresh()->is_configured);
        $this->assertFalse($d['onion']->fresh()->is_configured);

        // Cashier places 2 burgers WITHOUT tomato -> beef = 100 - 180 = -80 (negative permitted!), tomato stays 0!
        $res = $this->actingAs($cashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 150,
            'items' => [[
                'product_id' => $d['burger']->id,
                'quantity' => 2,
                'customizations' => ['removed_ingredient_ids' => [$d['tomato']->id]],
            ]],
        ]);
        $res->assertStatus(201);
        $this->assertEquals(-80.0, (float) $d['beef']->fresh()->current_quantity);
        $this->assertEquals(0.0, (float) $d['tomato']->fresh()->current_quantity);
        $this->assertNull($d['onion']->fresh()->current_quantity);

        // Cancel BEFORE kitchen prep -> stock reverses back to 100g!
        $orderId = $res->json('order.id');
        $this->actingAs($admin)->postJson("/customer-order/{$orderId}/cancel", [
            'pin' => '998877',
            'reason' => 'Client parti',
        ])->assertStatus(200)->assertJsonPath('stock_reversed', true);
        $this->assertEquals(100.0, (float) $d['beef']->fresh()->current_quantity);

        // Second order where kitchen prep HAS begun -> cancellation does NOT restore stock
        $res2 = $this->actingAs($cashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ]);
        $order2 = Order::findOrFail($res2->json('order.id'));
        $order2->update(['prep_status' => 'in_prep']);

        $this->actingAs($admin)->postJson("/customer-order/{$order2->id}/cancel", [
            'pin' => '998877',
            'reason' => 'Brûlé',
        ])->assertStatus(200)->assertJsonPath('stock_reversed', false);
        $this->assertEquals(10.0, (float) $d['beef']->fresh()->current_quantity); // 100 - 90 = 10, not restored!

        // Stock page is Admin-only (cashier -> 403)
        $this->actingAs($cashier)->getJson('/stock-management')->assertStatus(403);
        $this->actingAs($admin)->getJson('/stock-management')->assertStatus(200)
            ->assertJsonPath('alerts.0.id', $d['beef']->id);
    }

    public function test_reprint_permissions_end_of_service_two_reports_and_admin_analytics(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'ZACK Admin');
        $cashier = $this->makeUser(User::ROLE_CASHIER, 'Youssef');
        $d = $this->seedBurgerAndSauces();

        // Open shift for cashier
        $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 1000])->assertStatus(201);

        // Create customer order (55 DH)
        $orderRes = $this->actingAs($cashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 60,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(201);
        $orderId = $orderRes->json('order.id');

        // Cashier can reprint customer ticket (DUPLICATA) during own OPEN shift
        $this->actingAs($cashier)->postJson("/customer-order/{$orderId}/reprint", ['ticket_type' => 'customer'])
            ->assertStatus(200)
            ->assertJsonPath('is_duplicate', true)
            ->assertJsonPath('payload.is_duplicate', true);

        // Cashier CANNOT reprint kitchen ticket
        $this->actingAs($cashier)->postJson("/customer-order/{$orderId}/reprint", ['ticket_type' => 'kitchen'])
            ->assertStatus(403);

        // Create two complimentary meals for normalized beneficiary 'Ahmed' (different casing/spaces)
        $this->actingAs($cashier)->postJson('/complimentary-meals', [
            'meal_type' => 'personnel',
            'beneficiary_name' => '  ahmed ',
            'meal_date' => '2026-11-29',
            'meal_time' => '15:00',
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(201)->assertJsonPath('meal.ticket_number', 'PER-001');

        $this->actingAs($cashier)->postJson('/complimentary-meals', [
            'meal_type' => 'family',
            'beneficiary_name' => 'AHMED',
            'meal_date' => '2026-11-29',
            'meal_time' => '16:00',
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 2]],
        ])->assertStatus(201)->assertJsonPath('meal.ticket_number', 'FAM-001');

        // Close shift -> TWO separate End-of-Service reports
        $closeRes = $this->actingAs($cashier)->postJson('/pos/shifts/close', ['closing_cash_counted' => 1055]);
        $closeRes->assertStatus(200)
            ->assertJsonPath('reports.customer_sales_report.sales_total', 55)
            ->assertJsonPath('reports.complimentary_meals_report.personnel_count', 1)
            ->assertJsonPath('reports.complimentary_meals_report.family_count', 1)
            ->assertJsonPath('reports.complimentary_meals_report.total_indicative_value', 165)
            ->assertJsonPath('reports.complimentary_meals_report.collected_amount', 0);

        $this->assertStringContainsString('FIN DE CAISSE — CUSTOMER SALES', $closeRes->json('reports.customer_sales_report.text'));
        $this->assertStringContainsString('FIN DE SERVICE — REPAS OFFERTS', $closeRes->json('reports.complimentary_meals_report.text'));

        // After shift closure, cashier CANNOT reprint customer ticket anymore
        $this->actingAs($cashier)->postJson("/customer-order/{$orderId}/reprint", ['ticket_type' => 'customer'])
            ->assertStatus(403);

        // Admin CAN reprint both customer and kitchen on closed shift
        $this->actingAs($admin)->postJson("/customer-order/{$orderId}/reprint", ['ticket_type' => 'kitchen'])
            ->assertStatus(200);

        // Reprinting NEVER creates extra stock deductions
        $this->assertSame(0, StockMovement::where('reference_type', 'Order')->count()); // beef wasn't initialized here

        // Admin Analytics normalizes '  ahmed ' and 'AHMED' while counting 2 separate meals
        $this->actingAs($cashier)->getJson('/complimentary-meals/analytics')->assertStatus(403);
        $anaRes = $this->actingAs($admin)->getJson('/complimentary-meals/analytics?day=2026-11-29');
        $anaRes->assertStatus(200)
            ->assertJsonPath('summary.active_orders_count', 2)
            ->assertJsonPath('summary.active_portions_count', 3)
            ->assertJsonPath('summary.active_indicative_value', 165)
            ->assertJsonCount(1, 'by_beneficiary')
            ->assertJsonPath('by_beneficiary.0.orders_count', 2);
    }
}
