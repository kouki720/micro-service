<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class EurekaService
{
    public static function register(): void
    {
        $eurekaUrl  = env('EUREKA_URL');
        $service    = env('EUREKA_SERVICE_NAME');
        $port       = env('APP_PORT', 8000);
        $hostname   = env('HOSTNAME', 'microservice-facture');

        $instanceId = "{$service}:{$hostname}:{$port}";

        $payload = [
            "instance" => [
                "instanceId" => $instanceId,
                "hostName"   => $hostname,
                "app"        => $service,
                "ipAddr"     => $hostname,
                "status"     => "UP",
                "port"       => [
                    "\$" => $port,
                    "@enabled" => true
                ],
                "vipAddress" => $service,
                "dataCenterInfo" => [
                    "@class" => "com.netflix.appinfo.InstanceInfo\$DefaultDataCenterInfo",
                    "name" => "MyOwn"
                ]
            ]
        ];

        Http::withHeaders([
            'Content-Type' => 'application/json'
        ])->post("$eurekaUrl/apps/$service", $payload);
    }

    public static function heartbeat(): void
    {
        $eurekaUrl  = env('EUREKA_URL');
        $service    = env('EUREKA_SERVICE_NAME');
        $port       = env('APP_PORT', 8000);
        $hostname   = env('HOSTNAME', 'microservice-facture');

        $instanceId = "{$service}:{$hostname}:{$port}";

        Http::put("$eurekaUrl/apps/$service/$instanceId");
    }
}
