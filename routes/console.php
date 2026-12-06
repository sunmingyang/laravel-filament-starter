<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;
use Sunmingyang\FilamentKit\Observability\ObservabilitySchedule;

ObservabilitySchedule::register(app(Schedule::class));

ScheduleFacade::command('schedule-monitor:sync')
    ->daily()
    ->onOneServer()
    ->withoutOverlapping();
