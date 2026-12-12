<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banquet_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('banquet_orders', 'service_charge_enabled')) {
                $table->boolean('service_charge_enabled')->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'service_charge_rate')) {
                $table->decimal('service_charge_rate', 5, 2)->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'service_charge_taxable')) {
                $table->boolean('service_charge_taxable')->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'vat_rate')) {
                $table->decimal('vat_rate', 5, 2)->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'prices_include_tax')) {
                $table->boolean('prices_include_tax')->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('banquet_orders', 'discount_reason')) {
                $table->text('discount_reason')->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'service_charge_amount')) {
                $table->decimal('service_charge_amount', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('banquet_orders', 'vat_amount')) {
                $table->decimal('vat_amount', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('banquet_orders', 'grand_total')) {
                $table->decimal('grand_total', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'taxable_subtotal')) {
                $table->decimal('taxable_subtotal', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('banquet_orders', 'hall_rental_vat_applicable')) {
                $table->boolean('hall_rental_vat_applicable')->default(true);
            }
            if (! Schema::hasColumn('banquet_orders', 'pricing_version')) {
                $table->string('pricing_version', 20)->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'tax_calculated_at')) {
                $table->timestamp('tax_calculated_at')->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'recalculated_at')) {
                $table->timestamp('recalculated_at')->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'recalculated_by')) {
                $table->foreignId('recalculated_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('banquet_order_menu_items', function (Blueprint $table) {
            if (! Schema::hasColumn('banquet_order_menu_items', 'vat_applicable')) {
                $table->boolean('vat_applicable')->default(true);
            }
        });

        if (! Schema::hasTable('banquet_pricing_recalculations')) {
            Schema::create('banquet_pricing_recalculations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('banquet_order_id')->constrained('banquet_orders')->cascadeOnDelete();
                $table->foreignId('recalculated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->text('reason')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('banquet_pricing_recalculations');

        Schema::table('banquet_order_menu_items', function (Blueprint $table) {
            if (Schema::hasColumn('banquet_order_menu_items', 'vat_applicable')) {
                $table->dropColumn('vat_applicable');
            }
        });

        Schema::table('banquet_orders', function (Blueprint $table) {
            $columns = [
                'service_charge_enabled', 'service_charge_rate', 'service_charge_taxable',
                'vat_rate', 'prices_include_tax', 'subtotal', 'discount_amount', 'discount_reason',
                'service_charge_amount', 'vat_amount', 'grand_total', 'taxable_subtotal',
                'hall_rental_vat_applicable', 'pricing_version', 'tax_calculated_at',
                'recalculated_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('banquet_orders', $column)) {
                    $table->dropColumn($column);
                }
            }

            if (Schema::hasColumn('banquet_orders', 'recalculated_by')) {
                $table->dropConstrainedForeignId('recalculated_by');
            }
        });
    }
};
