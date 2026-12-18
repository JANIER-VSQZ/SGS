<?php

use App\Console\Commands\NotificarCumpleanosEmpleados;
use App\Console\Commands\NotificarPublicacionesDelDia;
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

Schedule::command(NotificarCumpleanosEmpleados::class)
    ->dailyAt('08:00')
    ->withoutOverlapping();

Schedule::command(NotificarPublicacionesDelDia::class)
    ->dailyAt('08:00')
    ->withoutOverlapping();
