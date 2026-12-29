<?php

namespace App\SupportedApps\Vestigo;

class Vestigo extends \App\SupportedApps implements \App\EnhancedApps
{
    public $config;

    public function __construct()
    {
    }

    public function test()
    {
        $test = parent::appTest($this->url("api/v1/widget"), $this->getAttrs());
        if ($test->code === 200 && $this->readStats($test->response) === null) {
            echo "Failed: This address did not answer like a Vestigo server";
            return;
        }
        echo $test->status;
    }

    public function livestats()
    {
        $status = "inactive";
        $data = ["week" => null, "streak" => null];

        $res = parent::execute($this->url("api/v1/widget"), $this->getAttrs());
        if ($res !== null && $res->getStatusCode() === 200) {
            $stats = $this->readStats($res->getBody());
            if ($stats !== null) {
                $status = "active";
                $data["week"] = round($stats->week_hours, 1) . "h";
                $data["streak"] = (int) $stats->streak_days . "d";
            }
        }

        return parent::getLiveStats($status, $data);
    }

    public function url($endpoint)
    {
        $api_url = parent::normaliseurl($this->config->url) . $endpoint;
        return $api_url;
    }

    private function readStats($body)
    {
        $stats = json_decode((string) $body);
        if (!isset($stats->week_hours, $stats->streak_days)) {
            return null;
        }
        return $stats;
    }

    private function getAttrs()
    {
        $headers = ["Accept" => "application/json"];
        if (!empty($this->config->apikey)) {
            $headers["Authorization"] = "Bearer " . $this->config->apikey;
        }
        return ["headers" => $headers];
    }
}
