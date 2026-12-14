<?php
// Measure the real CLI child process exercised by the integration tests.
use SebastianBergmann\CodeCoverage\CodeCoverage;
use SebastianBergmann\CodeCoverage\Driver\Selector;
use SebastianBergmann\CodeCoverage\Filter;
use SebastianBergmann\CodeCoverage\Report\Clover;

require_once __DIR__ . "/../../../vendor/autoload.php";
$directory = getenv("DEPLOY_CLI_COVERAGE_DIR");
if(!$directory || !extension_loaded("xdebug")) {
	return;
}
$filter = new Filter();
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . "/../../../src"));
foreach($files as $file) {
	if($file->isFile() && $file->getExtension() === "php") {
		$filter->includeFile($file->getPathname());
	}
}
$coverage = new CodeCoverage((new Selector())->forLineCoverage($filter), $filter);
$coverage->start("deployment-cli");
register_shutdown_function(static function() use ($coverage, $directory):void {
	$coverage->stop();
	if(!is_dir($directory)) {
		mkdir($directory, 0700, true);
	}
	$reportDirectory = "$directory/cli-" . bin2hex(random_bytes(8));
	mkdir($reportDirectory, 0700);
	(new Clover())->process($coverage, "$reportDirectory/clover.xml");
});
