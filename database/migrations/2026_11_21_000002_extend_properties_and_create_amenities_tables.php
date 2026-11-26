<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->string('value', 255);
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('property_amenities')) {
            Schema::create('property_amenities', function (Blueprint $table) {
                $table->id();
                $table->string('group', 40); // feature, interior, power_water, security, outdoor
                $table->string('slug', 120)->unique();
                $table->string('name', 140);
                $table->string('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['group', 'is_active']);
            });
        }

        Schema::table('properties', function (Blueprint $table) {
            // Allow storing a JSON-encoded array of multiple photo paths inside image_path
            $table->text('image_path')->change();

            if (!Schema::hasColumn('properties', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('properties', 'account_officer_id')) {
                $table->foreignId('account_officer_id')->nullable()->after('company_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('properties', 'house_type')) {
                $table->string('house_type', 80)->nullable()->after('purpose');
            }
            if (!Schema::hasColumn('properties', 'country')) {
                $table->string('country', 100)->default('Nigeria')->after('address_area');
            }
            if (!Schema::hasColumn('properties', 'street_address')) {
                $table->string('street_address', 255)->nullable()->after('state');
            }
            if (!Schema::hasColumn('properties', 'estate_name')) {
                $table->string('estate_name', 160)->nullable()->after('street_address');
            }
            if (!Schema::hasColumn('properties', 'toilets')) {
                $table->unsignedTinyInteger('toilets')->default(0)->after('bathrooms');
            }
            if (!Schema::hasColumn('properties', 'land_area_sqm')) {
                $table->unsignedInteger('land_area_sqm')->default(0)->after('size_sqm');
            }
            if (!Schema::hasColumn('properties', 'building_area_sqm')) {
                $table->unsignedInteger('building_area_sqm')->default(0)->after('land_area_sqm');
            }
            if (!Schema::hasColumn('properties', 'condition')) {
                $table->string('condition', 80)->nullable()->after('building_area_sqm');
            }
            if (!Schema::hasColumn('properties', 'year_built')) {
                $table->unsignedSmallInteger('year_built')->nullable()->after('furnishing');
            }
            if (!Schema::hasColumn('properties', 'asking_price')) {
                $table->unsignedBigInteger('asking_price')->default(0)->after('price');
            }
            if (!Schema::hasColumn('properties', 'platform_fee_percentage')) {
                $table->decimal('platform_fee_percentage', 5, 2)->default(5.00)->after('asking_price');
            }
            if (!Schema::hasColumn('properties', 'platform_fee_amount')) {
                $table->unsignedBigInteger('platform_fee_amount')->default(0)->after('platform_fee_percentage');
            }
            if (!Schema::hasColumn('properties', 'total_price')) {
                $table->unsignedBigInteger('total_price')->default(0)->after('platform_fee_amount');
            }
            if (!Schema::hasColumn('properties', 'is_negotiable')) {
                $table->boolean('is_negotiable')->default(false)->after('total_price');
            }
            if (!Schema::hasColumn('properties', 'interior_features')) {
                $table->json('interior_features')->nullable()->after('features');
            }
            if (!Schema::hasColumn('properties', 'power_water_features')) {
                $table->json('power_water_features')->nullable()->after('interior_features');
            }
            if (!Schema::hasColumn('properties', 'security_features')) {
                $table->json('security_features')->nullable()->after('power_water_features');
            }
            if (!Schema::hasColumn('properties', 'outdoor_features')) {
                $table->json('outdoor_features')->nullable()->after('security_features');
            }
            if (!Schema::hasColumn('properties', 'video_link')) {
                $table->string('video_link', 500)->nullable()->after('image_path');
            }
            if (!Schema::hasColumn('properties', 'listed_by_role')) {
                $table->string('listed_by_role', 40)->default('owner')->after('video_link');
            }
            if (!Schema::hasColumn('properties', 'approval_status')) {
                $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('approved')->after('verification_status');
            }
            if (!Schema::hasColumn('properties', 'is_approved')) {
                $table->boolean('is_approved')->default(true)->after('approval_status');
            }
            if (!Schema::hasColumn('properties', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('is_approved')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('properties', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('properties', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('approved_at');
            }
        });

        if (!Schema::hasTable('property_amenity_property')) {
            Schema::create('property_amenity_property', function (Blueprint $table) {
                $table->id();
                $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
                $table->foreignId('property_amenity_id')->constrained('property_amenities')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['property_id', 'property_amenity_id'], 'prop_amenity_unique');
            });
        }

        if (!Schema::hasTable('property_documents')) {
            Schema::create('property_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('document_type', 60); // title_document, registered_survey_plan, approved_building_plan, letter_of_authority, other_document
                $table->string('document_label', 160);
                $table->string('title_subtype', 120)->nullable();
                $table->string('file_path');
                $table->string('original_filename')->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->enum('verification_status', ['pending', 'verified', 'rejected'])->default('pending');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('property_documents');
        Schema::dropIfExists('property_amenity_property');
        Schema::dropIfExists('property_amenities');
        Schema::dropIfExists('platform_settings');

        Schema::table('properties', function (Blueprint $table) {
            foreach (['approved_by', 'account_officer_id', 'user_id'] as $fkCol) {
                if (Schema::hasColumn('properties', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }

            $cols = array_filter([
                'house_type', 'country', 'street_address', 'estate_name', 'toilets',
                'land_area_sqm', 'building_area_sqm', 'condition', 'year_built',
                'asking_price', 'platform_fee_percentage', 'platform_fee_amount',
                'total_price', 'is_negotiable', 'interior_features', 'power_water_features',
                'security_features', 'outdoor_features', 'video_link', 'listed_by_role',
                'approval_status', 'is_approved', 'approved_at', 'rejection_reason',
            ], fn (string $c) => Schema::hasColumn('properties', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
