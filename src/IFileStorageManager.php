<?php
namespace DASL;
interface IFileStorageManager
{
    public static function FileExists(string $fileName): bool;

    public static function DeleteFile(string $fileName);

    public static function StreamFile(string $filename);

    public static function StreamToBrowser(string $file_name, string $display_name);

    public static function UploadFile(string $filePath): string;
}