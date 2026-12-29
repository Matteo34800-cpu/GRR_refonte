<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Booking\Booking;
use App\Booking\BookingTime;

/** Décrit en HTML, pour l'historique, ce qu'une modification a changé. */
final class BookingChanges
{
    /** @var array<string, string> */
    private readonly array $before;

    public function __construct(private readonly Booking $booking, private readonly BookingTime $time)
    {
        $this->before = $this->describe();
    }

    /** À appeler après la modification. */
    public function toHtml(): string
    {
        $html = '';
        foreach ($this->describe() as $label => $value) {
            if ($value !== $this->before[$label]) {
                $html .= htmlspecialchars("$label: {$this->before[$label]} => $value").'<br>';
            }
        }

        return $html;
    }

    /** @return array<string, string> mêmes intitulés que l'ancienne version, dont l'historique reste lisible */
    private function describe(): array
    {
        $booking = $this->booking;

        return [
            'Heure début' => $this->time->local($booking->start())->format('d-m-Y H:i:s'),
            'Heure fin' => $this->time->local($booking->end())->format('d-m-Y H:i:s'),
            'Ressource' => $booking->room()->name(),
            'Beneficiaire' => $booking->beneficiaryLogin(),
            'Beneficiaire Ext' => trim($booking->externalBeneficiaryName().' '.$booking->externalBeneficiaryEmail()),
            'Nom' => $booking->title(),
            'Type' => $booking->typeLetter(),
            'Description' => $booking->description(),
            'Clé' => $booking->isKeyGiven() ? '1' : '0',
            'Statut' => $booking->isBorrowed() ? 'y' : '-',
            'Courrier' => $booking->isMailReceived() ? '1' : '0',
            'Nb participant max' => (string) $booking->maxParticipants(),
        ];
    }
}
