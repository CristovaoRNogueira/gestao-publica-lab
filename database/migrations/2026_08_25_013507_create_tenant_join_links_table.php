<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenant_join_links', function (Blueprint $table) {
            $table->id();

            // ON DELETE CASCADE only for tenant
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();

            // Do not cascade on role or unit to prevent history destruction
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignId('organization_unit_id')->nullable()->constrained('organization_units')->restrictOnDelete();

            // Token hash is unique to prevent collisions and for fast lookups
            $table->string('token_hash', 64)->unique();

            // Creator tracking
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();

            $table->string('status', 20)->default('active')->index(); // active, revoked, expired
            $table->timestamp('expires_at')->index();
            $table->unsignedInteger('used_count')->default(0);

            $table->timestamps();

            // Ensure fast lookup for active links in a specific tenant
            $table->index(['tenant_id', 'status', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_join_links');
    }
};
