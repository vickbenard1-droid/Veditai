<?php

namespace App\Http\Controllers;

use App\Models\Plan;

class PlanController extends Controller
{
    public function index()
    {
        return Plan::where('active', true)->get(['code', 'name', 'type', 'price_minor', 'currency', 'credits']);
    }
}
