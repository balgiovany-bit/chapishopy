<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('plataforma.planes.index', [
            'planes' => Plan::withCount('suscripciones')->orderBy('precio_mensual')->get(),
        ]);
    }
}
