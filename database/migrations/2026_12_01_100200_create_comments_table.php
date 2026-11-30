<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Reply ka parent comment. NULL = top-level comment. Unlimited nesting (Reddit jaisa).
            // FK constraint nahi lagaya: MySQL self-referencing cascade sirf 15 levels tak jata hai.
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->unsignedInteger('depth')->default(0);
            $table->text('body');
            $table->integer('score')->default(0);
            $table->unsignedInteger('upvotes')->default(0);
            $table->unsignedInteger('downvotes')->default(0);
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['post_id', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
