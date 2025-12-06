<?php
namespace DASL;

use Aws\S3\S3Client;
use Aws\Exception\AwsException;
use CommonMark\Node\Text\Strong;

/**
 * MyAWSHelper short summary.
 *
 * MyAWSHelper description.
 *
 * @version 1.0
 * @author deser
 */
class MyAWSHelper implements IFileStorageManager
{
    public static string $aws_folder = "/";
    public static IAwsConfig $aws_config;

    public static function FileExists(string $fileName) :bool
    {
        // AWS S3 configuration

        if (Controller::IsLocalHost())
            return true;

        $bucketName = self::$aws_config->getBucket_name();
        $region = self::$aws_config->getRegion();
        $accessKey = self::$aws_config->getAccess_key();
        $secretKey = self::$aws_config->getSecret_key();
        $folder = self::$aws_folder;

        $s3Client = new S3Client([
            'region' => $region,
            'version' => 'latest',
            'credentials' => [
                'key' => $accessKey,
                'secret' => $secretKey,
            ],
        ]);

        try
        {
            $objectExists = $s3Client->doesObjectExist($bucketName, $folder.$fileName);

            if ($objectExists)
            {
                return true;
            }
            else
            {
                return false;
            }
        }
        catch (AwsException $e)
        {
            // Catch any AWS specific errors
            throw new Exception($e->getMessage());
        }
    }

    public static function DeleteFile(string $fileName)
    {
        // AWS S3 configuration



        $bucketName = self::$aws_config->getBucket_name();
        $region = self::$aws_config->getRegion();
        $accessKey = self::$aws_config->getAccess_key();
        $secretKey = self::$aws_config->getSecret_key();
        $folder = self::$aws_folder;

        $s3Client = new S3Client([
            'region' => $region,
            'version' => 'latest',
            'credentials' => [
                'key' => $accessKey,
                'secret' => $secretKey,
            ],
        ]);

        try
        {
            $s3Client->deleteObject([
                'Bucket' => $bucketName,
                'Key' => $folder.$fileName,
            ]);
        }
        catch (AwsException $e)
        {
            // Handle the error
            throw new Exception("Error deleting file: " . $e->getMessage());
        }
    }
    
    public static function StreamFile(string $filename)
    {
        // AWS S3 configuration



        $bucketName = self::$aws_config->getBucket_name();
        $region = self::$aws_config->getRegion();
        $accessKey = self::$aws_config->getAccess_key();
        $secretKey = self::$aws_config->getSecret_key();
        $folder = self::$aws_folder;

        $s3Client = new S3Client([
            'region' => $region,
            'version' => 'latest',
            'credentials' => [
                'key' => $accessKey,
                'secret' => $secretKey,
            ],
        ]);

        $objectKey = $folder . $filename;

        $s3Client->registerStreamWrapper();

        $file_contents = file_get_contents("s3://{$bucketName}/{$objectKey}");

        // send the file to the browser
        header("Pragma: public");
        header("Pragma: no-cache");
        header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
        header("Cache-Control: post-check=0, pre-check=0", false);
        header("Expires: 0");
        header("Content-Type: application/octet-stream");
        header("Content-Disposition: attachment; filename=\"" . $filename . "\";");
        $size = strlen($file_contents);
        header("Content-Length: " . $size);
        echo $file_contents;
        die;        
    }

    public static function StreamToBrowser(string $file_name, string $display_name)
    {
        if (!file_exists($file_name))
        {
            throw new Exception("File Not Found");
        }

        $file_contents = file_get_contents($file_name);

        // send the file to the browser
        header("Pragma: public");
        header("Pragma: no-cache");
        header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
        header("Cache-Control: post-check=0, pre-check=0", false);
        header("Expires: 0");
        header("Content-Type: application/octet-stream");
        header("Content-Disposition: attachment; filename=\"" . $display_name . "\";");
        $size = strlen($file_contents);
        header("Content-Length: " . $size);
        echo $file_contents;
        die;
    }
    /**
     * Move file to AWS
     */
    public static function UploadFile(string $filePath) :string
    {
        // AWS S3 configuration



        $bucketName = self::$aws_config->getBucket_name();
        $region = self::$aws_config->getRegion();
        $accessKey = self::$aws_config->getAccess_key();
        $secretKey = self::$aws_config->getSecret_key();
        $folder = self::$aws_folder;

        $keyName = basename($filePath);

        try {
            // Create an S3 client
            $s3Client = new S3Client([
                'region'  => $region,
                'version' => 'latest',
                'credentials' => [
                    'key'    => $accessKey,
                    'secret' => $secretKey,
                ],
            ]);

            // Upload a file to the S3 bucket
            $result = $s3Client->putObject([
                'Bucket' => $bucketName,
                'Key'    => $folder.$keyName,
                'SourceFile' => $filePath,
            ]);

            return $result['ObjectURL'];
        } catch (AwsException $e) {
            throw new Exception($e->getMessage());   
        }

    }   
}