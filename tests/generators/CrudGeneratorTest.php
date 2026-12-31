<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\gii\generators;

use PHPUnit\Framework\Attributes\TestWith;
use yii\db\ColumnSchema;
use yii\gii\generators\crud\Generator;
use yiiunit\gii\TestCase;

final class CrudGeneratorTest extends TestCase
{
    #[TestWith(['boolean', 'boolean', 'is_enabled', 'boolean'])]
    #[TestWith(['string', 'text', 'description', 'ntext'])]
    #[TestWith(['integer', 'integer', 'create_time', 'datetime'])]
    #[TestWith(['string', 'string', 'email_address', 'email'])]
    #[TestWith(['string', 'string', 'hourly', 'text'])]
    #[TestWith(['string', 'string', 'some_hourly_check', 'text'])]
    #[TestWith(['string', 'string', 'some_url', 'url'])]
    #[TestWith(['string', 'string', 'my_url_string', 'url'])]
    #[TestWith(['string', 'string', 'url_lalala', 'url'])]
    public function testGenerateColumnFormat(string $phpType, string $type, string $name, string $expected): void
    {
        $column = new ColumnSchema(compact('phpType', 'type', 'name'));
        self::assertSame($expected, (new Generator())->generateColumnFormat($column));
    }

    #[TestWith(['\app\controllers\TestController', 'test'])]
    #[TestWith(['\app\controllers\SomeTestController', 'some-test'])]
    #[TestWith(['\app\controllers\ATestController', 'a-test'])]
    #[TestWith(['\app\controllers\YoTestController', 'yo-test'])]
    #[TestWith(['\app\controllers\ABCTestController', 'a-b-c-test'])]
    #[TestWith(['\app\controllers\XYTestController', 'x-y-test'])]
    public function testGeneratedControllerId(string $controllerClass, string $expected): void
    {
        $generator = new Generator(['controllerClass' => $controllerClass]);
        self::assertSame($expected, $generator->getControllerID());
    }
}
