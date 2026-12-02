<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ComplimentaryMeal;
use App\Models\Order;
use App\Models\PersonalInvoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MasterImplementationTest extends TestCase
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

    private function makeUser(string $role, string $locale = 'fr'): User
    {
        return User::factory()->create([
            'role' => $role,
            'pin_hash' => Hash::make('123456'),
            'is_active' => true,
            'locale' => $locale,
        ]);
    }

    private function makeCatalog(): array
    {
        $cat = Category::create(['name' => 'Taco Day', 'available' => true]);
        $taco = Product::create([
            'name' => 'Taco Poulet',
            'affichage_name' => 'Taco Poulet',
            'price' => 35.00,
            'earn' => 10.00,
            'available' => true,
            'category_id' => $cat->id,
        ]);
        $juice = Product::create([
            'name' => 'Jus Mango',
            'affichage_name' => 'Jus Mango',
            'price' => 22.00,
            'earn' => 8.00,
            'available' => true,
            'category_id' => $cat->id,
        ]);

        return [$cat, $taco, $juice];
    }

    public function test_personal_invoice_loads_real_menu_saves_idempotently_and_dispatches_print(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER, 'fr');
        [, $taco] = $this->makeCatalog();

        $this->actingAs($cashier)
            ->get('/personal-invoice')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('PersonalInvoice')
                ->has('categories', 1)
                ->has('defaultDate')
                ->has('defaultTime')
            );

        $reqId = (string) Str::uuid();
        $payload = [
            'customer_name' => 'Société Atlas',
            'invoice_date' => '2026-11-29',
            'invoice_time' => '14:35',
            'client_request_id' => $reqId,
            'print' => true,
            'items' => [
                ['product_id' => $taco->id, 'name' => 'Taco Poulet', 'quantity' => 2, 'price' => 999, 'is_manual' => false],
                ['product_id' => null, 'name' => 'Service Livraison', 'quantity' => 1, 'price' => 15, 'is_manual' => true],
            ],
        ];

        $first = $this->actingAs($cashier)->postJson('/personal-invoice', $payload);
        $first->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('printed', true)
            ->assertJsonPath('invoice.total', '85.00') // 2 * 35 (server price) + 15
            ->assertJsonPath('invoice.print_count', 1);

        // Idempotent replay: no duplicate invoice or print
        $second = $this->actingAs($cashier)->postJson('/personal-invoice', $payload);
        $second->assertStatus(200)
            ->assertJsonPath('deduplicated', true)
            ->assertJsonPath('printed', false);

        $this->assertSame(1, PersonalInvoice::count());
        $this->assertSame(0, Order::count()); // Personal invoice never pollutes POS orders
    }

    public function test_cashier_can_create_initial_ticket_but_cannot_reprint_or_cancel_and_manager_is_blocked(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER);
        $manager = $this->makeUser(User::ROLE_MANAGER);
        [, $taco] = $this->makeCatalog();

        $payload = [
            'meal_type' => 'personnel',
            'beneficiary_name' => 'Ahmed',
            'meal_date' => '2026-11-29',
            'meal_time' => '14:35',
            'items' => [['product_id' => $taco->id, 'quantity' => 1]],
        ];

        // Cashier can access screen (with canManageHistory=false) and create + print initial ticket
        $this->actingAs($cashier)
            ->get('/complimentary-meals')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->where('canManageHistory', false));

        $createRes = $this->actingAs($cashier)->postJson('/complimentary-meals', $payload);
        $createRes->assertStatus(201)
            ->assertJsonPath('printed', true)
            ->assertJsonPath('meal.kitchen_print_count', 1)
            ->assertJsonPath('meal.cashier_user_id', $cashier->id)
            ->assertJsonMissingPath('receipt_text');

        $mealId = $createRes->json('meal.id');

        // Cashier CANNOT reprint or cancel
        $this->actingAs($cashier)->postJson("/complimentary-meals/{$mealId}/reprint")->assertStatus(403);
        $this->actingAs($cashier)->postJson("/complimentary-meals/{$mealId}/cancel", ['reason' => 'test'])->assertStatus(403);

        // Manager is completely blocked
        $this->actingAs($manager)->get('/complimentary-meals')->assertStatus(403);
        $this->actingAs($manager)->postJson('/complimentary-meals', $payload)->assertStatus(403);
        $this->actingAs($manager)->postJson("/complimentary-meals/{$mealId}/reprint")->assertStatus(403);
    }

    public function test_per_fam_numbering_shift_reset_admin_reprint_and_z_report_isolation(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'en');
        $admin->update(['name' => 'ZACK Admin']);
        [, $taco, $juice] = $this->makeCatalog();

        // Create a real paid POS order for Admin (100 DH)
        Order::create([
            'user_id' => $admin->id,
            'total' => 100.00,
            'discount' => 0,
            'mnt_recu' => 100.00,
            'mnt_rendu' => 0,
            'status' => Order::STATUS_COMPLETED,
            'created_at' => '2026-11-29 12:00:00',
        ]);

        // Reset shift epoch for clean numbering start
        \App\Http\Controllers\ComplimentaryMealController::bumpShiftEpoch();

        // 1. First Personnel -> PER-001
        $res1 = $this->actingAs($admin)->postJson('/complimentary-meals', [
            'meal_type' => 'personnel',
            'beneficiary_name' => 'Zakaria',
            'meal_date' => '2026-11-29',
            'meal_time' => '15:30',
            'client_request_id' => (string) Str::uuid(),
            'items' => [
                ['product_id' => $taco->id, 'quantity' => 1, 'variant_notes' => 'Sans oignons'],
                ['product_id' => $juice->id, 'quantity' => 1],
            ],
        ]);

        $res1->assertStatus(201)
            ->assertJsonPath('meal.ticket_number', 'PER-001')
            ->assertJsonPath('meal.indicative_total', '57.00')
            ->assertJsonPath('meal.collected_amount', '0.00')
            ->assertJsonPath('meal.cashier_user_id', $admin->id)
            ->assertJsonMissingPath('receipt_text');

        $kitchenText = $res1->json('kitchen_text');
        $this->assertStringContainsString('SALADAY', $kitchenText);
        $this->assertStringContainsString('BON DE CUISINE', $kitchenText);
        $this->assertStringContainsString('REPAS PERSONNEL', $kitchenText);
        $this->assertStringContainsString('PER-001', $kitchenText);
        $this->assertStringContainsString('29/11/2026 — 15:30', $kitchenText);
        $this->assertStringContainsString('CAISSIER : ZACK ADMIN', $kitchenText);
        $this->assertStringContainsString('BÉNÉFICIAIRE : ZAKARIA', $kitchenText);
        $this->assertStringContainsString('1 x TACO POULET', $kitchenText);
        $this->assertStringContainsString('OFFERT', $kitchenText);
        $this->assertStringNotContainsString('DH', $kitchenText);
        $this->assertStringNotContainsString('Valeur indicative', $kitchenText);

        // 2. First Family -> FAM-001 (independent from PER)
        $resFam = $this->actingAs($admin)->postJson('/complimentary-meals', [
            'meal_type' => 'family',
            'beneficiary_name' => 'Famille',
            'meal_date' => '2026-11-29',
            'meal_time' => '15:35',
            'client_request_id' => (string) Str::uuid(),
            'items' => [['product_id' => $taco->id, 'quantity' => 2]],
        ]);
        $resFam->assertStatus(201)->assertJsonPath('meal.ticket_number', 'FAM-001');

        // 3. Cancel PER-001, then create next Personnel -> MUST be PER-002 (never reuse cancelled number)
        $meal1Id = $res1->json('meal.id');
        $this->actingAs($admin)->postJson("/complimentary-meals/{$meal1Id}/cancel", ['reason' => 'Erreur saisie'])->assertStatus(200);

        $res2 = $this->actingAs($admin)->postJson('/complimentary-meals', [
            'meal_type' => 'personnel',
            'beneficiary_name' => 'Karim',
            'meal_date' => '2026-11-29',
            'meal_time' => '15:40',
            'client_request_id' => (string) Str::uuid(),
            'items' => [['product_id' => $taco->id, 'quantity' => 1]],
        ]);
        $res2->assertStatus(201)->assertJsonPath('meal.ticket_number', 'PER-002');

        // 4. Admin can reprint PER-002 and audit log is recorded; original time 15:40 is preserved!
        $reprintRes = $this->actingAs($admin)
            ->postJson('/complimentary-meals/' . $res2->json('meal.id') . '/reprint')
            ->assertStatus(200)
            ->assertJsonPath('meal.kitchen_print_count', 2);
        $this->assertStringContainsString('29/11/2026 — 15:40', $reprintRes->json('kitchen_text'));
        $this->assertNotNull(AuditLog::where('action', 'complimentary_meal.kitchen_reprinted')->first());

        // Atomic 1-time initial print guard: calling dispatchInitialKitchenPrint again on same meal is blocked!
        $meal2 = ComplimentaryMeal::findOrFail($res2->json('meal.id'));
        [$secondOk, $secondStatus] = app(\App\Services\ComplimentaryMealTicketService::class)->dispatchInitialKitchenPrint($meal2, $admin);
        $this->assertFalse($secondOk);
        $this->assertSame('already_printed', $secondStatus);

        // 5. New shift resets both sequences back to 001
        \App\Http\Controllers\ComplimentaryMealController::bumpShiftEpoch();
        $resNewShift = $this->actingAs($admin)->postJson('/complimentary-meals', [
            'meal_type' => 'personnel',
            'beneficiary_name' => 'Salma',
            'meal_date' => '2026-11-29',
            'meal_time' => '18:00',
            'client_request_id' => (string) Str::uuid(),
            'items' => [['product_id' => $taco->id, 'quantity' => 1]],
        ]);
        $resNewShift->assertStatus(201)->assertJsonPath('meal.ticket_number', 'PER-001');

        // 6. Verify Z-Report isolation: financial sales_total stays 100.00
        $zRes = $this->actingAs($admin)->getJson('/z-report?date=' . now()->toDateString() . '&cashier_user_id=' . $admin->id);
        $zRes->assertStatus(200)
            ->assertJsonPath('report.financial.sales_total', 100)
            ->assertJsonPath('report.complimentary_meals.collected_amount', 0)
            ->assertJsonPath('report.complimentary_meals.revenue_impact', 0)
            ->assertJsonPath('report.complimentary_meals.cash_impact', 0);

        $this->assertSame(1, Order::count());
    }
}
