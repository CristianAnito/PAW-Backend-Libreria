<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Book;

/**
 * Cliente HTTP mínimo para la API pública de Open Library (https://openlibrary.org/developers/api).
 * Se usa para:
 * - autocompletar el formulario de carga de libros (por título o ISBN);
 * - recuperar una URL de tapa si al persistir un libro nuevo no se subió una imagen.
 */
final class OpenLibraryClient
{
    private const SEARCH_URL = 'https://openlibrary.org/search.json';
    private const WORK_URL   = 'https://openlibrary.org';
    private const COVER_URL  = 'https://covers.openlibrary.org/b/id/%d-L.jpg';
    private const TIMEOUT_S  = 5;

    /**
     * Busca un libro por ISBN o título y devuelve datos precargados para el formulario, o null si no hay resultados.
     *
     * @return array{
     *     titulo: string,
     *     autor: string,
     *     genero: string,
     *     resumen: string,
     *     sinopsis: string,
     *     cover_url: string|null
     * }|null
     */
    public function lookup(string $query): ?array
    {
        $query = trim($query);
        if ($query === '') {
            return null;
        }

        $isbn = preg_replace('/[^0-9Xx]/', '', $query);
        $isIsbn = $isbn !== null && (strlen($isbn) === 10 || strlen($isbn) === 13)
            && preg_match('/^[0-9\-\sXx]+$/', $query) === 1;

        $params = [
            'limit'  => 1,
            'fields' => 'key,title,author_name,subject,first_sentence,cover_i',
        ];
        if ($isIsbn) {
            $params['isbn'] = $isbn;
        } else {
            $params['q'] = $query;
        }

        $data = $this->getJson(self::SEARCH_URL . '?' . http_build_query($params));
        $doc = $data['docs'][0] ?? null;
        if (!is_array($doc) || empty($doc['title'])) {
            return null;
        }

        $description = $this->fetchDescription($doc['key'] ?? null);
        $firstSentence = $this->extractText($doc['first_sentence'] ?? null);

        $synopsis = $description !== '' ? $description : $firstSentence;
        $summary = $firstSentence !== '' ? $firstSentence : $description;

        $coverId = isset($doc['cover_i']) ? (int) $doc['cover_i'] : 0;

        return [
            'titulo'    => mb_substr((string) $doc['title'], 0, Book::TITLE_MAX),
            'autor'     => mb_substr((string) ($doc['author_name'][0] ?? ''), 0, Book::AUTHOR_MAX),
            'genero'    => mb_substr((string) ($doc['subject'][0] ?? ''), 0, Book::GENRE_MAX),
            'resumen'   => mb_substr($summary, 0, Book::SUMMARY_MAX),
            'sinopsis'  => mb_substr($synopsis, 0, Book::SYNOPSIS_MAX),
            'cover_url' => $coverId > 0 ? sprintf(self::COVER_URL, $coverId) : null,
        ];
    }

    /**
     * Busca solo la URL de tapa en Open Library para un título y autor dados.
     * Si no hay resultados o falla la red, devuelve null para no bloquear el alta del libro.
     */
    public function findCoverUrl(string $title, string $author): ?string
    {
        $params = [
            'title'  => trim($title),
            'author' => trim($author),
            'limit'  => 1,
            'fields' => 'cover_i',
        ];

        $data = $this->getJson(self::SEARCH_URL . '?' . http_build_query($params));
        $coverId = (int) ($data['docs'][0]['cover_i'] ?? 0);

        return $coverId > 0 ? sprintf(self::COVER_URL, $coverId) : null;
    }

    private function fetchDescription(mixed $workKey): string
    {
        if (!is_string($workKey) || !str_starts_with($workKey, '/works/')) {
            return '';
        }

        $work = $this->getJson(self::WORK_URL . $workKey . '.json');
        return $this->extractText($work['description'] ?? null);
    }

    private function extractText(mixed $value): string
    {
        if (is_string($value)) {
            return trim($value);
        }
        if (is_array($value)) {
            if (isset($value['value']) && is_string($value['value'])) {
                return trim($value['value']);
            }
            if (isset($value[0]) && is_string($value[0])) {
                return trim($value[0]);
            }
        }
        return '';
    }

    private function getJson(string $url): ?array
    {
        $userAgent = 'PAWPrints/1.0 (https://github.com/CristianAnito/PAW-Backend-Libreria)';

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return null;
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => self::TIMEOUT_S,
                CURLOPT_CONNECTTIMEOUT => self::TIMEOUT_S,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER     => ['Accept: application/json', 'User-Agent: ' . $userAgent],
            ]);
            $raw = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (!is_string($raw) || $status < 200 || $status >= 300) {
                return null;
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method'  => 'GET',
                    'timeout' => self::TIMEOUT_S,
                    'header'  => "Accept: application/json\r\nUser-Agent: {$userAgent}\r\n",
                ],
            ]);
            $raw = @file_get_contents($url, false, $context);
            if (!is_string($raw)) {
                return null;
            }
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
