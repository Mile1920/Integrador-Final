<?php

/**
 * Configuración centralizada de los dispositivos ESP32 de monitoreo minero.
 * Separa la identificación de cada nodo y define los intervalos de conexión
 * y umbrales operativos sin exponer credenciales directamente en el código.
 */
return [
    // Identificador del ESP32 N.º 1 (Gases tóxicos: MQ-7 y MQ-135)
    'device_id' => env('ESP32_DEVICE_ID', 'esp32_gases_01'),

    // Identificador del ESP32 N.º 2 (Signos vitales: MAX30102 + OLED SSD1306)
    'vital_device_id' => env('ESP32_VITAL_DEVICE_ID', 'esp32_signos_01'),

    // IP del servidor Laravel y dirección MAC del dispositivo principal
    'ip' => env('ESP32_IP', '192.168.1.205'),
    'mac' => env('ESP32_MAC', '00:4B:12:35:3E:00'),

    // Clave secreta compartida para autenticar las peticiones HTTP (header X-SENSOR-KEY)
    'sensor_secret' => env('SENSOR_SECRET', ''),

    // Intervalos de detección de estado de conexión (en segundos)
    'connected_seconds' => (int) env('ESP32_CONNECTED_SECONDS', 30),
    'recent_seconds' => (int) env('ESP32_RECENT_SECONDS', 120),

    // Umbrales experimentales en unidades ADC (0-4095, 12 bits) para gases
    // NOTA: No representan concentraciones físicas en ppm sin calibración de laboratorio.
    'thresholds' => [
        'mq7_co' => [
            'warning' => (int) env('ESP32_MQ7_WARNING', 2200),
            'danger' => (int) env('ESP32_MQ7_DANGER', 2600),
        ],
        'mq135_aire' => [
            'warning' => (int) env('ESP32_MQ135_WARNING', 2850),
            'danger' => (int) env('ESP32_MQ135_DANGER', 3200),
        ],
        // Umbrales operativos de referencia para signos vitales (MAX30102)
        'signos_vitales' => [
            'bpm_min' => (int) env('ESP32_BPM_MIN', 50),
            'bpm_max' => (int) env('ESP32_BPM_MAX', 120),
            'spo2_min' => (int) env('ESP32_SPO2_MIN', 90),
        ],
    ],
];
