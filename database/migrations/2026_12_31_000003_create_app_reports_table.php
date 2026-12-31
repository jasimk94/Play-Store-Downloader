<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_id')->nullable()->constrained('apps')->nullOnDelete();
            $table->string('package_name', 191)->index();
            $table->string('reason', 60); // broken_link, outdated, wrong_app, dmca, other
            $table->text('message')->nullable();
            $table->string('status', 24)->default('open')->index(); // open, resolved, dismissed
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_reports');
    }
};
