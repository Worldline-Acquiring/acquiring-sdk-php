<?php
/**
 * Router script for PHP's built-in web server, used as a local mock server in tests.
 *
 * Routes:
 * - /delay/{seconds}         waits the given number of seconds, then echoes the request
 * - /status/{code}           responds with the given status code and a JSON error body
 * - GET /get                 echoes the request
 * - POST, PUT or DELETE      echoes the request, for any path
 * - anything else            404 with an HTML body, so it is not mistaken for a JSON error response
 *
 * The echo response contains the method, URL, query arguments, request headers (with lower-case names) and body size.
 * For multipart/form-data requests it also contains the form values, the file contents,
 * and for each file its filename, content type, size and SHA-256 hash.
 */

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);
parse_str($_SERVER['QUERY_STRING'] ?? '', $query);
$url = 'http://' . $_SERVER['HTTP_HOST'] . $uri;

if (preg_match('#^/delay/(\d+)$#', $path, $matches)) {
    sleep((int)$matches[1]);
    sendJson(200, createEcho($method, $url, $query));
    return;
}

if (preg_match('#^/status/(\d+)$#', $path, $matches)) {
    $statusCode = (int)$matches[1];
    sendJson($statusCode, [
        'status' => $statusCode,
        'errorId' => (string)$statusCode,
        'errorMessage' => 'Status ' . $statusCode,
    ]);
    return;
}

if (($method === 'GET' && $path === '/get') || in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
    try {
        sendJson(200, createEcho($method, $url, $query));
    } catch (Exception $e) {
        sendJson(400, ['errorId' => '400', 'errorMessage' => $e->getMessage()]);
    }
    return;
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body><h1>Not Found</h1></body></html>';
return;

/**
 * @throws Exception if the request is a multipart request with an invalid body
 */
function createEcho(string $method, string $url, array $query): array
{
    $headers = array_change_key_case(getallheaders(), CASE_LOWER);
    $body = file_get_contents('php://input');

    $echo = [
        'method' => $method,
        'url' => $url,
        'args' => (object)$query,
        'headers' => (object)$headers,
        'bodySize' => strlen($body),
        'form' => new stdClass(),
        'files' => new stdClass(),
        'fileInfo' => new stdClass(),
    ];

    $contentType = $headers['content-type'] ?? '';
    if (stripos($contentType, 'multipart/form-data') !== 0) {
        return $echo;
    }

    if ($body === '' && (!empty($_POST) || !empty($_FILES))) {
        // the server was started without enable_post_data_reading=0, so PHP already parsed the POST body
        foreach ($_POST as $name => $value) {
            $echo['form']->$name = $value;
        }
        foreach ($_FILES as $name => $file) {
            addFile($echo, $name, $file['name'], $file['type'], file_get_contents($file['tmp_name']));
        }
        return $echo;
    }

    foreach (parseMultipart($body, getBoundary($contentType)) as $name => $part) {
        if (is_null($part['filename'])) {
            $echo['form']->$name = $part['content'];
        } else {
            addFile($echo, $name, $part['filename'], $part['contentType'], $part['content']);
        }
    }
    return $echo;
}

function addFile(array $echo, string $name, string $filename, ?string $contentType, string $content): void
{
    $echo['files']->$name = $content;
    $echo['fileInfo']->$name = [
        'filename' => $filename,
        'contentType' => $contentType,
        'size' => strlen($content),
        'sha256' => hash('sha256', $content),
    ];
}

/**
 * @throws Exception if the content type has no boundary
 */
function getBoundary(string $contentType): string
{
    if (!preg_match('/;\s*boundary="?([^";]+)"?/i', $contentType, $matches)) {
        throw new Exception('Content-Type has no boundary: ' . $contentType);
    }
    return $matches[1];
}

/**
 * Parses a multipart/form-data body into its parts, keyed by parameter name.
 * Each part is the text between two boundary delimiters: CRLF, headers, CRLF CRLF, content, CRLF.
 *
 * @throws Exception if the body is not a valid multipart/form-data body
 */
function parseMultipart(string $body, string $boundary): array
{
    $delimiter = '--' . $boundary;
    if (strpos($body, $delimiter . "\r\n") !== 0) {
        throw new Exception('body does not start with the boundary delimiter');
    }
    $closeIndex = strrpos($body, $delimiter . '--');
    if ($closeIndex === false) {
        throw new Exception('body does not contain the closing boundary delimiter');
    }

    $segments = explode($delimiter, substr($body, 0, $closeIndex));
    // the first segment is the (empty) preamble before the first delimiter
    array_shift($segments);

    $parts = [];
    foreach ($segments as $segment) {
        if (substr($segment, 0, 2) !== "\r\n" || substr($segment, -2) !== "\r\n") {
            throw new Exception('part is not enclosed in CRLF');
        }
        $rawPart = (string)substr($segment, 2, -2);

        $headerEnd = strpos($rawPart, "\r\n\r\n");
        if ($headerEnd === false) {
            throw new Exception('part has no header separator');
        }

        $partHeaders = [];
        foreach (explode("\r\n", substr($rawPart, 0, $headerEnd)) as $headerLine) {
            $colon = strpos($headerLine, ':');
            if (!$colon) {
                throw new Exception('invalid part header: ' . $headerLine);
            }
            $partHeaders[strtolower(trim(substr($headerLine, 0, $colon)))] = trim(substr($headerLine, $colon + 1));
        }

        $contentDisposition = $partHeaders['content-disposition'] ?? '';
        if (stripos($contentDisposition, 'form-data') !== 0) {
            throw new Exception('unexpected Content-Disposition: ' . $contentDisposition);
        }
        if (!preg_match('/;\s*name="([^"]*)"/i', $contentDisposition, $nameMatches)) {
            throw new Exception('Content-Disposition has no name: ' . $contentDisposition);
        }
        $name = $nameMatches[1];
        if (array_key_exists($name, $parts)) {
            throw new Exception('duplicate part: ' . $name);
        }

        $parts[$name] = [
            'filename' => preg_match('/;\s*filename="([^"]*)"/i', $contentDisposition, $fileNameMatches) ? $fileNameMatches[1] : null,
            'contentType' => $partHeaders['content-type'] ?? null,
            'content' => (string)substr($rawPart, $headerEnd + 4),
        ];
    }
    return $parts;
}

function sendJson(int $statusCode, array $body): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}
