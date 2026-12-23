<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hebrew_words', function (Blueprint $table) {
            $table->id();
            $table->string('strong', 10)->unique();
            $table->string('language', 3);
            $table->string('lemma')->collation('he-x-icu');
            $table->string('consonants')->index();
            $table->string('transliteration');
            $table->string('normalized')->index();
            $table->string('part_of_speech', 10)->nullable();
            $table->string('gloss')->nullable();
            $table->unsignedInteger('verse_count')->default(0);
            $table->string('paradigm')->nullable();
            $table->text('etymology')->nullable();
            $table->text('notes')->nullable();
            $table->string('source')->nullable();
            $table->timestamps();
        });

        Schema::create('hebrew_meanings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hebrew_word_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('order');
            $table->text('meaning');
            $table->text('explanation');
            $table->timestamps();
        });

        Schema::create('hebrew_verses', function (Blueprint $table) {
            $table->id();
            $table->string('usx_code', 3);
            $table->unsignedInteger('chapter');
            $table->unsignedInteger('verse');
            $table->string('gepi', 20)->unique();
            $table->jsonb('words');
            $table->timestamps();
            $table->unique(['usx_code', 'chapter', 'verse']);
        });

        Schema::create('hebrew_verse_hebrew_word', function (Blueprint $table) {
            $table->foreignId('hebrew_verse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hebrew_word_id')->constrained()->cascadeOnDelete();
            $table->primary(['hebrew_word_id', 'hebrew_verse_id']);
            $table->index('hebrew_verse_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hebrew_verse_hebrew_word');
        Schema::dropIfExists('hebrew_verses');
        Schema::dropIfExists('hebrew_meanings');
        Schema::dropIfExists('hebrew_words');
    }
};
