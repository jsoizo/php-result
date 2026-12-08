<?php

declare(strict_types=1);

namespace Jsoizo\Result\PHPStan\Rules;

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\Success;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * Ensures match expressions on Result types are exhaustive.
 *
 * @implements Rule<Match_>
 */
final class ResultMatchExhaustivenessRule implements Rule
{
    public function getNodeType(): string
    {
        return Match_::class;
    }

    /**
     * @param Match_ $node
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $resultVariables = $this->findResultVariables($node, $scope);

        if ($resultVariables === []) {
            return [];
        }

        $errors = [];
        foreach ($resultVariables as $varName => $entryType) {
            $error = $this->checkExhaustiveness($node, $scope, $varName, $entryType);
            if ($error !== null) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    /**
     * @return array<string, Type>
     */
    private function findResultVariables(Match_ $node, Scope $scope): array
    {
        $resultVars = [];
        $resultType = new ObjectType(Result::class);

        foreach ($node->arms as $arm) {
            if ($arm->conds === null) {
                continue;
            }

            foreach ($arm->conds as $cond) {
                if (!$cond instanceof Instanceof_) {
                    continue;
                }

                if (!$cond->class instanceof Name) {
                    continue;
                }

                $className = $scope->resolveName($cond->class);
                if ($className !== Success::class && $className !== Failure::class) {
                    continue;
                }

                $varType = $scope->getType($cond->expr);
                if (!$resultType->isSuperTypeOf($varType)->yes()) {
                    continue;
                }

                $varName = $this->getExpressionKey($cond->expr);
                if ($varName !== null) {
                    $resultVars[$varName] = $varType;
                }
            }
        }

        return $resultVars;
    }

    private function checkExhaustiveness(Match_ $node, Scope $scope, string $varName, Type $entryType): ?IdentifierRuleError
    {
        $hasSuccess = (new ObjectType(Success::class))->isSuperTypeOf($entryType)->no();
        $hasFailure = (new ObjectType(Failure::class))->isSuperTypeOf($entryType)->no();
        $hasDefault = false;
        $reassigned = false;

        foreach ($node->arms as $arm) {
            if ($arm->conds === null) {
                $hasDefault = true;
                break;
            }

            foreach ($arm->conds as $cond) {
                if ($reassigned || ($hasSuccess && $hasFailure)) {
                    break;
                }

                if ($this->assignsVariable($cond, $varName)) {
                    $reassigned = true;
                    break;
                }

                if (!$cond instanceof Instanceof_) {
                    continue;
                }

                if ($this->getExpressionKey($cond->expr) !== $varName) {
                    continue;
                }

                if (!$cond->class instanceof Name) {
                    continue;
                }

                $className = $scope->resolveName($cond->class);

                if ($className === Success::class) {
                    $hasSuccess = true;
                } elseif ($className === Failure::class) {
                    $hasFailure = true;
                }
            }
        }

        if ($hasDefault || ($hasSuccess && $hasFailure)) {
            return null;
        }

        if ($reassigned) {
            return RuleErrorBuilder::message(
                sprintf('Cannot verify Result match exhaustiveness because %s is reassigned in an arm condition.', $varName)
            )
                ->identifier('jsoizo.resultMatchNotExhaustive')
                ->build();
        }

        $missing = [];
        if (!$hasSuccess) {
            $missing[] = 'Success';
        }
        if (!$hasFailure) {
            $missing[] = 'Failure';
        }

        return RuleErrorBuilder::message(
            sprintf(
                'Match expression on Result type is not exhaustive. Missing: %s.',
                implode(', ', $missing)
            )
        )
            ->identifier('jsoizo.resultMatchNotExhaustive')
            ->build();
    }

    private function assignsVariable(Node $node, string $varName): bool
    {
        if ($node instanceof FunctionLike) {
            return false;
        }

        if (($node instanceof Assign || $node instanceof AssignOp || $node instanceof AssignRef)
            && $this->getExpressionKey($node->var) === $varName
        ) {
            return true;
        }

        foreach ($node->getSubNodeNames() as $name) {
            $children = $node->{$name};
            foreach (is_array($children) ? $children : [$children] as $child) {
                if ($child instanceof Node && $this->assignsVariable($child, $varName)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function getExpressionKey(Node\Expr $expr): ?string
    {
        if ($expr instanceof Variable && is_string($expr->name)) {
            return '$' . $expr->name;
        }

        return null;
    }
}
