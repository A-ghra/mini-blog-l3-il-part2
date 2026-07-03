<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\History;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(): View
    {
        $histories = History::where('user_id', auth()->id())
            ->latest()
            ->paginate(15);

        return view('client.history.index', compact('histories'));
    }
}
