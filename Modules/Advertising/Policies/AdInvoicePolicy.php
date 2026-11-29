<?php

namespace Modules\Advertising\Policies;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Models\AdInvoice;
use Modules\Advertising\Support\AdFeature;

class AdInvoicePolicy
{
    public function view(Authenticatable $actor, AdInvoice $invoice): bool
    {
        if ($actor instanceof AdAdvertiser) {
            return $invoice->advertiser_id === $actor->id;
        }

        if (AdFeature::userHasPermission($actor, 'ads.manage') || AdFeature::userHasPermission($actor, 'ads.finance')) {
            return true;
        }

        $advertiserId = AdAdvertiser::where('user_id', $actor->getAuthIdentifier())->value('id');

        return $advertiserId !== null && $invoice->advertiser_id === $advertiserId;
    }

    public function pay(Authenticatable $actor, AdInvoice $invoice): bool
    {
        if ($actor instanceof AdAdvertiser) {
            return $invoice->advertiser_id === $actor->id;
        }

        $advertiserId = AdAdvertiser::where('user_id', $actor->getAuthIdentifier())->value('id');

        return $advertiserId !== null && $invoice->advertiser_id === $advertiserId;
    }
}
