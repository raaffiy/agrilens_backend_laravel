<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait PaginatesQueries
{
    protected function wantsPagination(Request $request): bool
    {
        return $request->filled('per_page') || $request->filled('page');
    }

    protected function resolvePerPage(Request $request, int $default = 15, int $max = 100): int
    {
        return min(max((int) $request->input('per_page', $default), 1), $max);
    }

    protected function formatPagination($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }

    protected function paginatedPayload(Builder $query, Request $request, string $key, int $defaultPerPage = 15): array
    {
        if ($this->wantsPagination($request)) {
            $paginator = $query->paginate($this->resolvePerPage($request, $defaultPerPage));

            return [
                'success' => true,
                $key => $paginator->items(),
                'pagination' => $this->formatPagination($paginator),
            ];
        }

        return [
            'success' => true,
            $key => $query->get(),
        ];
    }
}

