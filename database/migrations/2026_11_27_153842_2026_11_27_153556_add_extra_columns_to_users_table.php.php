<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'locale')) {
                $table->string('locale', 10)->nullable();
            }

            if (! Schema::hasColumn('users', 'theme')) {
                $table->string('theme', 30)->nullable();
            }

            if (! Schema::hasColumn('users', 'text_size')) {
                $table->string('text_size', 30)->nullable();
            }

            if (! Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path')->nullable();
            }

            if (! Schema::hasColumn('users', 'avatar_preset')) {
                $table->string('avatar_preset', 50)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['avatar_preset', 'avatar_path', 'text_size', 'theme', 'locale', 'last_login_at'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};