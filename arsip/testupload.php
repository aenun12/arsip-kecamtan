<?php

require 'classes/class.DriveAuth.php';

try {

    $auth = new DriveAuth();

    $drive = $auth->getServiceDrive();

    echo "TOKEN VALID";

} catch (Exception $e) {

    echo $e->getMessage();

}