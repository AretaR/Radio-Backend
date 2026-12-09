<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WordPressNewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function __construct(private readonly WordPressNewsService $newsService) {}

    /**
     * GET /api/v1/news
     * Returns a paginated list of news articles proxied from the WordPress site.
     */
    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = $request->filled('per_page') ? (int) $request->query('per_page') : null;

        $result = $this->newsService->posts($page, $perPage);

        return response()->json([
            'success' => true,
            'data' => $result['posts'],
            'meta' => [
                'current_page' => $result['page'],
                'per_page' => $result['per_page'],
                'total' => $result['total'],
                'total_pages' => $result['total_pages'],
            ],
            'message' => $this->newsService->isConfigured() ? null : 'News source is not configured.',
        ]);
    }

    /**
     * GET /api/v1/news/{idOrSlug}
     * Returns a single news article by WordPress ID or slug.
     */
    public function show(string $identifier): JsonResponse
    {
        $post = $this->newsService->post($identifier);

        if ($post === null) {
            return response()->json([
                'success' => false,
                'message' => $this->newsService->isConfigured()
                    ? 'News article not found.'
                    : 'News source is not configured.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $post,
        ]);
    }
}
