<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path')->nullable()->after('lga');
            }
            if (!Schema::hasColumn('users', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false)->after('phone_verified_at');
            }
            if (!Schema::hasColumn('users', 'two_factor_enabled_at')) {
                $table->timestamp('two_factor_enabled_at')->nullable()->after('two_factor_enabled');
            }
        });

        Schema::table('verification_codes', function (Blueprint $table) {
            if (!Schema::hasColumn('verification_codes', 'purpose')) {
                $table->string('purpose', 40)->default('registration')->after('channel');
            }
            if (!Schema::hasColumn('verification_codes', 'challenge_token')) {
                $table->string('challenge_token', 64)->nullable()->after('target');
            }
            $table->index(['user_id', 'channel', 'purpose'], 'verification_codes_user_channel_purpose_idx');
        });

        Schema::table('properties', function (Blueprint $table) {
            if (!Schema::hasColumn('properties', 'is_paused')) {
                $table->boolean('is_paused')->default(false)->after('is_approved');
            }
            if (!Schema::hasColumn('properties', 'paused_at')) {
                $table->timestamp('paused_at')->nullable()->after('is_paused');
            }
            if (!Schema::hasColumn('properties', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        if (!Schema::hasTable('property_requests')) {
            Schema::create('property_requests', function (Blueprint $table) {
                $table->id();
                $table->string('reference', 32)->unique();
                $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
                $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('property_owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('account_officer_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('request_type', 40)->default('inquiry');
                $table->string('full_name', 160);
                $table->string('email', 255);
                $table->string('phone', 40);
                $table->date('preferred_date')->nullable();
                $table->unsignedBigInteger('offer_amount')->nullable();
                $table->text('message');
                $table->string('status', 30)->default('pending');
                $table->text('admin_notes')->nullable();
                $table->timestamps();

                $table->index(['property_id', 'status']);
                $table->index(['account_officer_id', 'status']);
                $table->index(['requester_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('type', 64);
                $table->string('title', 180);
                $table->text('message');
                $table->json('data')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'read_at']);
                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('property_requests');

        Schema::table('properties', function (Blueprint $table) {
            if (Schema::hasColumn('properties', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
            if (Schema::hasColumn('properties', 'paused_at')) {
                $table->dropColumn('paused_at');
            }
            if (Schema::hasColumn('properties', 'is_paused')) {
                $table->dropColumn('is_paused');
            }
        });

        Schema::table('verification_codes', function (Blueprint $table) {
            $table->dropIndex('verification_codes_user_channel_purpose_idx');
            if (Schema::hasColumn('verification_codes', 'challenge_token')) {
                $table->dropColumn('challenge_token');
            }
            if (Schema::hasColumn('verification_codes', 'purpose')) {
                $table->dropColumn('purpose');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'two_factor_enabled_at')) {
                $table->dropColumn('two_factor_enabled_at');
            }
            if (Schema::hasColumn('users', 'two_factor_enabled')) {
                $table->dropColumn('two_factor_enabled');
            }
            if (Schema::hasColumn('users', 'avatar_path')) {
                $table->dropColumn('avatar_path');
            }
        });
    }
};
