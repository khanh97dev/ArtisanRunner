```php
use ArtisanRunner\ArtisanRunner;

$commands = [
    'php artisan makefile1',
    'php artisan makefile2',
    'php artisan makefile3',
];

$runner = new ArtisanRunner($commands);
$runner->runAll();
```