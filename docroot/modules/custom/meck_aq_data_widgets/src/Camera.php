<?php
namespace Drupal\meck_aq_data_widgets;
/** Fixed source images and descriptions checked against the county references. */
final class Camera {
 public static function defaults():array{return [
 'ready'=>TRUE,
 'image'=>'https://mecksusftp001.blob.core.windows.net/airquality/visibility_images/current_visibility_image.jpg',
 'good_image'=>'https://mecknc.widen.net/content/wp53ujqwqm/web/Air-Monitoring-%20Good%20AQ%20Image',
 'landmark_image'=>'https://mecknc.widen.net/content/u6qhympw8w/web/Air-Monitoring-Landmarks%20Image',
 'viewpoint'=>'Camera view toward the Charlotte skyline.',
 'landmarks'=>'County landmark reference labels: Capital Towers, 0.8 miles; Duke Energy Center, 5.6 miles; Vue Building, 6.1 miles; Bank of America Center, 5.8 miles; ABB Tower, 17.2 miles. These are labels in the reference image, not claims that each landmark is visible now.',
 'good_alt'=>'Charlotte skyline reference photograph; description follows.',
 'landmark_alt'=>'Charlotte skyline with five labeled landmarks and distances; description follows.',
 'reference_scene'=>'The reference photograph shows the Charlotte skyline beyond a broad band of trees. Low office buildings and trees occupy the foreground, with a larger building partly visible at the left edge and open sky above the skyline.',
 'reference_purpose'=>'These static references help readers compare the fixed camera scene and identify the labeled landmarks. The labels do not establish a numeric visibility threshold, an AQI reading, or which landmarks are visible in the current camera image.',
 'reference_overlay'=>'Both reference images print the overlay "Mecklenburg County Air Quality 2025-05-19 09:59:57". The timezone is not supplied. This historical reference overlay is not a current observation.',
 'landmark_intro'=>'Black labels and leader lines identify five features. In left-to-right order of the features in the photograph, the printed labels and distances are:',
 'landmark_details'=>[
  'Capital Towers — 0.8 miles: at the far left; the line points to a foreground building partly visible at the left edge.',
  'Duke Energy Center — 5.6 miles: left of center; the line points to a tower with a sloping, pointed roof in the main skyline cluster.',
  'Vue Building — 6.1 miles: near the center; the line points to a building in the main cluster, to the right of the labeled Duke Energy Center.',
  'Bank of America Center — 5.8 miles: farther right in the main skyline cluster; the line points to one of its tallest towers.',
  'ABB Tower — 17.2 miles: at the far right; the line points to a small distant feature on the horizon beyond the main skyline cluster.',
 ],
 'good_description'=>'County good-conditions reference: Charlotte skyline rises above a wooded foreground and low office buildings. This is a reference photograph, not the current camera image.',
 'equivalent'=>'The reference images and landmark descriptions below do not indicate current visibility.',
 'equivalent_source'=>'',
 ];}
}
