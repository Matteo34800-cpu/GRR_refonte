<?php

declare(strict_types=1);

namespace App\Resource;

use App\Settings\Settings;
use Doctrine\ORM\EntityManagerInterface;

/** Regroupement des domaines par site. */
final readonly class Multisite
{
    public function __construct(private Settings $settings, private AreaRepository $areas, private EntityManagerInterface $entityManager)
    {
    }

    public function isEnabled(): bool
    {
        return $this->settings->bool('module_multisite');
    }

    /** Un domaine doit toujours avoir un site : ceux qui n'en ont pas rejoignent le premier, créé au besoin. */
    public function enable(): void
    {
        $sites = $this->entityManager->getRepository(Site::class);
        $default = $sites->findOneBy([], ['id' => 'ASC']) ?? new Site(new SiteDetails(code: '1', name: 'site par defaut'));
        $this->entityManager->persist($default);
        foreach ($this->areas->inDisplayOrder() as $area) {
            if (null === $area->site()) {
                $area->moveTo($default);
            }
        }
        $this->entityManager->flush();
        $this->settings->write('module_multisite', '1');
    }

    public function disable(): void
    {
        $this->settings->write('module_multisite', '0');
    }
}
