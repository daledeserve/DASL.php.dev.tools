<?php
namespace DASL;
class MySQLDate {

    public $today1;
    public $today2;
    public $today3;
    public $today4;
    public $today5;
    public $today6;
    public $today7;
    public $today8;
    public $today9;
    public $short;

    public $currentMySQLdate;
    public $currentMySQLdateTime;

    public function __construct()
    {
        $this->today1 = date("F j, Y, g:i a");                 // March 10, 2001, 5:16 pm
        $this->today1 = date("m.d.y");                         // 03.10.01
        $this->today3 = date("j, n, Y");                       // 10, 3, 2001
        $this->today4 = date("Ymd");                           // 20010310
        $this->today5 = date('h-i-s, j-m-y, it is w Day');     // 05-16-18, 10-03-01, 1631 1618 6 Satpm01
        $this->today6 = date('\i\t \i\s \t\h\e jS \d\a\y.');   // it is the 10th day.
        $this->today7 = date("D M j G:i:s T Y");               // Sat Mar 10 17:16:18 MST 2001
        $this->today8 = date('H:m:s \m \i\s\ \m\o\n\t\h');     // 17:03:18 m is month
        $this->today9 = date("H:i:s");                         // 17:16:18
        $this->currentMySQLdate = date("Y-m-d");               // 2001-03-10 17:16:18 (the MySQL DATETIME format)
        $this->currentMySQLdateTime = date("Y-m-d H:i:s");     // 2001-03-10 17:16:18 (the MySQL DATETIME format)
        $this->short = date("D M j");
    }

    /**
     * Returns the number of seconds between two dates
     * @param string $from_date_time_str
     * @return string
     */
    public static function time_diff(string $from_date_time_str, string $to_date_time_str) :float
    {
        $start_datetime = new \DateTime($from_date_time_str);
        $diff = $start_datetime->diff(new \DateTime($to_date_time_str));

        $total_minutes = ($diff->days * 24 * 60);
        $total_minutes += ($diff->h * 60);
        $total_minutes += $diff->i;

        $total_seconds = $total_minutes * 60;
        return $total_seconds + $diff->s;
    }

    public static function CurrentDateTime() :string
    {
        return date("Y-m-d H:i:s");
    }

    public static function CurrentDate(): string
    {
        return date("Y-m-d");
    }
	/**
     * Returns the day of month without leading zeros
     * @param string $yyyymmdd
     * @return string
     */
    public static function day_of_month($yyyymmdd)
    {
        return date("j", strtotime($yyyymmdd));
    }

    /**
     * Returns the year
     * @param string $yyyymmdd
     * @return string
     */
    public static function year_of_date($yyyymmdd)
    {
        return date("Y", strtotime($yyyymmdd));
    }

    /**
     * Returns the month two digit number
     * @param string $yyyymmdd
     * @return string
     */
    public static function month_of_year($yyyymmdd)
    {
        return date("m", strtotime($yyyymmdd));
    }

    public static function formatDate($yyyymmdd)
    {
        //$d = date_create($yyyymmdd);
        return date("F j, Y", $yyyymmdd);
    }

    /**
     * Sep 13, 2017
     * @param string $yyyy-mm-dd
     */
    public static function formatDate2($yyyymmdd)
    {
        $d = date_create($yyyymmdd);
        return date_format($d, "M j, Y");
    }
    /**
     * September 13, 2017
     * @param string $yyyy-mm-dd
     */
    public static function formatDate3($yyyymmdd)
    {
        if (empty($yyyymmdd))
            return "";

        $d = date_create($yyyymmdd);
        return date_format($d, "F j, Y");
    }

    /**
     * Returns the number of a occurences of a given day btween two dates
     * @param String $dayName eg 'Mon', 'Tue' etc
     * @param \DateTime $start
     * @param \DateTime $end
     * @return int
     */
    static function  countDaysByName($dayName, $start, $end)
    {
        $start = strtotime($start);
        $end = strtotime($end);

        $firstDate = mktime(0, 0, 0, date("n"), 1, date("Y"));
        $days = 0;
        for ($i = $start; $i < $end; $i = $i + 24*3600) {
            if (date("D", $i) == $dayName)
                $days ++;
        }
        return $days;
    }


    /*
     * compares two date strings, returns TRUE if date1 > date2, FALSE otherwise
     */
    public static function dateCompare($ymdDateString1, $ymdDateString2)
    {
        $date1 = date_create($ymdDateString1);
        $date2 = date_create($ymdDateString2);

        if ($date1 > $date2)
        {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Returns day of week number, 1=Mon, 2=Tue...
     * @param string yyyy-mm-dd $date
     */
    public static function dayOfWeek($date)
    {
        return date('w', strtotime($date));
    }

    public static function getDaysBetween($ymdDateString1, $ymdDateString2, $inclusive = false)
    {
        $date1 = new \DateTime($ymdDateString1);
        $date2 = new \DateTime($ymdDateString2);

        $retval =  intval($date2->diff($date1)->format("%a"));
        if ($inclusive)
        {
            $retval++;
        }

        return $retval;
    }

    public static function subtractDaysFromDate($theDate, $daysToSubtract)
    {
        return date('Y-m-d', strtotime($theDate. " - $daysToSubtract days"));
    }

    public static function addDaysToDate($theDate, $daysToAdd)
    {
        return date('Y-m-d', strtotime($theDate. " + $daysToAdd days"));
    }

    public static function addMonthsToDate($theDate, $monthsToAdd)
    {
        return date('Y-m-d', strtotime($theDate. " + $monthsToAdd months"));
    }

    public static function assDaysToDateExcludeWeekends($theDate, $daysToAdd)
    {
        $d = new \DateTime( $theDate );
        $t = $d->getTimestamp();

        // loop for X days
        for($i=0; $i<$daysToAdd; $i++){

            // add 1 day to timestamp
            $addDay = 86400;

            // get what day it is next day
            $nextDay = date('w', ($t+$addDay));

            // if it's Saturday or Sunday get $i-1
            if($nextDay == 0 || $nextDay == 6) {
                $i--;
            }

            // modify timestamp, add 1 day
            $t = $t+$addDay;
        }

        $d->setTimestamp($t);

        return $d->format( 'Y-m-d' );
    }

}
?>