<?php

// Gets the address of a file in public/ with its last-change time added, so browsers load the new file after an update.
function versioned_asset(string $path): string
{
    $file = public_path($path);

    return asset($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}
