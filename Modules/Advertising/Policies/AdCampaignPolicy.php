<?php

namespace Modules\Advertising\Policies;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Support\AdFeature;

class AdCampaignPolicy
{
    public function view(Authenticatable $actor, AdCampaign $campaign): bool
    {
        if ($actor instanceof AdAdvertiser) {
            return $campaign->advertiser_id === $actor->id;
        }

        if (AdFeature::userHasPermission($actor, 'ads.manage') || AdFeature::userHasPermission($actor, 'ads.moderate')) {
            return true;
        }

        $advertiserId = AdAdvertiser::where('user_id', $actor->getAuthIdentifier())->value('id');

        return $advertiserId !== null && $campaign->advertiser_id === $advertiserId;
    }

    public function update(Authenticatable $actor, AdCampaign $campaign): bool
    {
        return $this->view($actor, $campaign);
    }
}
