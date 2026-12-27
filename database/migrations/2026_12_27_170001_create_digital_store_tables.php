<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_categories')) {
            Schema::create('store_categories', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 120)->unique();
                $table->string('name_ar', 140);
                $table->string('name_en', 140)->nullable();
                $table->string('description_ar', 300)->nullable();
                $table->string('description_en', 300)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            DB::table('store_categories')->insert([
                [
                    'slug' => 'artificial-intelligence',
                    'name_ar' => 'الذكاء الاصطناعي',
                    'name_en' => 'Artificial Intelligence',
                    'description_ar' => 'عروض تقديمية وموارد تعليمية جاهزة لمادة الذكاء الاصطناعي.',
                    'description_en' => 'Ready-to-use presentations and teaching resources for AI.',
                    'sort_order' => 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'slug' => 'cybersecurity',
                    'name_ar' => 'الأمن السيبراني',
                    'name_en' => 'Cybersecurity',
                    'description_ar' => 'عروض تقديمية وملفات تعليمية منظمة لمادة الأمن السيبراني.',
                    'description_en' => 'Structured presentations and files for Cybersecurity.',
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (! Schema::hasTable('store_products')) {
            Schema::create('store_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->nullable()->constrained('store_categories')->nullOnDelete();
                $table->string('slug', 160)->unique();
                $table->string('title_ar', 200);
                $table->string('title_en', 200)->nullable();
                $table->string('summary_ar', 300)->nullable();
                $table->string('summary_en', 300)->nullable();
                $table->text('description_ar')->nullable();
                $table->text('description_en')->nullable();
                $table->decimal('price', 10, 2);
                $table->decimal('compare_at_price', 10, 2)->nullable();
                $table->string('currency', 10)->default('SAR');
                $table->string('cover_image_url', 500)->nullable();
                $table->string('preview_url', 500)->nullable();
                $table->string('file_source', 20)->default('external'); // upload | external
                $table->string('file_disk', 30)->nullable();
                $table->string('file_path', 500)->nullable();
                $table->string('file_name', 255)->nullable();
                $table->string('file_url', 1000)->nullable();
                $table->string('file_format', 40)->nullable(); // PPTX, PDF, ZIP...
                $table->unsignedSmallInteger('max_downloads')->default(5);
                $table->unsignedInteger('sales_count')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_featured')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('store_orders')) {
            Schema::create('store_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_number', 40)->unique();
                $table->foreignId('product_id')->constrained('store_products')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('buyer_name', 120);
                $table->string('buyer_email', 160)->index();
                $table->string('buyer_phone', 40);
                $table->string('coupon_code', 50)->nullable();
                $table->decimal('subtotal', 10, 2);
                $table->decimal('discount_amount', 10, 2)->default(0);
                $table->decimal('total', 10, 2);
                $table->string('currency', 10)->default('SAR');
                $table->string('status', 20)->default('pending')->index(); // pending | paid | failed | refunded
                $table->string('gateway_code', 30)->default('paylink');
                $table->string('gateway_reference', 120)->nullable()->index();
                $table->string('download_token', 80)->unique();
                $table->unsignedSmallInteger('download_count')->default(0);
                $table->unsignedSmallInteger('max_downloads')->default(5);
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('last_downloaded_at')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_orders');
        Schema::dropIfExists('store_products');
        Schema::dropIfExists('store_categories');
    }
};
