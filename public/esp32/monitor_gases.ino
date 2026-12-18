// =============================================
// Monitor de gases MQ-7 + MQ-135 + Buzzer
// Mina Porco Illapa - Integrador II
// ESP32-D0WD-V3 (COM4)
// Pines físicos conservados: MQ-7=34, MQ-135=35, BUZZ=26
// =============================================

#include <WiFi.h>
#include <HTTPClient.h>

// ============ CONFIGURACIÓN ============
const char* WIFI_SSID     = "CONFIGURAR_WIFI_SSID";
const char* WIFI_PASSWORD = "CONFIGURAR_WIFI_PASSWORD";
const char* SERVIDOR      = "http://192.168.1.205";
const char* ENDPOINT      = "/api/sensor/esp32/recibir";
const char* DEVICE_ID     = "esp32_gases_01";
const char* SENSOR_KEY    = "CONFIGURAR_SENSOR_SECRET";
// =======================================

// Pines físicos (NO MODIFICAR)
const int PIN_MQ7   = 34;
const int PIN_MQ135 = 35;
const int PIN_BUZZ  = 26;

// Umbrales ADC experimentales (0-4095, 12 bits)
// IMPORTANTE: Valores crudos ADC, no representan ppm sin calibración de laboratorio.
const int UMBRAL_MQ7_ADVERTENCIA   = 2200;
const int UMBRAL_MQ7_PELIGRO       = 2600;
const int UMBRAL_MQ135_ADVERTENCIA = 2850;
const int UMBRAL_MQ135_PELIGRO     = 3200;

// Tiempos no bloqueantes (milisegundos)
const unsigned long INTERVALO_LECTURA    = 2000;
const unsigned long INTERVALO_ENVIO      = 10000;
const unsigned long INTERVALO_RECONEXION = 5000;
const unsigned long WARMUP_INICIAL_MS    = 60000; // Estabilización inicial (no equivale a calibración completa de 24-48h)
const int HTTP_TIMEOUT_MS                = 5000;
const int MAX_REINTENTOS_HTTP            = 2;

unsigned long inicioSistema     = 0;
unsigned long ultimaLectura     = 0;
unsigned long ultimoEnvio       = 0;
unsigned long ultimoIntentoWifi = 0;

// Control no bloqueante del buzzer
bool buzzerActivo = false;
int buzzerCiclosRestantes = 0;
unsigned long buzzerUltimoCambio = 0;
bool buzzerEstadoPin = false;

void conectarWiFi() {
    if (WiFi.status() == WL_CONNECTED) return;

    Serial.print("[WiFi] Conectando a: ");
    Serial.println(WIFI_SSID);
    WiFi.mode(WIFI_STA);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    int intentos = 0;
    while (WiFi.status() != WL_CONNECTED && intentos < 20) {
        delay(500);
        Serial.print(".");
        intentos++;
    }
    Serial.println();

    if (WiFi.status() == WL_CONNECTED) {
        Serial.print("[WiFi] Conectado | IP: ");
        Serial.print(WiFi.localIP());
        Serial.print(" | MAC: ");
        Serial.println(WiFi.macAddress());
    } else {
        Serial.println("[WiFi] No conectado. Se reintentará automáticamente en segundo plano.");
    }
}

void verificarReconexionWiFi(unsigned long ahora) {
    if (WiFi.status() == WL_CONNECTED) return;
    if (ahora - ultimoIntentoWifi >= INTERVALO_RECONEXION) {
        ultimoIntentoWifi = ahora;
        Serial.println("[WiFi] Conexión perdida. Intentando reconexión...");
        WiFi.disconnect();
        WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    }
}

void activarBuzzerNoBloqueante() {
    if (!buzzerActivo) {
        buzzerActivo = true;
        buzzerCiclosRestantes = 6; // 3 pitidos (ON/OFF)
        buzzerUltimoCambio = millis();
        buzzerEstadoPin = true;
        digitalWrite(PIN_BUZZ, HIGH);
    }
}

void actualizarBuzzer(unsigned long ahora) {
    if (!buzzerActivo) return;
    if (ahora - buzzerUltimoCambio >= 250) {
        buzzerUltimoCambio = ahora;
        buzzerEstadoPin = !buzzerEstadoPin;
        digitalWrite(PIN_BUZZ, buzzerEstadoPin ? HIGH : LOW);
        buzzerCiclosRestantes--;
        if (buzzerCiclosRestantes <= 0) {
            buzzerActivo = false;
            buzzerEstadoPin = false;
            digitalWrite(PIN_BUZZ, LOW);
        }
    }
}

void enviarDatos(int mq7, int mq135, bool alerta) {
    if (WiFi.status() != WL_CONNECTED) {
        Serial.println("[HTTP] WiFi desconectado. Transmisión omitida.");
        return;
    }

    String url = String(SERVIDOR) + String(ENDPOINT);
    String payload = "{";
    payload += "\"device_id\":\"" + String(DEVICE_ID) + "\",";
    payload += "\"tipo\":\"gases_toxicos\",";
    payload += "\"mediciones\":{";
    payload += "\"mq7_co\":" + String(mq7) + ",";
    payload += "\"mq135_aire\":" + String(mq135) + ",";
    payload += "\"alerta\":" + String(alerta ? "true" : "false");
    payload += "}}";

    for (int intento = 1; intento <= MAX_REINTENTOS_HTTP; intento++) {
        HTTPClient http;
        http.setTimeout(HTTP_TIMEOUT_MS);
        http.begin(url);
        http.addHeader("Content-Type", "application/json");
        http.addHeader("X-SENSOR-KEY", SENSOR_KEY);

        Serial.print("[HTTP] Destino: ");
        Serial.print(url);
        Serial.print(" | Intento ");
        Serial.print(intento);
        Serial.print("/");
        Serial.println(MAX_REINTENTOS_HTTP);

        int httpCode = http.POST(payload);

        if (httpCode > 0) {
            String respuesta = http.getString();
            Serial.print("[HTTP] Código: ");
            Serial.print(httpCode);
            Serial.print(" | Respuesta Laravel: ");
            Serial.println(respuesta);
            http.end();

            if (httpCode >= 200 && httpCode < 300) {
                Serial.println("[Estado] Transmisión exitosa.");
                return;
            }
            if (httpCode == 401 || httpCode == 422 || httpCode == 413) {
                Serial.println("[Estado] Error de autenticación o formato. Revise SENSOR_KEY/payload.");
                return;
            }
        } else {
            Serial.print("[HTTP] Error de conexión: ");
            Serial.println(http.errorToString(httpCode));
            http.end();
        }
    }

    Serial.println("[Estado] Transmisión fallida tras reintentos.");
}

void setup() {
    Serial.begin(115200);
    pinMode(PIN_BUZZ, OUTPUT);
    digitalWrite(PIN_BUZZ, LOW);

    Serial.println();
    Serial.println("============================================");
    Serial.println(" SISTEMA DE MONITOREO MINERO - PORCO ILLAPA ");
    Serial.println("============================================");
    Serial.print("Device ID: ");
    Serial.println(DEVICE_ID);
    Serial.print("MAC: ");
    Serial.println(WiFi.macAddress());

    conectarWiFi();

    inicioSistema = millis();
    Serial.println("[Sensores] Iniciando estabilización inicial (60s no bloqueantes)...");
    Serial.println("[Nota] Los sensores MQ requieren 24-48h de precalentamiento para calibración completa.");
}

void loop() {
    unsigned long ahora = millis();

    verificarReconexionWiFi(ahora);
    actualizarBuzzer(ahora);

    if (ahora - ultimaLectura >= INTERVALO_LECTURA) {
        ultimaLectura = ahora;

        int valMQ7   = analogRead(PIN_MQ7);
        int valMQ135 = analogRead(PIN_MQ135);
        bool enWarmup = (ahora - inicioSistema) < WARMUP_INICIAL_MS;
        bool alerta = false;

        Serial.println("--------------------------------------------");
        Serial.print("[WiFi] ");
        Serial.print(WiFi.status() == WL_CONNECTED ? "Conectado" : "Desconectado");
        Serial.print(" | IP: ");
        Serial.print(WiFi.localIP());
        Serial.print(" | MAC: ");
        Serial.println(WiFi.macAddress());

        Serial.print("[Lectura ADC] MQ-7 (CO): ");
        Serial.print(valMQ7);
        Serial.print(" | MQ-135 (Aire): ");
        Serial.println(valMQ135);

        if (enWarmup) {
            unsigned long restante = (WARMUP_INICIAL_MS - (ahora - inicioSistema)) / 1000;
            Serial.print("[Sensores] Estabilización inicial en curso (restan ");
            Serial.print(restante);
            Serial.println("s).");
        }

        if (valMQ7 > UMBRAL_MQ7_PELIGRO) {
            Serial.println("[Umbral MQ-7] PELIGRO (> 2600 ADC)");
            alerta = true;
        } else if (valMQ7 > UMBRAL_MQ7_ADVERTENCIA) {
            Serial.println("[Umbral MQ-7] ADVERTENCIA (> 2200 ADC)");
            alerta = true;
        } else {
            Serial.println("[Umbral MQ-7] Normal");
        }

        if (valMQ135 > UMBRAL_MQ135_PELIGRO) {
            Serial.println("[Umbral MQ-135] PELIGRO (> 3200 ADC)");
            alerta = true;
        } else if (valMQ135 > UMBRAL_MQ135_ADVERTENCIA) {
            Serial.println("[Umbral MQ-135] ADVERTENCIA (> 2850 ADC)");
            alerta = true;
        } else {
            Serial.println("[Umbral MQ-135] Normal");
        }

        if (alerta) {
            activarBuzzerNoBloqueante();
        } else {
            Serial.println("[Ambiente] Normal");
        }

        if (ahora - ultimoEnvio >= INTERVALO_ENVIO) {
            ultimoEnvio = ahora;
            enviarDatos(valMQ7, valMQ135, alerta);
        }
    }
}
