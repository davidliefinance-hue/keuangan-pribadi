<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Analisa bulanan dikirim awal bulan; perintahnya sendiri berhenti bila
// saklar "analisa bulanan otomatis" di panel admin masih mati.
Schedule::command('ai:analisa-bulanan')
    ->monthlyOn(1, '07:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
