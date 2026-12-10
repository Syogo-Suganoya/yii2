<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\caching;

use yii\caching\ArrayCache;
use yii\caching\DbQueryDependency;
use yii\caching\Dependency;
use yii\db\Query;
use yiiunit\framework\db\DatabaseTestCase;

class DbQueryDependencyTest extends DatabaseTestCase
{
    /**
     * {@inheritdoc}
     */
    protected $driverName = 'sqlite';

    /**
     * {@inheritdoc}
     */
    protected function setUp(): void
    {
        parent::setUp();

        $db = $this->getConnection(false);

        $db->createCommand()->createTable('dependency_item', [
            'id' => 'pk',
            'value' => 'string',
        ])->execute();

        $db->createCommand()->insert('dependency_item', ['value' => 'initial'])->execute();
    }

    public function testIsChanged(): void
    {
        $db = $this->getConnection(false);
        $cache = new ArrayCache();

        $dependency = new DbQueryDependency();
        $dependency->db = $db;
        $dependency->query = (new Query())
            ->select(['id'])
            ->from('dependency_item')
            ->orderBy(['id' => SORT_DESC])
            ->limit(1);
        $dependency->reusable = false;

        $dependency->evaluateDependency($cache);
        $this->assertFalse($dependency->isChanged($cache));

        $db->createCommand()->insert('dependency_item', ['value' => 'new'])->execute();

        $this->assertTrue($dependency->isChanged($cache));
    }

    /**
     * @depends testIsChanged
     */
    public function testCustomMethod(): void
    {
        $db = $this->getConnection(false);
        $cache = new ArrayCache();

        $dependency = new DbQueryDependency();
        $dependency->db = $db;
        $dependency->query = (new Query())
            ->from('dependency_item')
            ->andWhere(['value' => 'active']);
        $dependency->reusable = false;
        $dependency->method = 'exists';

        $dependency->evaluateDependency($cache);
        $this->assertFalse($dependency->isChanged($cache));

        $db->createCommand()->insert('dependency_item', ['value' => 'active'])->execute();

        $this->assertTrue($dependency->isChanged($cache));
    }

    /**
     * @depends testCustomMethod
     */
    public function testCustomMethodCallback(): void
    {
        $db = $this->getConnection(false);
        $cache = new ArrayCache();

        $dependency = new DbQueryDependency();
        $dependency->db = $db;
        $dependency->query = (new Query())
            ->from('dependency_item')
            ->andWhere(['value' => 'not exist']);
        $dependency->reusable = false;
        $dependency->method = function (Query $query, $db) {
            return $query->orWhere(['value' => 'initial'])->exists($db);
        };

        $dependency->evaluateDependency($cache);
        $this->assertFalse($dependency->isChanged($cache));

        $db->createCommand()->delete('dependency_item')->execute();

        $this->assertTrue($dependency->isChanged($cache));
    }

    /**
     * @depends testCustomMethod
     */
    public function testReusableAndCustomMethodCallback(): void
    {
        $db = $this->getConnection(false);
        $cache = new ArrayCache();

        $dependency = new DbQueryDependency();
        $dependency->db = $db;
        $dependency->query = (new Query())
            ->from('dependency_item')
            ->andWhere(['value' => 'not exist']);
        $dependency->reusable = true;
        $dependency->method = function (Query $query, $db) {
            return $query->orWhere(['value' => 'initial'])->exists($db);
        };

        $dependency->evaluateDependency($cache);
        $this->assertFalse($dependency->isChanged($cache));

        $db->createCommand()->delete('dependency_item')->execute();

        $this->assertTrue($dependency->isChanged($cache));
    }

    public function testReusableWithConnectionObject(): void
    {
        $db = $this->getConnection(false);
        $cache = new ArrayCache();
        $calls = new \stdClass();
        $calls->count = 0;
        $createDependency = static function ($db) use ($calls): DbQueryDependency {
            return new DbQueryDependency([
                'db' => $db,
                'query' => (new Query())->select(['id'])->from('dependency_item')->orderBy(['id' => SORT_DESC]),
                'method' => static function (Query $query, $db) use ($calls) {
                    $calls->count++;
                    return $query->scalar($db);
                },
                'reusable' => true,
            ]);
        };

        $dependency = $createDependency($db);
        $dependency->evaluateDependency($cache);
        $this->assertSame(1, $calls->count);

        // using the connection changes its state (quoted names cache, query cache info)
        $db->quoteTableName('{{%other_table}}');
        $db->quoteColumnName('other_column');
        (new Query())->from('dependency_item')->where(['value' => 'initial'])->all($db);
        $db->cache(static function ($db) {
            return (new Query())->from('dependency_item')->all($db);
        });

        $dependency2 = $createDependency($db);
        $dependency2->evaluateDependency($cache);
        $this->assertSame(1, $calls->count, 'reusable dependency data should be generated only once for the same connection');
        $this->assertSame($dependency->data, $dependency2->data);
        $this->assertFalse($dependency->isChanged($cache));
        $this->assertSame(1, $calls->count);

        // another connection object does not reuse the data
        $createDependency(clone $db)->evaluateDependency($cache);
        $this->assertSame(2, $calls->count);
    }

    protected function tearDown(): void
    {
        Dependency::resetReusableData();
        parent::tearDown();
    }
}
