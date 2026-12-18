<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['service_requests', 'service_routing_rules', 'service_categories'] as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException("Clear Service Desk {$table} before restructuring categories.");
            }
        }

        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropForeign(['service_category_id']);
        });
        Schema::drop('service_routing_rules');
        Schema::drop('service_categories');

        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('order')->default(0);
            $table->string('description', 500)->nullable();
        });
        Schema::create('service_category_audiences', function (Blueprint $table) {
            $table->foreignId('service_category_id')->primary()->constrained()->cascadeOnDelete();
            $table->boolean('allow_employee')->default(true);
            $table->boolean('allow_parent')->default(false);
        });
        Schema::create('service_subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->unsignedSmallInteger('order')->default(0);
            $table->string('description', 500)->nullable();
        });
        Schema::create('service_routing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_subcategory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('service_department_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->index(['service_subcategory_id', 'branch_id', 'organization_id'], 'service_subcategory_route_idx');
        });
        Schema::table('service_requests', function (Blueprint $table) {
            $table->foreign('service_category_id')->references('id')->on('service_categories')->restrictOnDelete();
            $table->foreignId('service_subcategory_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['service_requests', 'service_routing_rules', 'service_subcategories', 'service_categories'] as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException("Clear Service Desk {$table} before rolling back category restructuring.");
            }
        }

        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropForeign(['service_category_id']);
            $table->dropConstrainedForeignId('service_subcategory_id');
        });
        Schema::drop('service_routing_rules');
        Schema::drop('service_category_audiences');
        Schema::drop('service_subcategories');
        Schema::drop('service_categories');
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->foreignId('default_department_id')->nullable()->constrained('service_departments')->nullOnDelete();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->boolean('allow_parent')->default(false);
            $table->boolean('allow_employee')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'allow_parent']);
        });
        Schema::create('service_routing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('service_department_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->index(['service_category_id', 'branch_id', 'organization_id'], 'service_route_match_idx');
        });
        Schema::table('service_requests', function (Blueprint $table) {
            $table->foreign('service_category_id')->references('id')->on('service_categories')->restrictOnDelete();
        });
    }
};
