<?php

namespace App\SupportedApps\Plex;

class Plex extends \App\SupportedApps implements \App\EnhancedApps
{
    public $config;

    //protected $login_first = true; // Uncomment if api requests need to be authed first
    //protected $method = 'POST';  // Uncomment if requests to the API should be set by POST

    public function __construct()
    {
        //$this->jar = new \GuzzleHttp\Cookie\CookieJar; // Uncomment if cookies need to be set
    }

    public function test()
    {
        $test = parent::appTest(
            $this->url("/library/recentlyAdded"),
            $this->attrs()
        );
        echo $test->status;
    }

    public function livestats()
    {
        $status = "inactive";
        $data = [];

        // A missing token field is different from an explicitly blank token.
        if (!is_object($this->config) || !property_exists($this->config, "token")) {
            return parent::getLiveStats($status, $data);
        }

        $section1 = $this->getConfigValue("section_1_key", 0);
        if ($section1 > 0) {
            $res = parent::execute($this->url("/library/sections/{$section1}/all"), $this->attrs());
            $body = $res->getBody();
            $xml = simplexml_load_string(
                $body,
                "SimpleXMLElement",
                LIBXML_NOCDATA | LIBXML_NOBLANKS
            );
            if ($xml) {
                $data["section_1_number"] = $xml["size"];
                $data["section_1_title"] = $xml["librarySectionTitle"];
                $status = "active";
            }
        }

        $section2 = $this->getConfigValue("section_2_key", 0);
        if ($section2 > 0) {
            $res = parent::execute($this->url("/library/sections/{$section2}/all"), $this->attrs());
            $body = $res->getBody();
            $xml = simplexml_load_string(
                $body,
                "SimpleXMLElement",
                LIBXML_NOCDATA | LIBXML_NOBLANKS
            );
            if ($xml) {
                $data["section_2_number"] = $xml["size"];
                $data["section_2_title"] = $xml["librarySectionTitle"];
                $status = "active";
            }
        }

        return parent::getLiveStats($status, $data);
    }
    public function url($endpoint)
    {
        $url = parse_url(parent::normaliseurl($this->config->url));
        $scheme = $url["scheme"];
        $domain = $url["host"];
        $port = isset($url["port"]) ? $url["port"] : "32400";
        $api_url =
            $scheme .
            "://" .
            $domain .
            ":" .
            $port .
            $endpoint .
            "?X-Plex-Token=" .
            $this->config->token;
        return $api_url;
    }

    public function getConfigValue($key, $default = null)
    {
        return isset($this->config) && isset($this->config->$key)
            ? $this->config->$key
            : $default;
    }

    public function attrs()
    {
        $ignoreTls = $this->getConfigValue("ignore_tls", false);
        if ($ignoreTls) {
            $attrs["verify"] = false;
        } else {
            $attrs = [];
        }

        return $attrs;
    }
}
