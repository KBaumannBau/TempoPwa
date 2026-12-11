<?php

declare(strict_types=1);

namespace App\Authorization\Infrastructure\Security;

use App\Authorization\Application\AccessDecider;
use App\Authorization\Domain\Permission;
use App\Authorization\Domain\Target;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Checks the rights table in API operations (docs/rights.md):
 * - is_granted('payroll.hours') or is_granted('costs.view', Target::site($id)) for a permission,
 * - is_granted('action:createSite') or is_granted('action:assign', [$siteId]) for a business operation.
 *
 * @extends Voter<string, Target|list<string>|null>
 */
final class PermissionVoter extends Voter
{
    public const ACTION_PREFIX = 'action:';

    public function __construct(private readonly AccessDecider $decider, private readonly CurrentActor $actors)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, self::ACTION_PREFIX) || Permission::tryFrom($attribute) !== null;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $actor = $this->actors->of($token->getUser());
        if ($actor === null) {
            return false;
        }

        if (str_starts_with($attribute, self::ACTION_PREFIX)) {
            $siteIds = \is_array($subject) ? array_values(array_filter($subject, 'is_string')) : [];

            return $this->decider->canAct($actor, substr($attribute, \strlen(self::ACTION_PREFIX)), $siteIds);
        }

        return $this->decider->can($actor, Permission::from($attribute), $subject instanceof Target ? $subject : null);
    }
}
