<?php

namespace App\Actions\Partners;

use App\Enums\LinkStatus;
use App\Enums\PickUpMode;
use App\Http\Requests\UpdatePickupSettingsRequest;
use App\Models\CharityProfile;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * B8: a charity chooses, per linked vendor, a manual pickup (they claim each listing
 * themselves) or a standing pickup (days of the week plus a time window). B9 will use
 * standing pickups to claim matching listings automatically.
 *
 * Only the charity's approved links can be changed, and only the vendors sent are touched.
 * It is all or nothing: if any vendor is not an approved partner, or a window ends before
 * it starts, nothing is saved.
 */
class UpdatePickupSettings
{
    /**
     * @param  list<array{vendor_id: int, pick_up_mode: string, days?: list<string>, standing_pickup_start?: string, standing_pickup_end?: string}>  $settings
     */
    public function handle(CharityProfile $charity, array $settings): void
    {
        DB::transaction(function () use ($charity, $settings): void {
            $links = $charity->vendorLinks()
                ->where('status', LinkStatus::Approved->value)
                ->whereIn('vendor_id', array_column($settings, 'vendor_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('vendor_id');

            foreach ($settings as $setting) {
                $link = $links->get($setting['vendor_id']);

                if (! $link) {
                    $vendorName = VendorProfile::whereKey($setting['vendor_id'])->value('vendor_name');
                    $this->deny('You are not linked with '.($vendorName ?? 'this vendor').'.');
                }

                $this->apply($link, $setting);
            }

            $links->each->save();
        });
    }

    /**
     * @param  array{vendor_id: int, pick_up_mode: string, days?: list<string>, standing_pickup_start?: string, standing_pickup_end?: string}  $setting
     */
    private function apply(VendorCharityLink $link, array $setting): void
    {
        if (PickUpMode::from($setting['pick_up_mode']) === PickUpMode::Manual) {
            $link->forceFill([
                'pick_up_mode' => PickUpMode::Manual,
                'pickup_days' => null,
                'standing_pickup_start' => null,
                'standing_pickup_end' => null,
            ]);

            return;
        }

        $start = substr($setting['standing_pickup_start'], 0, 5);
        $end = substr($setting['standing_pickup_end'], 0, 5);

        if ($end <= $start) {
            $this->deny('End time must be after start time.');
        }

        $link->forceFill([
            'pick_up_mode' => PickUpMode::Standing,
            // Week order, whatever order they were ticked in.
            'pickup_days' => array_values(array_intersect(UpdatePickupSettingsRequest::DAYS, $setting['days'])),
            'standing_pickup_start' => $start,
            'standing_pickup_end' => $end,
        ]);
    }

    private function deny(string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], 422));
    }
}
