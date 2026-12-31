<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\gii;

use yii\gii\CodeFile;

final class CodeFileTest extends TestCase
{
    public function testDiffShowsOldAndNewLines(): void
    {
        $path = __DIR__ . '/data/templates/custom/model.php';
        $file = new CodeFile($path, '<new>');
        $diff = $file->diff();

        self::assertIsString($diff);
        self::assertStringContainsString('<td class="Left"><span>&lt;?php</span></td>', $diff);
        self::assertStringContainsString('<td class="Right"><span>&lt;new&gt;</span></td>', $diff);
    }
}
