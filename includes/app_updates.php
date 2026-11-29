<?php
declare(strict_types=1);

function app_update_policy():array {
    // Advance latestBuild only after Google Play confirms internal distribution.
    return [
        'android'=>['enabled'=>true,'latestBuild'=>29,'version'=>'0.0.1','storeUrl'=>'https://play.google.com/store/apps/details?id=com.askustours.askus_tours'],
        // No App Store listing exists yet. Never send iPhone users to a fake link.
        'ios'=>['enabled'=>false,'latestBuild'=>0,'version'=>'','storeUrl'=>''],
    ];
}

