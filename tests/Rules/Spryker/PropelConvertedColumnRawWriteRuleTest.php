<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace SprykerSdk\PHPStanSpryker\Test\Rules\Spryker;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use SprykerSdk\PHPStanSpryker\Rules\Spryker\PropelConvertedColumnRawWriteRule;
use SprykerSdk\PHPStanSpryker\Rules\Spryker\PropelSchemaConvertedColumns;

/**
 * @extends \PHPStan\Testing\RuleTestCase<\SprykerSdk\PHPStanSpryker\Rules\Spryker\PropelConvertedColumnRawWriteRule>
 */
class PropelConvertedColumnRawWriteRuleTest extends RuleTestCase
{
    private const string UPDATE_ALTERNATIVE = 'the entity setter set%s() and save, or pass true as the third argument, which saves through the entity setters';

    /**
     * @return \PHPStan\Rules\Rule<\PhpParser\Node\Expr\MethodCall>
     */
    protected function getRule(): Rule
    {
        return new PropelConvertedColumnRawWriteRule(new PropelSchemaConvertedColumns(
            ['Fixtures/PropelConvertedColumnRawWriteRule/schema/*.schema.xml'],
            dirname(__DIR__, 2),
        ));
    }

    /**
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../rule-test.neon'];
    }

    public function testGivenWritesOfConvertedColumnsWhenAnalysedThenErrorsAreReported(): void
    {
        // Arrange
        $fixture = __DIR__ . '/../../Fixtures/PropelConvertedColumnRawWriteRule/FixtureWriter.php';

        // Act & Assert
        $this->analyse([$fixture], [
            [$this->buildUpdateMessage('spy_fixture_company.status', 'ENUM', 'the index of its value', 'Status'), 16],
            [$this->buildUpdateMessage('spy_fixture_company.params', 'ARRAY', 'a "| a | b |" string', 'Params'), 22],
            [$this->buildUpdateMessage('spy_fixture_company.flags', 'SET', 'a bitmask', 'FeatureFlags'), 23],
            [$this->buildCriteriaMessage('spy_fixture_company.status', 'ENUM', 'the index of its value', 'add', 'Status'), 40],
            [$this->buildCriteriaMessage('spy_fixture_company.status', 'ENUM', 'the index of its value', 'add', 'Status'), 44],
            [str_replace('add()', 'where() with a binding type', $this->buildCriteriaMessage('spy_fixture_company.status', 'ENUM', 'the index of its value', 'add', 'Status')), 55],
        ]);
    }

    private function buildUpdateMessage(string $column, string $type, string $storedAs, string $phpName): string
    {
        return sprintf(
            '%s is a Propel %s column stored as %s; update() writes the raw value and skips the conversion (fails on PostgreSQL). Use %s.',
            $column,
            $type,
            $storedAs,
            sprintf(static::UPDATE_ALTERNATIVE, $phpName),
        );
    }

    private function buildCriteriaMessage(string $column, string $type, string $storedAs, string $method, string $phpName): string
    {
        return sprintf(
            '%s is a Propel %s column stored as %s; %s() writes the raw value and skips the conversion (fails on PostgreSQL). Use the generated query filterBy%s().',
            $column,
            $type,
            $storedAs,
            $method,
            $phpName,
        );
    }
}
