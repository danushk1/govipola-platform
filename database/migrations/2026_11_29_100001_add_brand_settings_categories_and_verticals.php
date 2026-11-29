<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('brand_settings')) {
            Schema::create('brand_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 80);
                $table->string('locale', 8)->default('all'); // en, si, ta, all
                $table->text('value')->nullable();
                $table->string('updated_by', 36)->nullable();
                $table->timestamps();

                $table->unique(['key', 'locale'], 'brand_settings_key_locale_unique');
                $table->index('key');
            });
        }

        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 80)->unique();
                $table->string('parent_slug', 80)->nullable()->index();
                $table->string('vertical', 32)->default('produce')->index(); // produce, vehicles
                $table->string('name_en', 120);
                $table->string('name_si', 120);
                $table->string('name_ta', 120);
                $table->string('icon_name', 60)->default('sparkles');
                $table->string('image_path', 255)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        Schema::table('listings', function (Blueprint $table) {
            if (! Schema::hasColumn('listings', 'vertical')) {
                $table->string('vertical', 24)->default('produce')->after('farmer_id')->index();
            }
            if (! Schema::hasColumn('listings', 'category_slug')) {
                $table->string('category_slug', 80)->nullable()->after('vertical')->index();
            }
            if (! Schema::hasColumn('listings', 'title')) {
                $table->string('title', 160)->nullable()->after('crop_name');
            }
            if (! Schema::hasColumn('listings', 'asking_price_rs')) {
                $table->decimal('asking_price_rs', 12, 2)->nullable()->after('base_price_per_kg');
            }
            if (! Schema::hasColumn('listings', 'is_negotiable')) {
                $table->boolean('is_negotiable')->default(false)->after('asking_price_rs');
            }
            if (! Schema::hasColumn('listings', 'vehicle_specs')) {
                $table->json('vehicle_specs')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                Schema::hasColumn('listings', 'vertical') ? 'vertical' : null,
                Schema::hasColumn('listings', 'category_slug') ? 'category_slug' : null,
                Schema::hasColumn('listings', 'title') ? 'title' : null,
                Schema::hasColumn('listings', 'asking_price_rs') ? 'asking_price_rs' : null,
                Schema::hasColumn('listings', 'is_negotiable') ? 'is_negotiable' : null,
                Schema::hasColumn('listings', 'vehicle_specs') ? 'vehicle_specs' : null,
            ]));

            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::dropIfExists('categories');
        Schema::dropIfExists('brand_settings');
    }
};
