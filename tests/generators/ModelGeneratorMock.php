<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\gii\generators;

use yii\db\TableSchema;
use yii\gii\generators\model\Generator;

/**
 * Just a mock for testing purposes.
 *
 * @author Sidney Lins slinstj@gmail.com
 */
class ModelGeneratorMock extends Generator
{
    #[\Override]
    public function defaultTemplate(): string
    {
        return dirname(__DIR__, 2) . '/src/generators/model/default';
    }

    public function publicGenerateClassName(string $tableName, ?bool $useSchemaName = null): string
    {
        return $this->generateClassName($tableName, $useSchemaName);
    }

    /** @return array<string, array{type: string, name: string, comment: string|null}> */
    public function publicGenerateProperties(TableSchema $table): array
    {
        return $this->generateProperties($table);
    }
}
