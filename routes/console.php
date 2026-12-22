<?php

use Illuminate\\Support\\Facades\\Artisan;

Artisan::command('about:project', function () {
    $this->info('Collection Manager Desktop');
    $this->line('Independent local-first debt collection application.');
})->purpose('Display project information');
