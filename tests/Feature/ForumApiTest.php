<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Community;
use App\Models\User;
use App\Notifications\ForumReplyNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Chalane ka tareeqa (sirf SQLite in-memory par, real DB par nahi):
 *   DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite artisan test --filter=ForumApiTest
 */
class ForumApiTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as baseRefreshDatabase;
    }

    /** Safety: galti se staging/live DB wipe na ho. */
    public function refreshDatabase()
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('ForumApiTest sirf SQLite (in-memory) par chalta hai.');
        }

        $this->baseRefreshDatabase();
    }

    private function makeCommunity(User $owner, string $name = 'Bitcoin Traders'): array
    {
        Sanctum::actingAs($owner);

        return $this->postJson('/api/forum/communities', ['name' => $name, 'description' => 'BTC talk'])
            ->assertCreated()
            ->json('data');
    }

    public function test_community_create_join_leave(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $community = $this->makeCommunity($owner);
        $this->assertSame('bitcoin-traders', $community['slug']);
        $this->assertSame('owner', $community['my_role']);
        $this->assertSame(1, $community['members_count']);

        // Duplicate name
        $this->postJson('/api/forum/communities', ['name' => 'Bitcoin Traders'])->assertStatus(422);

        Sanctum::actingAs($member);
        $this->postJson("/api/forum/communities/{$community['id']}/join")->assertOk()->assertJson(['members_count' => 2]);
        $this->postJson("/api/forum/communities/{$community['id']}/join")->assertOk()->assertJson(['members_count' => 2]);

        // slug se bhi khulti hai
        $this->getJson('/api/forum/communities/bitcoin-traders')->assertOk()
            ->assertJsonPath('data.is_member', true)
            ->assertJsonPath('data.my_role', 'member')
            ->assertJsonCount(1, 'data.moderators');

        $this->getJson('/api/forum/communities?filter=joined')->assertOk()->assertJsonCount(1, 'data');

        // Members list + "Moderators" filter (pehle 500: Unknown column 'pivot_in')
        $this->getJson("/api/forum/communities/{$community['id']}/members")->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.role', 'owner')
            ->assertJsonPath('data.1.role', 'member');
        $this->getJson("/api/forum/communities/{$community['id']}/members?role=moderator")->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $owner->id)
            ->assertJsonPath('pagination.total', 1);

        Sanctum::actingAs($owner);
        $this->postJson("/api/forum/communities/{$community['id']}/moderators", ['user_id' => $member->id])->assertOk();
        $mods = $this->getJson("/api/forum/communities/{$community['id']}/members?role=moderator")->assertOk()->json('data');
        $this->assertSame(['owner', 'moderator'], array_column($mods, 'role'));
        $this->deleteJson("/api/forum/communities/{$community['id']}/moderators/{$member->id}")->assertOk();
        $this->getJson("/api/forum/communities/{$community['id']}/members?role=moderator")->assertJsonCount(1, 'data');
        Sanctum::actingAs($member);

        $this->postJson("/api/forum/communities/{$community['id']}/leave")->assertOk()->assertJson(['members_count' => 1]);
        $this->postJson("/api/forum/communities/{$community['id']}/leave")->assertOk()->assertJson(['members_count' => 1]);

        // Member edit/delete nahi kar sakta, owner leave nahi kar sakta
        $this->postJson("/api/forum/communities/{$community['id']}/update", ['description' => 'x'])->assertForbidden();
        $this->deleteJson("/api/forum/communities/{$community['id']}")->assertForbidden();
        Sanctum::actingAs($owner);
        $this->postJson("/api/forum/communities/{$community['id']}/leave")->assertStatus(422);
    }

    public function test_posts_feed_votes_and_save(): void
    {
        $owner = User::factory()->create();
        $voter = User::factory()->create();
        $community = $this->makeCommunity($owner);

        $post = $this->postJson('/api/forum/posts', [
            'community_id' => $community['id'],
            'type'         => 'text',
            'title'        => 'BTC 100k?',
            'body'         => 'Your thoughts',
        ])->assertCreated()->json('data');

        // Auto upvote by author
        $this->assertSame(1, $post['score']);
        $this->assertSame(1, $post['user_vote']);
        $this->assertTrue($post['is_owner']);

        // Link post validation
        $this->postJson('/api/forum/posts', [
            'community_id' => $community['id'], 'type' => 'link', 'title' => 'News',
        ])->assertStatus(422)->assertJsonValidationErrors('link_url');

        // Image post
        $img = $this->postJson('/api/forum/posts', [
            'community_id' => $community['id'], 'type' => 'image', 'title' => 'Chart',
            'image' => UploadedFile::fake()->image('chart.png'),
        ])->assertCreated()->json('data');
        $this->assertStringContainsString('uploads/forum/posts/', $img['image']);
        File::delete(public_path(parse_url($img['image'], PHP_URL_PATH)));

        Sanctum::actingAs($voter);
        $this->postJson("/api/forum/posts/{$post['id']}/vote", ['value' => 1])->assertOk()->assertJson(['score' => 2]);
        $this->postJson("/api/forum/posts/{$post['id']}/vote", ['value' => 1])->assertOk()->assertJson(['score' => 2]);
        $this->postJson("/api/forum/posts/{$post['id']}/vote", ['value' => -1])->assertOk()->assertJson(['score' => 0, 'downvotes' => 1]);
        $this->postJson("/api/forum/posts/{$post['id']}/vote", ['value' => 0])->assertOk()->assertJson(['score' => 1]);
        $this->postJson("/api/forum/posts/{$post['id']}/vote", ['value' => 5])->assertStatus(422);

        // Voter ne join nahi kiya → home feed "all" par fallback
        $this->getJson('/api/forum/feed')->assertOk()->assertJson(['feed_type' => 'all'])->assertJsonCount(2, 'data');
        foreach (['hot', 'new', 'top'] as $sort) {
            $this->getJson("/api/forum/feed?sort={$sort}&t=week")->assertOk();
        }

        $this->postJson("/api/forum/posts/{$post['id']}/save")->assertOk()->assertJson(['is_saved' => true]);
        $this->getJson('/api/forum/saved-posts')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.is_saved', true);
        $this->postJson("/api/forum/posts/{$post['id']}/save")->assertOk()->assertJson(['is_saved' => false]);

        // Edit / delete sirf author
        $this->postJson("/api/forum/posts/{$post['id']}/update", ['body' => 'hack'])->assertForbidden();
        $this->deleteJson("/api/forum/posts/{$post['id']}")->assertForbidden();
        $this->postJson("/api/forum/posts/{$post['id']}/pin")->assertForbidden();

        $this->getJson('/api/forum/search?q=BTC')->assertOk()->assertJsonCount(1, 'data');

        Sanctum::actingAs($owner);
        $this->postJson("/api/forum/posts/{$post['id']}/update", ['body' => 'edited'])->assertOk()->assertJsonPath('data.is_edited', true);
        $this->postJson("/api/forum/posts/{$post['id']}/pin")->assertOk()->assertJson(['is_pinned' => true]);
        $this->getJson("/api/forum/communities/{$community['id']}/posts?sort=new")->assertOk()->assertJsonPath('data.0.id', $post['id']);

        $this->getJson("/api/forum/users/{$owner->id}")->assertOk()->assertJsonPath('data.post_karma', 2);

        $this->deleteJson("/api/forum/posts/{$post['id']}")->assertOk();
        $this->getJson("/api/forum/posts/{$post['id']}")->assertNotFound();
        $this->assertSame(1, Community::find($community['id'])->posts_count);
    }

    public function test_nested_comments_like_reddit(): void
    {
        $owner = User::factory()->create();
        $alice = User::factory()->create();
        $community = $this->makeCommunity($owner);
        $postId = $this->postJson('/api/forum/posts', [
            'community_id' => $community['id'], 'type' => 'text', 'title' => 'Discuss',
        ])->json('data.id');

        Sanctum::actingAs($alice);
        $c1 = $this->postJson("/api/forum/posts/{$postId}/comments", ['body' => 'level 0'])->assertCreated()->json('data');
        $this->assertSame(0, $c1['depth']);
        $this->assertSame(1, $c1['score']);

        // 10 level gehra thread
        $parent = $c1['id'];
        $ids = [$parent];
        for ($i = 1; $i <= 10; $i++) {
            $parent = $this->postJson("/api/forum/posts/{$postId}/comments", ['body' => "level {$i}", 'parent_id' => $parent])
                ->assertCreated()->json('data.id');
            $ids[] = $parent;
        }
        $this->assertSame(10, Comment::find($parent)->depth);

        $tree = $this->getJson("/api/forum/posts/{$postId}/comments?depth=3")->assertOk()->json();
        $this->assertCount(1, $tree['data']);
        $level3 = $tree['data'][0]['replies'][0]['replies'][0]['replies'][0];
        $this->assertSame('level 3', $level3['body']);
        $this->assertSame([], $level3['replies']);
        $this->assertTrue($level3['has_more_replies']);

        // Continue this thread
        $more = $this->getJson("/api/forum/comments/{$level3['id']}/replies?depth=2")->assertOk()->json('data');
        $this->assertSame('level 4', $more['replies'][0]['body']);

        // Beech ka comment delete → "[deleted]", replies baqi
        $this->deleteJson("/api/forum/comments/{$ids[2]}")->assertOk();
        $tree = $this->getJson("/api/forum/posts/{$postId}/comments?depth=20")->json('data');
        $deleted = $tree[0]['replies'][0]['replies'][0];
        $this->assertSame('[deleted]', $deleted['body']);
        $this->assertNull($deleted['author']);
        $this->assertSame('level 3', $deleted['replies'][0]['body']);

        // Deleted comment par reply nahi
        $this->postJson("/api/forum/posts/{$postId}/comments", ['body' => 'x', 'parent_id' => $ids[2]])->assertStatus(422);

        // Leaf comment delete → bilkul gayab
        $this->deleteJson("/api/forum/comments/{$ids[10]}")->assertOk();
        $this->getJson("/api/forum/comments/{$ids[10]}/replies")->assertNotFound();

        // Votes + sort
        $c2 = $this->postJson("/api/forum/posts/{$postId}/comments", ['body' => 'second top-level'])->json('data');
        Sanctum::actingAs($owner);
        $this->postJson("/api/forum/comments/{$c2['id']}/vote", ['value' => 1])->assertOk()->assertJson(['score' => 2]);
        $this->getJson("/api/forum/posts/{$postId}/comments?sort=top")->assertJsonPath('data.0.id', $c2['id']);
        $this->getJson("/api/forum/posts/{$postId}/comments?sort=old")->assertJsonPath('data.0.id', $c1['id']);
        $this->getJson("/api/forum/posts/{$postId}/comments?per_page=1&page=2")
            ->assertJsonCount(1, 'data')->assertJsonPath('pagination.total', 2);

        // Locked post
        $this->postJson("/api/forum/posts/{$postId}/lock")->assertOk()->assertJson(['is_locked' => true]);
        $this->postJson("/api/forum/posts/{$postId}/comments", ['body' => 'late'])->assertForbidden();

        $this->getJson("/api/forum/users/{$alice->id}/comments")->assertOk()->assertJsonPath('pagination.total', 10);
    }

    public function test_reply_notifications_and_device_tokens(): void
    {
        $owner = User::factory()->create();
        $alice = User::factory()->create();
        $community = $this->makeCommunity($owner);
        $postId = $this->postJson('/api/forum/posts', [
            'community_id' => $community['id'], 'type' => 'text', 'title' => 'Hello',
        ])->json('data.id');

        // Apni post par comment → koi notification nahi
        $ownComment = $this->postJson("/api/forum/posts/{$postId}/comments", ['body' => 'self'])->json('data.id');
        $this->assertSame(0, $owner->notifications()->count());

        $this->postJson('/api/device-token', ['token' => 'device-abc', 'platform' => 'android'])->assertOk();
        $this->assertSame(['device-abc'], $owner->routeNotificationForFcm());

        Sanctum::actingAs($alice);
        $this->postJson("/api/forum/posts/{$postId}/comments", ['body' => 'Nice post'])->assertCreated();
        $this->postJson("/api/forum/posts/{$postId}/comments", ['body' => 'reply', 'parent_id' => $ownComment])->assertCreated();

        Sanctum::actingAs($owner);
        $res = $this->getJson('/api/notifications')->assertOk()->assertJson(['unread_count' => 2])->json('data');
        $types = array_column($res, 'type');
        sort($types);
        $this->assertSame([ForumReplyNotification::COMMENT_REPLY, ForumReplyNotification::POST_REPLY], $types);
        $this->assertSame($postId, $res[0]['post_id']);
        $this->assertNotNull($res[0]['actor']);

        $this->postJson("/api/notifications/{$res[0]['id']}/read")->assertOk();
        $this->getJson('/api/notifications/unread-count')->assertJson(['unread_count' => 1]);
        $this->postJson('/api/notifications/read-all')->assertOk();
        $this->getJson('/api/notifications/unread-count')->assertJson(['unread_count' => 0]);

        // Report
        $this->postJson('/api/forum/report', ['type' => 'post', 'id' => $postId, 'reason' => 'spam'])->assertOk();
        $this->postJson('/api/forum/report', ['type' => 'post', 'id' => 99999, 'reason' => 'spam'])->assertNotFound();

        $this->deleteJson('/api/device-token', ['token' => 'device-abc'])->assertOk();
        $this->assertSame([], $owner->routeNotificationForFcm());
    }
}
