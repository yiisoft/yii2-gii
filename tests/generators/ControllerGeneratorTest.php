<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\gii\generators;

use PHPUnit\Framework\Attributes\DataProvider;
use Yii;
use yii\gii\CodeFile;
use yii\gii\generators\controller\Generator as ControllerGenerator;
use yii\helpers\FileHelper;
use yiiunit\gii\GiiTestCase;

/**
 * ControllerGeneratorTest checks that Gii controller generator produces valid results
 */
final class ControllerGeneratorTest extends GiiTestCase
{
    /** @return list<array{string, list<string>}> */
    public static function controllerData(): array
    {
        return [
            ['\app\runtime\controllers\ProductController', ['ProductController.php', 'index.php']],
            ['app\runtime\controllers\ProductController', ['ProductController.php', 'index.php']],
        ];
    }

    /** @param list<string> $expectedNames */
    #[DataProvider('controllerData')]
    public function testSimpleWithNamespace(string $controllerClass, array $expectedNames): void
    {
        FileHelper::createDirectory(Yii::getAlias('@app/runtime/controllers'));

        $generator = new ControllerGenerator();
        $generator->template = 'default';
        $generator->controllerClass = $controllerClass;

        $valid = $generator->validate();
        self::assertTrue($valid, print_r($generator->getErrors(), true));

        $files = $generator->generate();
        $fileNames = array_map(static fn (CodeFile $file): string => basename($file->path), $files);
        sort($fileNames);
        self::assertSame($expectedNames, $fileNames);
    }
}
