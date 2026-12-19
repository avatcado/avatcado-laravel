<?php

declare(strict_types=1);

// Verify the complete public archive and install only the versions already resolved for this test job.
[$script, $file, $root] = $argv;
$archive = new ZipArchive();
if ($archive->open($file, ZipArchive::CHECKCONS | ZipArchive::RDONLY) !== true) {
    throw new RuntimeException('Invalid package archive.');
}
$seen = [];
for ($index = 0; $index < $archive->numFiles; ++$index) {
    $path = $archive->getNameIndex($index);
    if (
        isset($seen[$path])
        || !preg_match(
            '#\A(?:composer\.json|LICENSE|[A-Z_]+\.md|(?:src|config|examples|lang)/(?:[A-Za-z]+/)*(?:\w+\.php)?)\z#',
            $path,
        )
    ) {
        throw new RuntimeException('Unexpected archive entry.');
    }
    $seen[$path] = true;
    $archive->getExternalAttributesIndex($index, $system, $attributes);
    if (($attributes >> 16 & 0170000) === 0120000) {
        throw new RuntimeException('Unexpected symbolic link.');
    }
    if (!str_ends_with($path, '/')) {
        if (!is_file($path) || $archive->getFromIndex($index) !== file_get_contents($path)) {
            throw new RuntimeException('Archive and source differ.');
        }
    }
}
$documents = ['composer.json', 'LICENSE', 'README.md', 'CHANGELOG.md'];
foreach ([...$documents, 'examples/demo.php', 'src/AvatcadoServiceProvider.php'] as $required) {
    if (!isset($seen[$required])) {
        throw new RuntimeException('Missing required package file.');
    }
}
foreach (['src', 'examples', 'config', 'lang'] as $folder) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder)) as $item) {
        if ($item->isFile() && !isset($seen[str_replace('\\', '/', $item->getPathname())])) {
            throw new RuntimeException('Missing source file.');
        }
    }
}
$package = json_decode($archive->getFromName('composer.json'), true, flags: JSON_THROW_ON_ERROR);
$archive->close();
if (
    $package['name'] !== 'avatcado/laravel'
    || $package['require']['avatcado/avatcado'] !== '^0.1.0'
    || isset($package['repositories']) || isset($package['version'])
) {
    throw new RuntimeException('Unexpected package metadata.');
}

$package['version'] = '0.1.0';
$package['dist'] = ['type' => 'zip', 'url' => 'file://' . realpath($file), 'shasum' => sha1_file($file)];
$lock = json_decode(file_get_contents('composer.test.lock'), true, flags: JSON_THROW_ON_ERROR);
$settings = json_decode(file_get_contents('composer.test.json'), true, flags: JSON_THROW_ON_ERROR);
$packages = array_column([...$lock['packages'], ...$lock['packages-dev']], null, 'name');
if (!isset($packages['laravel/framework'], $packages['avatcado/avatcado'])) {
    throw new RuntimeException('Install both the framework and the PHP SDK before running this check.');
}

$manifest = [
    'name' => 'example/integration-consumer',
    'require' => [
        $package['name'] => $package['version'],
        'laravel/framework' => $packages['laravel/framework']['version'],
    ],
    'repositories' => [
        ['type' => 'package', 'package' => [$package, ...array_values($packages)]],
        ['packagist.org' => false],
    ],
    'config' => $settings['config'],
];
file_put_contents($root . '/composer.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
