<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 64)->index();
            $table->string('key', 120)->unique();
            $table->longText('value')->nullable();
            $table->string('type', 32)->default('text'); // text, textarea, boolean, number, select, image, code
            $table->string('label', 160);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('ad_slots', function (Blueprint $table) {
            $table->id();
            $table->string('slot_key', 80)->unique();
            $table->string('name', 120);
            $table->string('placement_description', 255)->nullable();
            $table->longText('code')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('display_delay_seconds')->default(0);
            $table->string('device_target', 20)->default('all'); // all, desktop, mobile
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('apps', function (Blueprint $table) {
            $table->id();
            $table->string('package_name', 191)->unique();
            $table->string('name', 200);
            $table->string('developer', 160)->nullable();
            $table->string('category', 100)->nullable();
            $table->text('icon_url')->nullable();
            $table->string('version_name', 80)->nullable();
            $table->string('version_code', 60)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('file_size_human', 40)->nullable();
            $table->decimal('rating', 3, 2)->nullable();
            $table->string('downloads_text', 60)->nullable();
            $table->string('updated_date_text', 80)->nullable();
            $table->string('content_rating', 80)->nullable();
            $table->boolean('is_free')->default(true);
            $table->boolean('is_featured')->default(false)->index();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->json('screenshots_json')->nullable();
            $table->text('download_url')->nullable();
            $table->string('download_provider', 60)->nullable();
            $table->string('md5_checksum', 64)->nullable();
            $table->string('sha1_checksum', 64)->nullable();
            $table->string('malware_status', 40)->nullable();
            $table->boolean('has_obb')->default(false);
            $table->text('obb_url')->nullable();
            $table->text('manual_override_url')->nullable();
            $table->unsignedBigInteger('search_count')->default(0);
            $table->unsignedBigInteger('download_count')->default(0);
            $table->timestamp('last_searched_at')->nullable()->index();
            $table->timestamp('last_fetched_at')->nullable();
            $table->boolean('is_hidden')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('download_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 80)->unique();
            $table->foreignId('app_id')->constrained('apps')->cascadeOnDelete();
            $table->text('target_url');
            $table->string('provider_name', 80)->nullable();
            $table->string('device_type', 40)->nullable();
            $table->string('arch', 40)->nullable();
            $table->string('android_version', 40)->nullable();
            $table->string('language', 40)->nullable();
            $table->unsignedInteger('wait_seconds')->default(10);
            $table->timestamp('ready_at');
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('download_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_id')->nullable()->constrained('apps')->nullOnDelete();
            $table->string('package_name', 191)->index();
            $table->string('source_provider', 80)->nullable();
            $table->string('device_type', 40)->nullable();
            $table->string('arch', 40)->nullable();
            $table->string('android_version', 40)->nullable();
            $table->string('language', 40)->nullable();
            $table->string('status', 32)->default('generated'); // generated, downloaded, failed
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 255);
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 160)->unique();
            $table->longText('content');
            $table->string('meta_title', 200)->nullable();
            $table->string('meta_description', 255)->nullable();
            $table->boolean('show_in_footer')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('download_logs');
        Schema::dropIfExists('download_tokens');
        Schema::dropIfExists('apps');
        Schema::dropIfExists('ad_slots');
        Schema::dropIfExists('settings');
    }
};
