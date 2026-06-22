
<?php
function dd(...$args)
{
    echo '<pre style="background:#000;color:#fff;">';
    print_r($args);
    exit;
}

function dump(...$args)
{
    echo '<pre style="background:#000;color:#fff;">';
    print_r($args);
}

function redirect($path)
{
    header('Location: ' . $path);
    exit;
}
