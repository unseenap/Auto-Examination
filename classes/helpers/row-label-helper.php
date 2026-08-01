<?php
/**
 * Row Label Helper
 *
 * Standalone helper for converting a 1-based row index to a row label string.
 * Can be included independently without loading the full RoomLayoutManager class.
 */

if (!function_exists('convertToRowLabel')) {
    /**
     * Convert a 1-based row index to a row label string.
     *
     * Rows 1-26  → single letter  A-Z
     * Rows 27+   → double letters AA, AB, ..., AZ, BA, ...
     *
     * Algorithm:
     *   rowIndex 1-26  → chr(64 + rowIndex)
     *   rowIndex 27+   → firstLetter  = chr(64 + ((rowIndex-1) / 26))
     *                    secondLetter = chr(64 + ((rowIndex-1) % 26) + 1)
     *
     * Examples:
     *   convertToRowLabel(1)  = "A"
     *   convertToRowLabel(26) = "Z"
     *   convertToRowLabel(27) = "AA"
     *   convertToRowLabel(52) = "AZ"
     *   convertToRowLabel(53) = "BA"
     *
     * @param int $rowIndex 1-based row index (must be > 0)
     * @return string Uppercase row label
     */
    function convertToRowLabel(int $rowIndex): string
    {
        if ($rowIndex <= 26) {
            return chr(64 + $rowIndex);
        }

        $firstLetter  = chr(64 + (int) (($rowIndex - 1) / 26));
        $secondLetter = chr(64 + (($rowIndex - 1) % 26) + 1);

        return $firstLetter . $secondLetter;
    }
}
