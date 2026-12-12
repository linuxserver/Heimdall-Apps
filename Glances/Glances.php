<?php

namespace App\SupportedApps\Glances;

class Glances extends \App\SupportedApps implements \App\EnhancedApps
{
    public $config;

    // Glances API version (4 or 5), detected once per request.
    private $apiVersion = null;

    public function __construct()
    {
    }

    public function test()
    {
        // Glances 5 moved the status endpoint from api/<n>/status to /status.
        $statusUrl = $this->apiVersion() === 5
            ? parent::normaliseurl($this->config->url) . "status"
            : $this->url("status");
        $test = parent::appTest($statusUrl);
        echo $test->status;
    }

    public function livestats()
    {
        $status = "inactive";
        $details = [];

        if (isset($this->config->availablestats) && is_array($this->config->availablestats)) {
            $details = ["visiblestats" => []];
            foreach ($this->config->availablestats as $stat) {
                $newstat = new \stdClass();
                $availableStats = self::getAvailableStats();

                if (isset($availableStats[$stat])) {
                    $newstat->title = $availableStats[$stat];

                    // Fetch CpuTotal
                    if ($stat === "CpuTotal") {
                        $Response = parent::execute($this->url("cpu/total"));
                        $result = json_decode($Response->getBody());
                        if (isset($result->total)) {
                            $newstat->value = $result->total;
                        } else {
                            $newstat->value = null; // or some default value
                        }
                    }

                    // Fetch MemTotal
                    if ($stat === "MemTotal") {
                        $Response = parent::execute($this->url("mem/total"));
                        $result = json_decode($Response->getBody());
                        if (isset($result->total)) {
                            $newstat->value = $this->convertBytesToGigabytes($result->total);
                        } else {
                            $newstat->value = null; // or some default value
                        }
                    }

                    // Fetch MemAvail
                    if ($stat === "MemAvail") {
                        $Response = parent::execute($this->url("mem/available"));
                        $result = json_decode($Response->getBody());
                        if (isset($result->available)) {
                            $newstat->value = $this->convertBytesToGigabytes($result->available);
                        } else {
                            $newstat->value = null; // or some default value
                        }
                    }

                    // Fetch MemAvail
                    if ($stat === "MemUsage") {
                        $Response = parent::execute($this->url("mem/used"));
                        $result = json_decode($Response->getBody());
                        if (isset($result->used)) {
                            $newstat->value = $this->convertBytesToGigabytes($result->used);
                        } else {
                            $newstat->value = null; // or some default value
                        }
                    }

                    $details["visiblestats"][] = $newstat;
                }
            }
        }

        return parent::getLiveStats($status, $details);
    }

    public function url($endpoint)
    {
        $api_url = parent::normaliseurl($this->config->url) . "api/" . $this->apiVersion() . "/" . $endpoint;
        return $api_url;
    }

    // Glances 5.0 serves only api/5/, Glances 4.x only api/4/.
    // Ask api/5/version once; anything but a 200 means a 4.x server.
    private function apiVersion()
    {
        if ($this->apiVersion === null) {
            $res = parent::execute(parent::normaliseurl($this->config->url) . "api/5/version");
            $this->apiVersion = ($res !== null && $res->getStatusCode() === 200) ? 5 : 4;
        }
        return $this->apiVersion;
    }

    public static function getAvailableStats()
    {
        return [
            "CpuTotal" => "CpuTotal",
            "MemTotal" => "MemTotal",
            "MemAvail" => "MemAvail",
            "MemUsage" => "MemUsage",
        ];
    }

    private function convertBytesToGigabytes($bytes)
    {
        $gigabytes = $bytes / (1024 ** 3); // Converts bytes to gigabytes
        return round($gigabytes, 2) . ' GB'; // Rounds to 4 significant digits
    }
}
