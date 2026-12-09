<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace SprykerSdk\PHPStanSpryker\Rules\Spryker;

use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * Propel stores ENUM, ARRAY and SET columns in a converted form. Only the generated entity setters and the
 * generated query filterBy*() methods convert the value. This rule flags the write paths that skip it:
 *
 * - ModelCriteria::update() with a phpName key of such a column (not with $forceIndividualSaves, which uses setters).
 * - Criteria::add(), addAnd(), addOr(), addUsingAlias() and addCond() with a "table.column" name of such a column.
 *
 * - ModelCriteria::where() with a binding type and a raw "table.column" name. A where() clause with a phpName
 *   column ("Status = ?") is not flagged: Propel converts the value itself.
 * A value that is already converted by hand is flagged as well; suppress the line in that case.
 *
 * @implements \PHPStan\Rules\Rule<\PhpParser\Node\Expr\MethodCall>
 */
final class PropelConvertedColumnRawWriteRule implements Rule
{
    private const string GENERATED_QUERY_CLASS_PATTERN = '#^Orm\\\\.+\\\\(\w+)Query$#';

    private const string MODEL_CRITERIA_CLASS = 'Propel\Runtime\ActiveQuery\ModelCriteria';

    private const string CRITERIA_CLASS = 'Propel\Runtime\ActiveQuery\Criteria';

    /**
     * @var array<string, int>
     */
    private const array CRITERIA_METHOD_COLUMN_ARGUMENT_POSITIONS = ['add' => 0, 'addand' => 0, 'addor' => 0, 'addusingalias' => 0, 'addcond' => 1];

    /**
     * @var list<string>
     */
    private const array COMPARISONS_WITHOUT_VALUE = ['IS NULL', 'IS NOT NULL'];

    /**
     * @var array<string, string>
     */
    private const array TYPE_DESCRIPTIONS = [
        'ENUM' => 'the index of its value',
        'ARRAY' => 'a "| a | b |" string',
        'SET' => 'a bitmask',
    ];

    /**
     * Looks up the converted columns of the Propel schema files.
     */
    public function __construct(private readonly PropelSchemaConvertedColumns $schemaConvertedColumns)
    {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @param \PhpParser\Node\Expr\MethodCall $node
     *
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }

        $methodName = $node->name->toLowerString();
        if ($methodName === 'update') {
            return $this->checkUpdate($node, $scope);
        }

        if ($methodName === 'where') {
            return $this->checkWhere($node, $scope);
        }

        if (isset(static::CRITERIA_METHOD_COLUMN_ARGUMENT_POSITIONS[$methodName])) {
            return $this->checkCriteriaCondition($node, $scope, $methodName);
        }

        return [];
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function checkUpdate(MethodCall $node, Scope $scope): array
    {
        $arguments = $node->getArgs();
        if (!isset($arguments[0]) || !$arguments[0]->value instanceof Array_) {
            return [];
        }

        if (isset($arguments[2]) && $scope->getType($arguments[2]->value)->isTrue()->yes()) {
            return [];
        }

        $tablePhpName = $this->resolveTablePhpName($scope->getType($node->var)->getObjectClassNames());
        if ($tablePhpName === null) {
            return [];
        }

        $errors = [];
        foreach ($arguments[0]->value->items as $item) {
            if ($item->key === null) {
                continue;
            }

            foreach ($scope->getType($item->key)->getConstantStrings() as $keyType) {
                $column = $this->schemaConvertedColumns->findByPhpName($tablePhpName, $keyType->getValue());
                if ($column !== null) {
                    $errors[] = $this->buildError($column, 'update()', 'the entity setter set' . $keyType->getValue() . '() and save, or pass true as the third argument, which saves through the entity setters', $item->getStartLine());
                }
            }
        }

        return $errors;
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function checkCriteriaCondition(MethodCall $node, Scope $scope, string $methodName): array
    {
        $arguments = $node->getArgs();
        $columnPosition = static::CRITERIA_METHOD_COLUMN_ARGUMENT_POSITIONS[$methodName];
        if (!isset($arguments[$columnPosition]) || !(new ObjectType(static::CRITERIA_CLASS))->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        $valuePosition = $columnPosition + 1;
        if (isset($arguments[$valuePosition]) && $scope->getType($arguments[$valuePosition]->value)->isNull()->yes()) {
            return [];
        }

        $comparisonType = isset($arguments[$valuePosition + 1]) ? $scope->getType($arguments[$valuePosition + 1]->value) : null;
        foreach ($comparisonType?->getConstantStrings() ?? [] as $comparison) {
            if (in_array(strtoupper(trim($comparison->getValue())), static::COMPARISONS_WITHOUT_VALUE, true)) {
                return [];
            }
        }

        $errors = [];
        foreach ($scope->getType($arguments[$columnPosition]->value)->getConstantStrings() as $columnType) {
            [$tableName, $columnName] = array_pad(explode('.', $columnType->getValue(), 2), 2, '');
            $column = $this->schemaConvertedColumns->findByColumnName($tableName, $columnName);
            if ($column !== null) {
                $errors[] = $this->buildError($column, $methodName . '()', 'the generated query filterBy' . PropelSchemaConvertedColumns::toPhpName($columnName) . '()', $node->getStartLine());
            }
        }

        return $errors;
    }

    /**
     * Only a clause with a binding type and a raw "table.column" name writes the raw value.
     *
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function checkWhere(MethodCall $node, Scope $scope): array
    {
        $arguments = $node->getArgs();
        if (!isset($arguments[0], $arguments[2]) || !(new ObjectType(static::MODEL_CRITERIA_CLASS))->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        $errors = [];
        foreach ($scope->getType($arguments[0]->value)->getConstantStrings() as $clauseType) {
            preg_match_all('#\b([a-z][a-z0-9_]*)\.([a-z][a-z0-9_]*)\b#', $clauseType->getValue(), $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                $column = $this->schemaConvertedColumns->findByColumnName($match[1], $match[2]);
                if ($column !== null) {
                    $errors[] = $this->buildError($column, 'where() with a binding type', 'the generated query filterBy' . PropelSchemaConvertedColumns::toPhpName($match[2]) . '()', $node->getStartLine());
                }
            }
        }

        return $errors;
    }

    /**
     * @param list<string> $classNames
     */
    private function resolveTablePhpName(array $classNames): ?string
    {
        foreach ($classNames as $className) {
            if (preg_match(static::GENERATED_QUERY_CLASS_PATTERN, $className, $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * @param array<string, string> $column
     */
    private function buildError(array $column, string $writingMethod, string $alternative, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf(
            '%s.%s is a Propel %s column stored as %s; %s writes the raw value and skips the conversion (fails on PostgreSQL). Use %s.',
            $column['table'],
            $column['column'],
            $column['type'],
            static::TYPE_DESCRIPTIONS[$column['type']],
            $writingMethod,
            $alternative,
        ))
            ->line($line)
            ->identifier('sprykerSuite.propelConvertedColumnRawWrite')
            ->build();
    }
}
