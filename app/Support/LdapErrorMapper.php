<?php

namespace App\Support;

use LdapRecord\Exceptions\ConstraintViolationException;
use LdapRecord\Exceptions\InsufficientAccessException;
use LdapRecord\LdapRecordException;

class LdapErrorMapper
{
    public const GENERIC_MESSAGE = 'Une erreur est survenue lors de la communication avec l\'annuaire. Contactez votre administrateur.';

    public const PASSWORD_POLICY_MESSAGE = 'Ce mot de passe est refusé par la politique de sécurité de l\'annuaire : il ne doit pas contenir votre nom ou votre identifiant, ni avoir déjà été utilisé. Choisissez-en un autre.';

    /**
     * Messages mappés depuis les codes d'erreur étendus AD (extrait du
     * "data XX" présent dans le message d'erreur LDAP, ex: 52e, 532, 533...).
     *
     * @see https://ldapwiki.com/wiki/Common%20Active%20Directory%20Bind%20Errors
     */
    private const MESSAGES = [
        '525' => 'Identifiant inconnu.',
        '52e' => 'Identifiant ou mot de passe invalide.',
        '530' => 'Connexion non autorisée à cette heure.',
        '531' => 'Connexion non autorisée depuis ce poste.',
        '532' => 'Le mot de passe a expiré.',
        '533' => 'Ce compte est désactivé, contactez votre administrateur.',
        '701' => 'Ce compte a expiré, contactez votre administrateur.',
        '773' => 'Le compte doit redéfinir son mot de passe.',
        '775' => 'Ce compte est verrouillé, contactez votre administrateur.',
    ];

    public static function toUserMessage(LdapRecordException $exception): string
    {
        if (static::isPasswordPolicyViolation($exception)) {
            return static::PASSWORD_POLICY_MESSAGE;
        }

        $code = static::extractDataCode($exception->getMessage());

        return $code !== null && isset(static::MESSAGES[$code])
            ? static::MESSAGES[$code]
            : static::GENERIC_MESSAGE;
    }

    /**
     * AD renvoie "Constraint violation" + diagnostic "0000052D" quand le
     * nouveau mot de passe enfreint la stratégie de mot de passe du domaine
     * (complexité, historique, longueur minimale, nom inclus...).
     */
    public static function isPasswordPolicyViolation(LdapRecordException $exception): bool
    {
        if ($exception instanceof ConstraintViolationException && $exception->causedByPasswordPolicy()) {
            return true;
        }

        $diagnostic = $exception->getDetailedError()?->getDiagnosticMessage() ?? '';

        return stripos($exception->getMessage().' '.$diagnostic, '0000052D') !== false;
    }

    /**
     * Erreur imputable à la configuration (droits du compte de service), pas
     * à l'utilisateur : à journaliser en erreur pour l'administrateur.
     */
    public static function isConfigurationError(LdapRecordException $exception): bool
    {
        return $exception instanceof InsufficientAccessException
            || stripos($exception->getMessage(), 'Insufficient access') !== false;
    }

    private static function extractDataCode(string $message): ?string
    {
        if (preg_match('/data\s+([0-9a-f]+)/i', $message, $matches)) {
            return strtolower($matches[1]);
        }

        return null;
    }
}
