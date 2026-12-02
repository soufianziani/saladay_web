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
use App\Services\RecipeCustomizationService;
use Database\Seeders\SaladayMenuRecipesSeeder;
use Database\Seeders\SaladayRecipeSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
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

    public function test_menu_recipes_apply_category_sauce_rules_and_catalog_prices(): void
    {
        $burger = $this->seedBurgerAndSauces()['burger'];
        $createProduct = function (string $category, string $name, float $price = 45): Product {
            return Product::create([
                'category_id' => Category::firstOrCreate(['name' => $category], ['available' => true])->id,
                'name' => $name,
                'price' => $price,
                'earn' => 0,
                'available' => true,
            ]);
        };
        $bowl = $createProduct('Taco Bowl', 'Escalope');
        $shawarma = $createProduct('Tafrnout', 'Shawarma');
        $salad = $createProduct('Salade', 'Thon');
        $golden = $createProduct('Golden Box', 'Golden Box');
        $fries = $createProduct('Suppléments', 'Frites');
        $solaris = $createProduct('Jus naturels', 'Solaris XL');
        $mixte = $createProduct('Taco Day', 'Mixte XL');
        $createProduct('Suppléments', 'Sauce', 4.50);

        (new SaladayMenuRecipesSeeder())->run();
        $ingredients = Ingredient::pluck('id', 'slug');
        $service = app(RecipeCustomizationService::class);
        $sauces = fn (Product $product) => $product->recipes()->where('role', 'sauce')->pluck('ingredient_id')->all();
        $extraSauce = $ingredients['sauce-moutarde'];
        $mayo = $ingredients['sauce-mayonnaise'];
        $ketchup = $ingredients['sauce-ketchup'];

        $this->assertEquals(240, $burger->recipes()->where('ingredient_id', $ingredients['steak-burger'])->value('quantity'));
        $defaultSauces = [$ingredients['sauce-biggy'], $ingredients['sauce-fromagere'], $ingredients['sauce-andalouse']];
        $this->assertEqualsCanonicalizing([$mayo, $ingredients['sauce-fromagere']], $sauces($shawarma));
        $shawarmaOrder = $service->resolve($shawarma, 1, ['selected_sauce_ids' => [$mayo, $extraSauce]]);
        $this->assertSame(40.0, $shawarmaOrder['effective_ingredients'][$mayo]);
        $this->assertSame(20.0, $shawarmaOrder['effective_ingredients'][$extraSauce]);
        $this->assertEqualsCanonicalizing($defaultSauces, $sauces($bowl));
        $this->assertEquals(2, $mixte->recipes()->where('ingredient_id', $ingredients['escalope'])->where('unit', 'piece')->value('quantity'));
        $this->assertEquals(100, $mixte->recipes()->where('ingredient_id', $ingredients['poulet'])->value('quantity'));
        $this->assertEquals(35, $solaris->recipes()->where('ingredient_id', $ingredients['couc'])->where('unit', 'ml')->value('quantity'));
        $this->assertEquals(290, $solaris->recipes()->whereHas('ingredient', fn ($query) => $query->where('name', 'like', 'Jus d%orange'))->where('unit', 'ml')->value('quantity'));
        $this->assertSame(0.0, $service->resolve($bowl, 1, ['selected_sauce_ids' => [$mayo, $ketchup, $extraSauce]])['extra_price']);
        $this->assertSame(4.5, $service->resolve($bowl, 1, ['selected_sauce_ids' => [...$defaultSauces, $extraSauce]])['extra_price']);
        $unchanged = $service->resolve($bowl, 1, ['selected_sauce_ids' => $defaultSauces]);
        $unchangedTicket = implode("\n", $service->formatKitchenItemLines(1, 'Taco Bowl', $unchanged['customizations_json']));
        $this->assertStringNotContainsString('SAUCES', $unchangedTicket);
        $withoutAndalouse = $service->resolve($bowl, 1, ['selected_sauce_ids' => array_slice($defaultSauces, 0, 2)]);
        $modifiedTicket = implode("\n", $service->formatKitchenItemLines(1, 'Taco Bowl', $withoutAndalouse['customizations_json']));
        $this->assertStringContainsString('SANS ANDALOUSE', $modifiedTicket);
        $this->assertStringNotContainsString('BIGGY', $modifiedTicket);
        $this->assertStringNotContainsString('FROMAGÈRE', $modifiedTicket);
        $this->assertSame(4.5, $service->resolve($burger, 1, ['selected_sauce_ids' => [...$sauces($burger), $extraSauce]])['extra_price']);

        $saladOrder = $service->resolve($salad, 1, ['selected_sauce_ids' => [$extraSauce]]);
        $this->assertSame(4.5, $saladOrder['extra_price']);
        $this->assertArrayHasKey($mayo, $saladOrder['effective_ingredients']);
        $this->assertEqualsCanonicalizing([$mayo, $ketchup], $sauces($golden));
        $this->assertSame(0.0, $service->resolve($golden, 1, ['selected_sauce_ids' => [$extraSauce]])['extra_price']);
        $this->assertSame(0.0, $service->resolve($fries, 1, ['side_sauce_id' => $ketchup])['extra_price']);

        $admin = $this->makeUser(User::ROLE_ADMIN);
        $restockUrl = '/stock-management/ingredients/' . $ingredients['cheddar'] . '/restock';
        $payload = ['packages' => 2, 'request_id' => 'cheddar-delivery'];
        $this->actingAs($admin)->postJson($restockUrl, $payload)->assertOk()->assertJsonPath('ingredient.current_quantity', '48.000');
        $this->actingAs($admin)->postJson($restockUrl, $payload)->assertOk()->assertJsonPath('ingredient.current_quantity', '48.000');
        app(\App\Services\StockService::class)->deductForReference('Order', 1, $service->resolve($mixte, 1)['effective_ingredients']);
        $this->assertSame('47.000', Ingredient::findOrFail($ingredients['cheddar'])->current_quantity);
    }

    public function test_pos_deducts_packaging_and_sodas_and_keeps_paid_and_offered_fries_separate(): void
    {
        $products = [];
        foreach (['Taco Day' => 'Poulet', 'Taco Bowl' => 'Escalope', 'Jus naturels' => 'Solaris XL', 'Suppléments' => 'Frites'] as $category => $name) {
            $products[$category] = Product::create([
                'category_id' => Category::create(['name' => $category, 'available' => true])->id,
                'name' => $name, 'price' => 20, 'earn' => 0, 'available' => true,
            ]);
        }
        $sauce = Product::create([
            'category_id' => $products['Suppléments']->category_id,
            'name' => 'Sauce', 'price' => 3, 'earn' => 0, 'available' => true,
        ]);
        (new SaladayMenuRecipesSeeder())->run();
        $soda = Product::where('name', 'Coca-Cola - Canette')->firstOrFail();
        $this->assertSame('7.00', $soda->price);
        $this->assertSame('5.00', Product::where('name', 'Coca-Cola - Bouteille plastique')->value('price'));

        $ingredients = Ingredient::whereIn('slug', [
            'frites', 'sachet-frites', 'bol-kraft', 'sac-kraft-grand', 'serviette', 'bouteille-jus-330', 'coca-cola-canette',
            'sauce-biggy', 'pot-sauce',
        ])->get()->keyBy('slug');
        $this->assertSame(100, $ingredients['pot-sauce']->stockPackage()['size']);
        $this->assertSame(50, Ingredient::where('slug', 'gobelet-400')->firstOrFail()->stockPackage()['size']);
        foreach ($ingredients as $ingredient) {
            $ingredient->update(['is_configured' => true, 'initial_quantity' => 5, 'current_quantity' => 5]);
        }
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $this->actingAs($admin)->postJson('/stock-management/ingredients/' . $ingredients['frites']->id . '/restock', [
            'quantity' => 1.25, 'request_id' => 'delivery-fries',
        ])->assertOk()->assertJsonPath('ingredient.current_quantity', '6.250');

        $cashier = $this->makeUser(User::ROLE_CASHIER);
        $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 100])->assertCreated();
        $this->postJson('/customer-order', [
            'payment_method' => 'card',
            'items' => [['product_id' => $sauce->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('customizations');
        $this->postJson('/customer-order', [
            'payment_method' => 'card',
            'items' => [
                ['product_id' => $products['Taco Day']->id, 'quantity' => 1],
                ['product_id' => $products['Taco Bowl']->id, 'quantity' => 3],
                ['product_id' => $products['Jus naturels']->id, 'quantity' => 1],
                ['product_id' => $products['Suppléments']->id, 'quantity' => 1],
                ['product_id' => $soda->id, 'quantity' => 1],
                ['product_id' => $sauce->id, 'quantity' => 2, 'customizations' => ['side_sauce_id' => $ingredients['sauce-biggy']->id]],
            ],
        ])->assertCreated()->assertJsonPath('order.offered_fries_quantity', 1);

        foreach ([
            'frites' => '5.585', 'sachet-frites' => '3.000', 'bol-kraft' => '2.000', 'sac-kraft-grand' => '4.000',
            'serviette' => '4.000', 'bouteille-jus-330' => '4.000', 'coca-cola-canette' => '4.000',
            'sauce-biggy' => '4.790', 'pot-sauce' => '2.000',
        ] as $slug => $balance) {
            $this->assertSame($balance, $ingredients[$slug]->fresh()->current_quantity, $slug);
        }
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
            ->assertJsonPath('print_result.drawer_status', 'mock')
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
        $this->assertStringNotContainsString('  - BIGGY', $kitchenText);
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
        $this->actingAs($cashier)->postJson('/pos/shifts/open')
            ->assertUnprocessable()->assertJsonValidationErrors('opening_float');
        $sessionId = $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 1000], [
            'X-POS-Local-DateTime' => '2026-12-01 03:10:05',
        ])->assertStatus(201)->json('session.id');

        // Create customer order (55 DH)
        $orderRes = $this->actingAs($cashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 60,
            'client_local_datetime' => '2026-12-01 03:55:12',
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

        $this->actingAs($cashier)->getJson('/pos/shifts/total')->assertOk()->assertJsonPath('session_id', $sessionId)
            ->assertJsonPath('opening_float', 1000)->assertJsonPath('status', 'open')
            ->assertJsonStructure(['opened_at', 'register_name'])->assertJsonMissingPath('expected_cash');
        $this->actingAs($cashier)->getJson("/pos/shifts/{$sessionId}/result")->assertNotFound();
        $this->actingAs($admin)->get("/pos/cash-counts?session={$sessionId}")->assertInertia(fn (Assert $page) => $page
            ->component('CashCountHistory')
            ->where('currentExpected', 1055)
            ->where('reports', null));

        $this->actingAs($cashier)->postJson('/pos/shifts/close', ['session_id' => $sessionId])
            ->assertUnprocessable()->assertJsonValidationErrors('closing_cash_counted');
        $this->actingAs($cashier)->postJson('/pos/shifts/close', ['session_id' => $sessionId + 1, 'closing_cash_counted' => 1055])
            ->assertNotFound();

        $closeRes = $this->actingAs($cashier)->postJson('/pos/shifts/close', [
            'session_id' => $sessionId,
            'closing_cash_counted' => '999.50',
        ], ['X-POS-Local-DateTime' => '2026-12-01 04:24:37']);
        $closeRes->assertStatus(200)
            ->assertJsonPath('counted_cash', '999.50')
            ->assertJsonPath('expected_cash', '1055.00')
            ->assertJsonPath('variance', '-55.50')
            ->assertJsonPath('outcome', 'shortage')
            ->assertJsonPath('print_result.sales_status', 'mock')
            ->assertJsonPath('print_result.complimentary_status', 'mock')
            ->assertJsonMissingPath('session')->assertJsonMissingPath('reports');
        $this->postJson('/pos/shifts/close', ['session_id' => $sessionId, 'closing_cash_counted' => 1055])->assertNotFound();
        $this->getJson("/pos/shifts/{$sessionId}/result")->assertOk()
            ->assertJsonPath('counted_cash', '999.50')->assertJsonPath('expected_cash', '1055.00');
        $this->postJson("/pos/shifts/{$sessionId}/print-reports", ['report_type' => 'sales'])->assertForbidden();

        $correction = ['previous_counted' => 999.50, 'closing_cash_counted' => 1060, 'reason' => 'Billet retrouvé'];
        $this->getJson("/pos/cash-counts?session={$sessionId}")->assertForbidden();
        $this->patchJson("/pos/cash-counts/{$sessionId}", $correction)->assertForbidden();
        $manager = $this->makeUser(User::ROLE_MANAGER, 'Responsable');
        $this->actingAs($manager)->patchJson("/pos/cash-counts/{$sessionId}", $correction)->assertForbidden();
        $this->actingAs($admin)->patchJson("/pos/cash-counts/{$sessionId}", $correction)->assertOk();
        $this->actingAs($admin)->patchJson("/pos/cash-counts/{$sessionId}", $correction)->assertConflict();

        $this->actingAs($admin)->get("/pos/cash-counts?session={$sessionId}")->assertInertia(fn (Assert $page) => $page
            ->component('CashCountHistory')
            ->where('selected.closing_cash_expected', '1055.00')
            ->where('selected.closing_variance', '5.00')
            ->where('reports.customer_sales_report.sales_total', 55)
            ->where('reports.customer_sales_report.products_sold.0', ['name' => 'Burger - Big Smokey', 'quantity' => 1])
            ->where('reports.complimentary_meals_report.personnel_count', 1)
            ->where('reports.complimentary_meals_report.family_count', 1)
            ->where('reports.complimentary_meals_report.total_indicative_value', 165)
            ->where('reports.complimentary_meals_report.collected_amount', 0)
            ->where('reports.complimentary_meals_report.text', fn (string $text) =>
                str_contains($text, 'Date : 01/12/2026 03:10:05')
                && str_contains($text, 'Imprimé le : 01/12/2026 04:24:37')
                && ! str_contains($text, 'Caissier :'))
            ->has('corrections', 1)
            ->where('corrections.0.authorized_by.name', $admin->name)
            ->where('corrections.0.metadata.previous_counted', 999.5)
            ->where('corrections.0.metadata.reason', 'Billet retrouvé'));

        // After shift closure, cashier CANNOT reprint customer ticket anymore
        $this->actingAs($cashier)->getJson('/pos/shifts/total')->assertOk()->assertJsonPath('session_id', null);
        $this->getJson("/pos/shifts/{$sessionId}/result")->assertOk()->assertJsonPath('outcome', 'surplus')->assertJsonPath('variance', '5.00');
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
        $this->assertSame('29/11/2026 14:22:10', $custPayload['date']);
        $this->assertStringContainsString('29/11/2026 14:22:10', $kitchenText);
        $this->assertStringContainsString('  - SAUCE BIGGY', $kitchenText);
        $this->assertStringContainsString('SUPPLÉMENTS :', $kitchenText);
        $this->assertStringContainsString('  - JALAPEÑOS x1', $kitchenText);
        $this->postJson("/customer-order/{$order->id}/reprint", ['ticket_type' => 'customer'], [
            'X-POS-Local-DateTime' => '2026-12-01 00:03:09',
        ])->assertOk()->assertJsonPath('payload.date', '01/12/2026 00:03:09');

        // Stock Management JSON & Inertia UI endpoints
        $this->actingAs($cashier)->getJson('/stock-management')->assertStatus(403);
        $this->actingAs($admin)->getJson('/stock-management')->assertStatus(200)->assertJsonPath('success', true);
    }

    public function test_complimentary_meals_kitchen_ticket_customizations_and_no_kitchen_on_duplicata(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER, 'Youssef');
        $d = $this->seedBurgerAndSauces();
        Category::create(['name' => 'Taco Day', 'available' => true]);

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

        foreach (['/customer-order' => 'CustomerOrder', '/complimentary-meals' => 'ComplimentaryMeals'] as $route => $component) {
            $this->get($route)->assertInertia(fn (Assert $page) => $page->component($component)
                ->where('categories.0.name', 'Taco Day')
                ->where('categories.1.name', 'Burger')
                ->where('categories.2.name', 'Suppléments'));
        }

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
        ], ['X-POS-Local-DateTime' => '2026-11-29 15:25:33'])->assertStatus(201);

        $perText = $perRes->json('kitchen_text');
        $this->assertStringContainsString('REPAS PERSONNEL', $perText);
        $this->assertStringContainsString('PER-001', $perText);
        $this->assertStringContainsString('29/11/2026 — 15:25', $perText);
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

    public function test_closing_prints_only_the_complimentary_meal_groups_with_orders(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER, 'Youssef');
        $burger = $this->seedBurgerAndSauces()['burger'];

        foreach ([
            ['personnel', 'personnel', 'famille'],
            ['family', 'famille', 'personnel'],
        ] as [$mealType, $included, $excluded]) {
            $id = $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 500])
                ->assertCreated()->json('session.id');
            $this->postJson('/complimentary-meals', [
                'meal_type' => $mealType,
                'beneficiary_name' => 'Salma',
                'meal_date' => '2026-12-01',
                'meal_time' => '12:00',
                'items' => [['product_id' => $burger->id, 'quantity' => 1]],
            ])->assertCreated();

            $this->postJson('/pos/shifts/close', ['closing_cash_counted' => 500])
                ->assertOk()->assertJsonPath('print_result.complimentary_status', 'mock');

            $reports = app(\App\Services\ZReportService::class)->buildEndOfServiceReports(CashSession::findOrFail($id));
            $text = mb_strtolower($reports['complimentary_meals_report']['text']);
            $this->assertStringContainsString("repas {$included}", $text);
            $this->assertStringContainsString('1x burger - big smokey', $text);
            $this->assertStringNotContainsString("repas {$excluded}", $text);
        }
    }

    public function test_pos_sidebar_sections_load_for_authenticated_employees(): void
    {
        $this->get('/pos/kitchen')->assertRedirect(route('login'));

        $cashier = $this->makeUser(User::ROLE_CASHIER, 'Youssef');
        foreach (['kitchen', 'expenses', 'customers', 'loyalty'] as $section) {
            $this->actingAs($cashier)->get("/pos/{$section}")->assertInertia(fn (Assert $page) => $page
                ->component('PosSection')
                ->where('section', $section));
        }
        $this->get('/pos/unknown-section')->assertNotFound();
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
        $this->postJson('/pos/logout')->assertOk();
        $this->actingAs($cashierA)->get('/customer-order')->assertInertia(fn (Assert $page) => $page->where('openCashSession', null));
        $this->postJson('/pos/shifts/open')->assertUnprocessable()->assertJsonValidationErrors('opening_float');
        $this->actingAs($cashierA)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 100,
            'items' => [['product_id' => $d['burger']->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonPath('code', 'CASH_SESSION_REQUIRED');
    }

    public function test_cash_and_card_checkout_print_fries_and_reconcile_without_treating_card_as_drawer_cash(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER, 'Caissier');
        $burger = $this->seedBurgerAndSauces()['burger'];
        $burger->update(['price' => 450]);
        $cardItems = [];
        foreach (['Taco Day' => 60, 'Tafrnout' => 30, 'Boissons' => 10] as $category => $price) {
            $product = Product::create([
                'name' => 'Produit ' . $category,
                'price' => $price,
                'earn' => 0,
                'available' => true,
                'category_id' => Category::create(['name' => $category, 'available' => true])->id,
            ]);
            $cardItems[] = ['product_id' => $product->id, 'quantity' => 1];
        }

        $sessionId = $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 1000])
            ->assertCreated()->json('session.id');
        $cashSale = $this->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'payment_method' => 'cash',
            'mnt_recu' => 950,
            'items' => [['product_id' => $burger->id, 'quantity' => 2]],
        ])->assertCreated()->assertJsonPath('order.payment_method', 'cash')
            ->assertJsonPath('order.offered_fries_quantity', 2)
            ->assertJsonPath('order.total', '900.00')->assertJsonPath('order.mnt_rendu', '50.00');

        $cardSale = $this->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'payment_method' => 'card',
            'items' => $cardItems,
        ])->assertCreated()->assertJsonPath('order.payment_method', 'card')
            ->assertJsonPath('order.offered_fries_quantity', 2)
            ->assertJsonPath('order.total', '100.00')->assertJsonPath('order.mnt_recu', '100.00')->assertJsonPath('order.mnt_rendu', '0.00')
            ->assertJsonPath('print_result.drawer_status', 'mock')
            ->assertJsonPath('print_result.customer_status', 'mock')
            ->assertJsonPath('print_result.kitchen_status', 'mock');
        $this->assertStringContainsString('2 Portions de frites offertes', $cardSale->json('print_result.kitchen_text'));
        $printer = app(OrderPrintService::class);
        foreach ([[$cashSale, 'Espèces'], [$cardSale, 'Carte bancaire']] as [$sale, $paymentLabel]) {
            $order = Order::findOrFail($sale->json('order.id'));
            $payload = $printer->formatCustomerPayload($order, false, '01/12/2026 12:34:56');
            $this->assertSame('01/12/2026 12:34:56', $payload['date']);
            $this->assertSame($paymentLabel, $payload['payment_label']);
        }

        $orderId = $cashSale->json('order.id');
        $this->getJson("/customer-order/receipt/{$orderId}")->assertOk()
            ->assertJsonPath('receipt.items.1.name', 'Frites offertes')
            ->assertJsonPath('receipt.items.1.quantity', 2)
            ->assertJsonPath('receipt.items.1.price', 0);
        $this->getJson('/pos/shifts/total')->assertOk()->assertJsonMissingPath('card_total')->assertJsonMissingPath('expected_cash');

        $this->postJson('/pos/shifts/close', ['closing_cash_counted' => 1900])
            ->assertUnprocessable()->assertJsonValidationErrors('closing_card_counted');
        $this->postJson('/pos/shifts/close', ['closing_cash_counted' => 1900, 'closing_card_counted' => 100])
            ->assertOk()->assertJsonPath('outcome', 'balanced')
            ->assertJsonPath('counted_cash', '1900.00')->assertJsonPath('expected_cash', '1900.00')
            ->assertJsonPath('card_total', '100.00')->assertJsonPath('expected_total', '2000.00')
            ->assertJsonPath('counted_card', '100.00')->assertJsonPath('card_variance', '0.00')
            ->assertJsonPath('counted_total', '2000.00')->assertJsonPath('variance', '0.00');

        $report = app(\App\Services\ZReportService::class)->buildEndOfServiceReports(CashSession::findOrFail($sessionId))['customer_sales_report'];
        $this->assertSame(['orders_count' => 1, 'total' => 900.0], $report['payments']['cash']);
        $this->assertSame(['orders_count' => 1, 'total' => 100.0], $report['payments']['card']);
        $this->assertStringContainsString("Espèces : 900,00 DH\nCarte bancaire : 1 paiement — 100,00 DH\n", $report['text']);
        $this->assertStringNotContainsString('N° ', $report['text']);
        $this->assertStringContainsString("Carte comptée : 100,00 DH\nÉcart carte : 0,00 DH", $report['text']);

        $newSessionId = $this->postJson('/pos/shifts/open', ['opening_float' => 1000])->assertCreated()->json('session.id');
        $this->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'payment_method' => 'card',
            'items' => $cardItems,
        ])->assertCreated();
        $this->postJson('/pos/shifts/close', ['closing_cash_counted' => 990, 'closing_card_counted' => 110])
            ->assertOk()->assertJsonPath('outcome', 'mixed')
            ->assertJsonPath('cash_variance', '-10.00')->assertJsonPath('card_variance', '10.00')
            ->assertJsonPath('variance', '0.00');
        $this->getJson("/pos/shifts/{$newSessionId}/result")->assertOk()
            ->assertJsonPath('outcome', 'mixed')->assertJsonPath('counted_card', '110.00');

        $admin = $this->makeUser(User::ROLE_ADMIN, 'Responsable');
        $this->actingAs($admin)->patchJson("/pos/cash-counts/{$newSessionId}", [
            'previous_counted' => 990, 'closing_cash_counted' => 1000,
            'previous_card_counted' => 110, 'closing_card_counted' => 100,
            'reason' => 'Recomptage vérifié',
        ])->assertOk();
        $this->actingAs($cashier)->getJson("/pos/shifts/{$newSessionId}/result")
            ->assertOk()->assertJsonPath('outcome', 'balanced')->assertJsonPath('counted_card', '100.00');
    }

    public function test_platform_checkout_prints_sale_price_and_accounts_for_each_half_month_outside_the_drawer(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER);
        $product = $this->seedBurgerAndSauces()['burger'];
        $product->update(['price' => 45]);
        $sessionId = $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 100])
            ->assertCreated()->json('session.id');

        $sale = $this->postJson('/customer-order', [
            'discount_platform' => 'Glovo', 'discount' => 99, 'payment_method' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated()->assertJsonPath('order.payment_method', 'platform')
            ->assertJsonPath('order.total', '134.00')->assertJsonPath('order.discount', '0.00')
            ->assertJsonPath('order.mnt_recu', '0.00')->assertJsonPath('order.platform_commission', '44.22')
            ->assertJsonPath('print_result.drawer_status', 'skipped');
        $this->assertStringContainsString("COMMANDE N° 0001\nGLOVO", $sale->json('print_result.kitchen_text'));
        $glovo = Order::findOrFail($sale->json('order.id'));
        $receipt = app(OrderPrintService::class)->formatCustomerPayload($glovo, true);
        $this->assertSame(67.0, $receipt['items'][0]['price']);
        $this->assertSame('Glovo', $receipt['discount_platform']);
        $this->assertSame('GLOVO', $receipt['payment_label']);
        $this->assertArrayNotHasKey('platform_commission', $receipt);

        $canzi = $this->postJson('/customer-order', [
            'discount_platform' => 'Canzi', 'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('order.total', '50.00')->assertJsonPath('order.platform_commission', '7.50');
        $this->assertStringContainsString("COMMANDE N° 0001\nCANZI", $canzi->json('print_result.kitchen_text'));
        $this->postJson('/pos/shifts/close', ['closing_cash_counted' => 100, 'closing_card_counted' => 0])
            ->assertOk()->assertJsonPath('outcome', 'balanced')->assertJsonPath('expected_cash', '100.00')->assertJsonPath('card_total', '0.00');

        $report = app(\App\Services\ZReportService::class)->buildEndOfServiceReports(CashSession::findOrFail($sessionId))['customer_sales_report'];
        $this->assertSame(0.0, $report['sales_total']);
        $this->assertSame(89.78, $report['platforms']['Glovo']['net']);
        $this->assertSame(42.50, $report['platforms']['Canzi']['net']);
        $this->assertStringNotContainsString('OHAY', $report['text']);

        Order::whereKey($glovo->id)->update(['created_at' => '2026-12-15 23:59:59']);
        Order::whereKey($canzi->json('order.id'))->update(['created_at' => '2026-12-16 00:00:00']);
        [$first, $second] = \App\Services\PlatformSales::monthlyPeriods(\Carbon\CarbonImmutable::parse('2026-12-01'));
        $this->assertSame(['Glovo'], array_keys($first['totals']));
        $this->assertSame(['Canzi'], array_keys($second['totals']));
        $this->assertSame(40.0, \App\Services\PlatformSales::unitPrice(35, 'Ohay'));
        $this->assertSame(8.0, \App\Services\PlatformSales::commission(40, 'Ohay'));
        \Livewire\Livewire::actingAs($this->makeUser(User::ROLE_ADMIN))
            ->test(\App\Filament\Widgets\PlatformSalesOverview::class)
            ->set('month', '2026-12')
            ->assertSee('89,78 DH')->assertSee('42,50 DH');
    }

    public function test_order_numbers_are_independent_per_platform_and_preserved_on_duplicates(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER);
        $burger = $this->seedBurgerAndSauces()['burger'];
        $this->actingAs($cashier)->postJson('/pos/shifts/open', ['opening_float' => 100])->assertCreated();

        $sell = fn (?string $platform, string $requestId) => $this->postJson('/customer-order', [
            'client_request_id' => $requestId, 'payment_method' => 'card', 'discount_platform' => $platform,
            'items' => [['product_id' => $burger->id, 'quantity' => 1]],
        ]);
        $printer = app(OrderPrintService::class);
        foreach ([['Ohay', 1], ['Glovo', 1], ['Ohay', 2], ['Canzi', 1], [null, 1]] as [$platform, $number]) {
            $requestId = (string) Str::uuid();
            $sale = $sell($platform, $requestId)->assertCreated()->assertJsonPath('daily_number', $number);
            $id = $sale->json('order.id');
            $order = Order::findOrFail($id);
            $kitchenNumber = 'COMMANDE N° ' . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $label = $platform ? strtoupper($platform) : 'Carte bancaire';
            $this->assertStringContainsString($kitchenNumber, $sale->json('print_result.kitchen_text'));
            $this->assertStringContainsString($kitchenNumber, $printer->formatKitchenText($order, true));
            $this->assertSame("{$number} (DUPLICATA)", $printer->formatCustomerPayload($order, true)['order_id']);
            $this->getJson("/customer-order/receipt/{$id}")->assertOk()
                ->assertJsonPath('receipt.order_number', (string) $number)->assertJsonPath('receipt.payment_label', $label);
            $sell($platform, $requestId)->assertOk()->assertJsonPath('daily_number', $number);
        }

        $this->postJson('/pos/shifts/close', ['closing_cash_counted' => 100, 'closing_card_counted' => 55])->assertOk();
        $this->postJson('/pos/shifts/open', ['opening_float' => 100])->assertCreated();
        $sell('Ohay', (string) Str::uuid())->assertCreated()->assertJsonPath('daily_number', 1);
    }

    public function test_paid_orders_are_numbered_per_shift_and_report_quantities_without_prices(): void
    {
        $blackCashier = $this->makeUser(User::ROLE_CASHIER, 'Caissier Black');
        $hackCashier = $this->makeUser(User::ROLE_CASHIER, 'Caissier Hack');
        $black = CashRegister::create(['name' => 'Black', 'user_id' => $blackCashier->id, 'is_active' => true]);
        CashRegister::create(['name' => 'Hack', 'user_id' => $hackCashier->id, 'is_active' => true]);
        $burger = $this->seedBurgerAndSauces()['burger'];
        $tacoCategory = Category::create(['name' => 'Taco Day', 'available' => true]);
        $taco = Product::create([
            'name' => 'Poulet',
            'price' => 40,
            'earn' => 10,
            'available' => true,
            'category_id' => $tacoCategory->id,
        ]);
        $salad = Product::create([
            'name' => 'Thon',
            'price' => 25,
            'earn' => 10,
            'available' => true,
            'category_id' => Category::create(['name' => 'Salade', 'available' => true])->id,
        ]);

        $blackShiftId = $this->actingAs($blackCashier)->postJson('/pos/shifts/open', ['opening_float' => 500])
            ->assertCreated()->json('session.id');
        $this->actingAs($hackCashier)->postJson('/pos/shifts/open', ['opening_float' => 500])->assertCreated();

        $first = [
            'client_request_id' => (string) Str::uuid(),
            'active_cash_session_id' => $blackShiftId,
            'active_cash_register_id' => $black->id,
            'mnt_recu' => 135,
            'items' => [
                ['product_id' => $burger->id, 'quantity' => 1],
                ['product_id' => $taco->id, 'quantity' => 2],
            ],
        ];
        $this->actingAs($blackCashier)->postJson('/customer-order', $first)
            ->assertCreated()->assertJsonPath('order.daily_number', 1)->assertJsonPath('daily_number', 1);
        $this->actingAs($hackCashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 55,
            'items' => [['product_id' => $burger->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('daily_number', 1);
        $this->actingAs($blackCashier)->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 330,
            'items' => [
                ['product_id' => $burger->id, 'quantity' => 2],
                ['product_id' => $taco->id, 'quantity' => 3],
                ['product_id' => $salad->id, 'quantity' => 4],
            ],
        ])->assertCreated()->assertJsonPath('daily_number', 2);
        $this->postJson('/customer-order', $first)->assertOk()->assertJsonPath('daily_number', 1)->assertJsonPath('deduplicated', true);

        $this->postJson('/pos/shifts/close', ['closing_cash_counted' => 965])->assertOk();
        $report = app(\App\Services\ZReportService::class)->buildEndOfServiceReports(CashSession::findOrFail($blackShiftId))['customer_sales_report'];
        $this->assertSame([
            ['name' => 'Burger - Big Smokey', 'quantity' => 3],
            ['name' => 'Salade Thon', 'quantity' => 4],
            ['name' => 'Taco Day Poulet', 'quantity' => 5],
        ], $report['products_sold']);
        $this->assertStringContainsString("Commandes payées : 2\n3 x Burger - Big Smokey\n4 x Salade Thon\n5 x Taco Day Poulet\nTotal produits vendus : 12\n", $report['text']);

        $this->postJson('/pos/shifts/open', ['opening_float' => 500])->assertCreated();
        $this->postJson('/customer-order', [
            'client_request_id' => (string) Str::uuid(),
            'mnt_recu' => 55,
            'items' => [['product_id' => $burger->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('daily_number', 1);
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

        // 9. Black closes an empty shift and only the sales report is printed.
        $this->postJson('/pos/logout')->assertStatus(200);
        $this->postJson('/pos/login-pin', [
            'cash_register_id' => $black->id,
            'pin' => '222222',
        ])->assertStatus(200);
        $blackShift = $this->postJson('/pos/shifts/open', ['opening_float' => '500.25'])
            ->assertStatus(201)->assertJsonPath('session.opening_float', '500.25');
        $blackShiftId = $blackShift->json('session.id');

        $this->postJson('/pos/shifts/close', ['closing_cash_counted' => '500.25'])
            ->assertStatus(200)
            ->assertJsonPath('outcome', 'balanced')
            ->assertJsonPath('variance', '0.00')
            ->assertJsonMissingPath('reports');

        $eosLogs = PrintLog::where('printable_type', 'CashSession')->where('printable_id', $blackShiftId)->orderBy('id')->get();
        $this->assertSame(['end_of_service_sales'], $eosLogs->pluck('ticket_type')->all());

        // A request to reprint an empty complimentary report also sends nothing.
        $this->postJson("/pos/shifts/{$blackShiftId}/print-reports", ['report_type' => 'complimentary'])
            ->assertStatus(200)
            ->assertJsonPath('print_result.sales_status', null)
            ->assertJsonPath('print_result.complimentary_status', null);

        $this->assertSame('closed', CashSession::findOrFail($blackShiftId)->status);
        $this->assertSame(1, PrintLog::where('printable_type', 'CashSession')->where('printable_id', $blackShiftId)->count());

        // Foreign cashier (Hack) cannot print Black's shift reports
        $this->postJson('/pos/logout')->assertStatus(200);
        $this->postJson('/pos/login-pin', [
            'cash_register_id' => $hack->id,
            'pin' => '111111',
        ])->assertStatus(200);
        $this->postJson("/pos/shifts/{$blackShiftId}/print-reports", ['report_type' => 'both'])->assertStatus(403);
    }
}
