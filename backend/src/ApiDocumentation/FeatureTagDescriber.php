<?php

declare(strict_types=1);

namespace App\ApiDocumentation;

use Nelmio\ApiDocBundle\RouteDescriber\RouteDescriberInterface;
use Nelmio\ApiDocBundle\RouteDescriber\RouteDescriberTrait;
use OpenApi\Annotations\OpenApi;
use OpenApi\Generator;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Routing\Route;

/** Range les adresses par fonctionnalité, le dossier de « src » où est leur contrôleur, sauf celles qui disent elles-mêmes leur groupe. */
#[AutoconfigureTag('nelmio_api_doc.route_describer')]
final class FeatureTagDescriber implements RouteDescriberInterface
{
    use RouteDescriberTrait;

    public function describe(OpenApi $api, Route $route, \ReflectionMethod $reflectionMethod): void
    {
        $feature = explode('\\', $reflectionMethod->getDeclaringClass()->getName())[1];
        foreach ($this->getOperations($api, $route) as $operation) {
            if (Generator::isDefault($operation->tags)) {
                $operation->tags = [$feature];
            }
        }
    }
}
