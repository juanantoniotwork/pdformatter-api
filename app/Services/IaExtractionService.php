<?php

namespace App\Services;

use App\Models\Pedido;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Smalot\PdfParser\Parser;

class IaExtractionService
{
    public function process(Pedido $pedido): void
    {
        try {
            $text   = $this->extractText($pedido);
            $result = $this->callLlm($text);
            $this->validateAndStore($pedido, $result);
        } catch (\Throwable $e) {
            $pedido->update(['estado' => 'error']);
            throw $e;
        }
    }

    private function extractText(Pedido $pedido): string
    {
        $path   = Storage::path($pedido->fichero->ruta);
        $parser = new Parser();
        $pdf    = $parser->parseFile($path);
        $text   = $pdf->getText();

        if (strlen(trim($text)) < 50) {
            throw new RuntimeException('El PDF parece ser escaneado; OCR no implementado.');
        }

        return $text;
    }

    private function callLlm(string $text): array
    {
        $schema = '{
  "nombre_cliente": "string o null",
  "nombre_empresa": "string o null",
  "fecha_pedido": "YYYY-MM-DD o null",
  "ia_confianza": {
    "nombre_cliente": "alta|media|baja",
    "nombre_empresa": "alta|media|baja",
    "fecha_pedido": "alta|media|baja",
    "productos": "alta|media|baja"
  },
  "productos": [
    {
      "nombre": "string",
      "cantidad": "number",
      "precio_unitario": "number o null",
      "referencia": "string o null"
    }
  ]
}';

        $userPrompt = "Extrae los datos del siguiente texto de un pedido y devuelve ÚNICAMENTE este JSON:\n{$schema}\n\nTexto del pedido:\n{$text}";

        $response = Http::withHeaders([
            'x-api-key'         => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model'      => 'claude-sonnet-4-20250514',
            'max_tokens' => 1000,
            'system'     => 'Eres un extractor de datos de pedidos. Responde ÚNICAMENTE con el JSON solicitado, sin markdown, sin texto adicional.',
            'messages'   => [
                ['role' => 'user', 'content' => $userPrompt],
            ],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Error en la llamada a la API de IA: ' . $response->status());
        }

        $raw    = $response->json('content.0.text');
        $parsed = json_decode($raw, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('La IA devolvió JSON inválido.');
        }

        return ['raw' => $raw, 'parsed' => $parsed];
    }

    private function validateAndStore(Pedido $pedido, array $result): void
    {
        // Persist raw response immediately so it's available even if validation fails
        $pedido->update(['ia_raw_response' => $result['raw']]);

        $parsed = $result['parsed'];

        if (empty($parsed['productos']) || ! is_array($parsed['productos'])) {
            throw new RuntimeException('La respuesta de la IA no contiene productos válidos.');
        }

        foreach ($parsed['productos'] as $producto) {
            $pedido->productos()->create([
                'nombre'          => $producto['nombre'] ?? '',
                'cantidad'        => $producto['cantidad'] ?? 0,
                'precio_unitario' => $producto['precio_unitario'] ?? null,
                'referencia'      => $producto['referencia'] ?? null,
            ]);
        }

        $pedido->update([
            'nombre_cliente' => $parsed['nombre_cliente'] ?? null,
            'nombre_empresa' => $parsed['nombre_empresa'] ?? null,
            'fecha_pedido'   => $parsed['fecha_pedido'] ?? null,
            'ia_confianza'   => $parsed['ia_confianza'] ?? null,
            'estado'         => 'procesado',
        ]);
    }
}
