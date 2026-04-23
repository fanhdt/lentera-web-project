<?php

use App\Models\ServiceOrder;
use App\Policies\ServiceOrderPolicy;

protected $policies = [
    ServiceOrder::class => ServiceOrderPolicy::class,
];
