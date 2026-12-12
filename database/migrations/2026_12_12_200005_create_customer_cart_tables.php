<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("customer_addresses", function (Blueprint $table) {
            $table->id();
            $table->foreignId("user_id")->constrained()->cascadeOnDelete();
            $table->string("label");
            $table->string("recipient_name");
            $table->string("phone");
            $table->string("address_line");
            $table->string("city");
            $table->string("state")->nullable();
            $table->string("postal_code")->nullable();
            $table->text("delivery_instructions")->nullable();
            $table->boolean("is_default")->default(false);
            $table->timestamps();
        });

        Schema::create("carts", function (Blueprint $table) {
            $table->id();
            $table->foreignId("user_id")->unique()->constrained()->cascadeOnDelete();
            $table->foreignId("restaurant_id")->nullable()->constrained()->nullOnDelete();
            $table->foreignId("branch_id")->nullable()->constrained("restaurant_branches")->nullOnDelete();
            $table->timestamps();
        });

        Schema::create("cart_items", function (Blueprint $table) {
            $table->id();
            $table->foreignId("cart_id")->constrained()->cascadeOnDelete();
            $table->foreignId("menu_item_id")->constrained()->cascadeOnDelete();
            $table->unsignedInteger("quantity");
            $table->timestamps();
            $table->unique(["cart_id", "menu_item_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("cart_items");
        Schema::dropIfExists("carts");
        Schema::dropIfExists("customer_addresses");
    }
};
