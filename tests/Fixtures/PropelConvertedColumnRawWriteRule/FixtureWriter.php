<?php

declare(strict_types=1);

namespace Pyz\Zed\FixtureModule;

use Orm\Zed\FixtureCompany\Persistence\Map\SpyFixtureCompanyTableMap;
use Orm\Zed\FixtureCompany\Persistence\SpyFixtureCompany;
use Orm\Zed\FixtureCompany\Persistence\SpyFixtureCompanyQuery;
use Propel\Runtime\ActiveQuery\Criteria;

class FixtureWriter
{
    public function updateEnum(): void
    {
        SpyFixtureCompanyQuery::create()->filterByIdFixtureCompany(1)->update(['Status' => 'pending']);
    }

    public function updateArrayAndSetWithPhpName(): void
    {
        SpyFixtureCompanyQuery::create()->update([
            'Params' => ['a'],
            'FeatureFlags' => 1,
        ]);
    }

    public function updateUnconvertedColumns(): void
    {
        SpyFixtureCompanyQuery::create()->update(['IsActive' => true, 'FkParentFixtureCompany' => null, 'Name' => 'x']);
    }

    public function updateThroughEntitySetters(): void
    {
        SpyFixtureCompanyQuery::create()->update(['Status' => 'pending'], null, true);
    }

    public function addEnumCondition(): void
    {
        $query = SpyFixtureCompanyQuery::create();
        $query->add(SpyFixtureCompanyTableMap::COL_STATUS, 'pending');
        $query->addAnd(SpyFixtureCompanyTableMap::COL_PARAMS, ['a'], Criteria::ISNULL);
        $query->add(SpyFixtureCompanyTableMap::COL_STATUS, null);
        $query->add(SpyFixtureCompanyTableMap::COL_NAME, 'x');
        (new Criteria())->add('spy_fixture_company.status', 'approved');
    }

    public function convertedPaths(): void
    {
        (new SpyFixtureCompany())->setStatus('pending')->save();
        SpyFixtureCompanyQuery::create()->filterByStatus('pending')->where('Status = ?', 'pending');
    }

    public function whereWithBindingType(): void
    {
        SpyFixtureCompanyQuery::create()->where('spy_fixture_company.status = ?', 'pending', 2);
        SpyFixtureCompanyQuery::create()->where('spy_fixture_company.name = ?', 'x', 2);
    }
}
