<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Text\StoredText;
use Doctrine\ORM\Mapping as ORM;

/** Champ ajouté par l'administrateur aux réservations d'un domaine. */
#[ORM\Entity]
#[ORM\Table(name: 'overload')]
class CustomField
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(name: 'id_area')]
    private int $areaId;

    #[ORM\Column(name: 'fieldname', length: 55)]
    private string $name;

    #[ORM\Column(name: 'fieldtype', length: 25)]
    private string $type = 'text';

    /** Choix séparés par « | » ; un « & » marque ceux qui sont proposés d'office. */
    #[ORM\Column(name: 'fieldlist', type: 'text')]
    private string $choices = '';

    #[ORM\Column(name: 'obligatoire', length: 1)]
    private string $required = 'n';

    #[ORM\Column(name: 'affichage', length: 1)]
    private string $shownInPlanning = 'n';

    #[ORM\Column(name: 'confidentiel', length: 1)]
    private string $confidential = 'n';

    #[ORM\Column(name: 'overload_mail', length: 1)]
    private string $shownInMails = 'n';

    /** Adresses à prévenir quand ce champ est rempli, séparées par « ; ». */
    #[ORM\Column(name: 'mail_spec', type: 'text')]
    private string $notifiedEmails = '';

    public function __construct(int $areaId, CustomFieldDetails $details)
    {
        $this->areaId = $areaId;
        $this->configure($details);
    }

    public function configure(CustomFieldDetails $details): void
    {
        $flag = static fn (bool $isOn): string => $isOn ? 'y' : 'n';
        $this->name = StoredText::encode($details->name, 55);
        $this->type = $details->type->value;
        $this->choices = StoredText::encode($details->choices);
        $this->required = $flag($details->isRequired);
        $this->shownInPlanning = $flag($details->isShownInPlanning);
        $this->shownInMails = $flag($details->isShownInMails);
        $this->confidential = $flag($details->isConfidential);
        $this->notifiedEmails = StoredText::encode($details->notifiedEmails);
    }

    public function details(): CustomFieldDetails
    {
        return new CustomFieldDetails(
            name: $this->name(),
            type: $this->type(),
            choices: StoredText::decode($this->choices),
            isRequired: $this->isRequired(),
            isShownInPlanning: $this->isShownInPlanning(),
            isShownInMails: $this->isShownInMails(),
            isConfidential: $this->isConfidential(),
            notifiedEmails: StoredText::decode($this->notifiedEmails),
        );
    }

    public function id(): int
    {
        return $this->id;
    }

    public function areaId(): int
    {
        return $this->areaId;
    }

    public function name(): string
    {
        return StoredText::decode($this->name);
    }

    public function type(): CustomFieldType
    {
        return CustomFieldType::tryFrom($this->type) ?? CustomFieldType::Text;
    }

    public function isRequired(): bool
    {
        return 'y' === $this->required;
    }

    /** @return list<string> pour une liste ou des cases à cocher */
    public function choices(): array
    {
        return array_map(static fn (string $choice): string => trim($choice, '&'), $this->rawChoices());
    }

    /** @return list<string> */
    public function defaultChoices(): array
    {
        return array_values(array_map(
            static fn (string $choice): string => trim($choice, '&'),
            array_filter($this->rawChoices(), static fn (string $choice): bool => str_starts_with($choice, '&')),
        ));
    }

    public function isShownInPlanning(): bool
    {
        return 'y' === $this->shownInPlanning;
    }

    public function isShownInMails(): bool
    {
        return 'y' === $this->shownInMails;
    }

    /** @return list<string> */
    public function notifiedEmails(): array
    {
        $emails = array_map(trim(...), explode(';', StoredText::decode($this->notifiedEmails)));

        return array_values(array_filter($emails, static fn (string $email): bool => str_contains($email, '@')));
    }

    /** Visible des seuls administrateurs du domaine. */
    public function isConfidential(): bool
    {
        return 'y' === $this->confidential;
    }

    /** @return list<string> */
    private function rawChoices(): array
    {
        $choices = array_map(trim(...), explode('|', StoredText::decode($this->choices)));

        return array_values(array_filter($choices, static fn (string $choice): bool => '' !== $choice));
    }
}
