<?php

if (! function_exists('kehadiran')) {
    function kehadiran($kehadiran): array
    {
        $text = '';
        $color = '';
        switch ($kehadiran) {
            case 1:
                $color = 'success';
                $text = 'Hadir';
                break;
            case 2:
                $color = 'warning';
                $text = 'Sakit';
                break;
            case 3:
                $color = 'info';
                $text = 'Izin';
                break;
            case 4:
                $color = 'danger';
                $text = 'Tanpa keterangan';
                break;
            case 5:
            default:
                $color = 'disabled';
                $text = 'Belum tersedia';
                break;
        }

        return ['color' => $color, 'text' => $text];
    }
}

if (! function_exists('kehadiran_cell')) {
    function kehadiran_cell($kehadiran): string
    {
        switch ($kehadiran) {
            case 1:
                return "<td align='center' style='background-color:lightgreen;'>H</td>";
            case 2:
                return "<td align='center' style='background-color:yellow;'>S</td>";
            case 3:
                return "<td align='center' style='background-color:yellow;'>I</td>";
            case 4:
                return "<td align='center' style='background-color:red;'>A</td>";
            case 5:
            default:
                return '<td></td>';
        }
    }
}
