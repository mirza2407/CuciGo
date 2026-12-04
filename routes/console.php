<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('whatsapp:dispatch')->everyThirtyMinutes()->withoutOverlapping(10);
