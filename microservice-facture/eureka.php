<?php

use Illuminate\Support\Facades\Http;

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

/*
|--------------------------------------------------------------------------
| CONFIG
|--------------------------------------------------------------------------
*/
$eurekaUrl   = env('EUREKA_URL', 'http://eureka-server:8761/eureka');
$serviceName = env('EUREKA_SERVICE_NAME', 'FACTURE-SERVICE');
$port        = env('APP_PORT', 8000);

/*
|--------------------------------------------------------------------------
| IMPORTANT : Docker container name
|--------------------------------------------------------------------------
*/
$hostName  = gethostname();          // ex: microservice-facture
$ipAddress = gethostbyname($hostName);

$instanceId = "{$serviceName}:{$port}";

/*
|--------------------------------------------------------------------------
| REGISTER SERVICE
|--------------------------------------------------------------------------
*/
$payload = [
    "instance" => [
        "instanceId" => $instanceId,
        "hostName"   => $hostName,
        "app"        => strtoupper($serviceName),
        "ipAddr"     => $ipAddress,
        "status"     => "UP",
        "port" => [
            "\$" => $port,
            "@enabled" => true
        ],
        "vipAddress" => $serviceName,
        "dataCenterInfo" => [
            "@class" => "com.netflix.appinfo.InstanceInfo\$DefaultDataCenterInfo",
            "name" => "MyOwn"
        ]
    ]
];

Http::withHeaders([
    'Content-Type' => 'application/json'
])->post("$eurekaUrl/apps/$serviceName", $payload);

echo "✅ {$serviceName} enregistré dans Eureka\n";

/*
|--------------------------------------------------------------------------
| HEARTBEAT LOOP
|--------------------------------------------------------------------------
*/
while (true) {
    sleep(30);

    try {
        Http::put("$eurekaUrl/apps/$serviceName/$instanceId");
        echo "💓 Heartbeat envoyé\n";
    } catch (\Exception $e) {
        echo "❌ Erreur heartbeat: {$e->getMessage()}\n";
    }
}
