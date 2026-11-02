<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('catalog:generate')->everyThreeHours()->withoutOverlapping();
