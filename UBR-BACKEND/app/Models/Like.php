<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Like extends Model
{
    use HasFactory;
    public function up()
{
    Schema::create('likes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('liker_id')->constrained('users')->onDelete('cascade');
        $table->foreignId('liked_id')->constrained('users')->onDelete('cascade');
        $table->timestamps();
    });
}
}
