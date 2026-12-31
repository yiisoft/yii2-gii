<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\gii;

use PHPUnit\Framework\Attributes\Group;
use yii\db\Connection;
use yii\helpers\FileHelper;

/**
 * GiiTestCase is the base class for all gii related test cases
 */
#[Group('gii')]
abstract class GiiTestCase extends TestCase
{
    protected string $driverName = 'sqlite';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        FileHelper::createDirectory(__DIR__ . '/runtime');

        $allConfigs = require(__DIR__ . '/data/config.php');

        $config = $allConfigs['databases'][$this->driverName];
        $pdo_database = 'pdo_' . $this->driverName;

        if (!extension_loaded('pdo') || !extension_loaded($pdo_database)) {
            self::markTestSkipped('pdo and ' . $pdo_database . ' extension are required.');
        }

        $app = $this->mockApplication([
            'components' => [
                'db' => [
                    'class' => $config['class'] ?? Connection::class,
                    'dsn' => $config['dsn'],
                    'username' => $config['username'] ?? null,
                    'password' => $config['password'] ?? null,
                ],
            ],
        ]);

        if (isset($config['fixture'])) {
            $sql = file_get_contents($config['fixture']);
            self::assertNotFalse($sql);
            $app->db->getMasterPdo()->exec($sql);
        }
    }
}
