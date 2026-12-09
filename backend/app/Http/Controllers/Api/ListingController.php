<?php

namespace App\Http\Controllers\Api;

use App\Actions\Listings\BrowseListings;
use App\Actions\Listings\ListingViewer;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrowseListingsRequest;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;

class ListingController extends Controller
{
    /**
     * B2: Available Now for verified charities and recipients.
     */
    public function index(BrowseListingsRequest $request, BrowseListings $browseListings): JsonResponse
    {
        $viewer = ListingViewer::for(
            $request->user(),
            $request->filled('lat') ? (float) $request->validated('lat') : null,
            $request->filled('lng') ? (float) $request->validated('lng') : null,
        );

        $listings = $browseListings->handle($viewer, $request->validated())
            ->through(fn (Listing $listing): ListingResource => new ListingResource($listing, $viewer));

        return ListingResource::collection($listings)
            ->additional(['server_time' => now()])
            ->response();
    }
}
