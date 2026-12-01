<?php

namespace App\SupportedApps\Wavelog;

class Wavelog extends \App\SupportedApps implements \App\EnhancedApps
{
    public $config;

    public function test(): void
    {
        $attrs = $this->getRequestAttrs();
        $test = parent::appTest($this->url("token"), $attrs);
        echo $test->status;
    }

    public function livestats()
    {
        $status = "inactive";
        $data = [];
        $attrs = $this->getRequestAttrs();

        $stats = json_decode(
            parent::execute($this->url("statistic?profile=qso"), $attrs)->getBody()
        );

        $data = [
            "qsosToday" => $stats?->data?->qso?->activity?->today ?? 0,
            "totalQSOs" => $stats?->data?->qso?->total ?? 0,
        ];

        return parent::getLiveStats($status, $data);
    }

    public function url($endpoint): string
    {
        $api_url = parent::normaliseurl($this->config->url) .
            'index.php/api/v2/' .
            $endpoint;

        return $api_url;
    }

    private function getConfigValue(string $key, $default = null)
    {
        return isset($this->config) && isset($this->config->{$key})
            ? $this->config->{$key}
            : $default;
    }

    private function getRequestAttrs(): array
    {
        $attrs = [
            'headers' => [
                'Accept' => 'application/json',
            ],
        ];

        $apikey = $this->getConfigValue('apikey');
        if ($apikey !== null) {
            $attrs['headers']['Authorization'] = 'Bearer ' . $apikey;
        }

        return $attrs;
    }
}
