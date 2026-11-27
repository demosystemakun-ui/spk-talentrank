<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('criteria_weights')) {
            Schema::table('criteria_weights', function (Blueprint $table) {
                if (! Schema::hasColumn('criteria_weights', 'attribute_type')) {
                    $table->string('attribute_type', 20)->default('benefit')->after('weight_value');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('criteria_weights')) {
            Schema::table('criteria_weights', function (Blueprint $table) {
                if (Schema::hasColumn('criteria_weights', 'attribute_type')) {
                    $table->dropColumn('attribute_type');
                }
            });
        }
    }
};