<?php

return [
    'adjuntos' => [
        'max_archivo_kb' => (int) env('INICIATIVAS_MAX_ARCHIVO_KB', 51200),
        'max_total_kb' => (int) env('INICIATIVAS_MAX_TOTAL_KB', 102400),
        'max_archivos' => (int) env('INICIATIVAS_MAX_ARCHIVOS', 15),
        'extensiones' => ['pdf', 'docx', 'jpg', 'jpeg', 'png', 'webp', 'txt', 'mp4', 'mov'],
    ],
];
