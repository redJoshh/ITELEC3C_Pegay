<?php

namespace App\Http\Controllers\Api;

use App\Actions\Listings\BrowseListings;
use App\Actions\Listings\ListingViewer;
use App\Actions\Listings\ShowListing;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrowseListingsRequest;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    /**
     * B3: one listing with its stage tracker, for the listing detail page.
     */
    public function show(Request $request, Listing $listing, ShowListing $showListing): JsonResponse
    {
        $viewer = ListingViewer::for($request->user());
        $detail = $showListing->handle($viewer, $listing);

        return (new ListingResource($listing, $viewer, $detail['claim']))
            ->additional([
                'current_stage' => $detail['current_stage'],
                'stages' => $detail['stages'],
                'server_time' => now(),
            ])
            ->response();
    }
}
