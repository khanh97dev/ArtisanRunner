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

composer.json
```json
"repositories": [
        {
            "url": "https://kai.t:61a4bad27f0a7d0c988963ebe3ce6ee1de193d7b@gitea.nswteam.net/kai.t/ArtisanRunner.git",
            "type": "vcs"
        }
    ],
```
cmd
```
compose require kai/artisanrunner:dev-main
```