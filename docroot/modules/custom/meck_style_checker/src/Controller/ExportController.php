<?php

namespace Drupal\meck_style_checker\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads the County rules as CSV.
 */
class ExportController extends ControllerBase {

  /**
   * CSV of the current rules.
   */
  public function export(): Response {
    $rules = (array) $this->config('meck_style_checker.settings')->get('rules');
    $fh = fopen('php://temp', 'r+');
    fputcsv($fh, ['find', 'replace', 'why', 'whole_word', 'match_case', 'first_reference'], ',', '"', '\\');
    foreach ($rules as $r) {
      fputcsv($fh, [
        $r['find'], $r['replace'], $r['why'],
        !empty($r['whole_word']) ? 'yes' : 'no',
        !empty($r['match_case']) ? 'yes' : 'no',
        !empty($r['first_reference']) ? 'yes' : 'no',
      ], ',', '"', '\\');
    }
    rewind($fh);
    $csv = stream_get_contents($fh);
    fclose($fh);
    $response = new Response("\xEF\xBB\xBF" . $csv);
    $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
    $response->headers->set('Content-Disposition', 'attachment; filename="county-style-rules.csv"');
    $response->headers->set('Cache-Control', 'no-store');
    return $response;
  }

}
