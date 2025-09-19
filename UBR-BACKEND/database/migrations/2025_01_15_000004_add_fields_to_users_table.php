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
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('birthday')->nullable();
            $table->string('gender')->nullable();
            $table->string('city')->nullable();
            $table->string('profession')->nullable();
            $table->string('education_level')->nullable();
            $table->string('denomination')->nullable();
            $table->string('church_engagement')->nullable();
            $table->integer('conversion_years')->nullable();
            $table->boolean('profile_verified')->default(false);
            $table->string('subscription_status')->default('free');
            $table->timestamp('last_active_at')->nullable();
            $table->string('fcm_token')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'last_name',
                'birthday',
                'gender',
                'city',
                'profession',
                'education_level',
                'denomination',
                'church_engagement',
                'conversion_years',
                'profile_verified',
                'subscription_status',
                'last_active_at',
                'fcm_token'
            ]);
        });
    }
};
