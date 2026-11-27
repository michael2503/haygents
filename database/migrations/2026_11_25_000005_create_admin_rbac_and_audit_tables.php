<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('admin_roles')) {
            Schema::create('admin_roles', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 80)->unique();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->boolean('is_system')->default(false);
                $table->json('permissions');
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'admin_role_id')) {
                $table->foreignId('admin_role_id')->nullable()->after('staff_role')->constrained('admin_roles')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'team_area')) {
                $table->string('team_area', 120)->nullable()->after('admin_role_id');
            }
            if (!Schema::hasColumn('users', 'staff_status')) {
                $table->string('staff_status', 30)->default('active')->after('team_area');
            }
            if (!Schema::hasColumn('users', 'last_active_at')) {
                $table->timestamp('last_active_at')->nullable()->after('staff_status');
            }
            if (!Schema::hasColumn('users', 'custom_permissions')) {
                $table->json('custom_permissions')->nullable()->after('last_active_at');
            }
        });

        Schema::table('user_kyc_verifications', function (Blueprint $table) {
            if (!Schema::hasColumn('user_kyc_verifications', 'reviewer_id')) {
                $table->foreignId('reviewer_id')->nullable()->after('identity_status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('user_kyc_verifications', 'reviewer_notes')) {
                $table->text('reviewer_notes')->nullable()->after('reviewer_id');
            }
            if (!Schema::hasColumn('user_kyc_verifications', 'resubmission_reason')) {
                $table->text('resubmission_reason')->nullable()->after('reviewer_notes');
            }
            if (!Schema::hasColumn('user_kyc_verifications', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('resubmission_reason');
            }
        });

        if (!Schema::hasTable('admin_audit_logs')) {
            Schema::create('admin_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('area', 60)->default('overview');
                $table->string('action', 80);
                $table->string('subject_type', 80)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->text('description');
                $table->json('metadata')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['area', 'created_at']);
                $table->index(['actor_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('user_internal_notes')) {
            Schema::create('user_internal_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('note');
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_internal_notes');
        Schema::dropIfExists('admin_audit_logs');

        Schema::table('user_kyc_verifications', function (Blueprint $table) {
            foreach (['reviewed_at', 'resubmission_reason', 'reviewer_notes'] as $col) {
                if (Schema::hasColumn('user_kyc_verifications', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (Schema::hasColumn('user_kyc_verifications', 'reviewer_id')) {
                $table->dropConstrainedForeignId('reviewer_id');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            foreach (['custom_permissions', 'last_active_at', 'staff_status', 'team_area'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (Schema::hasColumn('users', 'admin_role_id')) {
                $table->dropConstrainedForeignId('admin_role_id');
            }
        });

        Schema::dropIfExists('admin_roles');
    }
};
