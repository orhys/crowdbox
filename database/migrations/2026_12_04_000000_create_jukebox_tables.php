<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The host's Spotify account is the playback device in phase 1.
        Schema::table('users', function (Blueprint $table) {
            $table->string('spotify_id')->nullable();
            $table->string('spotify_name')->nullable();
            $table->text('spotify_access_token')->nullable();
            $table->text('spotify_refresh_token')->nullable();
            $table->timestamp('spotify_token_expires_at')->nullable();
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedTinyInteger('max_active_requests');
            $table->unsignedSmallInteger('cooldown_minutes');
            $table->unsignedSmallInteger('repeat_window_minutes');
            $table->unsignedTinyInteger('downvote_threshold');
            $table->boolean('allow_explicit');
            $table->timestamps();
        });

        Schema::create('jukebox_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->boolean('requests_paused')->default(false);
            $table->json('player')->nullable(); // last seen Spotify player state
            $table->string('player_error')->nullable();
            $table->timestamps();
        });

        Schema::create('patrons', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique(); // stored in the patron's cookie
            $table->string('display_name', 40);
            $table->string('spotify_id')->nullable();
            $table->timestamps();
        });

        Schema::create('taste_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patron_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('top_artists'); // [{id, name}]
            $table->json('top_tracks');  // Spotify track payloads, trimmed
            $table->timestamp('refreshed_at');
            $table->timestamps();
        });

        Schema::create('check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jukebox_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patron_id')->constrained()->cascadeOnDelete();
            $table->timestamp('joined_at');
            $table->timestamp('last_seen_at');
            $table->timestamp('left_at')->nullable();
            $table->unique(['jukebox_session_id', 'patron_id']);
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('spotify_id')->unique();
            $table->string('uri');
            $table->string('name');
            $table->string('artist_names');
            $table->json('artist_ids');
            $table->string('album')->nullable();
            $table->string('image_url')->nullable();
            $table->unsignedInteger('duration_ms');
            $table->boolean('explicit')->default(false);
            $table->timestamps();
        });

        Schema::create('queue_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jukebox_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->constrained();
            $table->foreignId('patron_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source'); // request | engine
            $table->string('status'); // queued | sent | playing | played | removed
            $table->integer('score')->default(0);
            $table->string('removed_reason')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['jukebox_session_id', 'status']);
        });

        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patron_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('value'); // +1 or -1
            $table->timestamps();
            $table->unique(['queue_item_id', 'patron_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
        Schema::dropIfExists('queue_items');
        Schema::dropIfExists('tracks');
        Schema::dropIfExists('check_ins');
        Schema::dropIfExists('taste_profiles');
        Schema::dropIfExists('patrons');
        Schema::dropIfExists('jukebox_sessions');
        Schema::dropIfExists('venues');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'spotify_id', 'spotify_name', 'spotify_access_token',
                'spotify_refresh_token', 'spotify_token_expires_at',
            ]);
        });
    }
};
