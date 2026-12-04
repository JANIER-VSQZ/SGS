<?php

return [
    'adjuntos' => [
        'max_archivo_kb' => (int) env('INICIATIVAS_MAX_ARCHIVO_KB', 2048),
        'max_total_kb' => (int) env('INICIATIVAS_MAX_TOTAL_KB', 7168),
        'max_archivos' => (int) env('INICIATIVAS_MAX_ARCHIVOS', 15),
        'extensiones' => ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'txt', 'mp4', 'mov'],
    ],
];
