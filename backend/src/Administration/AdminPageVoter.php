<?php

declare(strict_types=1);

namespace App\Administration;

use App\Access\CurrentAccess;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droit d'ouvrir une page de l'administration : #[IsGranted(AdminPage::Users->value)], ou #[IsGranted(AdminPageVoter::OPEN, 'argument')]
 * quand la page dépend d'un argument du contrôleur.
 *
 * @extends Voter<string, ?OpensAdminPage>
 */
final class AdminPageVoter extends Voter
{
    public const OPEN = 'ADMIN_PAGE_OPEN';

    public function __construct(private readonly AdminPages $pages, private readonly CurrentAccess $access)
    {
    }

    public function supportsAttribute(string $attribute): bool
    {
        return self::OPEN === $attribute || null !== AdminPage::tryFrom($attribute);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::OPEN === $attribute ? $subject instanceof OpensAdminPage : null !== AdminPage::tryFrom($attribute);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $page = AdminPage::tryFrom($attribute) ?? $subject?->page();

        return null !== $page && $this->pages->isOpen($page, $this->access->of($token->getUser()));
    }
}
