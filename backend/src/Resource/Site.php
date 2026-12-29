<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Text\StoredText;
use Doctrine\ORM\Mapping as ORM;

/** Regroupe des domaines. N'est utilisé que si le module multisite est activé. */
#[ORM\Entity]
#[ORM\Table(name: 'site')]
class Site
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(name: 'sitecode', length: 10, nullable: true)]
    private ?string $code = null;

    #[ORM\Column(name: 'sitename', length: 50)]
    private string $name = '';

    #[ORM\Column(length: 1, nullable: true)]
    private ?string $access = 'a';

    #[ORM\Column(name: 'adresse_ligne1', length: 38, nullable: true)]
    private ?string $address1 = null;

    #[ORM\Column(name: 'adresse_ligne2', length: 38, nullable: true)]
    private ?string $address2 = null;

    #[ORM\Column(name: 'adresse_ligne3', length: 38, nullable: true)]
    private ?string $address3 = null;

    #[ORM\Column(name: 'cp', length: 5, nullable: true)]
    private ?string $postalCode = null;

    #[ORM\Column(name: 'ville', length: 50, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(name: 'pays', length: 50, nullable: true)]
    private ?string $country = null;

    #[ORM\Column(name: 'tel', length: 25, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 25, nullable: true)]
    private ?string $fax = null;

    public function __construct(SiteDetails $details)
    {
        $this->configure($details);
    }

    public function configure(SiteDetails $details): void
    {
        $this->code = StoredText::encode(mb_strtoupper($details->code), 10);
        $this->name = StoredText::encode($details->name, 50);
        $this->access = $details->isRestricted ? 'r' : 'a';
        $this->address1 = StoredText::encode($details->address1, 38);
        $this->address2 = StoredText::encode($details->address2, 38);
        $this->address3 = StoredText::encode($details->address3, 38);
        $this->postalCode = StoredText::encode($details->postalCode, 5);
        $this->city = StoredText::encode(mb_strtoupper($details->city), 50);
        $this->country = StoredText::encode(mb_strtoupper($details->country), 50);
        $this->phone = StoredText::encode($details->phone, 25);
        $this->fax = StoredText::encode($details->fax, 25);
    }

    public function details(): SiteDetails
    {
        return new SiteDetails(
            code: StoredText::decode($this->code),
            name: $this->name(),
            isRestricted: $this->isRestricted(),
            address1: StoredText::decode($this->address1),
            address2: StoredText::decode($this->address2),
            address3: StoredText::decode($this->address3),
            postalCode: StoredText::decode($this->postalCode),
            city: StoredText::decode($this->city),
            country: StoredText::decode($this->country),
            phone: StoredText::decode($this->phone),
            fax: StoredText::decode($this->fax),
        );
    }

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return StoredText::decode($this->name);
    }

    public function isRestricted(): bool
    {
        return 'r' === $this->access;
    }
}
