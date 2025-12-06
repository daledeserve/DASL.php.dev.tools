<?php
namespace DASL;
/**
 * MyJavaScriptHelper short summary.
 *
 * MyJavaScriptHelper description.
 *
 * @version 1.0
 * @author deser
 */
class MyJavaScriptHelper
{
    public static function MinifyJsFile(string $fileName, bool $include_script_tags = true) :string
    {
        if ($include_script_tags)
            return "<script>" . self::MinifyJsCode(file_get_contents($fileName)) . "</script>";
        else
            return self::MinifyJsCode(file_get_contents($fileName));
    }

    public static function MinifyJsCode(string $code, bool $include_script_tags = false): string
    {
        $minified = \JShrink\Minifier::minify($code, array('flaggedComments' => false));

        if ($include_script_tags)
            return "<script>" . $code . "</script";
        return 
            $minified;
    }
}