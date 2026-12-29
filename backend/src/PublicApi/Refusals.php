<?php

declare(strict_types=1);

namespace App\PublicApi;

use App\Shared\Api\ApiProblem;

/** Traduit les refus de GRR, prévus pour ses propres écrans, en codes de l'API v1 que les applications connaissent déjà. */
final class Refusals
{
    /** Clé de traduction, puis état HTTP, code et message. */
    private const KNOWN = [
        'echec_authentification_ip' => [403, 'ip_not_allowed', 'Connexion interdite depuis cette adresse IP.'],
        'echec_authentification_horaire' => [403, 'outside_login_hours', 'Connexion interdite à cette heure.'],
        'msg_login3' => [403, 'login_disabled', 'Les connexions sont temporairement désactivées.'],
        'user_change_pwd_obligatoire' => [403, 'password_change_required', "Vous devez changer votre mot de passe depuis l'interface web avant d'utiliser l'API."],
        'compte_bloque_echecs' => [403, 'account_locked', "Identifiant bloqué temporairement depuis cette adresse après trop d'échecs de connexion : réessayez plus tard."],
        'connexion_a_grr_non_autorisee' => [401, 'account_disabled', 'Ce compte est inexistant ou désactivé.'],
        'double_auth_trop_demandes' => [429, 'too_many_attempts', "Trop de codes demandés ou d'essais : réessayez plus tard."],
        'double_auth_impossible' => [403, 'two_factor_unavailable', "Double authentification requise, mais aucun code ne peut être envoyé : contactez l'administrateur."],
        'double_auth_envoi_erreur' => [403, 'two_factor_unavailable', "Double authentification requise, mais aucun code ne peut être envoyé : contactez l'administrateur."],
        'double_auth_expire' => [401, 'two_factor_expired', "Demande expirée ou trop d'essais : reprenez la connexion."],
        'double_auth_incorrect' => [401, 'two_factor_invalid', 'Code incorrect.'],
        'booking_in_past' => [422, 'booking_in_past', 'Réservation dans le passé ou trop proche.'],
        'duree_max_resa_aera' => [422, 'max_duration_exceeded', 'Durée maximale de réservation dépassée pour ce domaine.'],
        'error_delais_max_resa_room' => [422, 'too_far_in_advance', 'Réservation trop éloignée dans le temps pour cette ressource.'],
        'error_delais_min_resa_room' => [422, 'too_late', 'Délai minimal avant la réservation non respecté.'],
        'error_heure_debut_fin' => [422, 'outside_opening_hours', 'Début ou fin en dehors des horaires du domaine.'],
        'error_begin_end_date' => [422, 'closed_day', 'Jour fermé à la réservation.'],
        'nobookings' => [422, 'closed_day', "Date en dehors de la période de réservation de l'établissement."],
        'required' => [422, 'validation_failed', 'Une information obligatoire dans ce domaine manque.'],
        'accessdeniedtoomanybooking' => [403, 'quota_exceeded', 'Nombre maximal de réservations atteint.'],
        'booking_room_out' => [403, 'booking_not_allowed', 'Vous ne pouvez pas réserver cette ressource.'],
        'error_qui_peut_reserver_pour' => [403, 'booking_for_others_not_allowed', 'Vous ne pouvez pas réserver pour une autre personne sur cette ressource.'],
        'sched_conflict' => [409, 'slot_unavailable', 'Le créneau est déjà réservé.'],
        'failed_to_acquire' => [503, 'busy', 'Serveur occupé, réessayez dans un instant.'],
    ];

    public static function of(ApiProblem $problem): PublicApiProblem
    {
        return self::named($problem->getMessage()) ?? new PublicApiProblem($problem->getStatusCode(), self::codeOf($problem->getStatusCode()), 'Demande refusée par GRR.');
    }

    public static function named(string $translationKey): ?PublicApiProblem
    {
        [$status, $code, $message] = self::KNOWN[$translationKey] ?? [null, '', ''];

        return match ($status) {
            null => null,
            401 => PublicApiProblem::unauthenticated($code, $message),
            default => new PublicApiProblem($status, $code, $message),
        };
    }

    /** Code des erreurs qui n'en ont pas de plus précis. */
    public static function codeOf(int $status): string
    {
        return match ($status) {
            400 => 'bad_request',
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            406 => 'not_acceptable',
            409 => 'conflict',
            415 => 'unsupported_media_type',
            422 => 'unprocessable',
            429 => 'too_many_requests',
            default => 'http_error',
        };
    }
}
