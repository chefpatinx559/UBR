<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRejectedProfilesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
public function up()
{
    Schema::create('rejected_profiles', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->foreignId('rejected_user_id')->constrained('users')->onDelete('cascade');
        $table->unique(['user_id', 'rejected_user_id']);
        $table->timestamps();
    });
}

public function down()
{
    Schema::dropIfExists('rejected_profiles');
}
}
