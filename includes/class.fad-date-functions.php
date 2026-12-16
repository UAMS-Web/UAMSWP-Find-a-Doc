<?php

declare(strict_types=1);

/**
 * AP Style date and time formatting: `apStyleDate()`, `ap_date()`, `ap_time()`, `ap_time_span()`, `isDate()` and
 * `apStyleTime()`. Split from class.fad-helper-functions.php (UAMS-Web/UAMSWP-Find-a-Doc#1668); each function is
 * moved unchanged.
 */

// AP Style for Dates
// This guard runs when tests/bootstrap.php loads the file, so no test reaches the branch it negates.
// @pest-mutate-ignore: IfNegated
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('apStyleDate')
) {
    /**
     * @param  mixed  $date
     */
    function apStyleDate($date): string
    {

        // `strftime()` returns `false` only when the format cannot be produced, which `%l:%M %p` always can on a platform that supports `%l`.
        // @pest-mutate-ignore: RemoveStringCast
        $date = (string) strftime('%l:%M %p', (int) strtotime(uamswp_fad_str($date)));

        $date = str_replace(':00', '', $date);

        // `%p` prints an upper-case `AM` or `PM` in the default locale, so the lower-case `m` this looks for never occurs.
        // @pest-mutate-ignore: UnwrapStrReplace
        return str_replace('m', '.m.', $date);

    }
}

/**
 * Format a date as AP style
 * This was modified from https://gist.github.com/tryonegg/d2e07e1d8f4ff8f1219ca639583f97ee
 *
 * @param  int  $date  The date as a datetime.
 * @param  bool  $today  Should Today be inserted if it is today?
 * @param  bool  $captoday  Catapatlize Today?
 * @param  bool  $useyear  include the year?
 * @param  bool  $useweekdaynames  include weekday names?
 * @return string
 */
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('ap_date')
) {
    /**
     * @param  mixed  $date
     * @param  mixed  $today
     * @param  mixed  $captoday
     * @param  mixed  $useyear
     * @param  mixed  $useweekdaynames
     */
    function ap_date($date, $today = true, $captoday = true, $useyear = true, $useweekdaynames = true): string
    {

        // if(false == isDate($date)){
        //   $date = strtotime($date);
        // }

        // Format the weekday name.
        if ($useweekdaynames == true) {
            $weekdayname = date('l,', uamswp_fad_int($date));
        } else {
            $weekdayname = '';
        }

        // Determine the month and set the AP Style abbreviation.
        if (date('m', uamswp_fad_int($date)) === '01') {
            $apmonth = 'Jan. ';
        } elseif (date('m', uamswp_fad_int($date)) === '02') {
            $apmonth = 'Feb. ';
        } elseif (date('m', uamswp_fad_int($date)) === '08') {
            $apmonth = 'Aug. ';
        } elseif (date('m', uamswp_fad_int($date)) === '09') {
            $apmonth = 'Sept. ';
        } elseif (date('m', uamswp_fad_int($date)) === '10') {
            $apmonth = 'Oct. ';
        } elseif (date('m', uamswp_fad_int($date)) === '11') {
            $apmonth = 'Nov. ';
        } elseif (date('m', uamswp_fad_int($date)) === '12') {
            $apmonth = 'Dec. ';
        } else {
            $apmonth = (date('F', uamswp_fad_int($date)));
        }

        // Determine whether the date is within the current year and set it.
        if (date('Y', uamswp_fad_int($date)) !== date('Y')) {
            $apyear = ', '.date('Y', uamswp_fad_int($date));
        } else {
            if ($useyear == true) {
                $apyear = ', '.date('Y', uamswp_fad_int($date));
            } else {
                $apyear = '';
            }
        }

        // Determine whether the date is the current date and set the final output.
        if ($today == true && date('F j Y', uamswp_fad_int($date)) === date('F j Y')) {
            if ($captoday == true) {
                $apdate = 'Today';
            } else {
                $apdate = 'today';
            }
        } else {
            $apdate = $weekdayname.' '.$apmonth.' '.date('j', uamswp_fad_int($date)).$apyear;
        }

        return $apdate;
    }
}

/**
 * Format time for AP style
 * This was modified from http://www.rockmycar.net/ap-style-dates-and-times-plugin/
 *
 * @param  int  $time  the datetime as a timestamp.
 * @param  bool  $capnoon  Should we capatalize the wood Noon?
 * @return string
 */
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('ap_time')
) {
    /**
     * @param  mixed  $time
     * @param  mixed  $capnoon
     */
    function ap_time($time, $capnoon = true): string
    {

        // if(false == isDate($time)){
        //   $time = strtotime($time);
        // }

        // Format am and pm to AP Style abbreviations.
        if (date('a', uamswp_fad_int($time)) === 'am') {
            $meridian = 'a.m.';
        } else {
            // `a` formats as `am` or `pm` and nothing else.
            $meridian = 'p.m.';
        }

        // Reformat 12:00 and 00:00 to noon and midnight.
        if (date('H:i', uamswp_fad_int($time)) === '00:00') {
            if ($capnoon == true) {
                $aptime = 'Midnight';
            } else {
                $aptime = 'midnight';
            }
        } elseif (date('H:i', uamswp_fad_int($time)) === '12:00') {
            if ($capnoon == true) {
                $aptime = 'Noon';
            } else {
                $aptime = 'noon';
            }

            // Eliminate trailing zeroes from times at the top of the hour and set final output.
        } elseif (date('i', uamswp_fad_int($time)) === '00') {
            $aptime = date('g', uamswp_fad_int($time)).' '.$meridian;
        } else {
            $aptime = date('g:i', uamswp_fad_int($time)).' '.$meridian;
        }

        return $aptime;

    }
}

/**
 * Takes two datetimes and converts them to an ap style time range string.
 *
 * @param  int  $start  The start date as a timestamp.
 * @param  int  $end  The end date as a timestamp.
 * @return string
 */
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('ap_time_span')
) {
    /**
     * A time range in AP style, such as `9 &ndash; 11 a.m.`
     *
     * The text is built only from the two times, so `phpcs.xml.dist` lists this function as returning safe markup.
     *
     * @param  mixed  $start
     * @param  mixed  $end
     */
    function ap_time_span($start, $end): string
    {

        if (date('a', uamswp_fad_int($start)) === date('a', uamswp_fad_int($end))) {
            $starttime = str_replace('p.m.', '', ap_time($start));
            $starttime = str_replace('a.m.', '', $starttime);

            return trim($starttime).' &ndash; '.ap_time($end);
        }

        return ap_time($start).' &ndash; '.ap_time($end);
    }
}

if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('isDate')
) {
    /**
     * @param  mixed  $value
     */
    function isDate($value): bool
    {
        if (! $value) {
            return false;
        }

        $date = date_parse(uamswp_fad_str($value));
        if ($date['error_count'] === 0 && $date['warning_count'] === 0) {
            return checkdate(uamswp_fad_int($date['month']), uamswp_fad_int($date['day']), uamswp_fad_int($date['year']));
        }

        return false;
    }
}

if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('apStyleTime')
) {
    /**
     * @param  mixed  $time
     * @param  mixed  $capnoon
     */
    function apStyleTime($time, $capnoon = true): string
    {

        $time = (int) strtotime(uamswp_fad_str($time));

        // Format am and pm to AP Style abbreviations.
        if (date('a', $time) === 'am') {
            $meridian = 'a.m.';
        } else {
            // `a` formats as `am` or `pm` and nothing else.
            $meridian = 'p.m.';
        }

        // Reformat 12:00 and 00:00 to noon and midnight.
        if (date('H:i', $time) === '00:00') {
            if ($capnoon == true) {
                $aptime = 'Midnight';
            } else {
                $aptime = 'midnight';
            }
        } elseif (date('H:i', $time) === '12:00') {
            if ($capnoon == true) {
                $aptime = 'Noon';
            } else {
                $aptime = 'noon';
            }

            // Eliminate trailing zeroes from times at the top of the hour and set final output.
        } elseif (date('i', $time) === '00') {
            $aptime = date('g', $time).' '.$meridian;
        } else {
            $aptime = date('g:i', $time).' '.$meridian;
        }

        return $aptime;

    }
}
