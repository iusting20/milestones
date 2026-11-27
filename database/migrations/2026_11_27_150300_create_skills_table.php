<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_key');
            $table->string('section');
            $table->string('category');
            $table->unsignedInteger('mentions')->default(0);
            $table->date('last_seen')->nullable();
            $table->json('examples')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique('name_key');
            $table->index(['section', 'mentions']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skills');
    }
};
