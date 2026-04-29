<?php

namespace AI_seller;

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Client\LongLivedAccessToken;
use AmoCRM\Collections\Leads\LeadsCollection;
use AmoCRM\EntitiesServices\Leads;
use AmoCRM\Filters\LeadsFilter;

class AMOcrm
{
    public $apiclient;

    public function __construct($domain, $long_live_token)
    {
        $this->apiclient = new AmoCRMApiClient();
        $longLivedAccessToken = new LongLivedAccessToken($long_live_token);
        $this->apiclient->setAccessToken($longLivedAccessToken)
            ->setAccountBaseDomain("$domain.amocrm.ru");
    }

    public function get_leads_by_query($query): ?LeadsCollection
    {
        $filter = new LeadsFilter();
        $filter->setQuery($query);
        return $this->apiclient->leads()->get($filter);
    }

    public function get_leag_by_id($id)
    {
        return $this->apiclient->leads()->getOne($id);
    }

    public function move_lead_to_new_status($leads, $status_id)
    {
        $leads[0]->setStatusId($status_id);
        $this->apiclient->leads()->update($leads);
    }

    public function get_links($id)
    {
        $lead = $this->apiclient->leads()->getOne($id);
        return $this->apiclient->leads()->getLinks($lead);
    }

    public function get_contact_by_id($id)
    {
        return $this->apiclient->contacts()->getOne($id);
    }
}