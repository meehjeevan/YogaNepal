<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const IMPORT_TABLES = [
        'pages', 'programs', 'retreats', 'training_programs', 'teachers',
        'destinations', 'gallery_items', 'posts', 'testimonials', 'faqs',
        'navigation_items', 'hero_slides',
    ];

    public function up(): void
    {
        foreach (self::IMPORT_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('import_key', 100)->nullable()->unique();
            });
        }

        foreach (['programs', 'retreats', 'training_programs', 'posts'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->string('seo_title')->nullable();
                $table->text('seo_description')->nullable();
                $table->string('image_alt')->nullable();
                if ($name !== 'posts') {
                    $table->longText('body')->nullable();
                }
            });
        }

        Schema::table('programs', function (Blueprint $table) {
            $table->text('summary')->nullable();
            $table->string('card_image')->nullable();
        });

        Schema::table('training_programs', function (Blueprint $table) {
            $table->string('image')->nullable();
        });

        Schema::table('navigation_items', function (Blueprint $table) {
            $table->string('home_target')->nullable();
            $table->string('footer_group')->nullable();
        });

        Schema::table('hero_slides', function (Blueprint $table) {
            foreach (['image_alt', 'eyebrow', 'secondary_text', 'secondary_url'] as $field) {
                $table->string($field)->nullable();
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
        Schema::table('hero_slides', fn (Blueprint $table) => $table->dropColumn(['image_alt', 'eyebrow', 'secondary_text', 'secondary_url']));
        Schema::table('navigation_items', fn (Blueprint $table) => $table->dropColumn(['home_target', 'footer_group']));
        Schema::table('training_programs', fn (Blueprint $table) => $table->dropColumn('image'));
        Schema::table('programs', fn (Blueprint $table) => $table->dropColumn(['summary', 'card_image']));

        foreach (['programs', 'retreats', 'training_programs', 'posts'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $columns = ['seo_title', 'seo_description', 'image_alt'];
                if ($name !== 'posts') {
                    $columns[] = 'body';
                }
                $table->dropColumn($columns);
            });
        }

        foreach (self::IMPORT_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropUnique(['import_key']);
                $table->dropColumn('import_key');
            });
        }
    }
};
