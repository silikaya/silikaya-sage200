<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_submissions', function (Blueprint $table) {
            $table->text('portal_details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customer_submissions', fn (Blueprint $table) => $table->dropColumn('portal_details'));
    }
};
