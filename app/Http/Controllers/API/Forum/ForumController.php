<?php

namespace App\Http\Controllers\API\Forum;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Forum controllers ka base: response format baqi app ki APIs jaisa hai ({status, ...}).
 */
abstract class ForumController extends Controller
{
    protected function perPage(): int
    {
        return min(max((int) request('per_page', 20), 1), 50);
    }

    protected function paginated(LengthAwarePaginator $paginator, string $resource, array $extra = []): JsonResponse
    {
        return response()->json([
            'status'     => true,
            'data'       => $resource::collection($paginator->getCollection()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
            ...$extra,
        ]);
    }

    protected function validationError($validator): JsonResponse
    {
        return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
    }

    protected function error(string $message, int $code): JsonResponse
    {
        return response()->json(['status' => false, 'errors' => [$message]], $code);
    }

    protected function forbidden(string $message = 'You are not allowed to do this.'): JsonResponse
    {
        return $this->error($message, 403);
    }

    /** public/uploads/forum/{folder} mein save (baqi app ki tarah). Relative path return. */
    protected function uploadImage(UploadedFile $file, string $folder): string
    {
        $dir = 'uploads/forum/' . $folder;
        $name = now()->format('YmdHis') . '_' . Str::random(12) . '.' . $file->extension();
        $file->move(public_path($dir), $name);

        return $dir . '/' . $name;
    }

    protected function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/forum/')) {
            File::delete(public_path($path));
        }
    }
}
