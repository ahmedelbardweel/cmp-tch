<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Reorder
{
    /** Moves one row a place up or down in its ordered list, and numbers the list again */
    public static function move(Collection $rows, Model $row, string $direction): void
    {
        $rows = $rows->values()->all();
        $from = array_search($row->getKey(), array_map(fn ($r) => $r->getKey(), $rows), true);
        $to = $direction === 'up' ? $from - 1 : $from + 1;
        if ($from === false || ! isset($rows[$to])) {
            return;
        }
        [$rows[$from], $rows[$to]] = [$rows[$to], $rows[$from]];

        DB::transaction(function () use ($rows) {
            foreach ($rows as $i => $r) {
                if ($r->sort_order !== $i + 1) {
                    $r->update(['sort_order' => $i + 1]);
                }
            }
        });
    }
}
