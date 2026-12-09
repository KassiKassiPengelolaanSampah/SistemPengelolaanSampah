<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('pengelola')->index();
        });
        Schema::create('banks', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->text('address');
            $table->timestamps();
        });
        Schema::create('bank_user', function (Blueprint $table): void {
            $table->foreignId('bank_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['bank_id', 'user_id']);
        });
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->text('address');
            $table->string('phone', 25)->nullable();
            $table->string('rt', 3)->nullable();
            $table->string('rw', 3)->nullable();
            $table->timestamps();
            $table->index(['bank_id', 'name']);
        });
        Schema::create('waste_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('category', 20);
            $table->decimal('price_per_kg', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('deposits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->date('deposited_at')->index();
            $table->text('notes')->nullable();
            $table->decimal('total_weight', 14, 3);
            $table->decimal('total_amount', 16, 2);
            $table->timestamps();
            $table->index(['bank_id', 'deposited_at']);
        });
        Schema::create('deposit_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deposit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('waste_type_id')->constrained()->restrictOnDelete();
            $table->string('item_name');
            $table->string('category', 20);
            $table->decimal('weight_kg', 12, 3);
            $table->decimal('price_per_kg', 12, 2);
            $table->decimal('subtotal', 16, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposit_items');
        Schema::dropIfExists('deposits');
        Schema::dropIfExists('waste_types');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('bank_user');
        Schema::dropIfExists('banks');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
