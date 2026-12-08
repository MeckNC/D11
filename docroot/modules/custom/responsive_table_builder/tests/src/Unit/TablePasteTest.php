<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_table_builder\Unit;

use Drupal\responsive_table_builder\TablePaste;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Tests parsing and cleaning of cells pasted from a spreadsheet.
 */
#[CoversClass(TablePaste::class)]
#[Group('responsive_table_builder')]
final class TablePasteTest extends TestCase {

  /**
   * Tab-separated text, as Excel and Google Sheets copy it.
   */
  public function testTabs(): void {
    $result = TablePaste::parse("No.\tPlayer\tHeight\r\n8\tGrayson Allen\t6' 3\"\r\n");
    $this->assertSame('tab', $result['delimiter']);
    $this->assertSame([
      ['No.', 'Player', 'Height'],
      ['8', 'Grayson Allen', "6' 3\""],
    ], $result['rows']);
  }

  /**
   * Comma-separated text is used when there are no tabs.
   */
  public function testCsv(): void {
    $result = TablePaste::parse("Name,Age\n\"Smith, Jo\",42\n\"Say \"\"hi\"\"\",7\n");
    $this->assertSame('comma', $result['delimiter']);
    $this->assertSame([
      ['Name', 'Age'],
      ['Smith, Jo', '42'],
      ['Say "hi"', '7'],
    ], $result['rows']);
  }

  /**
   * Quoted cells may contain tabs and line breaks (Excel quotes these).
   */
  public function testQuotedCells(): void {
    $result = TablePaste::parse("A\tB\n\"line one\r\nline two\"\t\"has\ttab\"\nx\t\"6' 3\"\"\"\n");
    $this->assertSame([
      ['A', 'B'],
      ['line one line two', 'has tab'],
      ['x', "6' 3\""],
    ], $result['rows']);
  }

  /**
   * Trailing empty rows and columns are dropped; ragged rows are padded.
   */
  public function testTrailingEmpty(): void {
    $result = TablePaste::parse("a\tb\t\t\nc\t\t\t\n\t\t\t\n\n");
    $this->assertSame([['a', 'b'], ['c', '']], $result['rows']);
    $this->assertSame([], TablePaste::parse("\t\t\n \n")['rows']);
    $this->assertSame([['a', ''], ['b', 'c']], TablePaste::parse("a\nb\tc")['rows']);
  }

  /**
   * Non-breaking, zero-width and other odd spaces.
   *
   * @param string $input
   *   Cell text.
   * @param string $expected
   *   Clean text.
   */
  #[DataProvider('providerCells')]
  public function testCleanCell(string $input, string $expected): void {
    $this->assertSame($expected, TablePaste::cleanCell($input));
  }

  /**
   * Data for testCleanCell().
   *
   * @return array<string, array{string, string}>
   *   Input and expected output.
   */
  public static function providerCells(): array {
    return [
      'nbsp' => ["\u{00A0}Grayson\u{00A0}\u{00A0}Allen\u{00A0}", 'Grayson Allen'],
      'nbsp entity' => ['Grayson&nbsp;Allen&#160;', 'Grayson Allen'],
      'narrow nbsp' => ["6\u{202F}ft", '6 ft'],
      'zero width' => ["Du\u{200B}ke\u{FEFF}\u{200D}", 'Duke'],
      'soft hyphen' => ["Char\u{00AD}lotte", 'Charlotte'],
      'collapse' => ["  a \t  b\n\nc  ", 'a b c'],
      'html bold style' => ['<b style="color:red;font-family:Calibri">Duke</b>', 'Duke'],
      'office span' => ['<span style=\'mso-spacerun:yes\'>&nbsp;</span>Miles<o:p></o:p> Bridges', 'Miles Bridges'],
      'style block' => ['<style>td{mso-number-format:"\@"}</style>Kentucky', 'Kentucky'],
      'script' => ['<script>alert(1)</script>Safe<img src=x onerror=alert(2)>', 'Safe'],
      'comment' => ['<!--[if gte mso 9]><xml>x</xml><![endif]-->UNC', 'UNC'],
      'entities' => ['Tom &amp; Jerry &lt;b&gt;', 'Tom & Jerry <b>'],
      'less than kept' => ['<5 years, a < b', '<5 years, a < b'],
      'formula kept' => ['=SUM(A1:A3)', '=SUM(A1:A3)'],
      'formula hyperlink kept' => ['=HYPERLINK("http://x","y")', '=HYPERLINK("http://x","y")'],
      'plus minus at' => ['+1 -2 @x', '+1 -2 @x'],
      'curly quotes kept' => ["\u{201C}Buzz\u{201D} isn\u{2019}t", "\u{201C}Buzz\u{201D} isn\u{2019}t"],
      'mojibake quotes' => ["isn\u{00E2}\u{20AC}\u{2122}t \u{00E2}\u{20AC}\u{201C} ok", "isn\u{2019}t \u{2013} ok"],
      'c1 smart quotes' => ["\u{0093}hi\u{0094}", "\u{201C}hi\u{201D}"],
      'accents emoji' => ['Nurkić 🐝 Ελλάδα', 'Nurkić 🐝 Ελλάδα'],
      'control chars' => ["a\x07b\x00c", 'abc'],
    ];
  }

  /**
   * Windows-1252 bytes (a CSV saved by old Excel) are converted to UTF-8.
   */
  public function testWindows1252(): void {
    $result = TablePaste::parse("Caf\xE9,\x93q\x94\n");
    $this->assertSame([["Caf\u{00E9}", "\u{201C}q\u{201D}"]], $result['rows']);
  }

  /**
   * Unsafe HTML in a paste never survives: no styles, handlers or scripts.
   *
   * 1.7.1: safe formatting (bold, real links) is kept; a javascript: link
   * keeps only its text.
   */
  public function testHtmlInjection(): void {
    $raw = "Player\tCollege\n<b style=\"background:yellow\">Miles</b>\t<a href=\"javascript:alert(1)\" onclick=\"x()\">Kentucky</a>\n";
    $rows = TablePaste::parse($raw)['rows'];
    $this->assertSame([['Player', 'College'], ['<b>Miles</b>', 'Kentucky']], $rows);
    foreach ($rows as $row) {
      foreach ($row as $cell) {
        $this->assertDoesNotMatchRegularExpression('/style|javascript|onclick|<script/i', $cell);
      }
    }
  }

  /**
   * 1.7.1: a pasted HTML table keeps links (exact hrefs), bold and lists.
   */
  public function testHtmlTable(): void {
    // Drupal's default allowed link protocols (system.filter:protocols).
    \Drupal\Component\Utility\UrlHelper::setAllowedProtocols(['http', 'https', 'ftp', 'news', 'nntp', 'tel', 'telnet', 'mailto', 'irc', 'ssh', 'sftp', 'webcal', 'rtsp']);
    $html = '<meta charset="utf-8"><table style="border:1px"><thead><tr><th>Form</th><th>Notes</th></tr></thead><tbody>'
      . '<tr><td><a href="https://mecknc.widen.net/s/abc123/permit-form" style="color:red" onclick="steal()">Permit form</a></td><td><strong>Due</strong> Jan. 5<br>Fee: $25</td></tr>'
      . '<tr><td>Contacts</td><td><ul><li>Air Quality</li><li><em>Email</em> <a href="mailto:aq@mecklenburgcountync.gov">aq@mecklenburgcountync.gov</a></li></ul></td></tr>'
      . '<tr><td><script>alert(1)</script>Plain   text </td><td><a href="/forms#asbestos">Asbestos</a></td></tr>'
      . '</tbody></table>';
    $result = TablePaste::parse($html);
    $this->assertSame('html', $result['delimiter']);
    $rows = $result['rows'];
    $this->assertSame(['Form', 'Notes'], $rows[0]);
    $this->assertSame('<a href="https://mecknc.widen.net/s/abc123/permit-form">Permit form</a>', $rows[1][0]);
    $this->assertSame('<strong>Due</strong> Jan. 5<br>Fee: $25', $rows[1][1]);
    $this->assertSame('<ul><li>Air Quality</li><li><em>Email</em> <a href="mailto:aq@mecklenburgcountync.gov">aq@mecklenburgcountync.gov</a></li></ul>', $rows[2][1]);
    $this->assertSame('Plain text', $rows[3][0], 'Scripts are dropped; plain cells are cleaned as before.');
    $this->assertSame('<a href="/forms#asbestos">Asbestos</a>', $rows[3][1]);
    foreach ($rows as $row) {
      foreach ($row as $cell) {
        $this->assertDoesNotMatchRegularExpression('/script|onclick|style=|steal/i', $cell);
      }
    }
  }

  /**
   * 1.7.1: plain tab-separated text parses exactly as before.
   */
  public function testPlainUnchanged(): void {
    $raw = "  Name \tRoom\nAir   Quality\t 2145 Suttle Ave. \n";
    $this->assertSame([['Name', 'Room'], ['Air Quality', '2145 Suttle Ave.']], TablePaste::parse($raw)['rows']);
    $this->assertSame('tab', TablePaste::parse($raw)['delimiter']);
  }

  /**
   * The Hornets roster file parses to 18 rows of 7 cells.
   */
  public function testRosterFixture(): void {
    $file = __DIR__ . '/../../fixtures/roster.tsv';
    $rows = TablePaste::parse((string) file_get_contents($file))['rows'];
    $this->assertCount(18, $rows);
    $this->assertSame(['No.', 'Player', 'Position', 'Age', 'Height', 'Weight', 'College'], $rows[0]);
    $this->assertSame(['8', 'Grayson Allen', 'G', '31', "6' 3\"", '198 lbs', 'Duke'], $rows[1]);
  }

}
