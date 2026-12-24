<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// หนัง (มาจากสินค้า: img / tbl_product / tbl_product ของ Laravel)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movies', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('original_title')->nullable();
            $table->string('slug')->unique();
            $table->text('synopsis')->nullable();
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->unsignedSmallInteger('duration_min')->nullable();
            $table->string('age_rating', 10)->nullable();          // G, PG, 13+, 15+, 18+
            $table->decimal('imdb_score', 3, 1)->nullable();
            $table->string('director')->nullable();
            $table->text('cast')->nullable();
            $table->string('country', 80)->nullable();
            $table->string('language', 60)->nullable();
            $table->string('poster')->nullable();
            $table->string('backdrop')->nullable();
            $table->string('trailer_url')->nullable();
            $table->string('video_url')->nullable();
            $table->boolean('is_premium')->default(false);
            $table->decimal('price', 10, 2)->default(0);           // ราคาเช่า/ซื้อ (0 = ดูฟรี)
            $table->string('status', 20)->default('draft');        // draft | published | archived
            $table->boolean('is_featured')->default(false);
            $table->unsignedBigInteger('views')->default(0);       // เหมือน p_view ของ myshop
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index('views');
        });

        Schema::create('genre_movie', function (Blueprint $table) {
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->primary(['genre_id', 'movie_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('genre_movie');
        Schema::dropIfExists('movies');
    }
};
