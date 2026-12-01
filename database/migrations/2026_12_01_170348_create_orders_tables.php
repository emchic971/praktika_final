<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_last_name', 80);
            $table->string('customer_first_name', 80);
            $table->string('customer_middle_name', 80)->default('');
            $table->timestampTz('order_date')->useCurrent();
            $table->string('status', 20)->default('Новый');
            $table->decimal('total', 12, 2)->default(0);
            $table->boolean('stock_applied')->default(true);
            $table->timestamps();

            $table->index('user_id');
            $table->index('order_date');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 200);
            $table->decimal('size_value', 4, 1);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
