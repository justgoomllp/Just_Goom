<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_assignment_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->unsignedBigInteger('agent_id')->index();
            $table->unsignedBigInteger('assigned_by')->nullable()->index();
            $table->unsignedTinyInteger('profile_percent')->default(0);
            $table->string('action', 32)->default('assign'); // assign | reassign
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'agent_assigned_at')) {
                $table->timestamp('agent_assigned_at')->nullable()->after('referred_by_id');
            }
            if (! Schema::hasColumn('users', 'profile_last_filled_at')) {
                $table->timestamp('profile_last_filled_at')->nullable()->after('agent_assigned_at');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_assignment_logs');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'profile_last_filled_at')) {
                $table->dropColumn('profile_last_filled_at');
            }
            if (Schema::hasColumn('users', 'agent_assigned_at')) {
                $table->dropColumn('agent_assigned_at');
            }
        });
    }
};
