/**
 * @file
 * Check style's shared AP transform for days, dates and times.
 *
 * Used by the CKEditor 5 checker and the Node and PHPUnit fixture tests.
 * Default names and times are checked against ApDate by PHPUnit.
 */
(function (root, factory) {
  const api = factory();
  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  }
  else {
    root.meckStyleCheckerAp = api;
  }
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  /**
   * Fallback names, identical to Drupal\meck_component_base\ApDate.
   */
  const DEFAULTS = {
    monthsWithDay: { 1: 'Jan.', 2: 'Feb.', 3: 'March', 4: 'April', 5: 'May', 6: 'June', 7: 'July', 8: 'Aug.', 9: 'Sept.', 10: 'Oct.', 11: 'Nov.', 12: 'Dec.' },
    months: { 1: 'January', 2: 'February', 3: 'March', 4: 'April', 5: 'May', 6: 'June', 7: 'July', 8: 'August', 9: 'September', 10: 'October', 11: 'November', 12: 'December' },
    days: { 1: 'Monday', 2: 'Tuesday', 3: 'Wednesday', 4: 'Thursday', 5: 'Friday', 6: 'Saturday', 7: 'Sunday' },
  };

  // Month words as written (capitalized; "may" the verb is never touched).
  const MONTH_WORD_SRC = '(?:January|February|March|April|May|June|July|August|September|October|November|December|Sept|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\\b';
  const MONTH_SRC = 'January|February|March|April|May|June|July|August|September|October|November|December|Sept|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sep|Oct|Nov|Dec';
  const MONTH_ABBR_SRC = 'Sept|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sep|Oct|Nov|Dec';
  // Weekday words in any case (see dayWord() for "sat", "sun", "wed").
  const DAY_ABBR_WORDS = 'Tues|Thurs|Thur|Weds|Mon|Tue|Wed|Thu|Fri|Sat|Sun';
  const DAY_ABBR_SRC = anyCase(DAY_ABBR_WORDS);
  const DAY_SRC = anyCase('Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday|' + DAY_ABBR_WORDS);
  // a.m. / p.m. in any common spelling: am, AM, a.m, A.M., a. m.
  const MER_SRC = '([AaPp])\\.?\\s?[Mm]\\.?(?![A-Za-z])';
  const MER_NC = '[AaPp]\\.?\\s?[Mm]\\.?(?![A-Za-z])';
  const DASH = '[-\\u2010\\u2011\\u2012\\u2013\\u2014]';

  const MONTH_NUM = {
    jan: 1, feb: 2, mar: 3, apr: 4, may: 5, jun: 6, jul: 7, aug: 8, sep: 9, oct: 10, nov: 11, dec: 12,
  };
  const DAY_NUM = {
    mon: 1, tue: 2, wed: 3, thu: 4, fri: 5, sat: 6, sun: 7,
  };

  /**
   * A regex source matching the words in any case: "Mon" -> "[Mm][Oo][Nn]".
   */
  function anyCase(words) {
    return words.replace(/[A-Za-z]/g, (c) => '[' + c.toUpperCase() + c.toLowerCase() + ']');
  }

  /**
   * True for a weekday word to spell out: not "sat", "sun" or "wed" as
   * everyday lowercase words.
   */
  function dayWord(word) {
    return !/^(?:sat|sun|wed)$/.test(word);
  }

  function monthNum(word) {
    return MONTH_NUM[word.slice(0, 3).toLowerCase()] || 0;
  }

  function dayNum(word) {
    return DAY_NUM[word.slice(0, 3).toLowerCase()] || 0;
  }

  function names(options) {
    const o = options || {};
    return {
      monthsWithDay: Object.assign({}, DEFAULTS.monthsWithDay, o.monthsWithDay || {}),
      months: Object.assign({}, DEFAULTS.months, o.months || {}),
      days: Object.assign({}, DEFAULTS.days, o.days || {}),
      year: Number(o.year) || new Date().getFullYear(),
      dropCurrentYear: o.dropCurrentYear !== false,
    };
  }

  /**
   * AP time from hours (0-23) and minutes, like ApDate::minutes().
   */
  function apTime(h24, min) {
    const m = (((h24 * 60 + min) % 1440) + 1440) % 1440;
    if (m === 0) {
      return 'midnight';
    }
    if (m === 720) {
      return 'noon';
    }
    const h = Math.floor(m / 60);
    const mm = m % 60;
    return String(h % 12 || 12) + (mm ? ':' + String(mm).padStart(2, '0') : '') + (h < 12 ? ' a.m.' : ' p.m.');
  }

  /**
   * A 12-hour clock time from its parts, or null when it is not one.
   *
   * @return {{h24: number, min: number, mer: string, text: string}|null}
   */
  function clock(hour, minutes, mer) {
    const h = Number(hour);
    const min = minutes === undefined || minutes === null || minutes === '' ? 0 : Number(minutes);
    if (!(h >= 1 && h <= 12) || !(min >= 0 && min <= 59)) {
      return null;
    }
    const pm = String(mer).toLowerCase() === 'p';
    const h24 = (h % 12) + (pm ? 12 : 0);
    return { h24, min, mer: pm ? 'p' : 'a', text: apTime(h24, min) };
  }

  /**
   * True when a sentence probably ends after a word with a period.
   */
  function endsSentence(input, end) {
    return /^(\s*$|\s+[A-Z“"])/.test(input.slice(end));
  }

  /**
   * True when a time that ends with a period ends the sentence.
   *
   * A weekday or month name next is taken as part of the same sentence
   * ("noon Friday", "midnight Nov. 3").
   */
  function timeEndsSentence(input, end) {
    return endsSentence(input, end) && !new RegExp('^\\s+(?:' + DAY_SRC + '|' + MONTH_WORD_SRC + ')(?![a-z])').test(input.slice(end));
  }

  /**
   * "noon" or "midnight" keeps a sentence's period that a.m./p.m. took.
   */
  function keepPeriod(text, match, input, end) {
    return (text === 'noon' || text === 'midnight') && match.endsWith('.') && timeEndsSentence(input, end) ? text + '.' : text;
  }

  /**
   * The rules: each finds whole constructs in the original text.
   *
   * fn(match, input, names) returns the replacement, or null to leave it.
   */
  const RULES = [
    // Date with a day: [Weekday[,]] Month Day[st][-Day[st]][[,] Year][,].
    {
      re: new RegExp('\\b(?:(' + DAY_SRC + ')\\.?,?\\s+)?(' + MONTH_SRC + ')\\b\\.?\\s+(\\d{1,2})(?:st|nd|rd|th)?(?:(\\s*' + DASH + '\\s*)(\\d{1,2})(?:st|nd|rd|th)?)?(?![\\d:])(?!\\s*' + MER_NC + ')(?:(,?\\s+)((?:19|20)\\d{2})(?!\\d))?(,(?=\\s+(?:at|from)\\s))?', 'g'),
      fn(m, input, n) {
        const [, day, month, d1, dash, d2, , year, trailing] = m;
        const mon = monthNum(month);
        if (!mon || Number(d1) < 1 || Number(d1) > 31 || (d2 && (Number(d2) < 1 || Number(d2) > 31))) {
          return null;
        }
        let text = n.monthsWithDay[mon] + ' ' + Number(d1);
        if (d2) {
          text += (dash.trim() ? '-' : dash) + Number(d2);
        }
        let keepTrailing = true;
        if (year) {
          if (!n.dropCurrentYear || Number(year) !== n.year) {
            text += ', ' + year;
          }
          else {
            keepTrailing = false;
          }
        }
        if (trailing && keepTrailing) {
          text += ',';
        }
        if (day) {
          const dn = dayNum(day);
          if (!dn) {
            return null;
          }
          text = dayWord(day) ? n.days[dn] + ', ' + text : m[0].slice(0, m[0].indexOf(month, day.length)) + text;
        }
        return text;
      },
    },
    // Numeric date with a four-digit year: 11/21/2026 -> Nov. 21.
    {
      re: new RegExp('(?:\\b(' + DAY_SRC + ')\\.?,?\\s+)?\\b(\\d{1,2})/(\\d{1,2})/(\\d{4})(?![\\w/])', 'g'),
      fn(m, input, n) {
        const [, day, mo, d, year] = m;
        const before = input.charAt(m.index + (day ? m[0].indexOf(mo) : 0) - 1);
        if (/[\w/.]/.test(before)) {
          return null;
        }
        const mon = Number(mo);
        const dd = Number(d);
        if (mon < 1 || mon > 12 || dd < 1 || dd > 31) {
          return null;
        }
        let text = n.monthsWithDay[mon] + ' ' + dd + (!n.dropCurrentYear || Number(year) !== n.year ? ', ' + year : '');
        if (day) {
          text = dayWord(day) ? n.days[dayNum(day)] + ', ' + text : m[0].slice(0, m[0].indexOf(mo + '/', day.length)) + text;
        }
        return text;
      },
    },
    // An abbreviated month without a day: "Nov." or "Nov 2027" -> November.
    {
      re: new RegExp('\\b(' + MONTH_ABBR_SRC + ')(?:(\\.)(?!\\s*\\d{1,2}(?!\\d))|(?=\\s+\\d{4}(?!\\d)))', 'g'),
      fn(m, input, n) {
        const mon = monthNum(m[1]);
        if (!mon) {
          return null;
        }
        const period = m[2] && endsSentence(input, m.index + m[0].length) ? '.' : '';
        return n.months[mon] + period;
      },
    },
    // A range of weekdays: "Mon-Fri" -> "Monday-Friday".
    {
      re: new RegExp('\\b(' + DAY_SRC + ')\\b\\.?(\\s*' + DASH + '\\s*|\\s+(?:to|through)\\s+)(' + DAY_SRC + ')\\b(\\.)?', 'g'),
      fn(m, input, n) {
        const a = dayNum(m[1]);
        const b = dayNum(m[3]);
        if (!a || !b || !dayWord(m[1]) || !dayWord(m[3])) {
          return null;
        }
        const sep = /\w/.test(m[2]) ? ' ' + m[2].trim() + ' ' : '-';
        const period = m[4] && endsSentence(input, m.index + m[0].length) ? '.' : '';
        return n.days[a] + sep + n.days[b] + period;
      },
    },
    // An abbreviated weekday, with or without a period: "Fri." -> "Friday".
    // Whole words only: not "Monitor", "Mondays", "Sun-Times", "o'Sun".
    {
      re: new RegExp('\\b(' + DAY_ABBR_SRC + ')\\b(?![-\'\u2019][A-Za-z])(\\.)?', 'g'),
      fn(m, input, n) {
        const dn = dayNum(m[1]);
        if (!dn || !dayWord(m[1]) || /[\w@'\u2019-]/.test(input.charAt(m.index - 1))) {
          return null;
        }
        return n.days[dn] + (m[2] && endsSentence(input, m.index + m[0].length) ? '.' : '');
      },
    },
    // A time range: 9-11am, 9 a.m. - 11 a.m., 11:30 AM to 1 PM, 10 a.m.-noon.
    {
      group: 'times',
      re: new RegExp('\\b(?:(?:12(?::00)?\\s+)?(noon|midnight)|(\\d{1,2})(?::([0-5]\\d))?(?:\\s*' + MER_SRC + ')?)(?:\\s*' + DASH + '\\s*|\\s+' + anyCase('to') + '\\s+)(?:(?:12(?::00)?\\s+)?(noon|midnight)\\b|(\\d{1,2})(?::([0-5]\\d))?\\s*' + MER_SRC + ')', 'g'),
      fn(m, input) {
        const [, sWord, sh, sm, smer, eWord, eh, em, emer] = m;
        if (/[\d:.,]/.test(input.charAt(m.index - 1))) {
          return null;
        }
        let end;
        if (eWord) {
          end = { text: eWord.toLowerCase(), mer: eWord.toLowerCase() === 'noon' ? 'noon' : 'midnight' };
        }
        else {
          end = clock(eh, em, emer);
        }
        if (!end) {
          return null;
        }
        // "to noon." keeps the sentence's period that p.m. took.
        const dot = !eWord && keepPeriod(end.text, m[0], input, m.index + m[0].length) !== end.text ? '.' : '';
        if (sWord) {
          return sWord.toLowerCase() + '-' + end.text + dot;
        }
        if (!smer) {
          // "9-11 a.m.": the start shares the end's a.m. or p.m.
          const h = Number(sh);
          const min = sm === undefined ? 0 : Number(sm);
          if (!(h >= 1 && h <= 12) || eWord) {
            return null;
          }
          return String(h) + (min ? ':' + String(min).padStart(2, '0') : '') + '-' + end.text + dot;
        }
        const start = clock(sh, sm, smer);
        if (!start) {
          return null;
        }
        if (start.text === 'noon' || start.text === 'midnight' || end.text === 'noon' || end.text === 'midnight' || start.mer !== end.mer) {
          return start.text + '-' + end.text + dot;
        }
        // Same half of the day: "9-11 a.m.".
        return start.text.replace(/ [ap]\.m\.$/, '') + '-' + end.text;
      },
    },
    // "12 noon", "12:00 noon", "12 midnight" -> "noon", "midnight".
    {
      group: 'times',
      re: /\b12(?::00)?\s+(noon|midnight)\b/gi,
      fn(m) {
        return m[1].toLowerCase();
      },
    },
    // One time: 9am, 9:00 AM, 9:30PM, 12 p.m. -> 9 a.m., 9:30 p.m., noon.
    {
      group: 'times',
      re: new RegExp('\\b(\\d{1,2})(?::([0-5]\\d))?\\s*' + MER_SRC, 'g'),
      fn(m, input) {
        if (/[\d:.,]/.test(input.charAt(m.index - 1))) {
          return null;
        }
        const t = clock(m[1], m[2], m[3]);
        return t ? keepPeriod(t.text, m[0], input, m.index + m[0].length) : null;
      },
    },
  ];

  /**
   * The edits AP cleanup makes to one run of text.
   *
   * @param {string} input
   *   The text (inline objects may be U+FFFC; they are never matched).
   * @param {object} [options]
   *   year (current year), monthsWithDay, months, days (ApDate names).
   *
   * @return {Array<{start: number, end: number, text: string, group: string}>}
   *   Non-overlapping edits in order, each different from the original.
   */
  function edits(input, options) {
    const n = names(options);
    const found = [];
    RULES.forEach((rule, priority) => {
      const group = rule.group || 'dates';
      if (options?.[group] === false) {
        return;
      }
      rule.re.lastIndex = 0;
      let m;
      while ((m = rule.re.exec(input)) !== null) {
        if (m[0] === '') {
          rule.re.lastIndex++;
          continue;
        }
        const text = rule.fn(m, input, n);
        if (text !== null && text !== undefined) {
          found.push({ start: m.index, end: m.index + m[0].length, text, group, priority });
        }
      }
    });
    // Leftmost first, then longest, then rule order.
    found.sort((a, b) => a.start - b.start || (b.end - b.start) - (a.end - a.start) || a.priority - b.priority);
    const out = [];
    let pos = 0;
    found.forEach((e) => {
      if (e.start >= pos) {
        pos = e.end;
        if (input.slice(e.start, e.end) !== e.text) {
          out.push({ start: e.start, end: e.end, text: e.text, group: e.group });
        }
      }
    });
    return out;
  }

  /**
   * AP cleanup of a string.
   *
   * @return {string}
   *   The cleaned text.
   */
  function transform(input, options) {
    let text = input;
    edits(input, options).reverse().forEach((e) => {
      text = text.slice(0, e.start) + e.text + text.slice(e.end);
    });
    return text;
  }

  return { DEFAULTS, apTime, edits, transform };
});
