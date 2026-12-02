<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Collection that ships only `meta.{current_page,last_page,per_page,total}` instead of
 * Laravel's default paginator payload (links + one URL entry per page), which is mostly noise.
 */
class SlimCollection extends ResourceCollection
{
    public function __construct($resource, string $collects)
    {
        $this->collects = $collects;
        parent::__construct($resource);
    }

    public function paginationInformation($request, $paginated, $default): array
    {
        return ['meta' => [
            'current_page' => $paginated['current_page'],
            'last_page' => $paginated['last_page'],
            'per_page' => $paginated['per_page'],
            'total' => $paginated['total'],
        ]];
    }
}
