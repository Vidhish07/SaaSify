<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("restaurant_hours", function (Blueprint $table) {
            $table->id();
            $table->foreignId("branch_id")->constrained("restaurant_branches")->cascadeOnDelete();
            $table->unsignedTinyInteger("weekday");
            $table->time("opens_at")->nullable();
            $table->time("closes_at")->nullable();
            $table->boolean("is_closed")->default(false);
            $table->timestamps();
            $table->unique(["branch_id", "weekday"]);
        });

        Schema::create("restaurant_staff", function (Blueprint $table) {
            $table->id();
            $table->foreignId("restaurant_id")->constrained()->cascadeOnDelete();
            $table->foreignId("branch_id")->nullable()->constrained("restaurant_branches")->nullOnDelete();
            $table->foreignId("user_id")->constrained()->cascadeOnDelete();
            $table->string("role");
            $table->string("status")->default("active");
            $table->timestamps();
            $table->unique(["restaurant_id", "user_id"]);
        });

        Schema::create("menu_categories", function (Blueprint $table) {
            $table->id();
            $table->foreignId("restaurant_id")->constrained()->cascadeOnDelete();
            $table->string("name");
            $table->unsignedInteger("sort_order")->default(0);
            $table->boolean("is_active")->default(true);
            $table->timestamps();
        });

        Schema::create("menu_items", function (Blueprint $table) {
            $table->id();
            $table->foreignId("category_id")->constrained("menu_categories")->cascadeOnDelete();
            $table->foreignId("restaurant_id")->constrained()->cascadeOnDelete();
            $table->string("name");
            $table->text("description")->nullable();
            $table->unsignedInteger("price_paise");
            $table->string("image_path")->nullable();
            $table->boolean("is_veg")->default(true);
            $table->boolean("is_active")->default(true);
            $table->unsignedSmallInteger("prep_minutes")->nullable();
            $table->timestamps();
            $table->index(["category_id", "is_active"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("menu_items");
        Schema::dropIfExists("menu_categories");
        Schema::dropIfExists("restaurant_staff");
        Schema::dropIfExists("restaurant_hours");
    }
};
