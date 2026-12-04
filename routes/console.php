<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Artisan;

DevCommands::register('npm --prefix mail-service start', 'mail-service');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
