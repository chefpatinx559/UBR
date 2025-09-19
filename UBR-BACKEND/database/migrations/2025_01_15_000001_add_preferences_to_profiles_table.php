<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            // Préférences de recherche
            $table->integer('preferred_min_age')->nullable();
            $table->integer('preferred_max_age')->nullable();
            $table->string('preferred_denomination')->nullable();
            $table->integer('max_distance')->nullable(); // en km
            
            // Préférences de notification
            $table->boolean('match_notifications')->default(true);
            $table->boolean('message_notifications')->default(true);
            $table->boolean('system_notifications')->default(true);
            $table->boolean('spiritual_notifications')->default(true);
            $table->boolean('email_notifications')->default(false);
            $table->boolean('push_notifications')->default(true);
            
            // Heures silencieuses
            $table->boolean('quiet_hours_enabled')->default(false);
            $table->time('quiet_hours_start')->nullable();
            $table->time('quiet_hours_end')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn([
                'preferred_min_age',
                'preferred_max_age',
                'preferred_denomination',
                'max_distance',
                'match_notifications',
                'message_notifications',
                'system_notifications',
                'spiritual_notifications',
                'email_notifications',
                'push_notifications',
                'quiet_hours_enabled',
                'quiet_hours_start',
                'quiet_hours_end'
            ]);
        });
    }
};
