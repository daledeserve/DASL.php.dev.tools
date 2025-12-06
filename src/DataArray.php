<?php
namespace DASL;
/***
 * modified 5-27-17
 * modified 7-26-17
 * mod 11-29-17 line 530
 */


class DataArray
{
    private $_array;
    private $_summaryArray = array();
    private $_keys = array();
    private $_keyObjects = array();
    private $_groupByKeyName;
    private $_groupOffsets = array(); // the row numbers of all the group rows (summary rows at the end of each group)
    private $_groupColumns = array(); // keep track of columns which are meant to have group totals
    private $_html_styles = array();
    protected $table_html_id = "";

    private $_defaultDataType = "text";
    private $_hasGrandTotals = false; // set to TRUE whenever grandtotals are added to the array

    public $html_table_row_is_link = false; // if true, makes entire tr selectable
    /**
     * In the link or function call, add the text {key_value} where the actual value is to be inserted
     * @var mixed
     */
    public $html_table_row_link_template = "#";
    public $html_table_row_id_key = "";
    public $html_table_last_row_class = "";
    /**
     * Examples are href or onlick
     * @var mixed
     */
    public $html_table_row_link_method_type = "onclick";
    public $html_table_style = "";
    public $select_button_label = "Select";
    public $select_button_class = "btn btn-default";
    private bool $has_select_button = false;


    public bool $use_form_controls = false;
    public string $last_table_row_id = "";
    /**
     * An associative array with key value pairs. Key is a colname, value is a UiComponent
     * to display in a UiGrid column. If this is noit defined for any column, an input type=text is assumed
     * @var array
     */
    public array $uiComponents = [];

    public DataArrayOptions $Options;

    public function __construct($array, $defaultDateType="text")
    {
        foreach ($array as &$row)
        {
            $row = (array) $row;
        }
        
        $this->_array = $array;
        if (count($array)==0) return;
        $this->_defaultDataType = $defaultDateType;
        $this->setKeys();
        $this->Options = new DataArrayOptions();
    }

    public function addHtmlStyle(string $name, string $style)
    {
        $this->_html_styles[] = array("name"=>$name, "style"=>$style);
    }

    protected function getHtmlStyle(string $name) :string
    {
        foreach ($this->_html_styles as $row)
        {
            if ($row["name"] == $name)
            {
                return $row["style"];
            }
        }
        return "";
    }

    protected function setKeys()
    {
        $this->_keys = array();
        $row1 = $this->_array[0];
        foreach ($row1 as $key=>$value)
        {
            $this->_keys[] = $key;
            // store key object as well
            // set default values
            $keyObj = new Key();
            $keyObj->keyName = $key;
            $keyObj->dataType = $this->_defaultDataType;
            $keyObj->column_title = $key;
            // save
            $this->_keyObjects[] = $keyObj;

        }
    }

    /***
     *
     * @param string $template : _data in template will be replaced with the original column data
     * @param array $keyName : the array key to apply the template to
     * @param string $colName : if not empty, template will assume it is a key name in the array and will make a substitution
     */
    public function applyTemplateToColumn($template, $keyNameArr, $colName="")
    {
        if (empty($template)) return;
        if (empty($keyNameArr)) return;

        foreach ($this->_array as &$row)
        {
            foreach ($keyNameArr as $keyName)
            {
                $data = $row[$keyName];
                $row[$keyName] = str_replace("_data", $data, $template);
                if (!empty($colName))
                    $row[$keyName] = str_replace($colName, $row[$colName], $row[$keyName]);
            }
        }
    }

    protected function getKeyObjectByKeyName($keyName)
    {
        foreach ($this->_keyObjects as &$obj)
        {
        	if ($obj->keyName == $keyName && $obj->keyName != "0") return $obj;
        }
        return null;
    }

    public function AddBlankRow()
    {
        $this->_array[] = $this->getBlankRow();
    }

    /***
     * returns an assiciative array with no values representing one blank row of the current array
     */
    protected function getBlankRow()
    {
        if (count($this->_array) == 0) return null;

        $rowArr = array();

        foreach ($this->_keys as $key)
        {
            $rowArr[$key] = "";
        }
        $tempArr2 = array();
        $tempArr2[] = $rowArr;
        return $tempArr2;
    }

    public function getColumnTotal($keyName)
    {
        if (count($this->_array) == 0) return 0;

        $colTotal = 0;
        $rowCounter = 0;
        foreach ($this->_array as $row)
            // do not recount group totals (if they exist)
            if (!$this->isOffset($rowCounter++)) $colTotal += doubleval($row[$keyName]);

        return $colTotal;
    }

    public function getColumnAverage($keyName)
    {
        if (count($this->_array) == 0) return 0;

        $colTotal = 0;
        $rowCounter = 0;
        $valid_row_counter = 0;
        foreach ($this->_array as $row)
            // do not recount group totals (if they exist)
            if (!$this->isOffset($rowCounter++))
            {
                $colTotal += doubleval($row[$keyName]);
                $valid_row_counter++;
            }

        return $colTotal ;
    }

    /***
     * inserts $row into array at $index
     */
    protected function insertRow($associativeArr, $row, $index)
    {
        $slice1 = array_slice($associativeArr, 0, $index);
        $slice2 = array_slice($associativeArr, $index);
        $arr = array_merge($slice1, $row, $slice2);
        return $arr;
    }




    /***
     * insert a blank row after each group
     * each change of value for $keyName is interpreted as the end of a group
     * for expected results, array should have been sorted by KeyName before calling this function
     */
    protected function insertGroupSummaryRows($keyName)
    {
        if (count($this->_array)==0) return;

        // iitializations
        $theArray = $this->_array;
        $row1 = $theArray[0];
        $currentValue = $row1[$keyName];
        $index = 0;
        $indexOffset = 0;
        $emptyRow = $this->getBlankRow();


        foreach ($this->_array as $row)
        {
            if ($row[$keyName] != $currentValue)
            {
                // insert blank row here
                $theArray = $this->insertRow($theArray, $emptyRow, $index+$indexOffset);
                // keep a record of the offsets for the group summary band
                $this->_groupOffsets[] = $index+$indexOffset;
                // indexOffset required because the addition of every new rows increases
                // the size of the array relative to the original
                $indexOffset++;

                if ($this->Options->AddBlankRowAfterGroupTotal)
                {
                    $theArray = $this->insertRow($theArray, $emptyRow, $index+$indexOffset);
                    $indexOffset++;
                }
            }
            $currentValue = $row[$keyName];
            $index++;
        }
        // above loop does not add the last blank row, so add it
        $emptyRow = $this->getBlankRow();
        $theArray = array_merge($theArray, $emptyRow);
        $this->_groupOffsets[] = count($theArray)-1;
        // add a row for grand totals
        $theArray = array_merge($theArray, $emptyRow);
        $this->_array = $theArray;
        $this->_groupOffsets[] = count($theArray)-1;
    }

    /***
     * Adds group totals. You must groupBy() before group totals can be added
     * for expected results, array should have been sorted by $groupByKeyName before calling this function
     * if $keyNamesArr is not empty, method will use key names in array and ignore first parameter.
     */
    public function arrayAddGroupTotal($keyName, $keyNamesArr=array())
    {
        if (count($keyNamesArr) > 0)
        {
            foreach ($keyNamesArr as $keyName)
            {
                $curStart = 0;
                $this->_groupColumns[] = $keyName;

                foreach ($this->_groupOffsets as $offset)
                {
                    $curEnd = $offset;
                    $groupTotal = 0;

                    for ($i = $curStart; $i <= $curEnd; $i++)
                    {
                        $groupTotal = $groupTotal + doubleval($this->_array[$i][$keyName]);
                        //echo $groupTotal.":$i, ";
                    }
                    $this->_array[$offset][$keyName] = $groupTotal;
                    $curStart = $curEnd+1;
                }

                // add grand total for this column as well
                $lastIndex = count($this->_array) - 1;
                $this->_array[$lastIndex][$keyName] = $this->getColumnTotal($keyName);
                //die("added ".$this->getColumnTotal($keyName). "at index ".$lastIndex);

            }
        } else {

            // if we get here then keynamesarr was empty so use keyname var only
            $curStart = 0;
            $this->_groupColumns[] = $keyName;

            foreach ($this->_groupOffsets as $offset)
            {
                $curEnd = $offset;
                $groupTotal = 0;

                for ($i = $curStart; $i <= $curEnd; $i++)
                {
                    $groupTotal = $groupTotal + doubleval($this->_array[$i][$keyName]);
                    //echo $groupTotal.":$i, ";
                }
                $this->_array[$offset][$keyName] = $groupTotal;
                $curStart = $curEnd+1;
            }

            // add grand total for this column as well
            $lastIndex = count($this->_array) - 1;
            $this->_array[$lastIndex][$keyName] = $this->getColumnTotal($keyName);
            //die("added ".$this->getColumnTotal($keyName). "at index ".$lastIndex);
        }
    }

    /***
     * Adds group counts ie the total number of items in a group. You must groupBy() before group counts can be added.
     * For expected results, array should have been sorted by $groupByKeyName before calling this function
     */
    public function arrayAddGroupCounts($keyName, $text="Total Items: ")
    {

        $curStart = 0;
        $this->_groupColumns[] = $keyName;
        $runningTotal = 0;

        foreach ($this->_groupOffsets as $offset)
        {
            $curEnd = $offset;
            $countTotal = -1; // set to -1 to offset unknown error which causes count to be +1

            for ($i = $curStart; $i <= $curEnd; $i++)
            {
                $countTotal++;
            }
            $runningTotal += $countTotal;

            if ($countTotal > 0) $this->_array[$offset][$keyName] = $text.$countTotal;
            $curStart = $curEnd+1;

            // add grand total for this column as well
            $lastIndex = count($this->_array) - 1;
            $this->_array[$lastIndex][$keyName] = $text.$runningTotal;
            //die("added ".$this->getColumnTotal($keyName). "at index ".$lastIndex);
        }
    }
    /**
     * Performs an operation on two col values on the same row and places the result in a third
     * @param int $source_row
     * @param string $source_col_1_name
     * @param string $source_col_2_name
     * @param string $operation
     * @param string $destination_col_name
     */
    public function ComputeValue2(int $source_row, string $source_col_1_name, string $source_col_2_name, string $operation, string $destination_col_name, bool $format_value=true)
    {
        if ($source_row == -1)
        {
            $source_row = $this->getLastIndex();
        }

        $row = $this->_array[$source_row][0];
        $value= "";

        if ($operation == "%")
        {
            if (doubleval($row[$source_col_2_name]) == 0)
            {
                $value = 0;
            } else {
                $value = (doubleval($row[$source_col_1_name]) / doubleval($row[$source_col_2_name])) * 100;
            }
        }
        //die($value);
        if ($format_value)
        {
            $this->_array[$source_row][0][$destination_col_name] = number_format($value,2)."%";
        } else {
            $this->_array[$source_row][0][$destination_col_name] = $value;
        }
    }

    /***
     *
     *
     */
    /**
     * Add totals at end of array for the cols specified in parameter. Use this function only if there is no grouping becuase group will also add grand totals
     * @param mixed $colsArr - the colunm keys for which a SUM is to be calculated
     * @param mixed $averages_arr - column keys for which an AVG is to be calcualted
     */
    public function addGrandTotals($colsArr, $averages_arr=array(), bool $ignore_zreo_value_rows = false)
    {
        $emptyRow = $this->getBlankRow();

        foreach ($colsArr as $col)
        {
            $sum = 0;
            foreach ($this->_array as $row)
            {
                $sum = $sum + doubleval($row[$col]);
            }
            $emptyRow[0][$col] = $sum;
        }

        $rows_to_exclude = 0;

        foreach ($averages_arr as $col)
        {
            $sum = 0;
            foreach ($this->_array as $row)
            {
                $sum = $sum + doubleval($row[$col]);
                if ($ignore_zreo_value_rows && doubleval($row[$col] == 0))
                {
                    $rows_to_exclude++;
                }
            }
            $emptyRow[0][$col] = $sum / (count($this->_array)-$rows_to_exclude);
        }

        $this->_hasGrandTotals = true;
        $this->_array[] = $emptyRow;
    }

    /***
     * returns only the group total rows
     */
    public function generateSummary($summaryKey)
    {
        $retArr = array();
        foreach ($this->_groupOffsets as $offset)
        {
            $tempArr = array();
            $tempArr = $this->_array[$offset];

            // fetch the data item in the row directly above the group row for the $summaryKey column
            if (isset($tempArr[$summaryKey]))
                if ($offset-1 >= 0) $tempArr[$summaryKey] = $this->_array[$offset-1][$summaryKey];

            // store the row in the summary array
            $retArr[] = $tempArr;
        }
        $this->_summaryArray = $retArr;
    }


    public function getSummaryArray()
    {
        return $this->_summaryArray;
    }

    public function summaryToHTMLTable($htmlId, $htmlClassName, $colsArr, $summaryKey, $colTitlesArr=array())
    {
        if (count($this->_summaryArray)==0)
        {
            $this->generateSummary($summaryKey);
        }

        $html = "<table style=\"".$this->html_table_style."\" id=\"$htmlId\" class=\"$htmlClassName\" border=\"1\">\n";
        $html .= $this->generateTableHead($colsArr, $colTitlesArr);
        $html .= "<tbody>\n";

        // show selected columns
        if (count($colsArr) > 0)
        {
            foreach ($this->_summaryArray as $row)
            {
                $html .= "<tr>\n";

                foreach ($colsArr as $col)
                {
                    $key = $col;
                    $value = $row[$col];
                    $groupFooter = false;
                    $html .= $this->generateTableTD($key, $value, $groupFooter);
                }
                $html .= "</tr>\n";
            }
        }

        $html .= "</tbody>\n";

        return $html;
    }

    /***
     * outputs the array as an HTML table
     * if cols is not empty, only those keys are included as columns in the html table
     * if cols is empty, all keys (columns) are shown
     * if coltitles is not empty, will use for col titles instead
     */

    public function toHTMLTable($htmlId="table1", $htmlClassName="", $colsArr=array(), $colTitlesArr=array(), $addSelectButton=false) :string
    {
        $this->has_select_button = $addSelectButton;

        $this->table_html_id = $htmlId;

        $html = "<table style=\"" . $this->html_table_style . "\" id=\"$htmlId\" class=\"$htmlClassName\" border=\"1\">\n";
        $html .= $this->generateTableHead($colsArr, $colTitlesArr, $addSelectButton);

        if ($this->_hasGrandTotals)
        {
            $html .= $this->generateTableFoot($colsArr);
        }

        $html .= "<tbody>\n";

        $offset = 0;

        // show all columns
        $rowCounter = 0;
        if (count($colsArr)==0)
        {
            foreach ($this->_array as $trow)
            {
                if ($this->_hasGrandTotals && $rowCounter == $this->getLastIndex())
                {
                    break; // don't add last row to tbody
                }
                $rowCounter++;

                if ($offset == $this->getLastIndex())
                {
                    $html .= "<tr id=".$this->last_table_row_id.">\n";
                } else {
                    $html .= "<tr class=\"$this->html_table_last_row_class\">\n";
                }

                if ($addSelectButton == true)
                {
                    $label = $this->select_button_label;
                    $method = $this->html_table_row_link_method_type;
                    $button_class = $this->select_button_class;
                    $html .= "<td><a class=\"$button_class\" $method=\"$this->html_table_row_link_template\">$label</a></td>\n";
                    $html = str_replace("{key_value}", $trow[$this->html_table_row_id_key], $html);
                }

                foreach ($trow as $key=>$value)
                {
                    // check if this is a groupfooter
                    if (in_array($offset, $this->_groupOffsets)) $groupFooter = true; else $groupFooter = false;
                    $html .= $this->generateTableTD($key, $value, $groupFooter);
                }
                $html .= "</tr>\n";

                $offset++;
            }
        }

        // show selected columns
        $rowCounter = 0;
        if (count($colsArr) > 0)
        {
            foreach ($this->_array as $row)
            {
                if ($this->_hasGrandTotals && $rowCounter == $this->getLastIndex())
                {
                    break; // don't add last row to tbody
                }
                $rowCounter++;

                $data_attribute = "data-id-value=''";

                if (isset($row[$this->html_table_row_id_key]))
                {
                    $data_attribute = "data-id-value='".$row[$this->html_table_row_id_key]."'";
                }

                if ($offset == $this->getLastIndex())
                {
                    $html .= "<tr $data_attribute id=\"".$this->last_table_row_id."\" class=\"$this->html_table_last_row_class\">\n";
                } else {
                    $html .= "<tr $data_attribute>\n";
                }

                if ($addSelectButton == true)
                {
                    $label = $this->select_button_label;
                    $method = $this->html_table_row_link_method_type;
                    $button_class = $this->select_button_class;
                    $html .= "<td><a class=\"$button_class\" $method=\"$this->html_table_row_link_template\">$label</a></td>\n";
                    $html = str_replace("{key_value}", $row[$this->html_table_row_id_key], $html);
                }

                foreach ($colsArr as $col)
                {
                    $key = $col;
                    $value = $row[$col];
                    // check if this is a groupfooter
                    if ($this->isOffset($offset)) $groupFooter = true; else $groupFooter = false;
                    $html .= $this->generateTableTD($key, $value, $groupFooter);
                }
                $html .= "</tr>\n";
                $offset++;
            }
        }

        $html .= "</tbody>\n</table>";

        return $html;
    }

    public function getLastIndex()
    {
        return count($this->_array) - 1;
    }

    protected function isOffset($arrayIndexNumber)
    {
        if (in_array($arrayIndexNumber, $this->_groupOffsets))
            return true;
        else
            return false;
    }

    protected function isGroupColumn($keyName)
    {
        if (in_array($keyName, $this->_groupColumns))
            return true;
        else
            return false;
    }

    protected function generateTableTD($keyName, $value, $isGroupFooter = false, $isLastRow=false)
    {
        $html = "   <td>";

        $keyObj = $this->getKeyObjectByKeyName($keyName);


        if ($isGroupFooter == true)
        {
            if ($this->isGroupColumn($keyName))
            {
                // output value in group band only if it has a group value
                $html .= "<strong>".$keyObj->getFormatted($value)."</strong></td>\n";
            }
        }

        if ($isGroupFooter == false)
        {
            if ($keyObj != null)
            {
                if ($this->use_form_controls)
                {
                    //$html .= "<input name=\"$keyName\" type=\"text\" class=\"ui-grid-control\" value=\"".$value."\" /></td>\n";
                    if ($value == null) $value = "";
                    $html .= $this->GetHtmlElementText($keyName, $value);
                } else {
                    $html .= $keyObj->getFormatted($value)."</td>\n";
                }
            } else {
                $html .= $value."</td>\n";
            }
        }

        return $html;
    }

    protected function GetHtmlElementText(string $colname, string $value) :string
    {
        foreach ($this->uiComponents as $component)
        {
            if ($component["key"] == $colname)
            {
                return ($component["value"])->SetClass("ui-grid-control")->SetValue($value)->GetControlHtml();
            }
        }
        // at this point, use textbox as default
        return  (new UiTextBox($colname, $colname))->SetClass("ui-grid-control")->SetValue($value)->GetControlHtml();
    }

    protected function generateTableHead($colsArr, $colTitlesArr=array(), $addSelectButton=false)
    {
        $html_1 = "<thead class='bg-200'><tr>\n";

        $html = "";

        // include all col titles


        if (empty($colsArr))
        {
            foreach ($this->_keys as $keyName)
            {
                $keyObject = $this->getKeyObjectByKeyName($keyName);
                $html .= "  <th>".self::Remove_underscores_and_capitalize($keyObject->column_title)."</th>\n";
            }
        }


        $col_class_name = $this->table_html_id."-";

        // include col titles specified
        if (!empty($colsArr))
        {
            $column_counter = 1;
            foreach ($colsArr as $keyName)
            {
                $keyObject = $this->getKeyObjectByKeyName($keyName);
                if (is_object($keyObject))
                {
                    $col_class = $col_class_name.$column_counter;
                    $html .= "  <th class='$col_class'>".self::Remove_underscores_and_capitalize($keyObject->column_title)."</th>\n";
                    $column_counter++;
                }
            }
        }

        // if $colTitlesArr is not empty, use these titles instead

        if (!empty($colTitlesArr))
        {
            $html = "";
            $column_counter = 1;

            foreach ($colTitlesArr as $colTitle)
            {
                $colTitle = self::Remove_underscores_and_capitalize($colTitle);
                $col_class = $col_class_name.$column_counter;
                $html .= "  <th class='$col_class'>$colTitle</th>\n";
                $column_counter++;
            }
        }

        $emptCol = "<th></th>";

        if ($addSelectButton == true)
            $html = $html_1 . $emptCol . $html . "</tr>\n</thead>\n";
        else
            $html = $html_1 . $html . "</tr>\n</thead>\n";

        return $html;
    }

    protected function generateTableFoot($colsArr)
    {
        $html = "<tfoot>\n<tr>\n";

        // use the last row
        $trow = $this->_array[$this->getLastIndex()][0];

        if ($this->has_select_button)
            $html .= "<td></td>";


        //die(print_r($trow));

        // include all col titles
        if (empty($colsArr))
        {
            foreach ($this->_keys as $keyName)
            {
                $keyObject = $this->getKeyObjectByKeyName($keyName);
                if ($keyObject != null)
                    $html .= "<td><strong>".$keyObject->getFormatted($trow[$keyName])."</strong></td>\n";
            }
        }

        // include col titles specified
        if (!empty($colsArr))
        {
            foreach ($colsArr as $keyName)
            {
                $keyObject = $this->getKeyObjectByKeyName($keyName);
                if ($keyObject != null)
                    $html .= "<td><strong>".$keyObject->getFormatted($trow[$keyName])."</strong></td>\n";
            }
        }

        $html .= "</tr>\n</tfoot>\n";

        return $html;
    }

    /***
     * sets one or more column attributes
     */
    public function setColumnAttribute($keyNameArr, $attribute, $value)
    {
        foreach ($keyNameArr as $keyName)
        {
            $keyObj = $this->getKeyObjectByKeyName($keyName);

            if ($keyObj != null)
            {
                $keyObj->setAttribute($attribute, $value);
            }

        }
    }

    public function addKey($newKeyName)
    {
        foreach ($this->_array as $key=>$value)
        {
            $this->_array[$key][$newKeyName] = "";
        }
        $this->setKeys();
    }

    public function removeKey($keyName)
    {
        foreach ($this->_array as &$row)
        {
            foreach ($row as $key => $value)
            {
                if ($key === $keyName)
                    unset($row[$key]);
            }
        }
        $this->setKeys();
    }

    public function removeKeys(array $keyNames)
    {
        foreach ($this->_array as $key=>$value)
        {
            $this->removeKey($key);
        }      
    }

    public function groupBy($keyName)
    {
        $this->_groupByKeyName = $keyName;
        $this->insertGroupSummaryRows($keyName);
    }

    public function getKeys()
    {
        return $this->_keys;
    }

    public function getArray()
    {
        return $this->_array;
    }

    public function getArrayWithKeys(array $keys) :array
    {
        $retArr = array();
        foreach ($this->_array as $row)
        {
            $new_row = array();
            foreach ($row as $key=>$value)
            {                
                if (in_array($key, $keys) == true)
                {
                    $new_row[$key] = $value;
                }
            }
            $retArr[] = $new_row;
        }
        return $retArr;
    }

    public function setCellValue($indexPosition, $key, $value)
    {
        if ($indexPosition = -1)
        {
            $indexPosition = $this->getLastIndex();
        }

        $row = &$this->_array[$indexPosition];
        foreach ($row as $key1 => $value1)
        {
        	if ($key1 == $key)
        	{
        	    $row[$key1] = $value;
        	}
        }
    }

    public static function array_sort($array, $on, $order=SORT_ASC)
    {
        $new_array = array();
        $sortable_array = array();

        if (count($array) > 0) {
            foreach ($array as $k => $v) {
                if (is_array($v)) {
                    foreach ($v as $k2 => $v2) {
                        if ($k2 == $on) {
                            $sortable_array[$k] = $v2;
                        }
                    }
                } else {
                    $sortable_array[$k] = $v;
                }
            }

            switch ($order) {
            	case SORT_ASC:
            	    asort($sortable_array);
            	    break;
            	case SORT_DESC:
            	    arsort($sortable_array);
            	    break;
            }

            foreach ($sortable_array as $k => $v) {
                $new_array[$k] = $array[$k];
            }
        }

        return $new_array;
    }

    public static function ArraySortBy($field, &$array, $direction = 'asc')
    {
        
        usort($array, function ($a, $b) use ($field)
        {
            $a = $a[$field];
            $b = $b[$field];

            if ($a == $b)
                return 0;
            if ($a < $b)
                return -1;
            if ($a > $b)
                return 1;
        });
        return true;
    }

    public static function ArrayOfObjectsSortBy($field, &$array, $direction = 'asc')
    {

        usort($array, function ($a, $b) use ($field)
        {
            $a = $a->$field;
            $b = $b->$field;

            if ($a == $b)
                return 0;
            if ($a < $b)
                return -1;
            if ($a > $b)
                return 1;
        });
        return true;
    }

    protected static function tdrows($elements): array
    {
        $row_arr = array();
        foreach ($elements as $element)
        {
            $row_arr[] = trim($element->nodeValue);
        }

        return $row_arr;
    }

    public static function HtmlTableToArray(string $htmlTable): array
    {
        die($htmlTable);
        $DOM = new DOMDocument;
        $DOM->loadHTML($htmlTable);

        $arr = array();

        $items = $DOM->getElementsByTagName('tr');

        foreach ($items as $node)
        {
            $arr[] = self::tdrows($node->childNodes);
        }

        return $arr;
    }

    public static function RemoveDuplicatesObj(array $source_arr, $key): array
    {
        $new_array = array();

        $memo_arr = array();

        foreach ($source_arr as $row)
        {
            if (in_array($row->$key, $memo_arr) == false)
            {
                $new_array[] = $row;
                $memo_arr[] = $row->$key;
            }
        }
        return $new_array;
    }

    public static function RemoveDuplicatesArr(array $source_arr, $key): array
    {
        $new_array = array();

        $memo_arr = array();

        foreach ($source_arr as $row)
        {
            if (in_array($row[$key], $memo_arr) == false)
            {
                $new_array[] = $row;
                $memo_arr[] = $row[$key];
            }
        }
        return $new_array;
    }

    public static function convertColumnsToRows(array $arr) :array
    {
        $new_array = array();
        foreach ($arr as $key => $value)
        {
            $new_row = array();
            $new_row[$key] = $value;            
            $new_array[] = $new_row;
        }   
        return $new_array;
    }

    public static function Remove_underscores_and_capitalize($string)
    {
        // Replace underscores with spaces
        $string_with_spaces = str_replace('_', ' ', $string);

        // Capitalize the first letter of each word
        $capitalized_string = ucwords($string_with_spaces);

        return $capitalized_string;
    }
}

class DataArrayOptions {
    public bool $AddBlankRowAfterGroupTotal = false;
}
class Key
{
    public $keyName = "";
    public $dataType = "text";
    public $justified = "left";
    public $column_title = "";



    public function getUnfromatted($value)
    {
        return $value;
    }
    public function getformatted($value)
    {
        $retVal = $value;
        //if ($this->dataType == "text") return $retVal ;

        if ($this->dataType == "currency")
        {
            $retVal = number_format(doubleval($value),2);
            if ($this->justified == "left") $this->justified = "right";
        }

        if ($this->justified != "left")
        {
            $justified = $this->justified;
            $retVal = "<div style=\"text-align: $justified\">".$retVal."</div>";
        }


        return $retVal;
    }

    public function setAttribute($attribute, $value)
    {
        $this->$attribute = $value;
    }

    

    
}