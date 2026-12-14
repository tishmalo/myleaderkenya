<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A video library: admins add uploaded files or links (YouTube, Vimeo,
 * Facebook, TikTok, direct files) and tag the aspirants and parties in them.
 * The public site lists them as a timeline by the date each video is from.
 */
return new class extends Migration
{
    /**
     * @var list<array{0: string, 1: string}>
     */
    private const PERMISSIONS = [
        ['videos.view', 'View Videos'],
        ['videos.create', 'Add Videos'],
        ['videos.update', 'Edit Videos'],
        ['videos.delete', 'Delete Videos'],
    ];

    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            // upload: a file kept on the public disk; link: an external URL.
            $table->string('source_type', 10);
            $table->string('file_path')->nullable();
            $table->string('file_mime', 60)->nullable();
            $table->string('url', 500)->nullable();
            // youtube, vimeo, facebook, tiktok, file or other, read from the URL.
            $table->string('provider', 20)->nullable();
            $table->string('embed_id', 120)->nullable();
            $table->string('thumbnail_path')->nullable();
            // The day the video is from, which places it on the timeline.
            $table->date('recorded_on');
            $table->string('status', 12)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('views')->default(0)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'recorded_on']);
        });

        Schema::create('candidate_video', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['video_id', 'candidate_id']);
        });

        Schema::create('political_party_video', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('political_party_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['video_id', 'political_party_id']);
        });

        $this->addPermissions();
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', array_column(self::PERMISSIONS, 0))->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();

        Schema::dropIfExists('political_party_video');
        Schema::dropIfExists('candidate_video');
        Schema::dropIfExists('videos');
    }

    /**
     * Video permissions get their own group on the roles screen, and the
     * admin roles get them as they did for news.
     */
    private function addPermissions(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();
        $sortOrder = (int) DB::table('permissions')->max('sort_order');

        foreach (self::PERMISSIONS as $index => [$name, $label]) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $name],
                ['label' => $label, 'group' => 'Videos', 'sort_order' => $sortOrder + $index + 1, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $roleIds = DB::table('roles')->whereIn('name', [Role::SUPERADMIN, Role::ADMIN])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('name', array_column(self::PERMISSIONS, 0))->pluck('id');

        foreach ($roleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('permission_role')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionId],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }
    }
};
