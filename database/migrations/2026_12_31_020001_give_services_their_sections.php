<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Homework leaves the exams, and what the owner calls a booklet joins the booklets, so a teacher can open either alone.
 * A service an admin already moved stays where it is.
 */
return new class extends Migration
{
    private const MOVES = [
        ['exams', 'homework', ['paper-assessment', 'online-assessment', 'online-homework', 'homework-repeat', 'competition']],
        ['plans', 'booklets', ['weekly-plan', 'remedial', 'basic-skills']],
        ['lesson', 'booklets', ['strategies']],
    ];

    public function up(): void
    {
        foreach (self::MOVES as [$from, $to, $slugs]) {
            DB::table('content_types')->whereIn('slug', $slugs)->where('category', $from)->update(['category' => $to]);
        }
    }

    public function down(): void
    {
        foreach (self::MOVES as [$from, $to, $slugs]) {
            DB::table('content_types')->whereIn('slug', $slugs)->where('category', $to)->update(['category' => $from]);
        }
    }
};
