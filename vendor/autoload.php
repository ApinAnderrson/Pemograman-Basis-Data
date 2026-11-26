<?php

require_once __DIR__ . '/composer/ClassLoader.php';

$loader = new Composer\Autoload\ClassLoader(__DIR__);
foreach (require __DIR__ . '/composer/autoload_psr4.php' as $prefix => $paths) {
    $loader->setPsr4($prefix, $paths);
}
foreach (require __DIR__ . '/composer/autoload_namespaces.php' as $prefix => $paths) {
    $loader->set($prefix, $paths);
}
$loader->addClassMap(require __DIR__ . '/composer/autoload_classmap.php');
$loader->register();
foreach (require __DIR__ . '/composer/autoload_files.php' as $path) {
    require_once $path;
}

return $loader;
