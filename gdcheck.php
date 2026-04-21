<?php
echo 'PHP Version: ' . phpversion() . '<br>';
echo 'php.ini used: ' . php_ini_loaded_file() . '<br>';
echo 'GD loaded: ' . (extension_loaded('gd') ? '<b style="color:green">YES</b>' : '<b style="color:red">NO</b>') . '<br>';
echo 'imagecreate: ' . (function_exists('imagecreate') ? '<b style="color:green">YES</b>' : '<b style="color:red">NO</b>') . '<br>';
?>