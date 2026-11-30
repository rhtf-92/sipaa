<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Folio
{
    public static function year(): int
    {
        return (int) now('America/Lima')->year;
    }

    public static function next(string $series): int
    {
        $row = DB::selectOne(
            'INSERT INTO folios (serie, ultimo) VALUES (?, 1)
             ON CONFLICT (serie) DO UPDATE SET ultimo = folios.ultimo + 1
             RETURNING ultimo',
            [$series],
            false,
        );

        return (int) $row->ultimo;
    }
}
