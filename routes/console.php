<?php

use Illuminate\Support\Facades\Schedule;

// Backup diário do banco. Roda enquanto o agendador estiver ligado (iniciar-olivia.bat usa `schedule:work`).
Schedule::command('olivia:backup')->dailyAt('12:00');
