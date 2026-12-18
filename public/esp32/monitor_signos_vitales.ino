// =============================================
// ESP32 N.º 2 - MONITOREO DE SIGNOS VITALES
// MINA PORCO ILLAPA - INTEGRADOR II
// Sensor MAX30102 + Pantalla OLED SSD1306 + WiFi + Laravel
// =============================================

#include <WiFi.h>
#include <HTTPClient.h>
#include <ESPmDNS.h>
#include <Wire.h>

#include "MAX30105.h"
#include "spo2_algorithm.h"

#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>

// ============ CONFIGURACIÓN DE RED Y SERVIDOR ============
// Credenciales Wi-Fi y clave X-SENSOR-KEY (reemplazar antes de compilar en Arduino IDE)
const char* WIFI_SSID     = "CONFIGURAR_WIFI_SSID";
const char* WIFI_PASSWORD = "CONFIGURAR_WIFI_PASSWORD";

String SERVIDOR           = "http://10.77.86.243";   // IP inicial del servidor Laravel
const char* HOSTNAME_PC   = "MILEN";                 // Respaldo automático mDNS (MILEN.local)
const char* ENDPOINT      = "/api/sensor/esp32/recibir";

const char* DEVICE_ID     = "esp32_signos_01";       // Identificador único del ESP32 de signos vitales
const char* SENSOR_KEY    = "CONFIGURAR_SENSOR_SECRET";

// ============ PINES I2C DEL ESP32 ============
// Bus I2C compartido entre el sensor MAX30102 y la pantalla OLED SSD1306
#define PIN_SDA 21
#define PIN_SCL 22

// ============ CONFIGURACIÓN PANTALLA OLED ============
#define ANCHO 128
#define ALTO 64
#define OLED_ADDRESS 0x3C

Adafruit_SSD1306 oled(ANCHO, ALTO, &Wire, -1);

// ============ CONFIGURACIÓN SENSOR MAX30102 ============
MAX30105 sensor;

#define BUFFER_SIZE 100       // Cantidad de muestras por ventana para el algoritmo Maxim
#define HISTORIAL 5           // Ventana de muestras para filtro por mediana
#define UMBRAL_DEDO 50000     // Nivel mínimo de luz infrarroja (IR) para detectar contacto del dedo

uint32_t irBuffer[BUFFER_SIZE];
uint32_t redBuffer[BUFFER_SIZE];

int32_t spo2 = 0;
int8_t spo2Valido = 0;

int32_t frecuencia = 0;
int8_t frecuenciaValida = 0;

// ============ CONTROL DE SESIÓN Y PRESENCIA DE SEÑAL ============
bool sesionIniciada = false;
bool dedoPresente = false;
bool senalActualDisponible = false;

byte bloquesSinDedo = 0;
const byte BLOQUES_PERDIDA = 2; // Bloques consecutivos sin dedo antes de declarar pérdida de señal

// ============ FILTRO DE MEDIANA PARA ESTABILIDAD ============
float historialBPM[HISTORIAL] = {0};
float historialSpO2[HISTORIAL] = {0};

byte indiceHistorial = 0;
byte cantidadHistorial = 0;

float bpmFiltrado = 0;
float spo2Filtrado = 0;

bool bpmDisponible = false;
bool spo2Disponible = false;

// ============ GRÁFICA DE PULSO Y CORAZÓN EN OLED ============
int grafica[128];
unsigned long ultimoPulsoVisual = 0;
bool corazonActivo = false;

// ============ TEMPORIZADORES DE RED Y ENVÍO HTTP ============
const unsigned long INTERVALO_ENVIO      = 10000; // Envío periódico cada 10 segundos
const unsigned long INTERVALO_RECONEXION = 5000;  // Reintento de Wi-Fi cada 5 segundos
const int HTTP_TIMEOUT_MS                = 4000;
const int MAX_REINTENTOS_HTTP            = 2;

unsigned long ultimoEnvio       = 0;
unsigned long ultimoIntentoWifi = 0;
String ultimoEstadoEnviado      = "";

/**
 * Muestra un mensaje breve de estado en la pantalla OLED durante el arranque o errores.
 */
void mensajeOLED(const char* titulo, const char* detalle) {
    oled.clearDisplay();
    oled.setTextColor(SSD1306_WHITE);
    oled.setTextSize(1);
    oled.setCursor(0, 14);
    oled.println(titulo);
    oled.drawLine(0, 26, 127, 26, SSD1306_WHITE);
    oled.setCursor(0, 34);
    oled.println(detalle);
    oled.display();
}

/**
 * Establece la conexión Wi-Fi inicial al arrancar el microcontrolador.
 */
void conectarWiFi() {
    if (WiFi.status() == WL_CONNECTED) return;

    Serial.print("[WiFi] Conectando a ");
    Serial.println(WIFI_SSID);

    WiFi.mode(WIFI_STA);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    int intentos = 0;
    while (WiFi.status() != WL_CONNECTED && intentos < 24) {
        delay(500);
        Serial.print(".");
        intentos++;
    }
    Serial.println();

    if (WiFi.status() == WL_CONNECTED) {
        Serial.print("[WiFi] Conectado. IP: ");
        Serial.println(WiFi.localIP());
    } else {
        Serial.println("[WiFi] Sin conexión. Se reintentará en segundo plano.");
    }
}

/**
 * Verifica y recupera la conexión Wi-Fi automáticamente si se pierde durante la operación.
 */
void verificarReconexionWiFi(unsigned long ahora) {
    if (WiFi.status() == WL_CONNECTED) return;
    if (ahora - ultimoIntentoWifi >= INTERVALO_RECONEXION) {
        ultimoIntentoWifi = ahora;
        Serial.println("[WiFi] Intentando reconectar...");
        WiFi.disconnect();
        WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    }
}

/**
 * Busca la IP actual del servidor Laravel mediante mDNS cuando falla la IP configurada.
 */
bool resolverServidorPorMDNS() {
    if (WiFi.status() != WL_CONNECTED) return false;
    IPAddress serverIp = MDNS.queryHost(HOSTNAME_PC);
    if (serverIp != INADDR_NONE) {
        SERVIDOR = "http://" + serverIp.toString();
        Serial.print("[mDNS] Servidor encontrado en: ");
        Serial.println(SERVIDOR);
        return true;
    }
    Serial.println("[mDNS] No se encontró el servidor.");
    return false;
}

/**
 * Calcula la mediana de las últimas N lecturas válidas para eliminar picos aislados.
 */
float calcularMediana(float valores[], byte n) {
    float copia[HISTORIAL];
    for (byte i = 0; i < n; i++) copia[i] = valores[i];

    for (byte i = 0; i < n; i++) {
        for (byte j = i + 1; j < n; j++) {
            if (copia[j] < copia[i]) {
                float temporal = copia[i];
                copia[i] = copia[j];
                copia[j] = temporal;
            }
        }
    }

    if (n == 0) return 0;
    if (n % 2 == 0) return (copia[n / 2 - 1] + copia[n / 2]) / 2.0;
    return copia[n / 2];
}

/**
 * Almacena una lectura válida en el buffer circular y actualiza BPM y SpO2 filtrados.
 */
void guardarLectura(float bpm, float oxigeno) {
    historialBPM[indiceHistorial] = bpm;
    historialSpO2[indiceHistorial] = oxigeno;
    indiceHistorial = (indiceHistorial + 1) % HISTORIAL;
    if (cantidadHistorial < HISTORIAL) cantidadHistorial++;

    bpmFiltrado = calcularMediana(historialBPM, cantidadHistorial);
    spo2Filtrado = calcularMediana(historialSpO2, cantidadHistorial);
    bpmDisponible = true;
    spo2Disponible = true;
}

/**
 * Limpia las mediciones almacenadas cuando se pierde la señal para no retener valores falsos.
 */
void limpiarLecturas() {
    indiceHistorial = 0;
    cantidadHistorial = 0;
    bpmFiltrado = 0;
    spo2Filtrado = 0;
    bpmDisponible = false;
    spo2Disponible = false;

    for (byte i = 0; i < HISTORIAL; i++) {
        historialBPM[i] = 0;
        historialSpO2[i] = 0;
    }
}

void limpiarGrafica() {
    for (int i = 0; i < 128; i++) grafica[i] = 51;
}

void actualizarGrafica() {
    uint32_t minimo = irBuffer[0];
    uint32_t maximo = irBuffer[0];
    for (int i = 1; i < BUFFER_SIZE; i++) {
        if (irBuffer[i] < minimo) minimo = irBuffer[i];
        if (irBuffer[i] > maximo) maximo = irBuffer[i];
    }

    uint32_t rango = maximo - minimo;
    if (rango < 20) {
        limpiarGrafica();
        return;
    }

    for (int x = 0; x < 128; x++) {
        int muestra = x * (BUFFER_SIZE - 1) / 127;
        int y = 61 - (int)(((float)(irBuffer[muestra] - minimo) / rango) * 20.0);
        grafica[x] = constrain(y, 41, 61);
    }
}

/**
 * Construye el JSON de signos vitales y lo envía por HTTP POST a Laravel.
 * Si `lecturaValida` es false, envía `null` en BPM y SpO2 para evitar falsas lecturas.
 */
void enviarDatos(String estado) {
    if (WiFi.status() != WL_CONNECTED) {
        Serial.println("[HTTP] Sin WiFi. Datos no enviados.");
        return;
    }

    String bpmJSON = "null";
    String spo2JSON = "null";
    bool lecturaValida = (estado == "activo" && senalActualDisponible);

    if (lecturaValida) {
        bpmJSON = String(bpmFiltrado, 1);
        spo2JSON = String(spo2Filtrado, 1);
    }

    String payload = "{";
    payload += "\"device_id\":\"" + String(DEVICE_ID) + "\",";
    payload += "\"tipo\":\"signos_vitales\",";
    payload += "\"mediciones\":{";
    payload += "\"bpm\":" + bpmJSON + ",";
    payload += "\"spo2\":" + spo2JSON + ",";
    payload += "\"senal_valida\":" + String(lecturaValida ? "true" : "false") + ",";
    payload += "\"estado\":\"" + estado + "\"";
    payload += "}}";

    Serial.println("[HTTP] Enviando datos:");
    Serial.println(payload);

    for (int intento = 1; intento <= MAX_REINTENTOS_HTTP; intento++) {
        HTTPClient http;
        String url = SERVIDOR + String(ENDPOINT);
        http.setTimeout(HTTP_TIMEOUT_MS);

        if (!http.begin(url)) {
            Serial.println("[HTTP] No se pudo iniciar conexión.");
            continue;
        }

        http.addHeader("Content-Type", "application/json");
        http.addHeader("X-SENSOR-KEY", SENSOR_KEY);

        int codigo = http.POST(payload);
        if (codigo > 0) {
            Serial.print("[HTTP ");
            Serial.print(codigo);
            Serial.print("] ");
            Serial.println(http.getString());
            http.end();

            if (codigo >= 200 && codigo < 300) {
                ultimoEstadoEnviado = estado;
                ultimoEnvio = millis();
                return;
            }
            if (codigo == 401 || codigo == 403 || codigo == 422 || codigo == 413) {
                return;
            }
        } else {
            Serial.print("[HTTP Error] ");
            Serial.println(http.errorToString(codigo));
            http.end();
            if (intento == 1) resolverServidorPorMDNS();
        }
    }
}

/**
 * Decide cuándo enviar a Laravel: inmediatamente si cambia el estado de la señal
 * o cada `INTERVALO_ENVIO` milisegundos (incluyendo latido `sin_senal` al iniciar).
 */
void controlarEnvio() {
    String estado;
    if (!sesionIniciada || bloquesSinDedo >= BLOQUES_PERDIDA) {
        estado = "sin_senal";
    } else if (senalActualDisponible) {
        estado = "activo";
    } else {
        estado = "senal_insuficiente";
    }

    bool cambioEstado = (estado != ultimoEstadoEnviado);
    bool tiempoCumplido = (millis() - ultimoEnvio >= INTERVALO_ENVIO);

    if (cambioEstado || tiempoCumplido) {
        enviarDatos(estado);
    }
}

/**
 * Lee los valores del sensor MAX30102 para calcular la frecuencia cardíaca (BPM)
 * y la saturación estimada de oxígeno (SpO2) mediante el algoritmo de Maxim.
 */
void procesarMediciones() {
    long ir = irBuffer[BUFFER_SIZE - 1];
    dedoPresente = (ir > UMBRAL_DEDO);

    if (dedoPresente) {
        sesionIniciada = true;
        bloquesSinDedo = 0;
    } else if (bloquesSinDedo < BLOQUES_PERDIDA) {
        bloquesSinDedo++;
    }

    if (!sesionIniciada) {
        senalActualDisponible = false;
        Serial.println("ESPERANDO TRABAJADOR");
        return;
    }

    if (bloquesSinDedo >= BLOQUES_PERDIDA) {
        senalActualDisponible = false;
        limpiarLecturas();
        limpiarGrafica();
        Serial.println("SIN SENAL - REVISE CONTACTO");
        return;
    }

    maxim_heart_rate_and_oxygen_saturation(
        irBuffer,
        BUFFER_SIZE,
        redBuffer,
        &spo2,
        &spo2Valido,
        &frecuencia,
        &frecuenciaValida
    );

    bool bpmCorrecto = frecuenciaValida && frecuencia >= 40 && frecuencia <= 220;
    bool oxigenoCorrecto = spo2Valido && spo2 >= 70 && spo2 <= 100;

    if (bpmCorrecto && oxigenoCorrecto) {
        guardarLectura((float)frecuencia, (float)spo2);
        senalActualDisponible = true;
        actualizarGrafica();
        Serial.print("BPM: ");
        Serial.println(bpmFiltrado, 1);
        Serial.print("SpO2 estimado: ");
        Serial.println(spo2Filtrado, 1);
    } else {
        senalActualDisponible = false;
        limpiarLecturas();
        Serial.println("SENAL INSUFICIENTE");
    }
}

void dibujarCorazon(int x, int y, bool activo) {
    int tamano = activo ? 2 : 1;
    oled.fillCircle(x - 3 * tamano, y, 3 * tamano, SSD1306_WHITE);
    oled.fillCircle(x + 3 * tamano, y, 3 * tamano, SSD1306_WHITE);
    oled.fillTriangle(x - 6 * tamano, y + 1, x + 6 * tamano, y + 1, x, y + 9 * tamano, SSD1306_WHITE);
}

/**
 * Refresca la pantalla OLED SSD1306 con BPM, SpO2, estado de señal y gráfica de pulso.
 */
void actualizarPantalla() {
    oled.clearDisplay();
    oled.setTextColor(SSD1306_WHITE);
    oled.setTextSize(1);
    oled.setCursor(0, 0);
    oled.println("MONITOREO DE SALUD");
    oled.drawLine(0, 10, 127, 10, SSD1306_WHITE);

    if (!sesionIniciada) {
        oled.setCursor(10, 22);
        oled.println("ESPERANDO TRABAJADOR");
        oled.setCursor(10, 36);
        oled.println("COLOQUE SU DEDO");
        oled.display();
        return;
    }

    oled.setCursor(0, 14);
    oled.print("RITMO CARDIACO");
    oled.setCursor(0, 25);
    oled.setTextSize(2);
    if (senalActualDisponible && bpmDisponible) oled.print((int)(bpmFiltrado + 0.5));
    else oled.print("--");
    oled.setTextSize(1);
    oled.print(" BPM");

    oled.setCursor(83, 14);
    oled.print("SpO2");
    oled.setCursor(83, 27);
    oled.setTextSize(2);
    if (senalActualDisponible && spo2Disponible) {
        oled.print((int)(spo2Filtrado + 0.5));
        oled.setTextSize(1);
        oled.print("%");
    } else {
        oled.print("--");
    }

    if (senalActualDisponible && bpmFiltrado > 0) {
        unsigned long intervalo = (unsigned long)(60000.0 / bpmFiltrado);
        unsigned long ahora = millis();
        if (ahora - ultimoPulsoVisual >= intervalo) {
            corazonActivo = true;
            ultimoPulsoVisual = ahora;
        }
        if (ahora - ultimoPulsoVisual > 130) corazonActivo = false;
        dibujarCorazon(119, 35, corazonActivo);
    } else {
        corazonActivo = false;
    }

    oled.setTextSize(1);
    oled.setCursor(0, 44);
    if (bloquesSinDedo >= BLOQUES_PERDIDA) oled.print("SIN PULSO / REVISE DEDO");
    else if (!senalActualDisponible) oled.print("SENAL INSUFICIENTE");
    else oled.print("MONITOREO ACTIVO");

    oled.drawLine(0, 55, 127, 55, SSD1306_WHITE);
    for (int x = 1; x < 128; x++) {
        oled.drawLine(x - 1, grafica[x - 1], x, grafica[x], SSD1306_WHITE);
    }
    oled.display();
}

void setup() {
    Serial.begin(115200);
    delay(1000);

    Wire.begin(PIN_SDA, PIN_SCL);
    Wire.setClock(100000);

    if (!oled.begin(SSD1306_SWITCHCAPVCC, OLED_ADDRESS)) {
        Serial.println("ERROR OLED");
        while (true) delay(1000);
    }

    mensajeOLED("MONITOREO MINERO", "Iniciando sistema");

    if (!sensor.begin(Wire, I2C_SPEED_STANDARD)) {
        mensajeOLED("ERROR", "MAX30102 no detectado");
        Serial.println("ERROR MAX30102");
        while (true) delay(1000);
    }

    sensor.setup(60, 4, 2, 100, 411, 4096);
    sensor.setPulseAmplitudeRed(0x3F);
    sensor.setPulseAmplitudeIR(0x3F);
    sensor.setPulseAmplitudeGreen(0);

    limpiarLecturas();
    limpiarGrafica();
    mensajeOLED("SISTEMA LISTO", "COLOQUE SU DEDO");

    conectarWiFi();
    if (WiFi.status() == WL_CONNECTED) {
        MDNS.begin("esp32-signos");
        Serial.print("[WiFi] IP ESP32: ");
        Serial.println(WiFi.localIP());
    }

    Serial.println("================================");
    Serial.println("ESP32 SIGNOS VITALES - MINA PORCO ILLAPA");
    Serial.println("================================");
}

void loop() {
    unsigned long ahora = millis();
    verificarReconexionWiFi(ahora);

    // Captura continua de 100 muestras del sensor MAX30102 para el cálculo de pulso y SpO2
    for (int i = 0; i < BUFFER_SIZE; i++) {
        while (!sensor.available()) {
            sensor.check();
            delay(1);
        }
        redBuffer[i] = sensor.getRed();
        irBuffer[i] = sensor.getIR();
        sensor.nextSample();
    }

    procesarMediciones();
    actualizarPantalla();
    controlarEnvio();
}
