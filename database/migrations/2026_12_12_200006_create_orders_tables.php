<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("orders", function (Blueprint $table) {
            $table->id();
            $table->string("order_number")->unique();
            $table->string("idempotency_key")->nullable()->unique();
            $table->foreignId("customer_id")->constrained("users")->cascadeOnDelete();
            $table->foreignId("restaurant_id")->constrained()->restrictOnDelete();
            $table->foreignId("branch_id")->constrained("restaurant_branches")->restrictOnDelete();
            $table->string("status");
            $table->string("payment_status");
            $table->string("payment_method");
            $table->char("currency", 3)->default("INR");
            $table->unsignedInteger("subtotal_paise");
            $table->unsignedInteger("discount_paise")->default(0);
            $table->unsignedInteger("tax_paise")->default(0);
            $table->unsignedInteger("delivery_fee_paise")->default(0);
            $table->unsignedInteger("platform_fee_paise")->default(0);
            $table->unsignedInteger("grand_total_paise");
            $table->json("delivery_address_snapshot");
            $table->timestamp("placed_at")->nullable();
            $table->timestamp("accepted_at")->nullable();
            $table->timestamp("prepared_at")->nullable();
            $table->timestamp("picked_up_at")->nullable();
            $table->timestamp("delivered_at")->nullable();
            $table->timestamp("cancelled_at")->nullable();
            $table->string("cancellation_reason")->nullable();
            $table->timestamps();
            $table->index(["customer_id", "created_at"]);
            $table->index(["restaurant_id", "status", "created_at"]);
            $table->index(["branch_id", "status", "created_at"]);
        });

        Schema::create("order_items", function (Blueprint $table) {
            $table->id();
            $table->foreignId("order_id")->constrained()->cascadeOnDelete();
            $table->foreignId("menu_item_id")->nullable()->constrained()->nullOnDelete();
            $table->string("item_name");
            $table->unsignedInteger("unit_price_paise");
            $table->unsignedInteger("quantity");
            $table->unsignedInteger("line_total_paise");
            $table->json("options_snapshot")->nullable();
            $table->timestamps();
        });

        Schema::create("order_status_histories", function (Blueprint $table) {
            $table->id();
            $table->foreignId("order_id")->constrained()->cascadeOnDelete();
            $table->string("from_status")->nullable();
            $table->string("to_status");
            $table->foreignId("actor_id")->nullable()->constrained("users")->nullOnDelete();
            $table->string("note")->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("order_status_histories");
        Schema::dropIfExists("order_items");
        Schema::dropIfExists("orders");
    }
};
