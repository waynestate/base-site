<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('content_pages', function (Blueprint $table) {
            $table->unsignedBigInteger('page_id')->primary();
            $table->unsignedBigInteger('site_id')->index();
            $table->string('path', 255)->unique();
            $table->string('controller', 128)->default('ChildpageController');
            $table->string('title', 255)->default('');
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('include_in_sitemap')->default(true);
            $table->longText('payload');
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamp('synced_at');
        });

        Schema::create('content_menus', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->primary();
            $table->longText('payload');
            $table->timestamp('synced_at');
        });

        Schema::create('content_promotions', function (Blueprint $table) {
            $table->unsignedBigInteger('promo_item_id')->primary();
            $table->unsignedBigInteger('promo_group_id')->index();
            $table->unsignedBigInteger('site_id')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable()->index();
            $table->timestamp('display_end_at')->nullable()->index();
            $table->integer('display_order')->default(0);
            $table->longText('payload');
            $table->timestamp('synced_at');
        });

        Schema::create('content_profile_groups', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->primary();
            $table->longText('payload');
            $table->timestamp('synced_at');
        });

        Schema::create('content_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id')->index();
            $table->string('accessid', 32);
            $table->string('last_name', 128)->default('')->index();
            $table->longText('groups');
            $table->longText('payload');
            $table->timestamp('synced_at');

            $table->unique(['site_id', 'accessid']);
        });

        Schema::create('content_articles', function (Blueprint $table) {
            $table->unsignedBigInteger('article_id')->primary();
            $table->unsignedBigInteger('application_id')->index();
            $table->string('permalink', 255)->default('');
            $table->timestamp('article_date')->nullable()->index();
            $table->timestamp('expired_at')->nullable()->index();
            $table->longText('topics');
            $table->longText('faculty_accessids');
            $table->longText('payload');
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamp('synced_at');
        });

        Schema::create('content_topics', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id')->index();
            $table->unsignedBigInteger('topic_id');
            $table->string('slug', 191)->index();
            $table->string('name', 255);
            $table->longText('payload');
            $table->timestamp('synced_at');

            $table->unique(['application_id', 'slug']);
        });

        Schema::create('content_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->string('listing_type', 32);
            $table->longText('payload');
            $table->timestamp('synced_at');

            $table->unique(['site_id', 'listing_type']);
        });

        Schema::create('content_sync_state', function (Blueprint $table) {
            $table->string('area', 64)->primary();
            $table->timestamp('last_synced_at');
            $table->longText('stats')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_sync_state');
        Schema::dropIfExists('content_events');
        Schema::dropIfExists('content_topics');
        Schema::dropIfExists('content_articles');
        Schema::dropIfExists('content_profiles');
        Schema::dropIfExists('content_profile_groups');
        Schema::dropIfExists('content_promotions');
        Schema::dropIfExists('content_menus');
        Schema::dropIfExists('content_pages');
    }
};
