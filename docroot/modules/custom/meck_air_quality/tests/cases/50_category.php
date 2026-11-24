<?php
check('block picker category AQ Widgets, plugin ID preserved', function () {
  $s = file_get_contents(dirname(__DIR__, 2) . '/src/Plugin/Block/AirQualityBlock.php');
  eq(str_contains($s, "category: new TranslatableMarkup('AQ Widgets')"), true);
  eq(str_contains($s, "id: 'meck_air_quality'"), true);
});
