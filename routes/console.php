<?php

use App\Console\Commands\NotificarTrabajosVencidos;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(NotificarTrabajosVencidos::class)
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command(NotificarTrabajosVencidos::class, ['--proximos'])
    ->everyFiveMinutes()
    ->withoutOverlapping();
