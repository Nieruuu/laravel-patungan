<?php

use Illuminate\Support\Facades\Schedule;

// Deletes bills nobody has changed for 30 days, with their photos.
// Which bills count as old is decided in Bill::prunable().
Schedule::command('model:prune')->dailyAt('03:00');
