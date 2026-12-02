<?php

namespace App\Http\Resources;

/** Use on a JsonResource so `::collection($paginator)` returns a SlimCollection. */
trait SlimPaginated
{
    protected static function newCollection($resource): SlimCollection
    {
        return new SlimCollection($resource, static::class);
    }
}
