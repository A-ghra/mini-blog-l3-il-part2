<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreReviewRequest;
use App\Models\Reservation;
use App\Models\Review;
use App\Services\HistoryService;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function __construct(private HistoryService $historyService) {}

    public function store(StoreReviewRequest $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('view', $reservation);

        Review::updateOrCreate(
            ['reservation_id' => $reservation->id, 'reviewer_id' => auth()->id()],
            [
                'reviewed_id' => $reservation->owner_id,
                'vehicle_id' => $reservation->vehicle_id,
                'rating' => $request->validated('rating'),
                'comment' => $request->validated('comment'),
            ]
        );

        $this->historyService->record(
            auth()->user(),
            'review_posted',
            "Avis publié pour la réservation {$reservation->reference}",
            Reservation::class,
            $reservation->id
        );

        return back()->with('success', 'Votre avis a été publié.');
    }
}
