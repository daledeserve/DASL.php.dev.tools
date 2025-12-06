<?php

/**
 * IAwsConfig short summary.
 *
 * IAwsConfig description.
 *
 * @version 1.0
 * @author deser
 */
interface IAwsConfig
{
    public function getBucket_name(): ?string;
    public function getRegion(): ?string;
    public function getAccess_key(): ?string;
    public function getSecret_key(): ?string;
}