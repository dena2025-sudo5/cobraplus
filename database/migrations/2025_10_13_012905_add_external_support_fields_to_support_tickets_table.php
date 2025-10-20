<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->enum('channel_type', ['internal', 'external'])->default('internal')->after('team_id');
            $table->unsignedBigInteger('requester_team_id')->nullable()->after('channel_type');
            $table->boolean('is_external_support')->default(false)->after('requester_team_id');
            
            $table->foreign('requester_team_id')->references('id')->on('teams')->onDelete('cascade');
        });

        DB::statement("UPDATE support_tickets SET requester_team_id = team_id WHERE requester_team_id IS NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropForeign(['requester_team_id']);
            $table->dropColumn(['channel_type', 'requester_team_id', 'is_external_support']);
        });
    }
};
