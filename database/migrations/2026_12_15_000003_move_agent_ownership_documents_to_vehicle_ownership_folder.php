<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * The agent Add Change of Ownership form saved uploads into public/documents/vehicleownership
 * while recording them as "vehicleOwnership/<file>", so on a case-sensitive server (Linux) the
 * downloads could not find them. Moves those files into public/documents/vehicleOwnership.
 * Does nothing where both names are the same folder (case-insensitive disks, e.g. macOS).
 */
return new class extends Migration
{
    public function up()
    {
        $from = public_path('documents/vehicleownership');
        $to = public_path('documents/vehicleOwnership');

        if (!is_dir($from)) {
            return;
        }
        if (is_dir($to) && fileinode($from) === fileinode($to)) {
            return; // same folder
        }
        if (!is_dir($to)) {
            mkdir($to, 0755, true);
        }

        $moved = 0;
        $skipped = [];
        foreach (scandir($from) as $name) {
            $source = $from . DIRECTORY_SEPARATOR . $name;
            if (!is_file($source)) {
                continue;
            }
            $target = $to . DIRECTORY_SEPARATOR . $name;
            if (file_exists($target)) {
                $skipped[] = $name;
                continue;
            }
            if (rename($source, $target)) {
                $moved++;
            } else {
                $skipped[] = $name;
            }
        }

        Log::info('Moved agent change-of-ownership documents to documents/vehicleOwnership', [
            'moved' => $moved,
            'skipped' => $skipped,
        ]);
        echo "  Moved {$moved} file(s) from documents/vehicleownership to documents/vehicleOwnership."
            . ($skipped ? ' Left in place (name already taken or could not move): ' . implode(', ', $skipped) : '') . PHP_EOL;
    }

    public function down()
    {
        // Files stay in the folder the database points at.
    }
};
