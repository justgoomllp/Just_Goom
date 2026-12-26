<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * New accounts start with no status (NULL = "None") and become Active when the
 * email is verified (see User::booted). Existing accounts keep their status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('status')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->whereNull('status')->update(['status' => 1]);

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('status')->default(1)->change();
        });
    }
};
