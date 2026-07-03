<?php

namespace App\Providers;

use App\Events\ContractSigned;
use App\Events\PaymentCompleted;
use App\Events\ReservationCreated;
use App\Events\UserRegistered;
use App\Listeners\HandleContractSigned;
use App\Listeners\HandlePasswordReset;
use App\Listeners\HandlePaymentCompleted;
use App\Listeners\HandleReservationCreated;
use App\Listeners\SendWelcomeEmail;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        UserRegistered::class => [SendWelcomeEmail::class],
        ReservationCreated::class => [HandleReservationCreated::class],
        PaymentCompleted::class => [HandlePaymentCompleted::class],
        ContractSigned::class => [HandleContractSigned::class],
        PasswordReset::class => [HandlePasswordReset::class],
    ];
}
