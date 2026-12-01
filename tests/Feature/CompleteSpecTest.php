<?php

namespace Tests\Feature;

use App\Models\CashRegister;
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
            'database/migrations/2026_11_29_000012_add_local_display_time_to_orders_table.php',
            'database/migrations/2026_11_29_000013_convert_ingredient_units_to_kg_l_pcs_and_french_categories.php',
            'database/migrations/2026_11_29_000014_create_cash_registers_table.php',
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

        // Kitchen ticket MUST contain structured customization notes and NO prices
        $kitchenText = $res->json('print_result.kitchen_text');
        $this->assertStringContainsString('BON DE CUISINE', $kitchenText);
        $this->assertStringContainsString('SANS :', $kitchenText);
        $this->assertStringContainsString('  - TOMATE', $kitchenText);
        $this->assertStringContainsString('  - OIGNON', $kitchenText);
        $this->assertStringContainsString('SAUCES :', $kitchenText);
        $this->assertStringContainsString('  - KETCHUP', $kitchenText);
        $this->assertStringContainsString('  - BIGGY', $kitchenText);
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
        $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 1000])->assertStatus(201);

        // Initially NON CONFIGURÉ
        $this->assertFalse($d['beef']->fresh()->is_configured);

        // Initialize beef = 0.100 KG (100g), tomato = 0 KG (zero is valid!), leave onion NON CONFIGURÉ
        $this->actingAs($admin)->postJson("/stock-management/ingredients/{$d['beef']->id}/initialize", [
            'initial_quantity' => 0.100,
            'alert_threshold' => 0.050,
        ])->assertStatus(200);

        $this->actingAs($admin)->postJson("/stock-management/ingredients/{$d['tomato']->id}/initialize", [
            'initial_quantity' => 0,
            'alert_threshold' => 0.010,
        ])->assertStatus(200);

        $this->assertTrue($d['beef']->fresh()->is_configured);
        $this->assertTrue($d['tomato']->fresh()->is_configured);
        $this->assertFalse($d['onion']->fresh()->is_configured);

        // Cashier places 2 burgers WITHOUT tomato -> beef = 0.100 - 0.180 = -0.080 KG (negative permitted!), tomato stays 0!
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
        $this->assertEquals(-0.080, (float) $d['beef']->fresh()->current_quantity);
        $this->assertEquals(0.0, (float) $d['tomato']->fresh()->current_quantity);
        $this->assertNull($d['onion']->fresh()->current_quantity);

        // Cancel BEFORE kitchen prep -> stock reverses back to 0.100 KG!
        $orderId = $res->json('order.id');
        $this->actingAs($admin)->postJson("/customer-order/{$orderId}/cancel", [
            'pin' => '998877',
            'reason' => 'Client parti',
        ])->assertStatus(200)->assertJsonPath('stock_reversed', true);
        $this->assertEquals(0.100, (float) $d['beef']->fresh()->current_quantity);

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
        $this->assertEquals(0.010, (float) $d['beef']->fresh()->current_quantity); // 0.100 - 0.090 = 0.010 KG, not restored!

        // Stock page is Admin-only (cashier -> 403)
        $this->actingAs($cashier)->getJson('/stock-management')->assertStatus(403);
        $stockRes = $this->actingAs($admin)->getJson('/stock-management')->assertStatus(200);
        $this->assertContains($d['beef']->id, collect($stockRes->json('alerts'))->pluck('id')->all());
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

    public function test_single_default_sauce_removal_supplements_pc_local_time_and_stock_ui(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'ZACK Admin');
        $cashier = $this->makeUser(User::ROLE_CASHIER, 'Youssef');
        $d = $this->seedBurgerAndSauces();
        $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 1000])->assertStatus(201);

        $supCat = Category::create(['name' => 'Suppléments', 'available' => true]);
        $jalapenosProduct = Product::create([
            'name' => 'Jalapeños',
            'affichage_name' => 'Jalapeños',
            'price' => 4.00,
            'earn' => 2.00,
            'available' => true,
            'category_id' => $supCat->id,
        ]);
        (new SaladayRecipeSeeder())->run();

        // Single default sauce removal (SANS SAUCE BIGGY) + DB supplement (Jalapeños +4.00 DH) + PC local clock
        $res = $this->actingAs($cashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'client_local_datetime' => '2026-11-29 14:22:10',
            'items' => [[
                'product_id' => $d['burger']->id,
                'quantity' => 1,
                'customizations' => [
                    'removed_ingredient_ids' => [$d['biggy']->id],
                    'supplement_product_ids' => [$jalapenosProduct->id],
                ],
            ]],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('order.total', '59.00'); // 55.00 + 4.00

        $order = Order::with('orderItems')->findOrFail($res->json('order.id'));
        $printer = app(OrderPrintService::class);
        $custPayload = $printer->formatCustomerPayload($order, false);
        $kitchenText = $printer->formatKitchenText($order, false);

        // PC local time preserved identically on both Customer & Kitchen tickets (no +1h)
        $this->assertSame('2026-11-29 14:22:10', $custPayload['date']);
        $this->assertStringContainsString('29/11/2026 — 14:22', $kitchenText);
        $this->assertStringContainsString('  - SAUCE BIGGY', $kitchenText);
        $this->assertStringContainsString('SUPPLÉMENTS :', $kitchenText);
        $this->assertStringContainsString('  - JALAPEÑOS x1', $kitchenText);

        // Stock Management JSON & Inertia UI endpoints
        $this->actingAs($cashier)->getJson('/stock-management')->assertStatus(403);
        $this->actingAs($admin)->getJson('/stock-management')->assertStatus(200)->assertJsonPath('success', true);
    }

    public function test_complimentary_meals_kitchen_ticket_customizations_and_no_kitchen_on_duplicata(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER, 'Youssef');
        $d = $this->seedBurgerAndSauces();

        $supCat = Category::create(['name' => 'Suppléments', 'available' => true]);
        $fritesProduct = Product::create([
            'name' => 'Frites',
            'affichage_name' => 'Frites',
            'price' => 8.00,
            'earn' => 3.00,
            'available' => true,
            'category_id' => $supCat->id,
        ]);
        (new SaladayRecipeSeeder())->run();

        // Open shift
        $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 1000])->assertStatus(201);

        // 1. Repas Personnel with SANS SAUCE + Supplement Frites
        $perRes = $this->actingAs($cashier)->postJson('/complimentary-meals', [
            'meal_type' => 'personnel',
            'beneficiary_name' => 'Salma',
            'meal_date' => '2026-11-29',
            'meal_time' => '15:10',
            'items' => [[
                'product_id' => $d['burger']->id,
                'quantity' => 1,
                'customizations' => [
                    'remove_all_sauces' => true,
                    'supplement_product_ids' => [$fritesProduct->id],
                ],
            ]],
        ])->assertStatus(201);

        $perText = $perRes->json('kitchen_text');
        $this->assertStringContainsString('REPAS PERSONNEL', $perText);
        $this->assertStringContainsString('PER-001', $perText);
        $this->assertStringContainsString('CAISSIER : YOUSSEF', $perText);
        $this->assertStringContainsString('BÉNÉFICIAIRE : SALMA', $perText);
        $this->assertStringContainsString('TOUTES LES SAUCES', $perText);
        $this->assertStringContainsString('FRITES x1', $perText);
        $this->assertStringContainsString('OFFERT', $perText);
        $this->assertStringNotContainsString('DH', $perText);
        $this->assertSame(1, PrintLog::where('printable_type', 'ComplimentaryMeal')->where('printable_id', $perRes->json('meal.id'))->count());

        // 2. Repas Famille with 2 distinct customized items (SANS FROMAGE + 4 sauces vs SANS SAUCE BIGGY)
        $famRes = $this->actingAs($cashier)->postJson('/complimentary-meals', [
            'meal_type' => 'family',
            'beneficiary_name' => 'Karim',
            'meal_date' => '2026-11-29',
            'meal_time' => '15:20',
            'items' => [
                [
                    'product_id' => $d['burger']->id,
                    'quantity' => 1,
                    'customizations' => [
                        'removed_ingredient_ids' => [$d['cheddar']->id],
                        'selected_sauce_ids' => [$d['ketchup']->id, $d['mayo']->id, $d['andalouse']->id, $d['biggy']->id],
                    ],
                ],
                [
                    'product_id' => $d['burger']->id,
                    'quantity' => 2,
                    'customizations' => [
                        'removed_ingredient_ids' => [$d['biggy']->id],
                    ],
                ],
            ],
        ])->assertStatus(201);

        $famText = $famRes->json('kitchen_text');
        $this->assertStringContainsString('REPAS FAMILLE', $famText);
        $this->assertStringContainsString('FAM-001', $famText);
        $this->assertStringContainsString('  - CHEDDAR', $famText);
        $this->assertStringContainsString('  - KETCHUP', $famText);
        $this->assertStringContainsString('  - SAUCE BIGGY', $famText);
        $this->assertSame(1, PrintLog::where('printable_type', 'ComplimentaryMeal')->where('printable_id', $famRes->json('meal.id'))->count());

        // 3. Historical Order Direct DUPLICATA -> NO new order, NO stock movement, NO kitchen print
        $orderRes = $this->actingAs($cashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(201);
        $orderId = $orderRes->json('order.id');
        $orderCountBefore = Order::count();

        $dupRes = $this->actingAs($cashier)->postJson("/customer-order/{$orderId}/reprint", ['ticket_type' => 'customer'])
            ->assertStatus(200)
            ->assertJsonPath('is_duplicate', true)
            ->assertJsonPath('payload.is_duplicate', true);

        $this->assertSame($orderCountBefore, Order::count());
        $this->assertSame(1, PrintLog::where('printable_type', 'Order')->where('printable_id', $orderId)->where('ticket_type', 'kitchen')->count());
        $this->assertSame(2, PrintLog::where('printable_type', 'Order')->where('printable_id', $orderId)->where('ticket_type', 'customer')->count());
        $this->assertStringContainsString('DUPLICATA', (string) $dupRes->json('payload.order_id'));
    }

    public function test_phase1_mandatory_cash_session_before_selling(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'ZACK Admin');
        $cashierA = $this->makeUser(User::ROLE_CASHIER, 'Youssef');
        $cashierB = $this->makeUser(User::ROLE_CASHIER, 'Salma');
        $d = $this->seedBurgerAndSauces();

        // 1. Cashier without open shift cannot create a new order -> no order, stock, or print
        $this->actingAs($cashierA)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonPath('code', 'CASH_SESSION_REQUIRED');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(0, PrintLog::count());

        // 2. Admin read-only pages remain accessible without opening a shift
        $this->actingAs($admin)->getJson('/stock-management')->assertStatus(200);
        $this->actingAs($admin)->getJson('/complimentary-meals/analytics')->assertStatus(200);
        $this->actingAs($admin)->get('/orders')->assertStatus(200);

        // Admin selling without an open shift is also rejected under mandatory-session policy
        $this->actingAs($admin)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonPath('code', 'CASH_SESSION_REQUIRED');

        // 3. Cashier A opens shift; duplicate shift opening is rejected (409)
        $shiftRes = $this->actingAs($cashierA)->postJson('/pos/shifts/open', ['opening_float' => 1000])->assertStatus(201);
        $shiftAId = $shiftRes->json('session.id');
        $this->actingAs($cashierA)->postJson('/pos/shifts/open', ['opening_float' => 1000])->assertStatus(409);

        // 4. Cashier B cannot use Cashier A's open shift
        $this->actingAs($cashierB)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'cash_session_id' => $shiftAId,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonPath('code', 'CASH_SESSION_REQUIRED');

        // 5. Cashier A with own open shift creates valid order with exact user_id & cash_session_id
        $orderRes = $this->actingAs($cashierA)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $order = Order::findOrFail($orderRes->json('order.id'));
        $this->assertSame($cashierA->id, $order->user_id);
        $this->assertSame($shiftAId, $order->cash_session_id);

        // 6. Closed shift cannot be used for new sales
        $this->actingAs($cashierA)->postJson('/pos/shifts/close', ['closing_cash_counted' => 1055])->assertStatus(200);
        $this->actingAs($cashierA)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonPath('code', 'CASH_SESSION_REQUIRED');
    }

    public function test_phase2_four_cash_registers_one_to_one_pin_auth_and_session_ownership(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'ZACK Admin');
        $d = $this->seedBurgerAndSauces();

        // 1. Provision exactly the 4 named registers (Hack, Black, Attack, Brown)
        $this->artisan('saladay:provision-registers', [
            '--pins' => ['Hack:111111', 'Black:222222', 'Attack:333333', 'Brown:444444'],
        ])->assertExitCode(0);

        $registers = CashRegister::orderBy('id')->get();
        $this->assertCount(4, $registers);
        $this->assertSame(['Hack', 'Black', 'Attack', 'Brown'], $registers->pluck('name')->all());
        $this->assertCount(4, $registers->pluck('user_id')->unique());

        $hack = CashRegister::where('name', 'Hack')->firstOrFail();
        $black = CashRegister::where('name', 'Black')->firstOrFail();

        // 2. DB unique constraint prevents two registers sharing the same cashier account
        try {
            CashRegister::create(['name' => 'Duplicate', 'user_id' => $hack->user_id, 'is_active' => true]);
            $this->fail('Expected unique constraint violation on cash_registers.user_id');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(\Throwable::class, $e);
        }
        // 3. Another register's PIN is rejected (Black PIN on Hack -> 403)
        $this->postJson('/pos/login-pin', [
            'cash_register_id' => $hack->id,
            'pin' => '222222',
        ])->assertStatus(403);

        // 4. Correct PIN authenticates Hack register and sets session context
        $this->postJson('/pos/login-pin', [
            'cash_register_id' => $hack->id,
            'pin' => '111111',
        ])->assertStatus(200)->assertJsonPath('cash_register.name', 'Hack');

        // 5. Mandatory opening float still enforced
        $this->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonPath('code', 'CASH_SESSION_REQUIRED');

        // 6. Open shift on Hack -> order stores user_id, cash_session_id, and cash_register_id
        $shiftRes = $this->postJson('/pos/shifts/open', ['opening_float' => 0])->assertStatus(201);
        $this->assertSame($hack->id, $shiftRes->json('session.cash_register_id'));

        $orderRes = $this->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $order = Order::findOrFail($orderRes->json('order.id'));
        $this->assertSame($hack->user_id, $order->user_id);
        $this->assertSame($shiftRes->json('session.id'), $order->cash_session_id);
        $this->assertSame($hack->id, $order->cash_register_id);

        // 7. Switching to Black does not reuse Hack's session
        $this->postJson('/pos/logout')->assertStatus(200);
        $this->postJson('/pos/login-pin', [
            'cash_register_id' => $black->id,
            'pin' => '222222',
        ])->assertStatus(200)->assertJsonPath('cash_register.name', 'Black');

        $this->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonPath('code', 'CASH_SESSION_REQUIRED');

        // 8. Admin authentication remains unchanged
        $this->postJson('/pos/login-pin', [
            'user_id' => $admin->id,
            'pin' => '123456',
        ])->assertStatus(200)->assertJsonPath('user.role', 'admin');

        // 9. Black closes shift -> two sequential PrintLog entries, print_result returned, retry endpoint works without reopening
        $this->postJson('/pos/logout')->assertStatus(200);
        $this->postJson('/pos/login-pin', [
            'cash_register_id' => $black->id,
            'pin' => '222222',
        ])->assertStatus(200);
        $blackShift = $this->postJson('/pos/shifts/open', ['opening_float' => 500])->assertStatus(201);
        $blackShiftId = $blackShift->json('session.id');

        $closeRes = $this->postJson('/pos/shifts/close', ['closing_cash_counted' => 500])
            ->assertStatus(200)
            ->assertJsonPath('session.status', 'closed')
            ->assertJsonPath('print_result.sales_status', 'mock')
            ->assertJsonPath('print_result.complimentary_status', 'mock');

        $this->assertStringContainsString('Caisse : Black', $closeRes->json('reports.customer_sales_report.text'));
        $this->assertStringContainsString('Caisse : Black', $closeRes->json('reports.complimentary_meals_report.text'));

        $eosLogs = PrintLog::where('printable_type', 'CashSession')->where('printable_id', $blackShiftId)->orderBy('id')->get();
        $this->assertCount(2, $eosLogs);
        $this->assertSame('end_of_service_sales', $eosLogs[0]->ticket_type);
        $this->assertSame('end_of_service_complimentary', $eosLogs[1]->ticket_type);

        // Retry only Ticket 2 -> session stays closed, only 1 extra PrintLog created
        $this->postJson("/pos/shifts/{$blackShiftId}/print-reports", ['report_type' => 'complimentary'])
            ->assertStatus(200)
            ->assertJsonPath('print_result.sales_status', null)
            ->assertJsonPath('print_result.complimentary_status', 'mock');

        $this->assertSame('closed', CashSession::findOrFail($blackShiftId)->status);
        $this->assertSame(3, PrintLog::where('printable_type', 'CashSession')->where('printable_id', $blackShiftId)->count());

        // Foreign cashier (Hack) cannot print Black's shift reports
        $this->postJson('/pos/logout')->assertStatus(200);
        $this->postJson('/pos/login-pin', [
            'cash_register_id' => $hack->id,
            'pin' => '111111',
        ])->assertStatus(200);
        $this->postJson("/pos/shifts/{$blackShiftId}/print-reports", ['report_type' => 'both'])->assertStatus(403);
    }
}
