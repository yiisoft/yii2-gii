<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\gii\generators;

use yii\db\ActiveRecord;
use yii\db\TableSchema;

/**
 * @property string $type
 * @method bool isTypeClient()
 * @method bool isTypeConsignees()
 * @method string displayType()
 */
abstract class EnumModel extends ActiveRecord
{
    public static TableSchema $testTableSchema;

    #[\Override]
    public static function getTableSchema(): TableSchema
    {
        return self::$testTableSchema;
    }
}
