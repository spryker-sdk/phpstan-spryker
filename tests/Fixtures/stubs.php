<?php

declare(strict_types=1);

// Minimal stubs for framework/ORM symbols the rules reflect on. Scanned (not analysed) by the
// rule tests via tests/rule-test.neon so fixtures can extend/implement realistic base types.

namespace Spryker\Shared\Kernel\Transfer {
    abstract class AbstractTransfer
    {
    }
}

namespace Spryker\Zed\Kernel\Communication\Controller {
    class AbstractGatewayController
    {
    }
}

namespace Generated\Shared\Transfer {
    class CommentTransfer extends \Spryker\Shared\Kernel\Transfer\AbstractTransfer
    {
    }
}

namespace Orm\Zed\Comment\Persistence {
    class SpyComment
    {
        public function save(): int
        {
            return 0;
        }

        public function delete(): void
        {
        }
    }
}

namespace Symfony\Component\Serializer {
    interface SerializerInterface
    {
    }
}

namespace ApiPlatform\Metadata {
    class Operation
    {
    }
}

namespace ApiPlatform\State {
    interface ProviderInterface
    {
    }

    interface ProcessorInterface
    {
    }
}

namespace Propel\Runtime\ActiveQuery {
    class Criteria
    {
        public const string ISNULL = 'IS NULL';

        public function add(mixed $column, mixed $value = null, mixed $comparison = null): static
        {
            return $this;
        }

        public function addAnd(mixed $column, mixed $value = null, mixed $comparison = null): static
        {
            return $this;
        }
    }

    class ModelCriteria extends Criteria
    {
        public function update(array $values, mixed $connection = null, bool $forceIndividualSaves = false): int
        {
            return 0;
        }

        public function where(string $clause, mixed $value = null, ?int $bindingType = null): static
        {
            return $this;
        }
    }
}

namespace Orm\Zed\FixtureCompany\Persistence {
    class SpyFixtureCompanyQuery extends \Propel\Runtime\ActiveQuery\ModelCriteria
    {
        public static function create(): static
        {
            return new static();
        }

        public function filterByStatus(string $status): static
        {
            return $this;
        }

        public function filterByIdFixtureCompany(int $id): static
        {
            return $this;
        }
    }

    class SpyFixtureCompany
    {
        public function setStatus(string $status): static
        {
            return $this;
        }

        public function save(): int
        {
            return 0;
        }
    }
}

namespace Orm\Zed\FixtureCompany\Persistence\Map {
    class SpyFixtureCompanyTableMap
    {
        public const string COL_STATUS = 'spy_fixture_company.status';

        public const string COL_NAME = 'spy_fixture_company.name';

        public const string COL_PARAMS = 'spy_fixture_company.params';
    }
}
