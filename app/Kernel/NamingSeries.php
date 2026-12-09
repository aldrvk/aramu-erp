<?php

namespace App\Kernel;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Nomor dokumen berurutan per prefix dan tahun, misalnya SO-2026-00001.
 * Baris seri dikunci selama transaksi, jadi dua permintaan bersamaan tidak bisa mendapat nomor yang sama.
 */
final class NamingSeries
{
    public static function next(string $prefix, ?CarbonInterface $date = null): string
    {
        $year = ($date ?? now())->year;

        return DB::transaction(function () use ($prefix, $year) {
            DB::table('naming_series')->insertOrIgnore(['prefix' => $prefix, 'year' => $year, 'current' => 0]);

            $series = DB::table('naming_series')
                ->where(['prefix' => $prefix, 'year' => $year])
                ->lockForUpdate()
                ->first();

            $next = $series->current + 1;
            DB::table('naming_series')->where('id', $series->id)->update(['current' => $next]);

            return sprintf('%s-%d-%05d', $prefix, $year, $next);
        });
    }
}
