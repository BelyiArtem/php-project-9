<?php

namespace App\Helpers;

use Carbon\Carbon;

function html(?string $text = null): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatDateTime(?string $date): ?string
{
    if ($date === null) {
        return null;
    }

    return Carbon::parse($date)->locale('ru')->translatedFormat('d.m.Y H:i:s');
}
