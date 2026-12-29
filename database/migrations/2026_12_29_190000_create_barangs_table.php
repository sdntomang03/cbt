<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barangs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('arkas_id');
            $table->string('name');
            $table->timestamps();

            $table->unique(['year', 'arkas_id']);
            $table->index(['year', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangs');
    }
};
