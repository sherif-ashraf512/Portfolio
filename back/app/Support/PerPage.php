<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Reads ?per_page= and clamps it to 1..$max, falling back to $default. */
class PerPage
{
    public static function from(Request $request, int $default, int $max): int
    {
        $asked = (int) $request->query('per_page', $default);

        return min(max($asked > 0 ? $asked : $default, 1), $max);
    }
}
