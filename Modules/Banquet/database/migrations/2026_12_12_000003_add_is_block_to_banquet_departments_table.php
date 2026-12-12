<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banquet_departments', function (Blueprint $table) {
            if (! Schema::hasColumn('banquet_departments', 'is_block')) {
                $table->boolean('is_block')->default(false)->after('email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('banquet_departments', function (Blueprint $table) {
            if (Schema::hasColumn('banquet_departments', 'is_block')) {
                $table->dropColumn('is_block');
            }
        });
    }
};
