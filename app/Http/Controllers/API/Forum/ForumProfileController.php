<?php

namespace App\Http\Controllers\API\Forum;

use App\Http\Resources\Forum\ForumUserResource;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ForumProfileController extends ForumController
{
    /** GET /forum/users/{id}: forum profile + karma */
    public function show(User $user)
    {
        $postKarma = (int) Post::where('user_id', $user->id)->sum('score');
        $commentKarma = (int) Comment::where('user_id', $user->id)->sum('score');

        return response()->json([
            'status' => true,
            'data'   => [
                ...ForumUserResource::orDeleted($user),
                'post_karma'     => $postKarma,
                'comment_karma'  => $commentKarma,
                'karma'          => $postKarma + $commentKarma,
                'posts_count'    => Post::where('user_id', $user->id)->count(),
                'comments_count' => Comment::where('user_id', $user->id)->count(),
                'joined_at'      => $user->created_at,
            ],
        ]);
    }

    /**
     * POST /forum/report {type: post|comment, id, reason, details?}
     * reason: spam | harassment | hate | misinformation | scam | nsfw | other
     */
    public function report(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type'    => 'required|in:post,comment',
            'id'      => 'required|integer',
            'reason'  => ['required', Rule::in(Report::REASONS)],
            'details' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $model = $request->type === 'post' ? Post::class : Comment::class;
        if (!$model::whereKey($request->id)->exists()) {
            return $this->error(ucfirst($request->type) . ' not found.', 404);
        }

        Report::updateOrCreate(
            ['reporter_id' => $request->user()->id, 'reportable_type' => $request->type, 'reportable_id' => $request->id],
            ['reason' => $request->reason, 'details' => $request->details, 'status' => 'pending']
        );

        return response()->json(['status' => true, 'message' => 'Thanks for reporting. Our team will review it.']);
    }
}
