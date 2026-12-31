<?php

declare(strict_types=1);

/** @var yii\gii\generators\extension\Generator $generator */

echo "<?php\n";
?>

namespace <?= substr((string) $generator->namespace, 0, -1) ?>;

/**
 * This is just an example.
 */
class AutoloadExample extends \yii\base\Widget
{
    public function run()
    {
        return "Hello!";
    }
}
