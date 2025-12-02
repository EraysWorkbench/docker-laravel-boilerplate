<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;

Route::get('/', function () {
    return view('welcome');
});

// http://docker.test:8025/
Route::get('/mail-test', function () {
    Mail::raw('Test mail body from Laravel 12 + Mailpit.', function ($message) {
        $message->to('test@example.com')
            ->subject('Mailpit test');
    });

    return 'Mail sent.';
});
