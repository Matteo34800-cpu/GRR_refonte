<?php

declare(strict_types=1);

namespace App\Planning;

/** Planning affiché en premier. */
final readonly class HomePage implements \JsonSerializable
{
    private const VIEWS_OF_WHOLE_AREA = [-1 => 'jour', -2 => 'semaine_all', -3 => 'mois_all', -4 => 'mois2_all'];

    private function __construct(private string $view, private ?int $area, private ?int $room, private ?int $site)
    {
    }

    /** Le réglage contient l'identifiant d'une ressource, dont on montre la semaine, ou un nombre négatif pour une vue du domaine. */
    public static function fromSetting(int $defaultRoom, ?int $areaId, ?int $siteId): self
    {
        if (null === $areaId) {
            return new self('jour', null, null, $siteId);
        }
        $view = self::VIEWS_OF_WHOLE_AREA[$defaultRoom] ?? null;

        return new self($view ?? 'semaine', $areaId, $view ? null : $defaultRoom, $siteId);
    }

    /** @return array{view: string, area: ?int, room: ?int, site: ?int} */
    public function jsonSerialize(): array
    {
        return ['view' => $this->view, 'area' => $this->area, 'room' => $this->room, 'site' => $this->site];
    }
}
