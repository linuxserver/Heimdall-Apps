<?php

namespace App\SupportedApps\CashPilot;

class CashPilot extends \App\SupportedApps implements \App\EnhancedApps
{
    public $config;

    public function test()
    {
        $test = parent::appTest($this->url('api/earnings/summary'), $this->attrs());

        // CashPilot answers 403 to its fleet key (CASHPILOT_API_KEY), which only
        // enrolls workers and reads nothing. Say which key the tile needs.
        if ($test->code === 403) {
            echo 'Failed: use the read-only API key (CASHPILOT_READONLY_API_KEY)';
            return;
        }

        echo $test->status;
    }

    public function livestats()
    {
        $status = 'inactive';
        $data = [
            'earnings' => '—',
            'running' => '—',
        ];

        $res = parent::execute($this->url('api/earnings/summary'), $this->attrs());

        // execute() returns null when CashPilot cannot be reached, and a 401 or
        // 403 body still decodes to an object. Only a 200 is an answer.
        if ($res === null || $res->getStatusCode() !== 200) {
            return parent::getLiveStats($status, $data);
        }

        $details = json_decode($res->getBody());

        if ($details) {
            $status = 'active';

            // CashPilot separates "nothing has been read yet" from "read, and it
            // is zero". has_readings is false on a fresh install and on one whose
            // collection has stopped, so a figure there would state a
            // measurement that was never taken.
            if (isset($details->has_readings) && $details->has_readings) {
                $data['earnings'] = '$' . number_format((float) ($details->total_adjusted ?? 0), 2);
            }

            // active_services is null when the count could not be taken. Showing
            // 0 would read as "nothing is running" while containers are running.
            if (isset($details->active_services)) {
                $data['running'] = $details->active_services;
            }
        }

        return parent::getLiveStats($status, $data);
    }

    public function url($endpoint)
    {
        return parent::normaliseurl($this->config->url) . $endpoint;
    }

    public function attrs()
    {
        return [
            'headers' => [
                'Accept'        => 'application/json',
                'Authorization' => 'Bearer ' . $this->config->access_token,
            ],
        ];
    }
}
