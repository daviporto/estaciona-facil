<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('rotativo:processar')
    ->everyMinute()
    ->withoutOverlapping();
