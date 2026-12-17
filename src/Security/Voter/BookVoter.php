<?php

namespace App\Security\Voter;

use App\Entity\Book;
use App\Entity\User;
use App\Security\BookPermission;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class BookVoter extends Voter
{
    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return BookPermission::tryFrom($attribute) !== null
            && $subject instanceof Book;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            $vote?->addReason('The user must be logged in to access this resource.');

            return false;
        }

        /** @var Book $subject */
        return match (BookPermission::from($attribute)) {
            BookPermission::EDIT_DETAILS => $this->canEditDetails($subject, $user, $token),
            BookPermission::CHANGE_AVAILABILITY => $this->authorizationChecker->isGranted('ROLE_LIBRARIAN'),
        };
    }

    private function canEditDetails(Book $book, User $user, TokenInterface $token): bool
    {
    
        if ($this->authorizationChecker->isGranted('ROLE_LIBRARIAN')) {
            return true;
        }

        return $book->getAddedBy() === $user;
    }
}