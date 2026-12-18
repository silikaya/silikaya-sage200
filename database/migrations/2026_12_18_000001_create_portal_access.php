<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_rights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('company');
            $table->string('module', 50);
            foreach (['retrieve', 'add', 'edit', 'delete'] as $action) {
                $table->boolean('can_'.$action)->default(false);
            }
            $table->timestamps();
            $table->unique(['user_id', 'company', 'module']);
        });

        Schema::create('customer_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('company');
            $table->char('code_hash', 64);
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->unique(['company', 'code_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_submissions');
        Schema::dropIfExists('access_rights');
    }
};
