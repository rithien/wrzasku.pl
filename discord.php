<?php

class Discord {
    private string $token;
    private string $channelId;

    /**
     * Konstruktor klasy Discord.
     * Używa tokenu i ID kanału podanego podczas inicjalizacji.
     */
    public function __construct(string $token, string $channelId) {
        $this->token = $token;
        $this->channelId = $channelId;
    }

    /**
     * Wysyła wiadomość na podany w konstruktorze kanał Discord.
     * 
     * @param string $message Treść wiadomości do wysłania.
     * @return bool|string Zwraca true w przypadku sukcesu lub string z odpowiedzią (błędem) z API.
     */
    public function sendMessage(string $message) {
        // Zgodnie z oficjalną dokumentacją API Discorda (obecnie v10)
        $url = "https://discord.com/api/v10/channels/{$this->channelId}/messages";
        
        $data = json_encode([
            'content' => $message
        ]);
        
        $headers = [
            "Authorization: Bot {$this->token}",
            "Content-Type: application/json; charset=utf-8"
        ];
        
        // Inicjalizacja biblioteki cURL
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Ważne: Wyłączenie weryfikacji SSL (przydatne na lokalnych środowiskach lub przy starszych certyfikatach cURL)
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        // Wykonanie żądania HTTP
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Zapisanie potencjalnych błędów serwerowych do pliku discord_errors.txt
        if ($httpCode < 200 || $httpCode >= 300) {
            $log = date('Y-m-d H:i:s') . " - HTTP CODE: {$httpCode} - CURL ERR: {$error} - API RESPONSE: " . ($response ?: 'none') . "\n";
            @file_put_contents(__DIR__ . '/discord_errors.txt', $log, FILE_APPEND | LOCK_EX);
        }
        
        // Sprawdzenie, czy żądanie się powiodło
        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        }
        
        // Zwrócenie logów/odpowiedzi w przypadku błędu
        return $response ?: $error;
    }
}
