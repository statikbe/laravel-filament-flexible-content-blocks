<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();

            $table->string('title');

            // Intro:
            $table->text('intro')->nullable();

            // Hero image:
            $table->string('hero_image_copyright')->nullable();
            $table->string('hero_image_title')->nullable();

            // Publishing:
            $table->timestamp('publishing_begins_at')->nullable();
            $table->timestamp('publishing_ends_at')->nullable();
            $table->index('publishing_begins_at');
            $table->index('publishing_ends_at');

            // SEO:
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->json('seo_keywords')->nullable();
            $table->boolean('seo_noindex')->default(false);
            $table->boolean('seo_nofollow')->default(false);

            // Overview:
            $table->string('overview_title')->nullable();
            $table->text('overview_description')->nullable();

            // Content blocks:
            $table->json('content_blocks')->nullable();

            // Slug:
            $table->string('slug');

            // Author:
            $table->unsignedBigInteger('author_id')->nullable();

            // Parent-child:
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->foreign('parent_id')->references('id')->on('pages');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('pages');
    }
};
