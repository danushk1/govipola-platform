<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    protected function isInsufficientPointsError(\Throwable $e): bool
    {
        $msg = $e->getMessage();

        return $msg === __('points.insufficient_points')
            || stripos($msg, 'insufficient') !== false
            || str_contains($msg, 'ප්‍රමාණවත් නොවේ');
    }
}
