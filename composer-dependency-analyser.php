<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

/**
 * Shadow dependencies are ignored on purpose: like the other Sylius plugins, this one requires
 * `sylius/sylius` as an umbrella and uses the components it pulls in.
 */
return (new Configuration())
    ->ignoreErrors([ErrorType::SHADOW_DEPENDENCY])
;
