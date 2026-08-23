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
        Schema::create('processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('action_id')->nullable()->constrained()->nullOnDelete();

            $table->string('protocol')->index();
            $table->string('subject');
            $table->text('description')->nullable();
            $table->string('interested_party')->nullable();

            $table->foreignId('origin_unit_id')->constrained('organization_units')->restrictOnDelete();
            $table->foreignId('current_unit_id')->constrained('organization_units')->restrictOnDelete();
            $table->foreignId('current_user_id')->nullable()->constrained('users')->nullOnDelete();

            // draft, open, in_progress, completed
            $table->string('status')->default('open')->index();

            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->unique(['tenant_id', 'protocol']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('processes');
    }
};
