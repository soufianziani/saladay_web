<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 120)->unique();
            $table->string('unit', 16)->default('g'); // g | kg | ml | L | piece
            $table->string('category', 32)->default('other'); // meat | cheese | vegetable | base | sauce | drink | other
            $table->boolean('is_sauce')->default(false);
            $table->boolean('is_configured')->default(false); // false = NON CONFIGURÉ
            $table->decimal('initial_quantity', 12, 3)->nullable();
            $table->decimal('current_quantity', 12, 3)->nullable();
            $table->decimal('alert_threshold', 12, 3)->default(0);
            $table->timestamps();

            $table->index(['is_sauce', 'is_configured']);
        });

        Schema::create('product_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
            $table->decimal('quantity', 10, 3);
            $table->string('unit', 16)->default('g');
            $table->string('role', 24)->default('garnish'); // protein | cheese | garnish | base | sauce | side
            $table->boolean('is_removable')->default(true);
            $table->boolean('is_default')->default(true);
            $table->string('removal_label', 80)->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'ingredient_id', 'role'], 'pr_product_ing_role_unique');
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'unit_price')) {
                $table->decimal('unit_price', 10, 2)->nullable()->after('quantity');
            }
            if (! Schema::hasColumn('order_items', 'extra_price')) {
                $table->decimal('extra_price', 10, 2)->default(0)->after('unit_price');
            }
            if (! Schema::hasColumn('order_items', 'customizations_json')) {
                $table->json('customizations_json')->nullable()->after('price');
            }
            if (! Schema::hasColumn('order_items', 'customization_summary')) {
                $table->text('customization_summary')->nullable()->after('customizations_json');
            }
        });

        Schema::table('complimentary_meals', function (Blueprint $table) {
            if (! Schema::hasColumn('complimentary_meals', 'prep_status')) {
                $table->string('prep_status', 24)->default('pending_prep')->after('status');
            }
        });

        Schema::table('complimentary_meal_items', function (Blueprint $table) {
            if (! Schema::hasColumn('complimentary_meal_items', 'customizations_json')) {
                $table->json('customizations_json')->nullable()->after('variant_notes');
            }
            if (! Schema::hasColumn('complimentary_meal_items', 'customization_summary')) {
                $table->text('customization_summary')->nullable()->after('customizations_json');
            }
        });
    }

    public function down(): void
    {
        Schema::table('complimentary_meal_items', function (Blueprint $table) {
            $cols = array_filter(['customizations_json', 'customization_summary'], fn ($c) => Schema::hasColumn('complimentary_meal_items', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
        Schema::table('complimentary_meals', function (Blueprint $table) {
            if (Schema::hasColumn('complimentary_meals', 'prep_status')) {
                $table->dropColumn('prep_status');
            }
        });
        Schema::table('order_items', function (Blueprint $table) {
            $cols = array_filter(['unit_price', 'extra_price', 'customizations_json', 'customization_summary'], fn ($c) => Schema::hasColumn('order_items', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
        Schema::dropIfExists('product_recipes');
        Schema::dropIfExists('ingredients');
    }
};
