<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('user_bank_accounts')) {
            Schema::create('user_bank_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->unique();
                $table->string('bank_name', 120);
                $table->string('bank_code', 30)->nullable();
                $table->string('account_number', 20);
                $table->string('account_name', 160);
                $table->enum('account_type', ['savings', 'current'])->default('savings');
                $table->string('currency', 10)->default('NGN');
                $table->boolean('is_verified')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_bank_accounts');
    }
};
